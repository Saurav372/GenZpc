<?php

namespace App\Http\Controllers;

use App\Catalogue;
use App\Http\Middleware\AuthenticatedSession;
use App\Models\BuildRecord;
use App\QuotePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuildController extends Controller
{
    private const Categories = ['Processors', 'Motherboards', 'Memory', 'Storage', 'Graphics cards', 'Cooling', 'Power supplies', 'Cases'];

    private function owner(Request $r): string
    {
        if ($r->user()) {
            app(AuthenticatedSession::class)->handle($r, fn () => response()->noContent());

            return 'u'.$r->user()->id;
        }
        $token = $r->cookie('__Host-shop') ?: Str::random(60);
        Cookie::queue('__Host-shop', $token, 10080, '/', null, true, true, false, 'lax');

        return 'g'.hash('sha256', $token);
    }

    private function parts(array $ids, bool $complete): array
    {
        $items = app(Catalogue::class)->items()->keyBy('id');
        $parts = [];
        foreach ($ids as $id) {
            $p = $items->get($id);
            abort_unless($p && in_array($p['category'], self::Categories, true) && ! isset($parts[$p['category']]), 422);
            abort_if($complete && ! $p['purchasable'], 409);
            $parts[$p['category']] = array_intersect_key($p, array_flip(['id', 'name', 'sku', 'option', 'price', 'specs', 'category', 'brand']));
        }
        if ($complete) {
            abort_unless(count($parts) === 8, 422);
            $board = $parts['Motherboards']['specs'];
            foreach ([['Socket', 'Processors', 'Socket'], ['Memory type', 'Memory', 'Type'], ['Form factor', 'Cases', 'Form factor']] as [$key,$category,$field]) {
                $v = $board[$key] ?? null;
                abort_unless($v && $v !== 'Not provided' && $v === ($parts[$category]['specs'][$field] ?? null), 422);
            }
        }

        return array_values($parts);
    }

    public function lists(Request $r): array
    {
        $owner = $this->owner($r);

        return DB::transaction(function () use ($r, $owner) {
            $q = DB::table('shopping_lists')->where('owner', $owner);
            $expiry = str_starts_with($owner, 'g') ? now()->addWeek() : null;
            DB::table('shopping_lists')->insertOrIgnore(['owner' => $owner, 'contents' => '{"cart":[],"wish":[],"rigs":[]}', 'expires_at' => $expiry]);
            $row = $q->lockForUpdate()->first();
            if ($row->expires_at && $row->expires_at <= now()->toDateTimeString()) {
                $row->contents = '{"cart":[],"wish":[],"rigs":[]}';
                $row->version++;
            }
            $data = json_decode($row->contents, true);
            if ($r->isMethod('POST')) {
                $input = $r->validate(['version' => 'required|integer', 'cart' => 'present|array|list|max:100', 'cart.*' => 'array:id,qty', 'cart.*.id' => 'required|integer|distinct', 'cart.*.qty' => 'required|integer|min:1|max:99', 'wish' => 'present|array|list|max:100', 'wish.*' => 'integer|distinct', 'rigs' => 'present|array|list|max:30', 'rigs.*' => 'array:key,ids', 'rigs.*.key' => 'required|uuid|distinct', 'rigs.*.ids' => 'required|array|list|size:8', 'rigs.*.ids.*' => 'integer']);
                abort_unless($row->version === $r->integer('version'), 409);
                $products = app(Catalogue::class)->items()->keyBy('id');
                foreach ($input['cart'] as $line) {
                    if (! in_array($line, $data['cart'], true)) {
                        abort_unless($products->get($line['id'])['purchasable'] ?? false, 409);
                    }
                }
                foreach (array_diff($input['wish'], $data['wish']) as $id) {
                    abort_unless($products->has($id), 422);
                }
                foreach ($input['rigs'] as $rig) {
                    if (! in_array($rig, $data['rigs'], true)) {
                        $this->parts($rig['ids'], true);
                    }
                }
                unset($input['version']);
                $data = $input;
                $row->version++;
            }
            $q->update(['contents' => json_encode($data), 'version' => $row->version, 'expires_at' => $expiry]);

            return $data + ['version' => $row->version, 'account' => $r->user() !== null, 'records' => BuildRecord::where('owner', $owner)->latest('id')->limit(100)->get()];
        });
    }

    public function save(Request $r): BuildRecord
    {
        $owner = $this->owner($r);
        $data = $r->validate(['kind' => 'required|in:build,quote', 'reference' => 'required|uuid', 'ids' => 'required|array|list|min:1|max:8', 'ids.*' => 'integer|distinct', 'previous_id' => 'nullable|integer']);
        $quote = $data['kind'] === 'quote';
        abort_if(! $quote && ! $r->user(), 401);

        return DB::transaction(function () use ($owner, $data, $quote) {
            $identity = ['owner' => $owner, 'reference' => $data['reference']];
            $existing = BuildRecord::where($identity)->first();
            if ($existing) {
                abort_unless($existing->kind === $data['kind'] && array_column($existing->parts, 'id') === array_map('intval', $data['ids']), 409);

                return $existing;
            }
            $parts = $this->parts($data['ids'], $quote);
            $previous = $data['previous_id'] ?? null;
            if ($previous) {
                $old = BuildRecord::where('owner', $owner)->whereKey($previous)->lockForUpdate()->firstOrFail();
                abort_unless($quote && $old->kind === 'quote' && ! in_array($old->status, ['approved', 'revised']), 409);
                $old->forceFill(['status' => 'revised'])->save();
            }

            return BuildRecord::forceCreate($identity + ['kind' => $data['kind'], 'parts' => $parts, 'share' => $quote ? (string) Str::uuid() : null, 'total' => array_sum(array_column($parts, 'price')), 'previous_id' => $previous, 'status' => $quote ? 'pending' : 'saved', 'valid_until' => $quote ? now('Asia/Kolkata')->endOfDay()->setTimezone(config('app.timezone')) : null, 'expires_at' => $quote ? now()->addDay() : null]);
        });
    }

    public function decide(Request $r, int $id): array
    {
        $owner = $this->owner($r);
        abort_unless($r->user(), 401);
        $status = $r->validate(['status' => 'required|in:approved,revision requested'])['status'];

        return DB::transaction(function () use ($owner, $id, $status) {
            $record = BuildRecord::where('owner', $owner)->lockForUpdate()->findOrFail($id);
            abort_unless($record->active() && $record->status === 'verified', 409);
            $parts = $this->parts(array_column($record->parts, 'id'), true);
            abort_if($status === 'approved' && $parts != $record->parts, 409);
            $record->forceFill(compact('status'))->save();

            return compact('status');
        });
    }

    public function pdf(string $reference): StreamedResponse
    {
        $quote = $this->shared($reference);

        return response()->streamDownload(function () use ($quote) {
            echo app(QuotePdf::class)->render($quote);
        }, 'GENZPC-quotation.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function shared(string $reference): array
    {
        $record = BuildRecord::where('kind','quote')->where('share',$reference)->where('expires_at','>',now())->firstOrFail();

        return $record->only(['parts', 'total', 'status', 'valid_until', 'share']);
    }
}
