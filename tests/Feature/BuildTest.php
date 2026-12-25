<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthenticatedSession;
use App\Models\BuildRecord;
use App\Models\User;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BuildTest extends TestCase
{
    use RefreshDatabase;

    private const Site = 'https://genzpc.com/';

    private function setupParts(): array
    {
        $this->seed();
        $this->seed(CatalogueDemoSeeder::class);

        return array_map(fn ($index) => DB::table('variants')->where('genzpc_sku', 'DEMO-'.(1000 + $index))->value('id'), [2, 3, 4, 5, 1, 14, 16, 18]);
    }

    public function test_quotes_recheck_parts_and_expire(): void
    {
        $ids = $this->setupParts();
        $data = ['ids' => $ids, 'kind' => 'quote', 'reference' => Str::uuid()->toString()];
        $data['ids'][0] = DB::table('variants')->where('genzpc_sku', 'DEMO-1008')->value('id');
        $this->postJson(self::Site.'builds', $data)->assertUnprocessable();
        $data['ids'] = $ids;
        $quote = $this->postJson(self::Site.'builds', $data)->assertSuccessful()->json();
        $this->assertSame(16362000, $quote['total']);
        $url = self::Site.'quotes/'.$quote['share'];
        $this->getJson($url)->assertSuccessful()->assertJsonMissingPath('owner');
        $pdf = $this->get($url.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')->streamedContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->travel(25)->hours();
        $this->getJson($url)->assertNotFound();
    }

    public function test_account_import_retries_and_cart_identity(): void
    {
        $ids = $this->setupParts();
        $this->mock(AuthenticatedSession::class)->shouldReceive('handle')->andReturn(response()->noContent());
        $this->actingAs(User::factory()->create());
        $data = ['ids' => $ids, 'kind' => 'build', 'reference' => (string) Str::uuid()];
        foreach ([1, 2] as $i) {
            $this->postJson(self::Site.'builds', $data)->assertSuccessful();
        }
        $this->assertDatabaseCount('build_records', 1);
        $list = ['version' => 0, 'cart' => [['id' => $ids[4], 'qty' => 1]], 'wish' => [$ids[0]], 'rigs' => [['key' => (string) Str::uuid(), 'ids' => $ids], ['key' => (string) Str::uuid(), 'ids' => $ids]]];
        $this->postJson(self::Site.'shopping', $list)->assertSuccessful()->assertJsonCount(2, 'rigs');
        $this->postJson(self::Site.'shopping', $list)->assertConflict();
        $this->actingAs(User::factory()->create());
        $this->getJson(self::Site.'shopping')->assertJsonCount(0, 'records')->assertJsonCount(0, 'rigs');
    }

    public function test_customer_approval_requires_sales_verification_and_current_quote(): void
    {
        $ids = $this->setupParts();
        $this->actingAs(User::factory()->create());
        $this->mock(AuthenticatedSession::class)->shouldReceive('handle')->andReturn(response()->noContent());
        $q = $this->postJson(self::Site.'builds', ['ids' => $ids, 'reference' => (string) Str::uuid(), 'kind' => 'quote'])->assertSuccessful()->json();
        $url = self::Site.'builds/'.$q['id'].'/decision';
        $this->postJson($url, ['status' => 'approved'])->assertConflict();
        DB::table('build_records')->update(['status' => 'verified']);
        $this->postJson($url, ['status' => 'approved'])->assertSuccessful();
        $this->postJson($url, ['status' => 'approved'])->assertConflict();
    }

    public function test_guest_cart_and_wishlist_merge_once_and_expire(): void
    {
        $ids = $this->setupParts();
        $response = $this->postJson(self::Site.'shopping', ['version' => 0, 'cart' => [['id' => $ids[0], 'qty' => 1]], 'wish' => [$ids[1]], 'rigs' => []])->assertOk();
        $token = $response->getCookie('__Host-shop')->getValue();
        $user = User::factory()->create();
        BuildRecord::mergeGuest($token, $user->id);
        BuildRecord::mergeGuest($token, $user->id);
        $this->assertDatabaseCount('shopping_lists', 1);
        $this->assertSame([$ids[1]], json_decode(DB::table('shopping_lists')->value('contents'), true)['wish']);
        $this->getJson(self::Site.'shopping')->assertOk();
        $this->travel(8)->days();
        BuildRecord::expireGuests();
        $this->assertDatabaseCount('shopping_lists', 1);
    }
}
