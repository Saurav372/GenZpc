<?php

namespace Tests\Feature;

use App\Catalogue;
use App\CloudflareAccessVerifier;
use App\Http\Middleware\AuthenticatedSession;
use App\Jobs\ProcessProductImage;
use App\Jobs\SendRestock;
use App\Models\User;
use App\StaffAccounts;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private const Base = 'https://admin.genzpc.com/staff/catalogue';

    private function staff(): void
    {
        $this->seed();
        $password = Str::random(28);
        app(StaffAccounts::class)->create('owner@example.test', 'Owner', $password);
        $this->app->instance(CloudflareAccessVerifier::class, new class
        {
            public function verify(string $token, string $issuer, string $audience): ?object
            {
                return (object) ['email' => 'owner@example.test'];
            }
        });
        $login = 'https://admin.genzpc.com/staff/login';
        $this->get(self::Base)->assertUnauthorized();
        $enroll = $this->postJson($login, ['password' => $password])->assertOk()->json();
        $res = $this->postJson($login, ['password' => $password, 'code' => (new Google2FA)->getCurrentOtp($enroll['enroll'])])->assertOk();
        $this->withCredentials()->withCookie('__Host-genz_staff', $res->getCookie('__Host-genz_staff')->getValue());
    }

    private function product(): int
    {
        $this->staff();
        $this->postJson(self::Base.'/category', ['name' => 'Graphics cards', 'attributes' => 'VRAM (GB), Bus'])->assertOk();
        $cat = DB::table('categories')->value('id');
        $this->postJson(self::Base.'/create', ['name' => 'Card X', 'manufacturer' => 'Test', 'brand' => 'Test', 'option_label' => 'Black', 'category_id' => $cat, 'description' => 'Test card', 'specs' => ['16', 'PCIe']])->assertOk();
        $id = DB::table('variants')->value('id');
        $this->assertCount(0, app(Catalogue::class)->items());
        $this->postJson(self::Base.'/publish', ['id' => $id, 'version' => 1])->assertUnprocessable();
        $this->postJson(self::Base.'/price', ['id' => $id, 'version' => 1, 'regular' => '3000.99', 'sale' => '2699.95', 'gst' => 18])->assertOk();
        DB::table('variants')->where('id', $id)->update(['image' => 'part-0.webp']);
        $this->postJson(self::Base.'/publish', ['id' => $id, 'version' => 2])->assertOk();

        return $id;
    }

    public function test_product_revision_pricing_visibility_and_archive(): void
    {
        $id = $this->product();
        $this->get(self::Base)->assertRedirect('/admin/variants');
        $this->get('https://admin.genzpc.com/admin/variants')->assertOk()->assertSee('Card X')->assertSee('filament/filament');
        $this->get('https://genzpc.com/products/'.$id)->assertOk()->assertSee('Card X')->assertDontSee('physical')->assertDontSee('low_override');
        $p = app(Catalogue::class)->items()->first();
        $this->assertSame(269995, $p['price']);
        $this->assertSame('out_of_stock', $p['availability']);
        $this->get('https://genzpc.com/catalogue.xml')->assertOk()->assertSee('out_of_stock')->assertSee('2699.95 INR')->assertDontSee('physical');
        $body = ['id' => $id, 'version' => 3, 'product_version' => 1, 'name' => 'Card Y', 'manufacturer' => 'Test', 'brand' => 'Test', 'option_label' => 'Black', 'category_id' => $p['categoryId'], 'description' => 'Updated', 'specs' => ['24', 'PCIe']];
        $this->postJson(self::Base.'/edit', $body)->assertOk();
        $this->postJson(self::Base.'/edit', $body)->assertConflict();
        $this->assertDatabaseCount('spec_versions', 2);
        $this->assertSame('24', app(Catalogue::class)->items()->first()['specs']['VRAM (GB)']);
        $this->postJson(self::Base.'/archive', ['id' => $id, 'version' => 4])->assertOk();
        $this->get('https://genzpc.com/products/'.$id)->assertNotFound();
        $this->assertDatabaseHas('variants', ['id' => $id, 'genzpc_sku' => $p['sku']]);
    }

    public function test_stock_consent_duplicate_retries_and_reservations(): void
    {
        $id = $this->product();
        Queue::fake();
        Mail::fake();
        $url = 'https://genzpc.com/restock/'.$id;
        $this->postJson($url, ['email' => 'test@example.test'])->assertUnprocessable();
        foreach ([1, 2] as $n) {
            $this->postJson($url, ['email' => 'test@example.test', 'consent' => 'yes'])->assertOk();
        }
        $this->assertDatabaseCount('restock_subscriptions', 1);
        $this->postJson(self::Base.'/defaults', ['low_threshold' => 4, 'display_threshold' => 10])->assertOk();
        $this->assertDatabaseHas('low_stock_alerts', ['variant_id' => $id, 'cleared_at' => null]);
        $body = ['id' => $id, 'physical' => 12, 'reason' => 'Incoming stock', 'stock_version' => 1, 'event_key' => (string) Str::uuid()];
        $this->postJson(self::Base.'/stock', $body)->assertOk();
        $this->postJson(self::Base.'/stock', $body)->assertOk();
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('restock_sends', 1);
        $this->assertDatabaseMissing('low_stock_alerts', ['variant_id' => $id, 'cleared_at' => null]);
        DB::table('stock_reservations')->insert(['variant_id' => $id, 'reference' => 'sample', 'quantity' => 10, 'state' => 'HELD']);
        $this->assertSame('Only 2 left', app(Catalogue::class)->items()->first()['label']);
        $this->postJson(self::Base.'/stock', ['id' => $id, 'physical' => 9, 'reason' => 'Correction', 'stock_version' => 2, 'event_key' => (string) Str::uuid()])->assertUnprocessable();
        $sub = DB::table('restock_subscriptions')->value('id');
        $link = URL::signedRoute('restock.stop', ['id' => $sub]);
        $this->get($link)->assertOk();
        $this->post($link)->assertOk();
        (new SendRestock(DB::table('restock_sends')->value('id')))->handle(app(Catalogue::class));
        $this->assertDatabaseHas('restock_sends', ['state' => 'cancelled']);
    }

    public function test_review_requires_purchase_and_approval(): void
    {
        $id = $this->product();
        $product = DB::table('variants')->where('id', $id)->value('product_id');
        $url = 'https://genzpc.com/reviews/'.$product;
        $body = ['rating' => 5, 'body' => 'Excellent card'];
        $this->postJson($url, $body)->assertUnauthorized();
        $this->withoutMiddleware(AuthenticatedSession::class);
        $customer = User::factory()->create();
        $this->actingAs($customer, 'web');
        $this->postJson($url, $body)->assertForbidden();
        DB::table('review_eligibilities')->insert(['customer_id' => $customer->id, 'order_reference' => 'complete', 'completed_at' => now(), 'product_id' => $product]);
        $this->postJson($url, $body)->assertOk();
        $this->assertCount(0, app(Catalogue::class)->items()->first()['reviews']);
        $this->postJson(self::Base.'/moderate', ['decision' => 'approved', 'review' => DB::table('reviews')->value('id'), 'stamp' => hash('sha256', '5Excellent card')])->assertOk();
        $this->assertCount(1, app(Catalogue::class)->items()->first()['reviews']);
        $this->postJson($url, ['rating' => 4, 'body' => 'Changed'])->assertOk();
        $this->assertCount(0, app(Catalogue::class)->items()->first()['reviews']);
    }

    public function test_image_processing_preserves_private_original(): void
    {
        if (! function_exists('imagewebp') && ! class_exists(\Imagick::class)) {
            $this->markTestSkipped('WebP encoder missing');
        }
        $id = $this->product();
        Storage::fake('local');
        Queue::fake();
        $file = new UploadedFile(public_path('part-3.webp'), 'test.webp', 'image/webp', 0, true);
        $this->post(self::Base.'/image', ['id' => $id, 'version' => 3, 'file' => $file])->assertOk();
        $task = DB::table('media_tasks')->first();
        (new ProcessProductImage($task->id))->handle();
        $this->assertDatabaseHas('media_tasks', ['state' => 'ready']);
        Storage::disk('local')->assertExists($task->original);
        $name = DB::table('variants')->where('id', $id)->value('image');
        $this->get('https://genzpc.com/images/'.$name)->assertOk()->assertHeader('Content-Type', 'image/webp');
        DB::table('variants')->where('id', $id)->update(['status' => 'draft']);
        $this->get('https://genzpc.com/images/'.$name)->assertNotFound();
        $this->get(self::Base.'/images/'.$name)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    private const Panel = 'https://admin.genzpc.com/admin';

    public function test_filament_uses_staff_session_for_pages_actions_and_logout(): void
    {
        $id = $this->product();
        foreach (['', '/categories', '/reviews', '/build-inquiries'] as $path) {
            $this->get(self::Panel.$path)->assertOk()->assertSee('filament/filament');
        }
        $this->get('https://genzpc.com/admin/variants')->assertNotFound();
        $this->get(self::Panel.'/login')->assertNotFound();
        $snapshot = $this->snapshot('/variants');
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['stock', [], ['table' => true, 'recordKey' => (string) $id]]);
        $snapshot = $this->updatePanel($snapshot, 'callMountedAction', [], ['mountedActions.0.data.physical' => 10, 'mountedActions.0.data.reason' => 'Stock reconciliation']);
        $this->assertDatabaseHas('stock_balances', ['variant_id' => $id, 'physical' => 10]);
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['price', [], ['table' => true, 'recordKey' => (string) $id]]);
        $this->updatePanel($snapshot, 'callMountedAction', [], ['mountedActions.0.data.sale' => '2200.50']);
        $this->assertDatabaseHas('variants', ['id' => $id, 'sale' => 220050]);
        $this->post(self::Panel.'/logout')->assertRedirect('/staff');
        $this->assertDatabaseMissing('admin_sessions', ['revoked_at' => null]);
        $this->postJson($this->updateUrl(), [], ['X-Livewire' => 'true'])->assertUnauthorized();
        $this->get(self::Panel)->assertRedirect('/staff');
    }

    public function test_filament_rechecks_permissions_and_revoked_sessions(): void
    {
        $this->staff();
        $snapshot = $this->snapshot('/variants');
        DB::table('admin_roles')->delete();
        $this->get(self::Panel.'/variants')->assertForbidden();
        $this->postJson($this->updateUrl(), ['components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => [], 'path' => '']]]]], ['X-Livewire' => 'true'])->assertForbidden();
        DB::table('admin_sessions')->update(['revoked_at' => now()]);
        $this->get(self::Panel)->assertUnauthorized();
        $this->postJson($this->updateUrl(), [], ['X-Livewire' => 'true'])->assertUnauthorized();
        $this->postJson('https://genzpc.com'.parse_url($this->updateUrl(), PHP_URL_PATH), [], ['X-Livewire' => 'true'])->assertNotFound();
    }

    private function snapshot(string $path): string
    {
        $page = $this->get(self::Panel.$path)->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $page, $matches);
        foreach ($matches[1] as $value) {
            $snapshot = html_entity_decode($value, ENT_QUOTES);
            if (array_key_exists('tableSearch', json_decode($snapshot, true)['data'])) {
                return $snapshot;
            }
        }

        $this->fail('Missing Filament table snapshot.');
    }

    private function updateUrl(): string
    {
        return 'https://admin.genzpc.com'.route('default-livewire.update', [], false);
    }

    private function updatePanel(string $snapshot, string $method, array $params = [], array $updates = []): string
    {
        $calls = [['method' => $method, 'params' => $params, 'path' => '']];
        $response = $this->postJson($this->updateUrl(), ['components' => [compact('snapshot', 'calls', 'updates')]], ['X-Livewire' => 'true'])->assertOk();

        return $response->json('components.0.snapshot');
    }

    public function test_filament_can_build_a_new_product_and_revise_its_specs(): void
    {
        $this->staff();
        $snapshot = $this->snapshot('/categories');
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['newCategory', [], ['table' => true]]);
        $this->updatePanel($snapshot, 'callMountedAction', [], ['mountedActions.0.data.name' => 'Processors', 'mountedActions.0.data.attributes' => 'Socket,Cores']);
        $category = DB::table('categories')->value('id');
        $this->assertNotNull($category);
        $snapshot = $this->snapshot('/variants');
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['create', [], ['table' => true]]);
        $snapshot = $this->updatePanel($snapshot, '$refresh', [], ['mountedActions.0.data.category_id' => (string) $category]);
        $fields = ['name' => 'Test CPU', 'brand' => 'Example', 'manufacturer' => 'Factory', 'description' => 'Test processor', 'option_label' => 'Retail', 'specs.0' => 'AM5', 'specs.1' => '16'];
        $updates = [];
        foreach ($fields as $key => $value) {
            $updates['mountedActions.0.data.'.$key] = $value;
        }
        $snapshot = $this->updatePanel($snapshot, 'callMountedAction', [], $updates);
        $this->assertDatabaseHas('products', ['name' => 'Test CPU']);
        $id = DB::table('variants')->value('id');
        $this->assertSame(['Socket' => 'AM5', 'Cores' => '16'], json_decode(DB::table('spec_versions')->value('specs'), true));
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['edit', [], ['table' => true, 'recordKey' => (string) $id]]);
        $this->updatePanel($snapshot, 'callMountedAction', [], ['mountedActions.0.data.specs.1' => '12']);
        $this->assertSame(['Socket' => 'AM5', 'Cores' => '12'], json_decode(DB::table('spec_versions')->latest('id')->value('specs'), true));
    }

    public function test_filament_moderates_reviews_and_tracks_build_requests(): void
    {
        $variant = $this->product();
        $product = DB::table('variants')->where('id', $variant)->value('product_id');
        $customer = User::factory()->create();
        $eligible = DB::table('review_eligibilities')->insertGetId(['customer_id' => $customer->id, 'order_reference' => 'order1', 'completed_at' => now(), 'product_id' => $product]);
        $review = DB::table('reviews')->insertGetId(['eligibility_id' => $eligible, 'rating' => 4, 'moderation' => 'pending', 'body' => 'Quiet and stable']);
        $snapshot = $this->snapshot('/reviews');
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['moderate', [], ['table' => true, 'recordKey' => (string) $review]]);
        $this->updatePanel($snapshot, 'callMountedAction', [], ['mountedActions.0.data.decision' => 'approved']);
        $this->assertDatabaseHas('reviews', ['id' => $review, 'moderation' => 'approved']);
        $this->postJson('https://genzpc.com/build-inquiries', ['name' => 'Reader', 'contact' => 'reader@example.test', 'use' => 'WORKSTATION', 'budget' => '95000'])->assertNoContent();
        $inquiry = DB::table('build_inquiries')->value('id');
        $snapshot = $this->snapshot('/build-inquiries');
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['handled', [], ['table' => true, 'recordKey' => (string) $inquiry]]);
        $this->updatePanel($snapshot, 'callMountedAction');
        $this->assertNotNull(DB::table('build_inquiries')->value('handled_at'));
    }

    public function test_filament_verifies_current_build_quotes(): void
    {
        $this->staff();
        $this->seed(CatalogueDemoSeeder::class);
        $quote = $this->postJson('https://genzpc.com/builds', ['ids' => array_map(fn ($index) => DB::table('variants')->where('genzpc_sku', 'DEMO-'.(1000 + $index))->value('id'), [2, 3, 4, 5, 1, 14, 16, 18]), 'kind' => 'quote', 'reference' => (string) Str::uuid()])->assertSuccessful()->json();
        $snapshot = $this->snapshot('/build-records');
        $snapshot = $this->updatePanel($snapshot, 'mountAction', ['verify', [], ['table' => true, 'recordKey' => (string) $quote['id']]]);
        $this->updatePanel($snapshot, 'callMountedAction');
        $this->assertDatabaseHas('build_records', ['id' => $quote['id'], 'status' => 'verified']);
    }
}
