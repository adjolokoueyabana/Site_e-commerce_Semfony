<?php

namespace App\Service;

use Stripe\Checkout\Session;
use Stripe\StripeClient;

class StripeService
{
    private StripeClient $stripe;

    public function __construct(
        string $stripeSecretKey,
    ) {
        $this->stripe = new StripeClient($stripeSecretKey);
    }

    /**
     * Crée une session Stripe Checkout à partir du contenu du panier.
     */
    public function createCheckoutSession(
        array $cart,
        string $successUrl,
        string $cancelUrl,
        ?string $customerEmail = null,
    ): Session {
        $lineItems = [];

        foreach ($cart as $item) {
            $product = $item['product'];

            /*
             * Stripe attend les montants dans la plus petite unité
             * monétaire : pour l'euro, ce sont les centimes.
             *
             * Exemple :
             * 29,90 € => 2990
             */
            $unitAmount = (int) round(
                (float) $product->getPrice() * 100
            );

            $lineItems[] = [
                'price_data' => [
                    'currency' => 'eur',

                    'product_data' => [
                        'name' => sprintf(
                            '%s - Taille %s',
                            $product->getName(),
                            $item['size']
                        ),
                    ],

                    'unit_amount' => $unitAmount,
                ],

                'quantity' => $item['quantity'],
            ];
        }

        $sessionData = [
            'mode' => 'payment',

            'line_items' => $lineItems,

            'success_url' => $successUrl
                . '?session_id={CHECKOUT_SESSION_ID}',

            'cancel_url' => $cancelUrl,
        ];

        if ($customerEmail !== null) {
            $sessionData['customer_email'] = $customerEmail;
        }

        return $this->stripe
            ->checkout
            ->sessions
            ->create($sessionData);
    }

    /**
     * Récupère une session Stripe existante.
     */
    public function retrieveCheckoutSession(
        string $sessionId,
    ): Session {
        return $this->stripe
            ->checkout
            ->sessions
            ->retrieve($sessionId);
    }
}