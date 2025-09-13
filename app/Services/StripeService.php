<?php

namespace App\Services;

use Stripe\Stripe;
use Stripe\PaymentIntent;

class StripeService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    public function creerPaymentIntent($montant, $description = null)
    {
        return PaymentIntent::create([
            'amount' => $montant * 100, // Stripe utilise les centimes
            'currency' => 'eur',
            'description' => $description,
            'automatic_payment_methods' => [
                'enabled' => true,
            ],
        ]);
    }

    public function recupererPaymentIntent($paymentIntentId)
    {
        return PaymentIntent::retrieve($paymentIntentId);
    }

    public function confirmerPaymentIntent($paymentIntentId)
    {
        return PaymentIntent::retrieve($paymentIntentId)->confirm();
    }
}
