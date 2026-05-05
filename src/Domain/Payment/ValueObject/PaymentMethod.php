<?php

declare(strict_types=1);

namespace App\Domain\Payment\ValueObject;

enum PaymentMethod: string
{
    case Stripe  = 'stripe';
    case PayPal  = 'paypal';
    case Free    = 'free';
    case Manual  = 'manual';

    public function label(): string
    {
        return match($this) {
            self::Stripe  => 'Carte bancaire (Stripe)',
            self::PayPal  => 'PayPal',
            self::Free    => 'Gratuit',
            self::Manual  => 'Manuel / Virement',
        };
    }

    public function requiresExternalProcessing(): bool
    {
        return match($this) {
            self::Stripe, self::PayPal => true,
            self::Free, self::Manual   => false,
        };
    }
}
