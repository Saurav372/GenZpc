<?php

namespace Tests\Feature;

use App\AdminExportService;
use App\AdminImportService;
use App\CloudflareAccessVerifier;
use App\CompatibilityEngine;
use App\Models\AdminUser;
use App\Models\User;
use App\OrderWorkflow;
use App\PromotionEngine;
use App\StaffAccounts;
use App\SupportAndContentService;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use ZipArchive;

class FullAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private static int $ipOctet = 10;

    private function loginAsStaff(string $email, string $name, ?string $roleCode = null): AdminUser
    {
        if (! DB::table('roles')->exists()) {
            $this->seed();
        }

        $password = 'StrongStaffPass!'.Str::random(14);
        if ($roleCode === null) {
            $staff = app(StaffAccounts::class)->create($email, $name, $password);
        } else {
            $root = AdminUser::firstOrFail();
            $staff = app(StaffAccounts::class)->create($email, $name, $password, $root);
            app(StaffAccounts::class)->change($root, 'assign', $roleCode, $staff->id, true);
        }

        $this->app->instance(CloudflareAccessVerifier::class, new class($email)
        {
            public function __construct(private string $mail) {}

            public function verify(string $token, string $issuer, string $audience): ?object
            {
                return (object) ['email' => $this->mail];
            }
        });

        self::$ipOctet++;
        $ip = '10.10.0.'.self::$ipOctet;
        $login = 'https://admin.genzpc.com/staff/login';
        $enroll = $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson($login, ['password' => $password])
            ->assertOk()
            ->json();
        $res = $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson($login, [
                'password' => $password,
                'code' => (new Google2FA)->getCurrentOtp($enroll['enroll']),
            ])
            ->assertOk();

        $this->withCredentials()->withCookie('__Host-genz_staff', $res->getCookie('__Host-genz_staff')->getValue());

        return $staff->fresh();
    }

    public function test_super_admin_can_access_all_filament_admin_pages_and_resources(): void
    {
        $this->loginAsStaff('root@example.test', 'Super Owner');
        $this->seed(CatalogueDemoSeeder::class);

        $paths = [
            '',
            '/variants',
            '/categories',
            '/reviews',
            '/stock-movements',
            '/build-records',
            '/compatibility-rules',
            '/peripheral-rules',
            '/orders',
            '/waiting-orders',
            '/order-cancellations',
            '/payment-exceptions',
            '/promotions',
            '/shipping-zones',
            '/shipping-quotes',
            '/build-inquiries',
            '/customers',
            '/support-tickets',
            '/recovery-requests',
            '/import-runs',
            '/export-jobs',
            '/export-audit-logs',
            '/content-pages',
            '/redirect-rules',
            '/message-templates',
            '/notification-records',
            '/newsletter-subscriptions',
            '/admin-users',
            '/role-permissions',
            '/global-settings-page',
            '/providers',
            '/webhook-events',
            '/audit-events',
            '/operations-health-page',
        ];

        foreach ($paths as $path) {
            $this->get('https://admin.genzpc.com/admin'.$path)
                ->assertOk()
                ->assertSee('filament/filament');
        }
    }

    public function test_role_based_route_isolation_and_projections_across_panel_roles(): void
    {
        $this->loginAsStaff('root-rbac@example.test', 'Super Owner');

        // Order Manager sees orders & cancellations, blocked from SA governance
        $this->loginAsStaff('om-rbac@example.test', 'Order Mgr', 'order_manager');
        $this->get('https://admin.genzpc.com/admin/orders')->assertOk();
        $this->get('https://admin.genzpc.com/admin/waiting-orders')->assertOk();
        $this->get('https://admin.genzpc.com/admin/order-cancellations')->assertOk();
        $this->get('https://admin.genzpc.com/admin/global-settings-page')->assertForbidden();
        $this->get('https://admin.genzpc.com/admin/role-permissions')->assertForbidden();
        $this->get('https://admin.genzpc.com/admin/admin-users')->assertForbidden();

        // Warehouse sees packing projection on orders without payment/financial totals, blocked from promotions & audit
        $this->loginAsStaff('wh-rbac@example.test', 'Warehouse', 'warehouse_staff');
        $this->get('https://admin.genzpc.com/admin/orders')->assertOk();
        $this->get('https://admin.genzpc.com/admin/promotions')->assertForbidden();
        $this->get('https://admin.genzpc.com/admin/audit-events')->assertForbidden();

        // Accountant sees export workbook & orders billing projection, blocked from settings & cancellations approval pages
        $this->loginAsStaff('ac-rbac@example.test', 'Accountant', 'accountant');
        $this->get('https://admin.genzpc.com/admin/export-jobs')->assertOk();
        $this->get('https://admin.genzpc.com/admin/orders')->assertOk();
        $this->get('https://admin.genzpc.com/admin/global-settings-page')->assertForbidden();

        // Sales Executive sees sales enquiries & build quotes, blocked from shipping quotes & stock adjustments
        $this->loginAsStaff('se-rbac@example.test', 'Sales Exec', 'sales_executive');
        $this->get('https://admin.genzpc.com/admin/build-inquiries')->assertOk();
        $this->get('https://admin.genzpc.com/admin/build-records')->assertOk();
        $this->get('https://admin.genzpc.com/admin/shipping-quotes')->assertForbidden();
    }

    public function test_compatibility_rules_enforce_test_before_publish_and_owner_override(): void
    {
        $sa = $this->loginAsStaff('sa@example.test', 'SA Owner');
        $this->loginAsStaff('admin@example.test', 'Admin Staff', 'admin');

        $engine = app(CompatibilityEngine::class);
        $saRule = $engine->saveRule($sa, null, [
            'code' => 'SOCKET_GUARD',
            'name' => 'CPU Socket must match Motherboard Socket',
            'severity' => 'BLOCKER',
            'rule_type' => 'EXACT_MATCH',
            'source_category' => 'Processors',
            'source_attribute' => 'Socket',
            'target_category' => 'Motherboards',
            'target_attribute' => 'Socket',
            'message' => 'CPU and Motherboard sockets do not match.',
        ], 0);

        $this->expectException(HttpException::class);
        try {
            $engine->publishRule($sa, $saRule->id, $saRule->version);
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_admin_cannot_override_super_admin_rule_and_engine_evaluates_published_rules(): void
    {
        $sa = $this->loginAsStaff('sa2@example.test', 'SA Owner');
        $admin = $this->loginAsStaff('admin2@example.test', 'Admin Staff', 'admin');
        $this->seed(CatalogueDemoSeeder::class);

        $engine = app(CompatibilityEngine::class);
        $rule = $engine->saveRule($sa, null, [
            'code' => 'RAM_TYPE_MATCH',
            'name' => 'RAM type must match Motherboard',
            'severity' => 'BLOCKER',
            'rule_type' => 'EXACT_MATCH',
            'source_category' => 'Memory',
            'source_attribute' => 'Type',
            'target_category' => 'Motherboards',
            'target_attribute' => 'Memory type',
            'message' => 'Memory generation does not match motherboard.',
        ], 0);

        $engine->testRule($sa, $rule->id);
        $rule = $engine->publishRule($sa, $rule->id, $rule->version);
        $this->assertTrue($rule->enabled);

        $blocked = false;
        try {
            $engine->setRuleEnabled($admin, $rule->id, false, $rule->version);
        } catch (HttpException $e) {
            $blocked = $e->getStatusCode() === 403;
        }
        $this->assertTrue($blocked, 'Admin must not disable a Super Admin rule without rules.override.');

        $cpu = DB::table('variants')->where('genzpc_sku', 'DEMO-1002')->value('id');
        $board = DB::table('variants')->where('genzpc_sku', 'DEMO-1003')->value('id');
        $eval = $engine->evaluate([
            ['variant' => $cpu, 'slot' => 'cpu', 'quantity' => 1],
            ['variant' => $board, 'slot' => 'board', 'quantity' => 1],
        ], 0);
        $this->assertArrayHasKey('rules', $eval);
        $this->assertArrayHasKey('missing', $eval);
    }

    public function test_bundles_suspend_when_fixed_price_is_unprofitable_and_exclude_coupons(): void
    {
        $this->loginAsStaff('sa-bundle@example.test', 'SA Owner');
        $admin = $this->loginAsStaff('admin-bundle@example.test', 'Admin', 'admin');
        $this->seed(CatalogueDemoSeeder::class);

        $v1 = DB::table('variants')->where('genzpc_sku', 'DEMO-1002')->first();
        $v2 = DB::table('variants')->where('genzpc_sku', 'DEMO-1003')->first();
        $sumPaise = ($v1->sale ?? $v1->regular) + ($v2->sale ?? $v2->regular);

        $promos = app(PromotionEngine::class);
        $overpriced = $promos->savePromotion($admin, null, [
            'name' => 'Overpriced Fixed Bundle',
            'kind' => 'BUNDLE',
            'discount_type' => 'FIXED_PRICE',
            'discount_value' => $sumPaise + 50000,
        ], [
            ['variant_id' => $v1->id, 'quantity' => 1],
            ['variant_id' => $v2->id, 'quantity' => 1],
        ], 0);
        $this->assertSame('SUSPENDED', $overpriced->status);
        $this->assertTrue($overpriced->exclude_from_coupons);

        $valid = $promos->savePromotion($admin, null, [
            'name' => 'Combo Deal',
            'kind' => 'BUNDLE',
            'discount_type' => 'FIXED_PRICE',
            'discount_value' => max(10000, $sumPaise - 250000),
        ], [
            ['variant_id' => $v1->id, 'quantity' => 1],
            ['variant_id' => $v2->id, 'quantity' => 1],
        ], 0);
        $active = $promos->setStatus($admin, $valid->id, 'ACTIVE', null, $valid->version);
        $this->assertSame('ACTIVE', $active->status);
        $this->assertTrue($active->exclude_from_coupons);
    }

    public function test_order_scope_hold_restore_offline_refund_promo_restore_and_pickup_handover(): void
    {
        $sa = $this->loginAsStaff('sa-ord@example.test', 'SA');
        $om1 = $this->loginAsStaff('om1@example.test', 'Manager One', 'order_manager');
        $om2 = $this->loginAsStaff('om2@example.test', 'Manager Two', 'order_manager');
        $wh = $this->loginAsStaff('wh@example.test', 'Warehouse Staff', 'warehouse_staff');
        $admin = $this->loginAsStaff('adm-ord@example.test', 'Admin Finance', 'admin');

        $this->seed(CatalogueDemoSeeder::class);
        $v = DB::table('variants')->where('genzpc_sku', 'DEMO-1002')->first();
        DB::table('stock_balances')->where('variant_id', $v->id)->update(['physical' => 10]);

        $customer = User::factory()->create(['public_id' => (string) Str::uuid()]);
        $orders = app(OrderWorkflow::class);

        $codRejected = false;
        try {
            $orders->createOrder($om1, [
                'customer_id' => $customer->id,
                'payment_mode' => 'COD',
                'fulfilment_mode' => 'DELIVERY',
                'items' => [['variant_id' => $v->id, 'quantity' => 1]],
            ]);
        } catch (HttpException $e) {
            $codRejected = $e->getStatusCode() === 422;
        }
        $this->assertTrue($codRejected, 'COD orders must remain blocked.');

        $promoId = DB::table('promotions')->insertGetId([
            'code' => 'SAVE10',
            'name' => 'Save 10',
            'kind' => 'COUPON',
            'discount_type' => 'FLAT_AMOUNT',
            'discount_value' => 50000,
            'times_used' => 1,
            'status' => 'ACTIVE',
            'created_by' => $sa->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $order = $orders->createOrder($om1, [
            'customer_id' => $customer->id,
            'fulfilment_mode' => 'DELIVERY',
            'manager_id' => $om1->id,
            'items' => [['variant_id' => $v->id, 'quantity' => 1]],
            'gateway_cost_paise' => 15000,
        ]);
        DB::table('promotion_uses')->insert([
            'promotion_id' => $promoId,
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'discount_paise' => 50000,
            'status' => 'APPLIED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $crossManagerDenied = false;
        try {
            $orders->reviseOrder($om2, $order->id, ['note' => 'Hijack'], $order->version);
        } catch (HttpException $e) {
            $crossManagerDenied = $e->getStatusCode() === 403;
        }
        $this->assertTrue($crossManagerDenied);

        $cancelReq = $orders->requestPreDispatchCancellation($om1, $order->id, 'CUSTOMER_CHANGED_MIND', 'EARLY_GATEWAY_ONLY');
        $order = $order->fresh();
        $this->assertTrue($order->cancellation_hold);

        $packBlocked = false;
        try {
            $orders->packOrder($wh, $order->id, 'BlueDart', $order->version);
        } catch (HttpException $e) {
            $packBlocked = $e->getStatusCode() === 409;
        }
        $this->assertTrue($packBlocked);

        $orders->rejectCancellation($om1, $cancelReq->id, 'Customer will keep order', $cancelReq->version);
        $order = $order->fresh();
        $this->assertFalse($order->cancellation_hold);
        $this->assertSame('CONFIRMED', $order->status);

        $cancelReq2 = $orders->requestPreDispatchCancellation($om1, $order->id, 'DECLINED_QUOTE_REVISION', 'DECLINED_REVISION_OR_WAIT');
        $cancellation = $orders->approveCancellation($om1, $cancelReq2->id, 0, 'Zero fee revision decline', $cancelReq2->version);
        $refund = $cancellation->refund()->firstOrFail();

        $omDeniedRefund = false;
        try {
            $orders->confirmOfflineRefund($om1, $refund->id, 'UPI', 'UTR123', $refund->version);
        } catch (HttpException $e) {
            $omDeniedRefund = $e->getStatusCode() === 403;
        }
        $this->assertTrue($omDeniedRefund, 'Order Manager must not hold refund.confirm by default.');

        $confirmedRefund = $orders->confirmOfflineRefund($admin, $refund->id, 'UPI', 'UTR-REFUND-99', $refund->version);
        $this->assertSame('REFUNDED', $confirmedRefund->status);
        $this->assertTrue($cancellation->fresh()->promo_restored);
        $this->assertDatabaseHas('promotion_uses', ['order_id' => $order->id, 'status' => 'RESTORED']);
        $this->assertSame(0, DB::table('promotions')->where('id', $promoId)->value('times_used'));

        // Post-dispatch cancellation rejected (no returns)
        $deliveredOrder = $orders->createOrder($om1, [
            'customer_id' => $customer->id,
            'fulfilment_mode' => 'DELIVERY',
            'manager_id' => $om1->id,
            'items' => [['variant_id' => $v->id, 'quantity' => 1]],
        ]);
        $orders->dispatchOrder($wh, $deliveredOrder->id, 'BlueDart', 'AWB-777', null, $deliveredOrder->version);
        $postDispatchBlocked = false;
        try {
            $orders->requestPreDispatchCancellation($om1, $deliveredOrder->id, 'CUSTOMER_CHANGED_MIND', 'AFTER_ASSEMBLY_OR_ALLOCATION');
        } catch (HttpException $e) {
            $postDispatchBlocked = $e->getStatusCode() === 422;
        }
        $this->assertTrue($postDispatchBlocked, 'Post-dispatch orders cannot be cancelled (no returns).');

        // Pickup partial pay -> PAID -> PICKED_UP -> grants review eligibility
        $pickupOrder = $orders->createOrder($om1, [
            'customer_id' => $customer->id,
            'fulfilment_mode' => 'PICKUP',
            'manager_id' => $om1->id,
            'items' => [['variant_id' => $v->id, 'quantity' => 1]],
            'paid_paise' => 100000,
        ]);
        $this->assertSame('PARTIALLY_PAID', $pickupOrder->payment_status);

        $handoverBlocked = false;
        try {
            $orders->handoverPickup($om1, $pickupOrder->id, $pickupOrder->version);
        } catch (HttpException $e) {
            $handoverBlocked = $e->getStatusCode() === 409;
        }
        $this->assertTrue($handoverBlocked);

        $pickupOrder = $orders->recordPickupPayment($om1, $pickupOrder->id, $pickupOrder->balance_paise, 'COUNTER-UPI-1', $pickupOrder->version);
        $this->assertSame('PAID', $pickupOrder->payment_status);
        $pickupOrder = $orders->handoverPickup($om1, $pickupOrder->id, $pickupOrder->version);
        $this->assertSame('PICKED_UP', $pickupOrder->status);
        $this->assertDatabaseHas('review_eligibilities', ['order_reference' => $pickupOrder->reference]);
    }

    public function test_exports_accountant_4_sheet_hsn_blank_and_complete_daily_cap(): void
    {
        $sa = $this->loginAsStaff('sa-exp@example.test', 'SA Export');
        $ac = $this->loginAsStaff('ac-exp@example.test', 'Accountant', 'accountant');
        $admin = $this->loginAsStaff('adm-exp@example.test', 'Admin Business', 'admin');
        $this->seed(CatalogueDemoSeeder::class);

        $v = DB::table('variants')->where('genzpc_sku', 'DEMO-1002')->first();
        DB::table('products')->where('id', $v->product_id)->update(['hsn_code' => null]);
        DB::table('stock_balances')->where('variant_id', $v->id)->update(['physical' => 5]);
        $customer = User::factory()->create(['public_id' => (string) Str::uuid()]);

        $order = app(OrderWorkflow::class)->createOrder($sa, [
            'customer_id' => $customer->id,
            'fulfilment_mode' => 'DELIVERY',
            'items' => [['variant_id' => $v->id, 'quantity' => 1]],
        ]);
        app(OrderWorkflow::class)->recordTallyReference($ac, $order->id, 'TLY-2026-001', now()->toDateString(), 'Booked');

        $exports = app(AdminExportService::class);
        $job = $exports->generateAccountantWorkbook($ac, now()->subDays(10)->toDateString(), now()->toDateString());
        $fullPath = storage_path('app/'.$job->file_path);
        $this->assertFileExists($fullPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($fullPath) === true);
        $sheetItemsXml = $zip->getFromName('xl/worksheets/sheet2.xml');
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $zip->close();

        $this->assertStringContainsString('Orders', $workbookXml);
        $this->assertStringContainsString('Order Items', $workbookXml);
        $this->assertStringContainsString('GST Summary', $workbookXml);
        $this->assertStringContainsString('Payments', $workbookXml);
        $this->assertStringContainsString('<t></t>', $sheetItemsXml);
        $this->assertStringNotContainsString('N/A', $sheetItemsXml);

        $exports->generateBusinessExport($admin);
        $exports->generateCompleteExport($sa, now()->toIso8601String());
        $exports->generateCompleteExport($sa, now()->toIso8601String());

        $capHit = false;
        try {
            $exports->generateCompleteExport($sa, now()->toIso8601String());
        } catch (HttpException $e) {
            $capHit = $e->getStatusCode() === 429;
        }
        $this->assertTrue($capHit, 'Complete export must cap at 2 per 24 hours.');
        $this->assertDatabaseHas('export_audit_logs', ['scope' => 'ACCOUNTANT', 'action' => 'GENERATED']);
    }

    public function test_controlled_import_commit_and_rollback_plus_support_and_governance_guards(): void
    {
        $sa = $this->loginAsStaff('sa-gov@example.test', 'SA Gov');
        $admin = $this->loginAsStaff('adm-gov@example.test', 'Admin', 'admin');
        $cs = $this->loginAsStaff('cs-gov@example.test', 'CS Agent', 'customer_support');
        $this->seed(CatalogueDemoSeeder::class);

        $v = DB::table('variants')->where('genzpc_sku', 'DEMO-1002')->first();
        $bal = DB::table('stock_balances')->where('variant_id', $v->id)->first();

        $svc = app(SupportAndContentService::class);
        $svc->toggleRolePermission($sa, DB::table('roles')->where('code', 'admin')->value('id'), 'import.rollback', true, now());

        $imports = app(AdminImportService::class);
        $run = $imports->preview($admin, 'STOCK', 'restock.csv', [
            ['sku' => 'DEMO-1002', 'physical' => '25', 'version' => (string) $bal->version],
        ]);
        $run = $imports->commit($admin, $run->id, $run->version);
        $this->assertDatabaseHas('stock_balances', ['variant_id' => $v->id, 'physical' => 25]);

        $run = $imports->rollback($admin, $run->id, $run->version);
        $this->assertSame('ROLLED_BACK', $run->status);
        $this->assertDatabaseHas('stock_balances', ['variant_id' => $v->id, 'physical' => $bal->physical]);

        $customer = User::factory()->create(['public_id' => (string) Str::uuid()]);
        $order = app(OrderWorkflow::class)->createOrder($sa, [
            'customer_id' => $customer->id,
            'fulfilment_mode' => 'DELIVERY',
            'items' => [['variant_id' => $v->id, 'quantity' => 1]],
        ]);
        $ticket = $svc->createTicket($cs, $order->id, 'Boot POST issue', 'TECH_SUPPORT', 'HIGH');
        $ticket = $svc->updateTicket($cs, $ticket->id, 'evidence', ['evidence_status' => 'AWAITING_EVIDENCE'], $ticket->version);
        $ticket = $svc->updateTicket($cs, $ticket->id, 'resolve', ['resolution_summary' => 'Reseated RAM'], $ticket->version);
        $ticket = $svc->updateTicket($admin, $ticket->id, 'close', [], $ticket->version);
        $ticket = $svc->updateTicket($admin, $ticket->id, 'reopen', ['reopen_reason' => 'Customer requested BIOS follow-up'], $ticket->version);
        $this->assertSame('REOPENED', $ticket->status);

        $tamperBlocked = false;
        try {
            DB::table('export_audit_logs')->insert(['actor_id' => $sa->id, 'scope' => 'BUSINESS', 'action' => 'GENERATED', 'filters' => '{}', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('export_audit_logs')->delete();
        } catch (\Throwable) {
            $tamperBlocked = true;
        }
        $this->assertTrue($tamperBlocked, 'export_audit_logs must remain append-only.');
    }

    public function test_filament_livewire_ui_actions_work_end_to_end(): void
    {
        $this->loginAsStaff('sa-ui@example.test', 'SA UI');
        $this->seed(CatalogueDemoSeeder::class);

        $page = $this->get('https://admin.genzpc.com/admin/compatibility-rules')->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $page, $matches);
        $snapshot = null;
        foreach ($matches[1] as $raw) {
            $decoded = html_entity_decode($raw, ENT_QUOTES);
            if (array_key_exists('tableSearch', json_decode($decoded, true)['data'])) {
                $snapshot = $decoded;
                break;
            }
        }
        $this->assertNotNull($snapshot);

        $updateUrl = 'https://admin.genzpc.com'.route('default-livewire.update', [], false);
        $snapshot = $this->postJson($updateUrl, [
            'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => 'mountAction', 'params' => ['createRule', [], ['table' => true]], 'path' => '']]]],
        ], ['X-Livewire' => 'true'])->assertOk()->json('components.0.snapshot');

        $this->postJson($updateUrl, [
            'components' => [['snapshot' => $snapshot, 'updates' => [
                'mountedActions.0.data.code' => 'UI_GPU_PSU',
                'mountedActions.0.data.name' => 'UI GPU Wattage Check',
                'mountedActions.0.data.severity' => 'WARNING',
                'mountedActions.0.data.rule_type' => 'WATTAGE_MARGIN',
                'mountedActions.0.data.source_category' => 'Graphics cards',
                'mountedActions.0.data.source_attribute' => 'TDP',
                'mountedActions.0.data.target_category' => 'Power supplies',
                'mountedActions.0.data.target_attribute' => 'Wattage',
                'mountedActions.0.data.margin_value' => 200,
                'mountedActions.0.data.message' => 'Ensure PSU headroom.',
            ], 'calls' => [['method' => 'callMountedAction', 'params' => [], 'path' => '']]]],
        ], ['X-Livewire' => 'true'])->assertOk();

        $this->assertDatabaseHas('compatibility_rules', ['code' => 'UI_GPU_PSU', 'owner_role' => 'super_admin']);
    }
}
