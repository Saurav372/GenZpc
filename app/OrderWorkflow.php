<?php

namespace App;

use App\Models\AdminUser;
use App\Models\Cancellation;
use App\Models\CancellationRefund;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\OrderSerial;
use App\Models\PaymentException;
use App\Models\Shipment;
use App\Models\ShippingQuote;
use App\Models\TallyReference;
use App\Models\User;
use App\Models\WaitingOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderWorkflow
{
    public function __construct(
        private StaffAccess $access,
        private PromotionEngine $promotions,
    ) {}

    public function createOrder(AdminUser $actor, array $data): Order
    {
        return $this->access->execute($actor->id, 'orders.create', 'order:new', ['manager_id' => $actor->id], function () use ($actor, $data) {
            abort_if(strtoupper((string) ($data['payment_mode'] ?? 'ONLINE')) === 'COD', 422);
            $mode = strtoupper((string) ($data['fulfilment_mode'] ?? 'DELIVERY'));
            abort_unless(in_array($mode, ['DELIVERY', 'PICKUP'], true), 422);

            $customer = User::findOrFail((int) $data['customer_id']);
            $lines = $data['items'] ?? [];
            abort_if($lines === [], 422);

            $variantRows = app(Catalogue::class)->query(false)->whereIn('v.id', collect($lines)->pluck('variant_id'))->get()->keyBy('id');
            $subtotal = 0;
            $tax = 0;
            $prepared = [];
            $needsWait = false;
            $waitVariantId = null;
            $waitQty = 0;

            foreach ($lines as $line) {
                $v = $variantRows->get((int) $line['variant_id']);
                abort_unless($v && $v->regular, 422);
                $qty = max(1, (int) ($line['quantity'] ?? 1));
                $unit = (int) ($v->sale ?? $v->regular);
                $lineTotal = $unit * $qty;
                $gstRate = (float) ($v->gst ?? 18);
                $lineTax = (int) round($lineTotal * ($gstRate / (100 + $gstRate)));
                $available = max(0, (int) $v->physical - (int) $v->held);
                if ($available < $qty) {
                    $needsWait = true;
                    $waitVariantId ??= $v->id;
                    $waitQty += ($qty - $available);
                }
                $subtotal += $lineTotal;
                $tax += $lineTax;
                $prepared[] = [
                    'variant_id' => $v->id,
                    'sku' => $v->genzpc_sku,
                    'product_name' => $v->name,
                    'option_label' => $v->option_label,
                    'hsn_code' => DB::table('products')->where('id', $v->product_id)->value('hsn_code'),
                    'quantity' => $qty,
                    'unit_price_paise' => $unit,
                    'discount_paise' => 0,
                    'gst_rate' => $gstRate,
                    'tax_paise' => $lineTax,
                    'line_total_paise' => $lineTotal,
                ];
            }

            $shippingPaise = max(0, (int) ($data['shipping_paise'] ?? 0));
            $discountPaise = max(0, (int) ($data['discount_paise'] ?? 0));
            $totalPaise = max(0, $subtotal - $discountPaise + $shippingPaise);
            $paidPaise = max(0, min($totalPaise, (int) ($data['paid_paise'] ?? $totalPaise)));
            $balancePaise = max(0, $totalPaise - $paidPaise);

            $status = $needsWait ? 'AWAITING_STOCK' : ($data['status'] ?? 'CONFIRMED');
            abort_if($status === 'READY_FOR_PICKUP' && $mode !== 'PICKUP', 422);

            $paymentStatus = $balancePaise === 0
                ? 'PAID'
                : ($paidPaise > 0 ? 'PARTIALLY_PAID' : 'UNPAID');

            $order = Order::create([
                'reference' => 'GZ-ORD-'.strtoupper(Str::random(8)),
                'checkout_group' => $data['checkout_group'] ?? null,
                'customer_id' => $customer->id,
                'manager_id' => (int) ($data['manager_id'] ?? $actor->id),
                'build_record_id' => ! empty($data['build_record_id']) ? (int) $data['build_record_id'] : null,
                'fulfilment_mode' => $mode,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'fulfilment_status' => $needsWait ? 'AWAITING_STOCK' : 'UNFULFILLED',
                'subtotal_paise' => $subtotal,
                'discount_paise' => $discountPaise,
                'shipping_paise' => $shippingPaise,
                'tax_paise' => $tax,
                'total_paise' => $totalPaise,
                'paid_paise' => $paidPaise,
                'balance_paise' => $balancePaise,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'billing_gstin' => $data['billing_gstin'] ?? null,
                'confirmed_at' => now(),
                'version' => 1,
            ]);

            foreach ($prepared as $itemRow) {
                OrderItem::create($itemRow + ['order_id' => $order->id]);
                if (! $needsWait) {
                    DB::table('stock_reservations')->insert([
                        'variant_id' => $itemRow['variant_id'],
                        'reference' => $order->reference.'-'.$itemRow['variant_id'].'-'.Str::lower(Str::random(4)),
                        'quantity' => $itemRow['quantity'],
                        'state' => 'HELD',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($paidPaise > 0) {
                DB::table('payment_transactions')->insert([
                    'order_id' => $order->id,
                    'kind' => $mode === 'PICKUP' && $balancePaise > 0 ? 'PICKUP_ADVANCE' : 'ONLINE',
                    'gateway_code' => (string) ($data['gateway_code'] ?? 'razorpay'),
                    'external_reference' => (string) ($data['payment_reference'] ?? 'TXN-'.Str::upper(Str::random(10))),
                    'amount_paise' => $paidPaise,
                    'gateway_cost_paise' => (int) ($data['gateway_cost_paise'] ?? (int) round($paidPaise * 0.02)),
                    'status' => 'CAPTURED',
                    'recorded_by' => $actor->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($needsWait) {
                $nextRank = ((int) WaitingOrder::max('priority_rank')) + 1;
                WaitingOrder::create([
                    'order_id' => $order->id,
                    'variant_id' => $waitVariantId,
                    'needed_qty' => max(1, $waitQty),
                    'allocated_qty' => 0,
                    'priority_rank' => $nextRank,
                    'customer_choice' => 'WAIT',
                    'status' => 'WAITING',
                    'wait_until' => now()->addDays(7),
                ]);
            }

            $this->recordEvent($order->id, $actor->id, 'order.created', null, $order->status, 'Order created in admin');

            return $order->fresh();
        });
    }

    public function assignManager(AdminUser $actor, int $orderId, int $managerId, int $expectedVersion): Order
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.revise', 'order:'.$orderId, ['manager_id' => $order->manager_id], function () use ($actor, $orderId, $managerId, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion, 409);
            AdminUser::where('id', $managerId)->where('status', 'active')->firstOrFail();

            $order->forceFill(['manager_id' => $managerId, 'version' => $order->version + 1])->save();
            $this->recordEvent($order->id, $actor->id, 'order.manager_assigned', $order->status, $order->status, 'Assigned manager #'.$managerId);

            return $order->fresh();
        });
    }

    public function reviseOrder(AdminUser $actor, int $orderId, array $data, int $expectedVersion): Order
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.revise', 'order:'.$orderId, ['manager_id' => $order->manager_id], function () use ($actor, $orderId, $data, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion, 409);
            abort_if(in_array($order->status, ['DISPATCHED', 'DELIVERED', 'PICKED_UP', 'CANCELLED'], true), 409);

            $shipping = isset($data['shipping_paise']) ? max(0, (int) $data['shipping_paise']) : $order->shipping_paise;
            $total = max(0, $order->subtotal_paise - $order->discount_paise + $shipping);
            $balance = max(0, $total - $order->paid_paise);

            $updates = [
                'shipping_paise' => $shipping,
                'total_paise' => $total,
                'balance_paise' => $balance,
                'billing_gstin' => $data['billing_gstin'] ?? $order->billing_gstin,
                'version' => $order->version + 1,
            ];
            if (! empty($data['status']) && in_array($data['status'], ['CONFIRMED', 'PAYMENT_REVIEW', 'READY_FOR_PICKUP'], true)) {
                $updates['status'] = $data['status'];
            }

            $oldStatus = $order->status;
            $order->forceFill($updates)->save();
            $this->recordEvent($order->id, $actor->id, 'order.revised', $oldStatus, $order->status, $data['note'] ?? 'Order updated');

            return $order->fresh();
        });
    }

    public function addNote(AdminUser $actor, int $orderId, string $body): OrderNote
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.view', 'order_note:'.$orderId, ['manager_id' => $order->manager_id, 'projection' => $this->viewProjection($actor)], function () use ($actor, $orderId, $body) {
            abort_if(trim($body) === '', 422);

            return OrderNote::create([
                'order_id' => $orderId,
                'author_id' => $actor->id,
                'body' => trim($body),
            ]);
        });
    }

    public function recordSerial(AdminUser $actor, int $orderId, int $variantId, string $serialNumber): OrderSerial
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.pack', 'order_serial:'.$orderId, ['manager_id' => $order->manager_id, 'projection' => 'packing'], function () use ($actor, $orderId, $variantId, $serialNumber) {
            abort_if(trim($serialNumber) === '', 422);

            return OrderSerial::create([
                'order_id' => $orderId,
                'variant_id' => $variantId,
                'serial_number' => trim($serialNumber),
                'recorded_by' => $actor->id,
            ]);
        });
    }

    public function recordTallyReference(AdminUser $actor, int $orderId, string $voucherNumber, ?string $voucherDate, ?string $notes): TallyReference
    {
        return $this->access->execute($actor->id, 'accounting.references', 'tally_ref:'.$orderId, [], function () use ($actor, $orderId, $voucherNumber, $voucherDate, $notes) {
            Order::findOrFail($orderId);
            abort_if(trim($voucherNumber) === '', 422);

            return TallyReference::create([
                'order_id' => $orderId,
                'voucher_number' => trim($voucherNumber),
                'voucher_date' => $voucherDate ?: null,
                'notes' => $notes,
                'recorded_by' => $actor->id,
            ]);
        });
    }

    public function packOrder(AdminUser $actor, int $orderId, string $carrier, int $expectedVersion): Shipment
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.pack', 'order_pack:'.$orderId, ['manager_id' => $order->manager_id, 'projection' => 'packing'], function () use ($actor, $orderId, $carrier, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion, 409);
            abort_if($order->cancellation_hold, 409);
            abort_unless(in_array($order->status, ['CONFIRMED', 'PACKING'], true), 409);

            $shipment = Shipment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'carrier' => trim($carrier) ?: 'GenZpc Courier',
                    'status' => 'PACKED',
                    'packed_by' => $actor->id,
                    'packed_at' => now(),
                ]
            );

            $from = $order->status;
            $order->forceFill([
                'status' => $order->fulfilment_mode === 'PICKUP' ? 'READY_FOR_PICKUP' : 'PACKING',
                'fulfilment_status' => $order->fulfilment_mode === 'PICKUP' ? 'READY' : 'PACKING',
                'version' => $order->version + 1,
            ])->save();

            $this->recordEvent($order->id, $actor->id, 'order.packed', $from, $order->status, 'Full order packed via '.$shipment->carrier);

            return $shipment;
        });
    }

    public function dispatchOrder(AdminUser $actor, int $orderId, string $carrier, string $awbNumber, ?string $trackingUrl, int $expectedVersion): Order
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.dispatch', 'order_dispatch:'.$orderId, ['manager_id' => $order->manager_id, 'projection' => 'packing'], function () use ($actor, $orderId, $carrier, $awbNumber, $trackingUrl, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion, 409);
            abort_if($order->cancellation_hold, 409);
            abort_if($order->fulfilment_mode !== 'DELIVERY' || $order->payment_status !== 'PAID', 422);
            abort_unless(in_array($order->status, ['CONFIRMED', 'PACKING'], true), 409);
            abort_if(trim($awbNumber) === '', 422);

            Shipment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'carrier' => trim($carrier),
                    'awb_number' => trim($awbNumber),
                    'tracking_url' => $trackingUrl,
                    'status' => 'DISPATCHED',
                    'dispatched_by' => $actor->id,
                    'dispatched_at' => now(),
                ]
            );

            DB::table('stock_reservations')->where('reference', 'like', $order->reference.'-%')->where('state', 'HELD')->update([
                'state' => 'COMMITTED',
                'updated_at' => now(),
            ]);

            $from = $order->status;
            $order->forceFill([
                'status' => 'DISPATCHED',
                'fulfilment_status' => 'DISPATCHED',
                'dispatched_at' => now(),
                'version' => $order->version + 1,
            ])->save();

            $this->recordEvent($order->id, $actor->id, 'order.dispatched', $from, 'DISPATCHED', 'AWB: '.trim($awbNumber));

            return $order->fresh();
        });
    }

    public function markDelivered(AdminUser $actor, int $orderId, int $expectedVersion): Order
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'orders.dispatch', 'order_deliver:'.$orderId, ['manager_id' => $order->manager_id, 'projection' => 'packing'], function () use ($actor, $orderId, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion && $order->status === 'DISPATCHED', 409);

            Shipment::where('order_id', $order->id)->update(['status' => 'DELIVERED', 'updated_at' => now()]);
            $order->forceFill([
                'status' => 'DELIVERED',
                'fulfilment_status' => 'COMPLETED',
                'completed_at' => now(),
                'version' => $order->version + 1,
            ])->save();

            $this->grantReviewEligibilities($order);
            $this->recordEvent($order->id, $actor->id, 'order.delivered', 'DISPATCHED', 'DELIVERED', 'Order delivered');

            return $order->fresh();
        });
    }

    public function recordPickupPayment(AdminUser $actor, int $orderId, int $amountPaise, string $reference, int $expectedVersion): Order
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'pickup.payment', 'order_pickup_pay:'.$orderId, ['manager_id' => $order->manager_id], function () use ($actor, $orderId, $amountPaise, $reference, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion, 409);
            abort_if($order->cancellation_hold || $order->fulfilment_mode !== 'PICKUP', 409);
            abort_if($amountPaise <= 0 || $amountPaise > $order->balance_paise, 422);

            DB::table('payment_transactions')->insert([
                'order_id' => $order->id,
                'kind' => 'PICKUP_BALANCE',
                'gateway_code' => 'counter',
                'external_reference' => trim($reference) ?: 'COUNTER-'.Str::upper(Str::random(8)),
                'amount_paise' => $amountPaise,
                'gateway_cost_paise' => 0,
                'status' => 'CAPTURED',
                'recorded_by' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newPaid = $order->paid_paise + $amountPaise;
            $newBalance = max(0, $order->total_paise - $newPaid);

            $order->forceFill([
                'paid_paise' => $newPaid,
                'balance_paise' => $newBalance,
                'payment_status' => $newBalance === 0 ? 'PAID' : 'PARTIALLY_PAID',
                'version' => $order->version + 1,
            ])->save();

            $this->recordEvent($order->id, $actor->id, 'pickup.payment', $order->status, $order->status, 'Counter payment ₹'.number_format($amountPaise / 100, 2));

            return $order->fresh();
        });
    }

    public function handoverPickup(AdminUser $actor, int $orderId, int $expectedVersion): Order
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'pickup.handover', 'order_pickup_handover:'.$orderId, ['manager_id' => $order->manager_id], function () use ($actor, $orderId, $expectedVersion) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_unless($order->version === $expectedVersion, 409);
            abort_if($order->cancellation_hold || $order->fulfilment_mode !== 'PICKUP' || $order->payment_status !== 'PAID', 409);

            $from = $order->status;
            $order->forceFill([
                'status' => 'PICKED_UP',
                'fulfilment_status' => 'COMPLETED',
                'completed_at' => now(),
                'version' => $order->version + 1,
            ])->save();

            DB::table('stock_reservations')->where('reference', 'like', $order->reference.'-%')->where('state', 'HELD')->update([
                'state' => 'COMMITTED',
                'updated_at' => now(),
            ]);

            $this->grantReviewEligibilities($order);
            $this->recordEvent($order->id, $actor->id, 'pickup.handover', $from, 'PICKED_UP', 'Customer pickup handover complete');

            return $order->fresh();
        });
    }

    public function requestPreDispatchCancellation(AdminUser $actor, int $orderId, string $reasonCode, string $stageAtRequest, ?string $detail = null): OrderCancellationRequest
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'cancellation.view', 'cancel_req:'.$orderId, ['manager_id' => $order->manager_id, 'projection' => 'readonly'], function () use ($actor, $orderId, $reasonCode, $stageAtRequest, $detail) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            abort_if(in_array($order->status, ['DISPATCHED', 'DELIVERED', 'PICKED_UP', 'CANCELLED'], true), 422);
            abort_if($order->cancellation_hold, 409);

            $gatewayCost = (int) DB::table('payment_transactions')->where('order_id', $order->id)->sum('gateway_cost_paise');
            $maxDeduction = match ($stageAtRequest) {
                'DECLINED_REVISION_OR_WAIT' => 0,
                'EARLY_GATEWAY_ONLY' => min($order->paid_paise, $gatewayCost),
                'AFTER_ASSEMBLY_OR_ALLOCATION' => (int) floor($order->paid_paise * 0.30),
                default => abort(422),
            };
            if (in_array($reasonCode, ['DECLINED_QUOTE_REVISION', 'DECLINED_STOCK_WAIT'], true)) {
                $maxDeduction = 0;
            }

            $req = OrderCancellationRequest::create([
                'order_id' => $order->id,
                'requested_by_admin_id' => $actor->id,
                'reason_code' => $reasonCode,
                'reason_detail' => $detail,
                'status' => 'PENDING',
                'stage_at_request' => $stageAtRequest,
                'max_deduction_paise' => $maxDeduction,
                'requested_deduction_paise' => 0,
                'version' => 1,
            ]);

            $order->forceFill([
                'pre_hold_status' => $order->status,
                'pre_hold_fulfilment_status' => $order->fulfilment_status,
                'cancellation_hold' => true,
                'version' => $order->version + 1,
            ])->save();

            $this->recordEvent($order->id, $actor->id, 'cancellation.requested', $order->status, $order->status, 'Hold placed: DO NOT PACK');

            return $req;
        });
    }

    public function rejectCancellation(AdminUser $actor, int $requestId, string $note, int $expectedVersion): OrderCancellationRequest
    {
        return $this->access->execute($actor->id, 'cancellation.reject', 'cancel_reject:'.$requestId, [], function () use ($actor, $requestId, $note, $expectedVersion) {
            $req = OrderCancellationRequest::lockForUpdate()->findOrFail($requestId);
            abort_unless($req->version === $expectedVersion && $req->status === 'PENDING', 409);

            $order = Order::lockForUpdate()->findOrFail($req->order_id);
            $restoredStatus = $order->pre_hold_status ?: 'CONFIRMED';
            $restoredFulfilment = $order->pre_hold_fulfilment_status ?: 'UNFULFILLED';

            $req->forceFill([
                'status' => 'REJECTED',
                'decided_by' => $actor->id,
                'decision_note' => $note,
                'decided_at' => now(),
                'version' => $req->version + 1,
            ])->save();

            $order->forceFill([
                'status' => $restoredStatus,
                'fulfilment_status' => $restoredFulfilment,
                'pre_hold_status' => null,
                'pre_hold_fulfilment_status' => null,
                'cancellation_hold' => false,
                'version' => $order->version + 1,
            ])->save();

            $this->recordEvent($order->id, $actor->id, 'cancellation.rejected', $order->status, $restoredStatus, $note);

            return $req->fresh();
        });
    }

    public function approveCancellation(AdminUser $actor, int $requestId, int $deductionPaise, string $note, int $expectedVersion): Cancellation
    {
        return $this->access->execute($actor->id, 'cancellation.approve', 'cancel_approve:'.$requestId, [], function () use ($actor, $requestId, $deductionPaise, $note, $expectedVersion) {
            $req = OrderCancellationRequest::lockForUpdate()->findOrFail($requestId);
            abort_unless($req->version === $expectedVersion && $req->status === 'PENDING', 409);

            $order = Order::lockForUpdate()->findOrFail($req->order_id);
            abort_if($deductionPaise < 0 || $deductionPaise > $order->paid_paise, 422);

            if ($deductionPaise > $req->max_deduction_paise) {
                $this->access->require($actor, 'cancellation.override');
            }

            $netRefund = max(0, $order->paid_paise - $deductionPaise);

            $req->forceFill([
                'status' => 'APPROVED',
                'requested_deduction_paise' => $deductionPaise,
                'decided_by' => $actor->id,
                'decision_note' => $note,
                'decided_at' => now(),
                'version' => $req->version + 1,
            ])->save();

            $fromStatus = $order->pre_hold_status ?? $order->status;
            $order->forceFill([
                'status' => 'CANCELLED',
                'fulfilment_status' => 'CANCELLED',
                'payment_status' => $netRefund > 0 ? 'REFUND_PENDING' : ($order->paid_paise === 0 ? 'UNPAID' : 'REFUNDED'),
                'cancellation_hold' => false,
                'pre_hold_status' => null,
                'pre_hold_fulfilment_status' => null,
                'cancelled_at' => now(),
                'version' => $order->version + 1,
            ])->save();

            DB::table('stock_reservations')->where('reference', 'like', $order->reference.'-%')->where('state', 'HELD')->update([
                'state' => 'RELEASED',
                'updated_at' => now(),
            ]);
            WaitingOrder::where('order_id', $order->id)->where('status', 'WAITING')->update(['status' => 'CANCELLED']);

            $cancellation = Cancellation::create([
                'order_id' => $order->id,
                'request_id' => $req->id,
                'gross_paid_paise' => $order->paid_paise,
                'deduction_paise' => $deductionPaise,
                'net_refund_paise' => $netRefund,
                'promo_restored' => false,
                'approved_by' => $actor->id,
            ]);

            CancellationRefund::create([
                'cancellation_id' => $cancellation->id,
                'order_id' => $order->id,
                'amount_paise' => $netRefund,
                'status' => $netRefund === 0 ? 'REFUNDED' : 'PENDING',
                'refunded_at' => $netRefund === 0 ? now() : null,
                'confirmed_by' => $netRefund === 0 ? $actor->id : null,
                'version' => 1,
            ]);

            if ($netRefund === 0) {
                $restored = $this->promotions->restoreOnRefund($order->id, $actor->id);
                $cancellation->forceFill(['promo_restored' => $restored])->save();
            }

            $this->recordEvent($order->id, $actor->id, 'cancellation.approved', $fromStatus, 'CANCELLED', $note);

            return $cancellation;
        });
    }

    public function confirmOfflineRefund(AdminUser $actor, int $refundId, string $method, string $externalReference, int $expectedVersion): CancellationRefund
    {
        return $this->access->execute($actor->id, 'refund.confirm', 'refund_confirm:'.$refundId, [], function () use ($actor, $refundId, $method, $externalReference, $expectedVersion) {
            abort_unless(in_array($method, ['BANK_TRANSFER', 'UPI', 'GATEWAY_PORTAL', 'CASH_DESK'], true), 422);
            abort_if(trim($externalReference) === '', 422);

            $refund = CancellationRefund::lockForUpdate()->findOrFail($refundId);
            abort_unless($refund->version === $expectedVersion && in_array($refund->status, ['PENDING', 'PROCESSING'], true), 409);

            $refund->forceFill([
                'status' => 'REFUNDED',
                'offline_method' => $method,
                'external_reference' => trim($externalReference),
                'confirmed_by' => $actor->id,
                'refunded_at' => now(),
                'version' => $refund->version + 1,
            ])->save();

            $order = Order::lockForUpdate()->findOrFail($refund->order_id);
            $order->forceFill(['payment_status' => 'REFUNDED', 'version' => $order->version + 1])->save();

            $cancellation = Cancellation::lockForUpdate()->findOrFail($refund->cancellation_id);
            if (! $cancellation->promo_restored) {
                $restored = $this->promotions->restoreOnRefund($order->id, $actor->id);
                $cancellation->forceFill(['promo_restored' => $restored])->save();
            }

            $this->recordEvent($order->id, $actor->id, 'refund.confirmed', $order->status, $order->status, $method.' ref: '.$externalReference);

            return $refund->fresh();
        });
    }

    public function allocateWaitingQueue(AdminUser $actor, int $waitingOrderId): WaitingOrder
    {
        $wait = WaitingOrder::with('order')->findOrFail($waitingOrderId);

        return $this->access->execute($actor->id, 'waiting.manage', 'waiting_alloc:'.$waitingOrderId, ['manager_id' => $wait->order?->manager_id], function () use ($actor, $waitingOrderId) {
            $wait = WaitingOrder::lockForUpdate()->findOrFail($waitingOrderId);
            abort_unless($wait->status === 'WAITING', 409);
            $order = Order::lockForUpdate()->findOrFail($wait->order_id);
            abort_if($order->cancellation_hold, 409);

            if ($wait->variant_id) {
                $bal = DB::table('stock_balances')->where('variant_id', $wait->variant_id)->lockForUpdate()->first();
                $held = (int) DB::table('stock_reservations')->where('variant_id', $wait->variant_id)->whereIn('state', ['HELD', 'COMMITTED'])->sum('quantity');
                $available = max(0, ($bal->physical ?? 0) - $held);
                abort_if($available < 1, 409);
                $give = min($wait->needed_qty - $wait->allocated_qty, $available);
                $wait->allocated_qty += $give;
                DB::table('stock_reservations')->insert([
                    'variant_id' => $wait->variant_id,
                    'reference' => $order->reference.'-WAIT-'.Str::lower(Str::random(4)),
                    'quantity' => $give,
                    'state' => 'HELD',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $wait->allocated_qty = $wait->needed_qty;
            }

            if ($wait->allocated_qty >= $wait->needed_qty) {
                $wait->status = 'ALLOCATED';
                $order->forceFill([
                    'status' => 'CONFIRMED',
                    'fulfilment_status' => 'UNFULFILLED',
                    'version' => $order->version + 1,
                ])->save();
                $this->recordEvent($order->id, $actor->id, 'waiting.allocated', 'AWAITING_STOCK', 'CONFIRMED', 'Stock allocated to waiting order');
            }
            $wait->save();

            return $wait->fresh();
        });
    }

    public function confirmShippingQuote(AdminUser $actor, int $quoteId, int $confirmedChargePaise, string $reason, int $expectedVersion): ShippingQuote
    {
        return $this->access->execute($actor->id, 'shipping.confirm', 'shipping_quote:'.$quoteId, [], function () use ($actor, $quoteId, $confirmedChargePaise, $reason, $expectedVersion) {
            abort_if($confirmedChargePaise < 0, 422);
            $quote = ShippingQuote::lockForUpdate()->findOrFail($quoteId);
            abort_unless($quote->version === $expectedVersion && $quote->status === 'PENDING_CONFIRMATION', 409);

            $quote->forceFill([
                'confirmed_charge_paise' => $confirmedChargePaise,
                'status' => 'CONFIRMED',
                'reason' => $reason,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
                'version' => $quote->version + 1,
            ])->save();

            if ($quote->order_id) {
                $order = Order::lockForUpdate()->findOrFail($quote->order_id);
                $total = max(0, $order->subtotal_paise - $order->discount_paise + $confirmedChargePaise);
                $balance = max(0, $total - $order->paid_paise);
                $order->forceFill([
                    'shipping_paise' => $confirmedChargePaise,
                    'total_paise' => $total,
                    'balance_paise' => $balance,
                    'payment_status' => $balance === 0 ? 'PAID' : ($order->paid_paise > 0 ? 'PARTIALLY_PAID' : 'UNPAID'),
                    'version' => $order->version + 1,
                ])->save();
            }

            return $quote->fresh();
        });
    }

    public function resolvePaymentException(AdminUser $actor, int $exceptionId, string $note): PaymentException
    {
        $exception = PaymentException::with('order')->findOrFail($exceptionId);

        return $this->access->execute($actor->id, 'orders.revise', 'payment_exception:'.$exceptionId, ['manager_id' => $exception->order?->manager_id], function () use ($actor, $exceptionId, $note) {
            $exception = PaymentException::lockForUpdate()->findOrFail($exceptionId);
            abort_unless($exception->status === 'OPEN', 409);
            $exception->forceFill([
                'status' => 'RESOLVED',
                'resolution_note' => $note,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            return $exception->fresh();
        });
    }

    private function grantReviewEligibilities(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            $productId = DB::table('variants')->where('id', $item->variant_id)->value('product_id');
            if ($productId) {
                DB::table('review_eligibilities')->insertOrIgnore([
                    'order_reference' => $order->reference,
                    'customer_id' => $order->customer_id,
                    'product_id' => $productId,
                    'completed_at' => now(),
                ]);
            }
        }
    }

    private function recordEvent(int $orderId, ?int $actorId, string $type, ?string $from, ?string $to, string $note): void
    {
        OrderEvent::create([
            'order_id' => $orderId,
            'actor_id' => $actorId,
            'event_type' => $type,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    private function viewProjection(AdminUser $actor): string
    {
        foreach (['packing', 'billing', 'support', 'sales', 'product'] as $projection) {
            if ($this->access->allows($actor, 'orders.view', ['projection' => $projection])) {
                return $projection;
            }
        }

        return 'all';
    }
}
