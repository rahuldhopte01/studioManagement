<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\SubscriptionRequest;
use App\Models\Tenant;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeBillingService
{
    public function createCheckoutSession(Tenant $tenant, Plan $plan, ?SubscriptionRequest $subscriptionRequest = null): Session
    {
        Stripe::setApiKey(platformStripeSettings()['secret']);

        return Session::create([
            'mode' => 'subscription',
            'customer_email' => optional($tenant->owner)->email,
            'line_items' => [[
                'price' => $plan->stripe_price_id,
                'quantity' => 1,
            ]],
            'success_url' => route('admin.billing.index', ['checkout' => 'success']),
            'cancel_url' => route('admin.billing.index', ['checkout' => 'cancelled']),
            'metadata' => array_filter([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'subscription_request_id' => optional($subscriptionRequest)->id,
                'seat_request_id' => optional($subscriptionRequest)->seat_request_id,
            ], fn ($value) => !is_null($value) && $value !== ''),
        ]);
    }

    public function constructWebhookEvent(string $payload, ?string $signature = null): Event
    {
        $stripeSettings = platformStripeSettings();

        Stripe::setApiKey($stripeSettings['secret']);
        $secret = $stripeSettings['webhook_secret'];

        if ($secret !== '' && $signature) {
            return Webhook::constructEvent($payload, $signature, $secret);
        }

        return Event::constructFrom(json_decode($payload, true));
    }
}
