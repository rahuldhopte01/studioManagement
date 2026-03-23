<?php

namespace App\Services;

use App\Models\Conversion;
use App\Models\NoticeBoard;
use App\Models\SeatRequest;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NotificationCenterService
{
    public function send(iterable $recipients, array $payload, ?int $actorId = null): void
    {
        $this->normalizeRecipients($recipients, $actorId)->each(function (User $user) use ($payload) {
            $user->notify(new PortalNotification($payload));
        });
    }

    public function sendForUsers(iterable $recipients, callable $payloadResolver, ?int $actorId = null): void
    {
        $this->normalizeRecipients($recipients, $actorId)->each(function (User $user) use ($payloadResolver) {
            $payload = $payloadResolver($user);
            if (!empty($payload)) {
                $user->notify(new PortalNotification($payload));
            }
        });
    }

    public function notifySeatRequestCreated(SeatRequest $seatRequest): void
    {
        $seatRequest->loadMissing(['tenant.owner', 'studioAdmin']);

        $managerName = optional($seatRequest->studioAdmin)->name ?: __('Studio Manager');
        $seatCount = (int) $seatRequest->requested_employee_seats;
        $tenant = $seatRequest->tenant;

        $this->send(
            [$tenant?->owner],
            $this->payload(
                'seat_request.created',
                __('New seat request'),
                __(':manager requested :count employee seat(s).', ['manager' => $managerName, 'count' => $seatCount]),
                route('admin.seat-requests.index'),
                SeatRequest::class,
                $seatRequest->id,
                'warning',
                [
                    'tenant_id' => $tenant?->id,
                    'requested_employee_seats' => $seatCount,
                    'studio_admin_user_id' => $seatRequest->studio_admin_user_id,
                ]
            ),
            $seatRequest->requested_by_user_id
        );

        $this->send(
            $this->platformOwners(),
            $this->payload(
                'seat_request.created',
                __('Tenant seat request pending'),
                __(':tenant has a pending seat request from :manager.', [
                    'tenant' => $tenant?->name ?: __('Tenant'),
                    'manager' => $managerName,
                ]),
                $tenant ? route('platform.tenants.show', $tenant) : route('platform.dashboard'),
                SeatRequest::class,
                $seatRequest->id,
                'warning',
                [
                    'tenant_id' => $tenant?->id,
                    'requested_employee_seats' => $seatCount,
                    'studio_admin_user_id' => $seatRequest->studio_admin_user_id,
                ]
            )
        );
    }

    public function notifySeatRequestApproved(SeatRequest $seatRequest): void
    {
        $seatRequest->loadMissing('studioAdmin');

        $this->send(
            [$seatRequest->studioAdmin],
            $this->payload(
                'seat_request.approved',
                __('Seat request approved'),
                __('Your request for :count employee seat(s) was approved.', [
                    'count' => (int) $seatRequest->requested_employee_seats,
                ]),
                route('admin.seat-requests.mine'),
                SeatRequest::class,
                $seatRequest->id,
                'success',
                [
                    'requested_employee_seats' => (int) $seatRequest->requested_employee_seats,
                    'review_notes' => $seatRequest->review_notes,
                ]
            ),
            $seatRequest->reviewed_by_user_id
        );
    }

    public function notifySeatRequestRejected(SeatRequest $seatRequest): void
    {
        $seatRequest->loadMissing('studioAdmin');

        $this->send(
            [$seatRequest->studioAdmin],
            $this->payload(
                'seat_request.rejected',
                __('Seat request rejected'),
                __('Your request for :count employee seat(s) was rejected.', [
                    'count' => (int) $seatRequest->requested_employee_seats,
                ]),
                route('admin.seat-requests.mine'),
                SeatRequest::class,
                $seatRequest->id,
                'danger',
                [
                    'requested_employee_seats' => (int) $seatRequest->requested_employee_seats,
                    'review_notes' => $seatRequest->review_notes,
                ]
            ),
            $seatRequest->reviewed_by_user_id
        );
    }

    public function notifyTicketAssignmentChanged(Ticket $ticket, array $assignmentSummary, ?User $actor = null): void
    {
        $ticket->loadMissing(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'studio']);
        $managerNames = $ticket->assignedManagers->pluck('name')->filter()->values()->all();
        $employeeNames = $ticket->assignedEmployees->pluck('name')->filter()->values()->all();

        $this->send(
            $this->ticketRecipients($ticket, true),
            $this->payload(
                'ticket.assignment_changed',
                __('Ticket assignment updated'),
                __(':ticket is now assigned to :managers.', [
                    'ticket' => $this->ticketLabel($ticket),
                    'managers' => $this->implodeNames($managerNames),
                ]),
                $this->ticketActionUrl($ticket),
                Ticket::class,
                $ticket->id,
                'info',
                [
                    'primary_manager_id' => $assignmentSummary['primary_manager_id'] ?? $ticket->is_assign,
                    'manager_assignee_ids' => $assignmentSummary['new_manager_ids'] ?? [],
                    'employee_assignee_ids' => $assignmentSummary['new_employee_ids'] ?? [],
                    'manager_names' => $managerNames,
                    'employee_names' => $employeeNames,
                    'studio_id' => $ticket->studio_id,
                ]
            ),
            $actor?->id
        );
    }

    public function notifyTicketReply(Ticket $ticket, Conversion $conversion, ?User $actor = null): void
    {
        $ticket->loadMissing(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy']);
        $actorName = $actor?->name ?: __('A team member');

        $this->send(
            $this->ticketRecipients($ticket, true),
            $this->payload(
                'ticket.reply_added',
                __('New reply on assigned ticket'),
                __(':actor replied on :ticket.', [
                    'actor' => $actorName,
                    'ticket' => $this->ticketLabel($ticket),
                ]),
                $this->ticketActionUrl($ticket),
                Ticket::class,
                $ticket->id,
                'info',
                [
                    'reply_id' => $conversion->id,
                    'sender_id' => $conversion->sender,
                    'status' => $ticket->status,
                ]
            ),
            $actor?->id
        );
    }

    public function notifyTicketStatusChanged(Ticket $ticket, string $oldStatus, string $newStatus, ?User $actor = null): void
    {
        $ticket->loadMissing(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy']);

        $this->send(
            $this->ticketRecipients($ticket, true),
            $this->payload(
                'ticket.status_changed',
                __('Ticket status changed'),
                __(':ticket moved from :old to :new.', [
                    'ticket' => $this->ticketLabel($ticket),
                    'old' => $oldStatus,
                    'new' => $newStatus,
                ]),
                $this->ticketActionUrl($ticket),
                Ticket::class,
                $ticket->id,
                $newStatus === 'Escalated' ? 'warning' : 'info',
                [
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ]
            ),
            $actor?->id
        );
    }

    public function notifyTicketEscalated(Ticket $ticket, ?User $actor = null): void
    {
        $ticket->loadMissing(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'tenant.owner']);
        $tenantOwner = optional($ticket->tenant)->owner;

        $this->send(
            array_merge(
                $this->ticketRecipients($ticket, true)->all(),
                [$tenantOwner]
            ),
            $this->payload(
                'ticket.escalated',
                __('Ticket escalated'),
                __(':ticket was escalated and needs attention.', [
                    'ticket' => $this->ticketLabel($ticket),
                ]),
                $this->ticketActionUrl($ticket),
                Ticket::class,
                $ticket->id,
                'warning',
                [
                    'status' => $ticket->status,
                    'escalated_by_user_id' => $ticket->escalated_by_user_id,
                ]
            ),
            $actor?->id
        );
    }

    public function notifyBillingCheckoutPaid(Tenant $tenant, TenantSubscription $subscription, SubscriptionTransaction $transaction): void
    {
        $tenant->loadMissing('owner');
        $planName = optional($subscription->plan)->name ?: __('Subscription');

        $this->send(
            [$tenant->owner],
            $this->payload(
                'billing.transaction_paid',
                __('Subscription payment successful'),
                __('Your tenant is now on :plan.', ['plan' => $planName]),
                route('admin.billing.index'),
                TenantSubscription::class,
                $subscription->id,
                'success',
                [
                    'tenant_id' => $tenant->id,
                    'plan_id' => $subscription->plan_id,
                    'transaction_id' => $transaction->id,
                    'amount' => (float) $transaction->amount,
                ]
            )
        );

        $this->send(
            $this->platformOwners(),
            $this->payload(
                'billing.transaction_paid',
                __('Tenant checkout completed'),
                __(':tenant completed checkout for :plan.', [
                    'tenant' => $tenant->name,
                    'plan' => $planName,
                ]),
                route('platform.tenants.show', $tenant),
                TenantSubscription::class,
                $subscription->id,
                'success',
                [
                    'tenant_id' => $tenant->id,
                    'plan_id' => $subscription->plan_id,
                    'transaction_id' => $transaction->id,
                    'amount' => (float) $transaction->amount,
                ]
            )
        );
    }

    public function notifyBillingCheckoutFailed(?Tenant $tenant, array $payload = []): void
    {
        if (!$tenant) {
            return;
        }

        $tenant->loadMissing('owner');

        $this->send(
            [$tenant->owner],
            $this->payload(
                'billing.transaction_failed',
                __('Subscription payment failed'),
                __('The latest billing attempt for :tenant was not completed.', [
                    'tenant' => $tenant->name,
                ]),
                route('admin.billing.index'),
                Tenant::class,
                $tenant->id,
                'danger',
                [
                    'tenant_id' => $tenant->id,
                    'payload' => $payload,
                ]
            )
        );

        $this->send(
            $this->platformOwners(),
            $this->payload(
                'billing.transaction_failed',
                __('Tenant billing failed'),
                __(':tenant has a failed billing event requiring review.', [
                    'tenant' => $tenant->name,
                ]),
                route('platform.tenants.show', $tenant),
                Tenant::class,
                $tenant->id,
                'danger',
                [
                    'tenant_id' => $tenant->id,
                    'payload' => $payload,
                ]
            )
        );
    }

    public function notifyLifecycleReminder(Tenant $tenant, string $type): void
    {
        $tenant->loadMissing(['owner', 'activeSubscription']);

        $tenantOwnerPayload = match ($type) {
            'trial_expiring' => $this->payload(
                'subscription.trial_expiring',
                __('Trial expiring soon'),
                __('Your trial for :tenant is expiring soon.', ['tenant' => $tenant->name]),
                route('admin.billing.index'),
                Tenant::class,
                $tenant->id,
                'warning',
                ['tenant_id' => $tenant->id]
            ),
            'renewal_due' => $this->payload(
                'subscription.renewal_due',
                __('Renewal due soon'),
                __('Your paid subscription for :tenant renews soon.', ['tenant' => $tenant->name]),
                route('admin.billing.index'),
                TenantSubscription::class,
                optional($tenant->activeSubscription)->id,
                'info',
                ['tenant_id' => $tenant->id]
            ),
            'subscription_suspended' => $this->payload(
                'subscription.suspended',
                __('Subscription suspended'),
                __('Your tenant subscription is currently suspended.'),
                route('admin.billing.index'),
                Tenant::class,
                $tenant->id,
                'danger',
                ['tenant_id' => $tenant->id]
            ),
            default => null,
        };

        $platformPayload = match ($type) {
            'trial_expiring' => $this->payload(
                'subscription.trial_expiring',
                __('Tenant trial expiring'),
                __(':tenant has a trial that expires soon.', ['tenant' => $tenant->name]),
                route('platform.tenants.show', $tenant),
                Tenant::class,
                $tenant->id,
                'warning',
                ['tenant_id' => $tenant->id]
            ),
            'renewal_due' => $this->payload(
                'subscription.renewal_due',
                __('Tenant renewal due'),
                __(':tenant has a subscription renewing soon.', ['tenant' => $tenant->name]),
                route('platform.tenants.show', $tenant),
                TenantSubscription::class,
                optional($tenant->activeSubscription)->id,
                'info',
                ['tenant_id' => $tenant->id]
            ),
            'subscription_suspended' => $this->payload(
                'subscription.suspended',
                __('Tenant suspended'),
                __(':tenant is currently suspended.', ['tenant' => $tenant->name]),
                route('platform.tenants.show', $tenant),
                Tenant::class,
                $tenant->id,
                'danger',
                ['tenant_id' => $tenant->id]
            ),
            default => null,
        };

        if ($tenantOwnerPayload) {
            $this->send([$tenant->owner], $tenantOwnerPayload);
        }

        if ($platformPayload) {
            $this->send($this->platformOwners(), $platformPayload);
        }
    }

    public function notifyNewUserInviteCreated(User $user): void
    {
        if (!$user->is_enable_login) {
            return;
        }

        $this->send(
            [$user],
            $this->payload(
                'user.invite_created',
                __('Your account is ready'),
                __('Your portal account has been created. Sign in to get started.'),
                route('login'),
                User::class,
                $user->id,
                'success',
                [
                    'tenant_id' => $user->tenant_id,
                    'role' => $user->type,
                ]
            )
        );
    }

    public function notifyNoticeBoardPublished(NoticeBoard $noticeBoard): void
    {
        $noticeBoard->loadMissing('studios');
        $studioIds = $noticeBoard->studios->pluck('id')->all();
        if (empty($studioIds)) {
            return;
        }

        $recipients = User::query()
            ->where('tenant_id', $noticeBoard->tenant_id)
            ->where('is_enable_login', 1)
            ->whereIn('studio_id', $studioIds)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, User::ROLE_EMPLOYEE, 'agent', 'customer'])
            ->get();

        $this->send(
            $recipients,
            $this->payload(
                'notice_board.published',
                __('New notice published'),
                __('A new notice, ":title", was published for your studio.', [
                    'title' => Str::limit($noticeBoard->title, 60),
                ]),
                route('admin.notice-board.index'),
                NoticeBoard::class,
                $noticeBoard->id,
                'info',
                [
                    'title' => $noticeBoard->title,
                    'studio_ids' => $studioIds,
                    'publish_date' => optional($noticeBoard->publish_date)->toDateString(),
                ]
            ),
            $noticeBoard->created_by
        );
    }

    protected function platformOwners(): EloquentCollection
    {
        return User::query()
            ->where('type', User::ROLE_PLATFORM_OWNER)
            ->where('is_enable_login', 1)
            ->get();
    }

    protected function ticketRecipients(Ticket $ticket, bool $includeCreator = true): Collection
    {
        $ticket->loadMissing(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'getAgentDetails']);

        $recipients = collect()
            ->merge($ticket->assignedManagers)
            ->merge($ticket->assignedEmployees);

        if ($includeCreator && $ticket->getTicketCreatedBy instanceof User) {
            $recipients->push($ticket->getTicketCreatedBy);
        }

        if ($ticket->getAgentDetails instanceof User) {
            $recipients->push($ticket->getAgentDetails);
        }

        return $recipients
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id')
            ->values();
    }

    protected function normalizeRecipients(iterable $recipients, ?int $actorId = null): Collection
    {
        return collect($recipients)
            ->flatten()
            ->filter(fn ($user) => $user instanceof User)
            ->filter(fn (User $user) => (int) $user->is_enable_login === 1)
            ->reject(fn (User $user) => $actorId && (int) $user->id === (int) $actorId)
            ->unique('id')
            ->values();
    }

    protected function payload(
        string $type,
        string $title,
        string $message,
        ?string $actionUrl,
        ?string $entityType,
        mixed $entityId,
        string $level = 'info',
        array $context = []
    ): array {
        return [
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'level' => $level,
            'context' => $context,
        ];
    }

    protected function ticketActionUrl(Ticket $ticket): string
    {
        return route('admin.new.chat', ['ticket_id' => $ticket->id]);
    }

    protected function ticketLabel(Ticket $ticket): string
    {
        return '#' . ($ticket->ticket_id ?: $ticket->id);
    }

    protected function implodeNames(array $names): string
    {
        $names = array_values(array_filter($names));
        if (empty($names)) {
            return __('the assigned team');
        }

        return collect($names)->take(3)->implode(', ');
    }
}
