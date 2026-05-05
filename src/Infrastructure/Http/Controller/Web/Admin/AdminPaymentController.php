<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Admin;

use App\Domain\Payment\Entity\Payment;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\Payment\ValueObject\PaymentStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/payments')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPaymentController extends AbstractController
{
    private const PAGE_SIZE = 25;

    public function __construct(
        private readonly PaymentRepositoryInterface $paymentRepository,
    ) {}

    #[Route('', name: 'admin_payments_list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $page   = max(1, $request->query->getInt('page', 1));
        $status = $request->query->getString('status');

        if ($status !== '') {
            $statusEnum = PaymentStatus::tryFrom($status);
            $payments   = $statusEnum ? $this->paymentRepository->findByStatus($statusEnum) : [];
            $total      = count($payments);
        } else {
            $total    = $this->paymentRepository->countAll();
            $payments = $this->paymentRepository->findAll(self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE);
        }

        return $this->render('admin/payments/index.html.twig', [
            'payments'     => $payments,
            'total'        => $total,
            'page'         => $page,
            'pageSize'     => self::PAGE_SIZE,
            'pages'        => max(1, (int) ceil($total / self::PAGE_SIZE)),
            'statusFilter' => $status,
            'stats' => [
                'total'     => $this->paymentRepository->countAll(),
                'completed' => $this->paymentRepository->countByStatus(PaymentStatus::Completed),
                'pending'   => $this->paymentRepository->countByStatus(PaymentStatus::Pending),
                'failed'    => $this->paymentRepository->countByStatus(PaymentStatus::Failed),
                'refunded'  => $this->paymentRepository->countByStatus(PaymentStatus::Refunded),
                'revenue'   => $this->paymentRepository->calculateRevenue(),
            ],
        ]);
    }

    #[Route('/{id}/refund', name: 'admin_payments_refund', methods: ['POST'])]
    public function refund(string $id, Request $request): Response
    {
        $this->validateCsrf('admin_refund_' . $id, $request);
        $payment = $this->findPayment($id);
        $reason  = trim($request->request->getString('reason', 'Remboursement administratif'));

        try {
            $payment->refund($reason ?: 'Remboursement administratif');
            $this->paymentRepository->save($payment);
            $this->addFlash('success', "Paiement {$payment->getId()} remboursé.");
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_payments_list');
    }

    private function findPayment(string $id): Payment
    {
        $payment = $this->paymentRepository->findById($id);
        if ($payment === null) {
            throw $this->createNotFoundException('Paiement introuvable.');
        }
        return $payment;
    }

    private function validateCsrf(string $tokenId, Request $request): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
