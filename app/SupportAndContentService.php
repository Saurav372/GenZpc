<?php

namespace App;

use App\Models\AdminUser;
use App\Models\BuildInquiry;
use App\Models\BuildRecord;
use App\Models\ContentPage;
use App\Models\MessageTemplate;
use App\Models\NotificationRecord;
use App\Models\Order;
use App\Models\RedirectRule;
use App\Models\SupportTicket;
use App\Models\TicketEvent;
use App\Models\Variant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportAndContentService
{
    public function __construct(private StaffAccess $access) {}

    public function verifyVariantSpecs(AdminUser $actor, int $variantId, string $decision, ?string $reason): Variant
    {
        $permission = match ($decision) {
            'VERIFIED' => 'specifications.verify',
            'NEEDS_UPDATE' => 'specifications.flag',
            'OVERRIDE' => 'specifications.override',
            default => abort(422),
        };

        return $this->access->execute($actor->id, $permission, 'variant_spec:'.$variantId, [], function () use ($actor, $variantId, $decision, $reason) {
            $variant = Variant::lockForUpdate()->findOrFail($variantId);
            if ($decision === 'NEEDS_UPDATE') {
                abort_if(trim((string) $reason) === '', 422);
            }
            $specStatus = $decision === 'OVERRIDE' ? 'VERIFIED' : $decision;
            $latestSpec = (int) (DB::table('spec_versions')->where('variant_id', $variantId)->max('version') ?? 1);

            $variant->forceFill([
                'spec_status' => $specStatus,
                'spec_flag_reason' => $specStatus === 'NEEDS_UPDATE' ? trim((string) $reason) : null,
                'version' => $variant->version + 1,
            ])->save();

            DB::table('spec_checks')->insert([
                'variant_id' => $variant->id,
                'status' => $decision,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'spec_version' => $latestSpec,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $variant->fresh();
        });
    }

    public function approveBuildAssembly(AdminUser $actor, int $buildId, bool $override = false, ?string $notes = null): BuildRecord
    {
        $permission = $override ? 'builds.override' : 'assembly.approve';

        return $this->access->execute($actor->id, $permission, 'build_record:'.$buildId, [], function () use ($actor, $buildId, $override, $notes) {
            $record = BuildRecord::lockForUpdate()->findOrFail($buildId);
            abort_unless($record->active(), 409);

            $record->forceFill([
                'status' => 'assembly_approved',
                'assembly_approved_by' => $actor->id,
                'assembly_approved_at' => now(),
                'admin_override' => $override,
                'notes' => $notes ?: $record->notes,
            ])->save();

            return $record->fresh();
        });
    }

    public function verifyBuildFit(AdminUser $actor, int $buildId): BuildRecord
    {
        return $this->access->execute($actor->id, 'builds.verify', 'build_verify:'.$buildId, [], function () use ($actor, $buildId) {
            $record = BuildRecord::lockForUpdate()->findOrFail($buildId);
            abort_unless($record->active(), 409);

            $record->forceFill([
                'status' => 'verified',
                'verified_by' => $actor->id,
            ])->save();

            return $record->fresh();
        });
    }

    public function updateInquiry(AdminUser $actor, int $inquiryId, ?int $assignedTo, ?string $status, ?string $note): BuildInquiry
    {
        $permission = $assignedTo !== null ? 'sales.assign' : 'sales.status';

        return $this->access->execute($actor->id, $permission, 'build_inquiry:'.$inquiryId, [], function () use ($actor, $inquiryId, $assignedTo, $status, $note) {
            $inquiry = BuildInquiry::lockForUpdate()->findOrFail($inquiryId);
            $updates = [];
            if ($assignedTo !== null) {
                AdminUser::where('id', $assignedTo)->where('status', 'active')->firstOrFail();
                $updates['assigned_to'] = $assignedTo;
            }
            if ($status !== null) {
                abort_unless(in_array($status, ['NEW', 'READ', 'CLOSED'], true), 422);
                $updates['status'] = $status;
                if ($status === 'CLOSED' && ! $inquiry->handled_at) {
                    $updates['handled_at'] = now();
                }
            }
            if ($updates !== []) {
                $inquiry->forceFill($updates)->save();
            }

            DB::table('sales_events')->insert([
                'build_inquiry_id' => $inquiry->id,
                'actor_id' => $actor->id,
                'event_type' => $assignedTo ? 'inquiry.assigned' : 'inquiry.status',
                'note' => $note ?? ('Status: '.($updates['status'] ?? $inquiry->status)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $inquiry->fresh();
        });
    }

    public function createTicket(AdminUser $actor, int $orderId, string $subject, string $category, string $priority): SupportTicket
    {
        $order = Order::findOrFail($orderId);

        return $this->access->execute($actor->id, 'support.view', 'ticket:new', ['manager_id' => $order->manager_id, 'projection' => 'support'], function () use ($actor, $order, $subject, $category, $priority) {
            abort_unless(in_array($category, ['TECH_SUPPORT', 'DOA_GUIDE', 'WARRANTY_GUIDANCE', 'ORDER_ISSUE'], true), 422);
            abort_unless(in_array($priority, ['LOW', 'MEDIUM', 'HIGH', 'URGENT'], true), 422);

            $ticket = SupportTicket::create([
                'reference' => 'GZ-TKT-'.strtoupper(Str::random(8)),
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'assigned_to' => $actor->id,
                'subject' => trim($subject),
                'category' => $category,
                'priority' => $priority,
                'status' => 'OPEN',
                'evidence_status' => 'NOT_REQUIRED',
                'version' => 1,
            ]);

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $actor->id,
                'action' => 'ticket.opened',
                'note' => $subject,
            ]);

            return $ticket;
        });
    }

    public function updateTicket(AdminUser $actor, int $ticketId, string $operation, array $data, int $expectedVersion): SupportTicket
    {
        $permission = match ($operation) {
            'assign' => 'support.assign',
            'priority' => 'support.priority',
            'evidence' => 'support.evidence',
            'investigate' => 'support.investigate',
            'resolve' => 'support.resolve',
            'close' => 'support.close',
            'reopen' => 'support.reopen',
            default => abort(422),
        };
        $ticket = SupportTicket::with('order')->findOrFail($ticketId);
        $context = in_array($permission, ['support.investigate', 'support.resolve'], true)
            ? ['manager_id' => $ticket->order?->manager_id, 'projection' => $this->supportProjection($actor)]
            : [];

        return $this->access->execute($actor->id, $permission, 'ticket:'.$ticketId, $context, function () use ($actor, $ticketId, $operation, $data, $expectedVersion) {
            $ticket = SupportTicket::lockForUpdate()->findOrFail($ticketId);
            abort_unless($ticket->version === $expectedVersion, 409);

            $updates = ['version' => $ticket->version + 1];
            $note = $data['note'] ?? '';

            if ($operation === 'assign') {
                $assignee = AdminUser::where('id', (int) $data['assigned_to'])->where('status', 'active')->firstOrFail();
                $updates['assigned_to'] = $assignee->id;
                $note = 'Assigned to '.$assignee->display_name;
            } elseif ($operation === 'priority') {
                abort_unless(in_array($data['priority'], ['LOW', 'MEDIUM', 'HIGH', 'URGENT'], true), 422);
                $updates['priority'] = $data['priority'];
                $note = 'Priority changed to '.$data['priority'];
            } elseif ($operation === 'evidence') {
                abort_unless(in_array($data['evidence_status'], ['NOT_REQUIRED', 'AWAITING_EVIDENCE', 'EVIDENCE_RECEIVED'], true), 422);
                $updates['evidence_status'] = $data['evidence_status'];
                $note = 'External evidence status: '.$data['evidence_status'];
            } elseif ($operation === 'investigate') {
                abort_if(in_array($ticket->status, ['CLOSED'], true), 409);
                $updates['status'] = 'INVESTIGATING';
            } elseif ($operation === 'resolve') {
                abort_if(trim((string) ($data['resolution_summary'] ?? '')) === '', 422);
                $updates['status'] = 'RESOLVED';
                $updates['resolution_summary'] = trim((string) $data['resolution_summary']);
                $note = $updates['resolution_summary'];
            } elseif ($operation === 'close') {
                $updates['status'] = 'CLOSED';
                $updates['closed_at'] = now();
            } elseif ($operation === 'reopen') {
                abort_if(trim((string) ($data['reopen_reason'] ?? '')) === '', 422);
                $updates['status'] = 'REOPENED';
                $updates['reopen_reason'] = trim((string) $data['reopen_reason']);
                $updates['closed_at'] = null;
                $note = $updates['reopen_reason'];
            }

            $ticket->forceFill($updates)->save();
            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $actor->id,
                'action' => 'ticket.'.$operation,
                'note' => $note ?: null,
            ]);

            return $ticket->fresh();
        });
    }

    public function saveContentPage(AdminUser $actor, ?int $id, array $data, int $expectedVersion): ContentPage
    {
        return $this->access->execute($actor->id, 'content.edit', 'content_page:'.($id ?? 'new'), [], function () use ($actor, $id, $data, $expectedVersion) {
            if (! empty($data['seo_title']) || ! empty($data['seo_description'])) {
                $this->access->require($actor, 'seo.edit');
            }
            $slug = Str::slug($data['slug'] ?? $data['title']);
            abort_if($slug === '', 422);
            $dup = ContentPage::where('slug', $slug)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
            abort_if($dup, 409);

            $published = (bool) ($data['published'] ?? false);
            if ($id) {
                $page = ContentPage::lockForUpdate()->findOrFail($id);
                abort_unless($page->version === $expectedVersion, 409);
                $page->forceFill([
                    'slug' => $slug,
                    'kind' => $data['kind'],
                    'title' => $data['title'],
                    'summary' => $data['summary'] ?? null,
                    'body' => $data['body'],
                    'seo_title' => $data['seo_title'] ?? null,
                    'seo_description' => $data['seo_description'] ?? null,
                    'published' => $published,
                    'published_at' => $published ? ($page->published_at ?? now()) : null,
                    'version' => $page->version + 1,
                    'updated_by' => $actor->id,
                ])->save();
            } else {
                $page = ContentPage::create([
                    'slug' => $slug,
                    'kind' => $data['kind'],
                    'title' => $data['title'],
                    'summary' => $data['summary'] ?? null,
                    'body' => $data['body'],
                    'seo_title' => $data['seo_title'] ?? null,
                    'seo_description' => $data['seo_description'] ?? null,
                    'published' => $published,
                    'published_at' => $published ? now() : null,
                    'version' => 1,
                    'updated_by' => $actor->id,
                ]);
            }

            DB::table('content_versions')->insert([
                'content_page_id' => $page->id,
                'version' => $page->version,
                'snapshot' => json_encode($page->toArray(), JSON_THROW_ON_ERROR),
                'actor_id' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $page->fresh();
        });
    }

    public function saveRedirect(AdminUser $actor, ?int $id, array $data): RedirectRule
    {
        return $this->access->execute($actor->id, 'seo.edit', 'redirect:'.($id ?? 'new'), [], function () use ($actor, $id, $data) {
            $from = '/'.ltrim(trim((string) $data['from_path']), '/');
            $to = '/'.ltrim(trim((string) $data['to_path']), '/');
            abort_if($from === $to, 422);

            if ($id) {
                $rule = RedirectRule::lockForUpdate()->findOrFail($id);
                $rule->forceFill(['from_path' => $from, 'to_path' => $to, 'status_code' => (int) ($data['status_code'] ?? 301), 'enabled' => (bool) ($data['enabled'] ?? true), 'updated_by' => $actor->id])->save();

                return $rule->fresh();
            }

            abort_if(RedirectRule::where('from_path', $from)->exists(), 409);

            return RedirectRule::create([
                'from_path' => $from,
                'to_path' => $to,
                'status_code' => (int) ($data['status_code'] ?? 301),
                'enabled' => (bool) ($data['enabled'] ?? true),
                'updated_by' => $actor->id,
            ]);
        });
    }

    public function saveMessageTemplate(AdminUser $actor, ?int $id, array $data, int $expectedVersion): MessageTemplate
    {
        return $this->access->execute($actor->id, 'content.edit', 'message_template:'.($id ?? 'new'), [], function () use ($actor, $id, $data, $expectedVersion) {
            if ($id) {
                $tpl = MessageTemplate::lockForUpdate()->findOrFail($id);
                abort_unless($tpl->version === $expectedVersion, 409);
                $tpl->forceFill([
                    'channel' => $data['channel'],
                    'event_name' => $data['event_name'],
                    'subject' => $data['subject'] ?? null,
                    'body' => $data['body'],
                    'enabled' => (bool) ($data['enabled'] ?? true),
                    'version' => $tpl->version + 1,
                    'updated_by' => $actor->id,
                ])->save();

                return $tpl->fresh();
            }

            $code = strtoupper(Str::slug($data['code'], '_'));
            abort_if(MessageTemplate::where('code', $code)->exists(), 409);

            return MessageTemplate::create([
                'code' => $code,
                'channel' => $data['channel'],
                'event_name' => $data['event_name'],
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'],
                'enabled' => (bool) ($data['enabled'] ?? true),
                'version' => 1,
                'updated_by' => $actor->id,
            ]);
        });
    }

    public function resendNotification(AdminUser $actor, int $notificationId): NotificationRecord
    {
        $notif = NotificationRecord::with('order')->findOrFail($notificationId);
        $context = $notif->order ? ['manager_id' => $notif->order->manager_id, 'projection' => 'support'] : ['projection' => 'support'];

        return $this->access->execute($actor->id, 'messages.resend', 'notification:'.$notificationId, $context, function () use ($notificationId) {
            $notif = NotificationRecord::lockForUpdate()->findOrFail($notificationId);
            $notif->forceFill([
                'status' => 'QUEUED',
                'attempts' => $notif->attempts + 1,
                'last_error' => null,
            ])->save();

            return $notif->fresh();
        });
    }

    public function toggleRolePermission(AdminUser $actor, int $roleId, string $permissionCode, bool $enabled, string|\DateTimeInterface|null $mfaAt): void
    {
        $this->access->require($actor, 'permissions.manage');
        abort_if(! $mfaAt || Carbon::parse($mfaAt)->lt(now()->subMinutes(10)), 403);

        DB::transaction(function () use ($actor, $roleId, $permissionCode, $enabled) {
            $role = DB::table('roles')->where('id', $roleId)->lockForUpdate()->first();
            $perm = DB::table('permissions')->where('code', $permissionCode)->lockForUpdate()->first();
            abort_unless($role && $perm, 404);
            abort_if($role->code === 'super_admin' || $perm->sa_only, 403);

            $keys = ['role_id' => $role->id, 'permission_id' => $perm->id];
            if ($enabled) {
                $scope = StaffMatrix::scope($role->code, $perm->code) ?? 'all';
                DB::table('role_permissions')->updateOrInsert($keys, ['scope' => $scope, 'updated_at' => now(), 'created_at' => now()]);
            } else {
                DB::table('role_permissions')->where($keys)->delete();
            }

            Audit::record($actor->id, 'permission.toggled', 'role', $role->code, ['permission' => $permissionCode, 'enabled' => $enabled]);
        });
    }

    private function supportProjection(AdminUser $actor): string
    {
        foreach (['product'] as $projection) {
            if ($this->access->allows($actor, 'support.investigate', ['projection' => $projection])) {
                return $projection;
            }
        }

        return 'all';
    }
}
