<?php

namespace App;

use App\Models\AdminUser;
use App\Models\ExportAuditLog;
use App\Models\ExportJob;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class AdminExportService
{
    public function __construct(private StaffAccess $access) {}

    public function generateAccountantWorkbook(AdminUser $actor, string $fromDate, string $toDate): ExportJob
    {
        $managedOnly = ! $this->access->allows($actor, 'export.workbook');
        $context = $managedOnly ? ['manager_id' => $actor->id] : [];
        $this->access->require($actor, 'export.workbook', $context);

        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();
        abort_if($to->lt($from) || $from->diffInDays($to) > 93, 422);

        $ordersQuery = DB::table('orders')->whereBetween('created_at', [$from, $to])->orderBy('id');
        if ($managedOnly) {
            $ordersQuery->where('manager_id', $actor->id);
        }
        $orders = $ordersQuery->get();
        $orderIds = $orders->pluck('id')->all();

        $tallyByOrder = DB::table('tally_references')->whereIn('order_id', $orderIds ?: [0])->orderByDesc('id')->get()->groupBy('order_id');
        $customerPublicIds = DB::table('users')->whereIn('id', $orders->pluck('customer_id')->unique()->all() ?: [0])->pluck('public_id', 'id');

        $sheetOrders = [['Order Ref', 'Created At', 'Fulfilment', 'Status', 'Payment Status', 'Customer Public ID', 'Subtotal INR', 'Discount INR', 'Shipping INR', 'Tax INR', 'Total INR', 'Paid INR', 'Tally Voucher']];
        foreach ($orders as $order) {
            $voucher = $tallyByOrder->get($order->id)?->first()?->voucher_number ?? '';
            $sheetOrders[] = [
                $order->reference,
                (string) $order->created_at,
                $order->fulfilment_mode,
                $order->status,
                $order->payment_status,
                (string) ($customerPublicIds[$order->customer_id] ?? ''),
                $this->inr($order->subtotal_paise),
                $this->inr($order->discount_paise),
                $this->inr($order->shipping_paise),
                $this->inr($order->tax_paise),
                $this->inr($order->total_paise),
                $this->inr($order->paid_paise),
                $voucher,
            ];
        }

        $items = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('oi.order_id', $orderIds ?: [0])
            ->orderBy('oi.id')
            ->get(['o.reference', 'oi.*']);

        // Per Decision 6A: Missing HSN cells MUST remain blank (empty string), never placeholder text.
        $sheetItems = [['Order Ref', 'SKU', 'Product Name', 'Option', 'HSN Code', 'Qty', 'Unit Price INR', 'Discount INR', 'GST %', 'Tax INR', 'Line Total INR']];
        $gstBuckets = [];
        foreach ($items as $item) {
            $hsn = trim((string) ($item->hsn_code ?? ''));
            $sheetItems[] = [
                $item->reference,
                $item->sku,
                $item->product_name,
                $item->option_label,
                $hsn,
                (string) $item->quantity,
                $this->inr($item->unit_price_paise),
                $this->inr($item->discount_paise),
                number_format((float) $item->gst_rate, 2, '.', ''),
                $this->inr($item->tax_paise),
                $this->inr($item->line_total_paise),
            ];
            $rateKey = number_format((float) $item->gst_rate, 2, '.', '');
            if (! isset($gstBuckets[$rateKey])) {
                $gstBuckets[$rateKey] = ['taxable' => 0, 'tax' => 0, 'orders' => []];
            }
            $gstBuckets[$rateKey]['taxable'] += max(0, (int) $item->line_total_paise - (int) $item->tax_paise);
            $gstBuckets[$rateKey]['tax'] += (int) $item->tax_paise;
            $gstBuckets[$rateKey]['orders'][$item->reference] = true;
        }

        $sheetGst = [['GST Rate %', 'Taxable Value INR', 'Tax Total INR', 'Order Count']];
        foreach ($gstBuckets as $rate => $bucket) {
            $sheetGst[] = [
                $rate,
                $this->inr($bucket['taxable']),
                $this->inr($bucket['tax']),
                (string) count($bucket['orders']),
            ];
        }

        $payments = DB::table('payment_transactions as pt')
            ->join('orders as o', 'o.id', '=', 'pt.order_id')
            ->whereIn('pt.order_id', $orderIds ?: [0])
            ->orderBy('pt.id')
            ->get(['o.reference as order_ref', 'pt.*']);

        $sheetPayments = [['Order Ref', 'Timestamp', 'Kind', 'Gateway', 'Reference', 'Amount INR', 'Status']];
        foreach ($payments as $pay) {
            $sheetPayments[] = [
                $pay->order_ref,
                (string) $pay->created_at,
                $pay->kind,
                $pay->gateway_code,
                $pay->external_reference,
                $this->inr($pay->amount_paise),
                $pay->status,
            ];
        }

        $reference = (string) Str::uuid();
        $relative = 'private/exports/'.$reference.'.xlsx';
        $fullPath = storage_path('app/'.$relative);
        @mkdir(dirname($fullPath), 0755, true);

        $this->writeXlsx($fullPath, [
            'Orders' => $sheetOrders,
            'Order Items' => $sheetItems,
            'GST Summary' => $sheetGst,
            'Payments' => $sheetPayments,
        ]);

        return $this->finalizeExportJob($actor, 'ACCOUNTANT', 'XLSX', ['from' => $fromDate, 'to' => $toDate], $relative, $fullPath, count($orders));
    }

    public function generateBusinessExport(AdminUser $actor): ExportJob
    {
        $this->access->require($actor, 'export.business', ['projection' => 'business']);

        $reference = (string) Str::uuid();
        $relative = 'private/exports/'.$reference.'.zip';
        $fullPath = storage_path('app/'.$relative);
        @mkdir(dirname($fullPath), 0755, true);

        // Explicitly excludes admin_users, roles, permissions, audit_events, export_audit_logs, webhook_events, sessions.
        $datasets = [
            'products.json' => DB::table('variants as v')->join('products as p', 'p.id', '=', 'v.product_id')->get(['v.genzpc_sku', 'p.name', 'v.option_label', 'v.regular', 'v.sale', 'v.gst', 'v.status'])->toArray(),
            'orders.json' => DB::table('orders')->get(['reference', 'fulfilment_mode', 'status', 'payment_status', 'total_paise', 'created_at'])->toArray(),
            'support_tickets.json' => DB::table('support_tickets')->get(['reference', 'category', 'priority', 'status', 'evidence_status', 'created_at'])->toArray(),
            'promotions.json' => DB::table('promotions')->get(['code', 'name', 'kind', 'discount_type', 'discount_value', 'status', 'times_used'])->toArray(),
        ];

        $this->writeJsonZip($fullPath, $datasets);
        $count = array_sum(array_map('count', $datasets));

        return $this->finalizeExportJob($actor, 'BUSINESS', 'ZIP', [], $relative, $fullPath, $count);
    }

    public function generateCompleteExport(AdminUser $actor, string|\DateTimeInterface|null $mfaAt): ExportJob
    {
        $this->access->require($actor, 'export.complete');
        abort_if(! $mfaAt || Carbon::parse($mfaAt)->lt(now()->subMinutes(10)), 403);

        $recent = ExportJob::where('scope', 'COMPLETE')->where('created_at', '>=', now()->subDay())->count();
        abort_if($recent >= 2, 429);

        $reference = (string) Str::uuid();
        $relative = 'private/exports/'.$reference.'.zip';
        $fullPath = storage_path('app/'.$relative);
        @mkdir(dirname($fullPath), 0755, true);

        $datasets = [
            'orders.json' => DB::table('orders')->get(['reference', 'fulfilment_mode', 'status', 'payment_status', 'subtotal_paise', 'tax_paise', 'total_paise', 'created_at'])->toArray(),
            'catalogue.json' => DB::table('variants')->get(['genzpc_sku', 'option_label', 'regular', 'sale', 'gst', 'status'])->toArray(),
            'audit_summary.json' => DB::table('audit_events')->latest('id')->limit(1000)->get(['actor_id', 'action', 'subject_kind', 'subject_key', 'created_at'])->toArray(),
            'setting_versions.json' => DB::table('setting_versions')->get(['scope', 'name', 'version', 'effective_at'])->toArray(),
        ];

        $this->writeJsonZip($fullPath, $datasets);
        $count = array_sum(array_map('count', $datasets));

        return $this->finalizeExportJob($actor, 'COMPLETE', 'ZIP', [], $relative, $fullPath, $count);
    }

    public function download(AdminUser $actor, string $reference): BinaryFileResponse
    {
        $job = ExportJob::where('reference', $reference)->firstOrFail();
        $permission = match ($job->scope) {
            'ACCOUNTANT' => 'export.workbook',
            'BUSINESS' => 'export.business',
            'COMPLETE' => 'export.complete',
            default => abort(404),
        };
        $context = $job->scope === 'BUSINESS' ? ['projection' => 'business'] : [];
        if ($job->scope === 'ACCOUNTANT' && ! $this->access->allows($actor, 'export.workbook')) {
            $context = ['manager_id' => $actor->id];
        }
        $this->access->require($actor, $permission, $context);
        abort_unless($job->requested_by === $actor->id || $this->access->allows($actor, 'audit.security'), 403);
        abort_if($job->expires_at->isPast(), 410);

        $fullPath = storage_path('app/'.$job->file_path);
        abort_unless(is_file($fullPath), 404);

        ExportAuditLog::forceCreate([
            'export_job_id' => $job->id,
            'actor_id' => $actor->id,
            'scope' => $job->scope,
            'action' => 'DOWNLOADED',
            'filters' => $job->filters,
            'manifest_sha256' => $job->manifest_sha256,
        ]);
        Audit::record($actor->id, 'export.downloaded', 'export_job', $job->reference, ['scope' => $job->scope]);

        return response()->download($fullPath, 'genzpc-'.strtolower($job->scope).'-'.$job->reference.'.'.strtolower($job->format));
    }

    private function finalizeExportJob(AdminUser $actor, string $scope, string $format, array $filters, string $relative, string $fullPath, int $rowCount): ExportJob
    {
        $sha = hash_file('sha256', $fullPath) ?: hash('sha256', $relative);
        $job = ExportJob::forceCreate([
            'reference' => pathinfo($relative, PATHINFO_FILENAME),
            'scope' => $scope,
            'format' => $format,
            'filters' => $filters,
            'status' => 'READY',
            'file_path' => $relative,
            'manifest_sha256' => $sha,
            'row_count' => $rowCount,
            'requested_by' => $actor->id,
            'expires_at' => now()->addHours(24),
        ]);

        ExportAuditLog::forceCreate([
            'export_job_id' => $job->id,
            'actor_id' => $actor->id,
            'scope' => $scope,
            'action' => 'GENERATED',
            'filters' => $filters,
            'manifest_sha256' => $sha,
        ]);
        Audit::record($actor->id, 'export.generated', 'export_job', $job->reference, ['scope' => $scope, 'rows' => $rowCount]);

        return $job;
    }

    private function inr(int|string $paise): string
    {
        return number_format(((int) $paise) / 100, 2, '.', '');
    }

    private function writeJsonZip(string $fullPath, array $datasets): void
    {
        $zip = new ZipArchive;
        abort_unless($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);
        $manifest = [];
        foreach ($datasets as $filename => $rows) {
            $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            $manifest[$filename] = hash('sha256', $json);
            $zip->addFromString($filename, $json);
        }
        $zip->addFromString('manifest.json', json_encode(['generated_at' => now()->toIso8601String(), 'files' => $manifest], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $zip->close();
    }

    /** @param array<string, list<list<string>>> $sheets */
    private function writeXlsx(string $fullPath, array $sheets): void
    {
        $zip = new ZipArchive;
        abort_unless($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');

        $types = '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $workbook = '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $wbRels = '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        $index = 1;
        foreach ($sheets as $sheetName => $rows) {
            $types .= '<Override PartName="/xl/worksheets/sheet'.$index.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbook .= '<sheet name="'.htmlspecialchars($sheetName, ENT_XML1).'" sheetId="'.$index.'" r:id="rId'.$index.'"/>';
            $wbRels .= '<Relationship Id="rId'.$index.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$index.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$index.'.xml', $this->buildWorksheetXml($rows));
            $index++;
        }

        $zip->addFromString('[Content_Types].xml', $types.'</Types>');
        $zip->addFromString('xl/workbook.xml', $workbook.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels.'</Relationships>');
        $zip->close();
    }

    /** @param list<list<string>> $rows */
    private function buildWorksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $rowIdx => $cells) {
            $rNum = $rowIdx + 1;
            $xml .= '<row r="'.$rNum.'">';
            foreach ($cells as $colIdx => $value) {
                $col = $this->colLetter($colIdx).$rNum;
                $xml .= '<c r="'.$col.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1).'</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $rem = ($index - 1) % 26;
            $letter = chr(65 + $rem).$letter;
            $index = (int) (($index - 1) / 26);
        }

        return $letter;
    }
}
