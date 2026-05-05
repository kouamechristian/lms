<?php

declare(strict_types=1);

namespace App\Application\Payment\Gateway;

interface PaymentGatewayInterface
{
    /**
     * Charge the customer.
     *
     * @param array<string, string> $paymentData  Card/provider-specific fields
     */
    public function charge(float $amount, string $currency, array $paymentData): GatewayResult;
}
