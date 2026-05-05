<?php

declare(strict_types=1);

namespace App\Application\Payment\Gateway;

use Symfony\Component\Uid\Uuid;

/**
 * Simulated gateway for development and testing.
 *
 * Card 4242 4242 4242 4242  → success
 * Card 4000 0000 0000 0002  → card declined
 * Card 4000 0000 0000 9995  → insufficient funds
 * Card 4000 0000 0000 0069  → expired card
 * Any other number          → success
 */
final class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    private const DECLINE_CARDS = [
        '4000000000000002' => 'Carte refusée par la banque.',
        '4000000000009995' => 'Fonds insuffisants.',
        '4000000000000069' => 'Carte expirée.',
    ];

    public function charge(float $amount, string $currency, array $paymentData): GatewayResult
    {
        $cardNumber = preg_replace('/[\s-]+/', '', $paymentData['card_number'] ?? '');

        if (isset(self::DECLINE_CARDS[$cardNumber])) {
            return GatewayResult::failure(
                errorMessage: self::DECLINE_CARDS[$cardNumber],
                metadata: ['simulated' => true, 'decline_code' => 'card_declined'],
            );
        }

        return GatewayResult::success(
            transactionId:    'sim_txn_' . strtolower((string) Uuid::v4()),
            paymentIntentId:  'pi_sim_' . strtolower((string) Uuid::v4()),
            metadata: [
                'simulated' => true,
                'amount'    => $amount,
                'currency'  => strtoupper($currency),
            ],
        );
    }
}
