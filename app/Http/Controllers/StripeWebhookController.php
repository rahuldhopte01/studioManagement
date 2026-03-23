<?php

namespace App\Http\Controllers;

use App\Services\StripeBillingService;
use App\Services\TenantSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeBillingService $stripeBillingService, TenantSubscriptionService $tenantSubscriptionService)
    {
        $event = $stripeBillingService->constructWebhookEvent(
            $request->getContent(),
            $request->header('Stripe-Signature')
        );

        if ($event->type === 'checkout.session.completed') {
            $tenantSubscriptionService->fulfillCheckout($event->data->object);
        }

        if ($event->type === 'checkout.session.async_payment_failed') {
            $tenantSubscriptionService->recordCheckoutFailure($event->data->object->toArray());
        }

        return response()->noContent(Response::HTTP_OK);
    }
}
