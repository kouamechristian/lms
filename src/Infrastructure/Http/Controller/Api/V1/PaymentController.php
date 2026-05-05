<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Domain\Payment\Entity\Payment;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\Payment\ValueObject\PaymentMethod;
use App\Domain\Payment\ValueObject\PaymentStatus;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/payments', name: 'payments_')]
final class PaymentController extends AbstractController
{
    public function __construct(
        private readonly PaymentRepositoryInterface $paymentRepository,
    ) {}

    #[Route('/my', name: 'my_payments', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function myPayments(Request $request): JsonResponse
    {
        /** @var User $user */
        $user     = $this->getUser();
        $limit    = min((int) $request->query->get('limit', 20), 100);
        $offset   = (int) $request->query->get('offset', 0);
        $payments = $this->paymentRepository->findByUser($user->getId(), $limit, $offset);

        return $this->json(array_map($this->serialize(...), $payments));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function show(string $id): JsonResponse
    {
        /** @var User $user */
        $user    = $this->getUser();
        $payment = $this->paymentRepository->findById($id);

        if ($payment === null) {
            return $this->json(['error' => 'Payment not found.'], Response::HTTP_NOT_FOUND);
        }

        // Students can only see their own payments, admins see all
        if (!$user->isAdmin() && !$payment->getUserId()->equals($user->getId())) {
            return $this->json(['error' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        return $this->json($this->serialize($payment));
    }

    /** Stripe/PayPal webhook endpoint */
    #[Route('/webhook/{provider}', name: 'webhook', methods: ['POST'])]
    public function webhook(string $provider, Request $request): JsonResponse
    {
        $payload = $request->toArray();

        // In a real app: verify signature, dispatch to appropriate handler
        match($provider) {
            'stripe' => $this->handleStripeWebhook($payload),
            'paypal' => $this->handlePaypalWebhook($payload),
            default  => null,
        };

        return $this->json(['received' => true]);
    }

    #[Route('/admin/stats', name: 'admin_stats', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminStats(Request $request): JsonResponse
    {
        $year = (int) $request->query->get('year', date('Y'));

        return $this->json([
            'year'              => $year,
            'totalRevenue'      => $this->paymentRepository->calculateRevenue(),
            'pendingCount'      => $this->paymentRepository->countByStatus(PaymentStatus::Pending),
            'completedCount'    => $this->paymentRepository->countByStatus(PaymentStatus::Completed),
            'refundedCount'     => $this->paymentRepository->countByStatus(PaymentStatus::Refunded),
            'revenueByMonth'    => $this->paymentRepository->calculateRevenueByMonth($year),
        ]);
    }

    #[Route('/{id}/refund', name: 'refund', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function refund(string $id, Request $request): JsonResponse
    {
        $payment = $this->paymentRepository->findById($id);

        if ($payment === null) {
            return $this->json(['error' => 'Payment not found.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $reason = $request->toArray()['reason'] ?? 'Remboursement administrateur';
            $payment->refund($reason);
            $this->paymentRepository->save($payment);

            return $this->json($this->serialize($payment));
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    private function handleStripeWebhook(array $payload): void
    {
        // Dispatch a StripeWebhookReceivedEvent via Messenger
    }

    private function handlePaypalWebhook(array $payload): void
    {
        // Dispatch a PayPalWebhookReceivedEvent via Messenger
    }

    private function serialize(Payment $p): array
    {
        return [
            'id'              => $p->getId(),
            'courseId'        => $p->getCourseId(),
            'amount'          => $p->getAmount(),
            'currency'        => $p->getCurrency(),
            'status'          => $p->getStatus()->value,
            'method'          => $p->getMethod()->value,
            'transactionId'   => $p->getTransactionId(),
            'couponCode'      => $p->getCouponCode(),
            'discountAmount'  => $p->getDiscountAmount(),
            'invoiceUrl'      => $p->getInvoiceUrl(),
            'paidAt'          => $p->getPaidAt()?->format(\DateTimeInterface::ATOM),
            'refundedAt'      => $p->getRefundedAt()?->format(\DateTimeInterface::ATOM),
            'createdAt'       => $p->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}
