<?php

namespace App\Http\Middleware;

use App\Services\TenantSyncService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalSessionIsValid
{
    public function __construct(protected TenantSyncService $tenantSyncService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        if ((int) $user->is_enable_login !== 1 && !$user->isSuperAdmin() && !$user->isPlatformOwner()) {
            return $this->logoutWithMessage($request, __('Your session is no longer valid because your account has been disabled.'));
        }

        if (!portalRoleName($user)) {
            return $this->logoutWithMessage($request, __('Your session is no longer valid because your role configuration is incomplete.'));
        }

        if (!$user->isPlatformOwner() && ($tenant = currentTenant($user))) {
            $tenant = $this->tenantSyncService->sync($tenant);
            $routeName = optional($request->route())->getName();

            if (tenantIsSuspended($tenant)) {
                if ($user->isSuperAdmin()) {
                    if (!canAccessSuspendedTenantOwnerRoute($routeName)) {
                        logPortalAccessFailure('tenant_suspended_owner_redirect', $user, ['route_name' => $routeName]);

                        return redirect()
                            ->route('admin.billing.index')
                            ->with('warning', __('Your trial has expired or your subscription is suspended. Choose a plan to reactivate your tenant.'));
                    }
                } else {
                    return $this->logoutWithMessage(
                        $request,
                        __('Your account is temporarily blocked because your tenant trial has expired. Please contact your tenant owner to activate the subscription.')
                    );
                }
            }
        }

        $routeName = optional($request->route())->getName();

        if (!$routeName) {
            return $next($request);
        }

        $requiresPortalAccessCheck = str_starts_with($routeName, 'platform.')
            || in_array($routeName, [
                'admin.dashboard',
                'admin.new.chat',
                'admin.seat-requests.index',
                'admin.seat-requests.mine',
            ], true);

        if ($requiresPortalAccessCheck && !canAccessPortalRoute($routeName, $user)) {
            logPortalAccessFailure('route_not_accessible', $user, ['route_name' => $routeName]);
            abort(403, 'Permission Denied.');
        }

        return $next($request);
    }

    private function logoutWithMessage(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', $message);
    }
}
