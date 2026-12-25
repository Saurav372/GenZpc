<?php

namespace App\Http\Controllers;

use App\Catalogue;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function feed(Catalogue $catalogue): Response
    {
        $base = 'https://'.config('foundation.customer');
        $xml = new \XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
        $xml->startElement('channel');
        $xml->writeElement('title', 'GenZpc');
        $xml->writeElement('link', $base);
        $xml->writeElement('description', 'PC components');
        foreach ($catalogue->items() as $p) {
            if (str_starts_with($p['sku'], 'DEMO-')) {
                continue;
            }
            $xml->startElement('item');
            foreach (['id' => $p['sku'], 'title' => $p['name'].' '.$p['option'], 'description' => $p['description'], 'brand' => $p['brand'], 'availability' => $p['availability'], 'price' => number_format($p['price'] / 100, 2, '.', '').' INR', 'link' => $base.'/products/'.$p['id'], 'image_link' => $base.$p['image']] as $name => $value) {
                $xml->writeElement('g:'.$name, $value);
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function index(Catalogue $catalogue, ?int $variant = null): View
    {
        $items = $catalogue->items();
        abort_if($variant !== null && ! $items->contains('id', $variant), 404);

        return view('catalogue', ['items' => $items, 'categories' => DB::table('categories')->whereNull('archived_at')->orderBy('position')->get(['id', 'name']), 'selected' => $variant]);
    }

    public function image(string $name): mixed
    {
        abort_unless(DB::table('variants')->where('image', $name)->where('status', 'published')->exists(), 404);

        return Storage::disk('local')->response('catalogue/'.$name, null, ['Content-Type' => 'image/webp']);
    }

    public function subscribe(Request $request, int $variant, Catalogue $catalogue): array
    {
        $data = $request->validate(['email' => 'required|string|email:rfc|max:254', 'consent' => 'accepted']);
        $email = strtolower(trim($data['email']));
        DB::transaction(function () use ($variant, $email, $catalogue) {
            $r = $catalogue->query()->where('v.id', $variant)->lockForUpdate()->first();
            abort_unless($r && (int) $r->physical === (int) $r->held, 409);
            DB::table('restock_subscriptions')->updateOrInsert(['variant_id' => $variant, 'digest' => hash_hmac('sha256', $email, config('app.key'))], ['recipient' => encrypt($email), 'consent_at' => now(), 'unsubscribed_at' => null]);
        });

        return ['ok' => true];
    }

    public function unsubscribe(Request $request, int $id): mixed
    {
        abort_unless($request->hasValidSignature(), 403);
        if ($request->isMethod('post')) {
            DB::table('restock_subscriptions')->where('id', $id)->update(['unsubscribed_at' => now()]);

            return response('You have unsubscribed from restock alerts for this item.');
        }

        return response('<form method="post">'.csrf_field().'<button>Unsubscribe from this restock alert</button></form>');
    }

    public function review(Request $request, int $product): array
    {
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|min:3|max:1500']);
        DB::transaction(function () use ($request, $product, $data) {
            $eligible = DB::table('review_eligibilities')->where('product_id', $product)->where('customer_id', $request->user()->id)->where('completed_at', '<=', now())->latest('completed_at')->lockForUpdate()->first();
            abort_unless($eligible, 403);
            DB::table('reviews')->updateOrInsert(['eligibility_id' => $eligible->id], $data + ['moderation' => 'pending', 'moderator_id' => null, 'moderated_at' => null, 'created_at' => now(), 'updated_at' => now()]);
        });

        return ['ok' => true];
    }
}
