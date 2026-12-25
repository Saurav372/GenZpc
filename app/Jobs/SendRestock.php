<?php

namespace App\Jobs;

use App\Catalogue;
use App\ReleaseReadiness;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class SendRestock implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $sendId) {}

    public function handle(Catalogue $catalogue): void
    {
        $send = DB::table('restock_sends')->where('id', $this->sendId);
        if (! (clone $send)->where('state', 'pending')->update(['state' => 'sending', 'updated_at' => now()])) {
            return;
        }
        try {
            $s = $send->first();
            $sub = DB::table('restock_subscriptions')->where('id', $s->subscription_id)->whereNull('unsubscribed_at')->where('consent_at', '<=', $s->created_at)->first();
            $item = $sub ? $catalogue->query()->where('v.id', $sub->variant_id)->first() : null;
            if (! $item || $item->physical <= $item->held || DB::table('stock_movements')->where('variant_id', $item->id)->where('id', '>', $s->movement_id)->where('after_qty', 0)->exists()) {
                $send->update(['state' => 'cancelled', 'updated_at' => now()]);

                return;
            }
            if (! app()->environment('testing') && (! config('foundation.enabled') || ! app(ReleaseReadiness::class)->mailConfigured())) {
                $send->update(['state' => 'blocked', 'updated_at' => now()]);

                return;
            }
            $url = 'https://'.config('foundation.customer').'/products/'.$item->id;
            $stop = URL::signedRoute('restock.stop', ['id' => $sub->id]);
            Mail::raw("{$item->name} ({$item->option_label}) is back in stock.\n$url\n\nStock is not reserved.\nUnsubscribe: $stop", fn ($m) => $m->to(decrypt($sub->recipient))->subject('Back in stock at GenZpc'));
            $send->update(['state' => 'accepted', 'sent_at' => now(), 'updated_at' => now()]);
        } catch (Throwable) {
            $send->update(['state' => 'uncertain', 'updated_at' => now()]);
        }
    }
}
