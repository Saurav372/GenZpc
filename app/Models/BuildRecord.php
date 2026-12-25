<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BuildRecord extends Model
{
    protected $casts = ['parts' => 'array', 'valid_until' => 'datetime', 'expires_at' => 'datetime'];

    protected $hidden = ['owner'];

    public static function mergeGuest(string $token, int $id): void
    {
        DB::transaction(function () use ($token, $id) {
            $owner = 'u'.$id;
            $guest = 'g'.hash('sha256', $token);
            $query = DB::table('shopping_lists')->where('owner', $guest);
            $row = $query->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $row) {
                return;
            }
            DB::table('shopping_lists')->insertOrIgnore(['owner' => $owner, 'contents' => '{"cart":[],"wish":[],"rigs":[]}']);
            $target = DB::table('shopping_lists')->where('owner', $owner);
            $existing = $target->lockForUpdate()->first();
            $a = json_decode($existing->contents, true);
            $b = json_decode($row->contents, true);
            $lines = collect($a['cart'])->keyBy('id');
            foreach ($b['cart'] as $item) {
                $item['qty'] = min(99, $item['qty'] + ($lines->get($item['id'])['qty'] ?? 0));
                $lines->put($item['id'], $item);
            }
            $data = ['cart' => $lines->values()->all(), 'wish' => array_values(array_unique(array_merge($a['wish'], $b['wish']))), 'rigs' => collect(array_merge($a['rigs'], $b['rigs']))->unique('key')->values()->all()];
            $target->update(['contents' => json_encode($data), 'version' => $existing->version + 1]);
            self::where('owner', $guest)->where('expires_at', '>', now())->whereNotIn('reference', self::where('owner', $owner)->pluck('reference'))->update(['owner' => $owner]);
            $query->delete();
        });
    }

    public static function expireGuests(): void
    {
        foreach (['shopping_lists' => 'owner', 'build_records' => 'id'] as $table => $key) {
            $q = DB::table($table)->where('owner', 'like', 'g%')->where('expires_at', '<=', now());
            $q->whereIn($key, (clone $q)->limit(500)->pluck($key))->delete();
        }
    }

    public function active(): bool
    {
        return $this->kind === 'quote' && $this->valid_until?->isFuture() && ! in_array($this->status, ['revised', 'revision requested'], true);
    }
}
