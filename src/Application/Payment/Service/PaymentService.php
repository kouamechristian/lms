<?php

declare(strict_types=1);

namespace App\Application\Payment\Service;

use App\Application\Payment\Gateway\PaymentGatewayInterface;
use App\Domain\Course\Entity\Course;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Payment\Entity\Payment;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\Payment\ValueObject\PaymentMethod;
use App\Domain\User\Entity\User;

final class PaymentService
{
    public function __construct(
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly PaymentRepositoryInterface    $paymentRepository,
        private readonly PaymentGatewayInterface       $gateway,
    ) {}

    /**
     * Enroll a student in a course, processing payment when required.
     *
     * @param array<string, string> $paymentData  Card fields (card_number, card_name, etc.)
     * @throws \DomainException when the student is already enrolled
     */
    public function purchase(User $student, Course $course, array $paymentData = []): PurchaseResult
    {
        $studentId = $student->getId();
        $courseId  = $course->getId();

        if ($this->enrollmentRepository->isStudentEnrolled($studentId, $courseId)) {
            throw new \DomainException('Vous êtes déjà inscrit à ce cours.');
        }

        $enrollment = Enrollment::create(
            studentId: $studentId,
            course:    $course,
            pricePaid: $course->getPrice(),
        );
        $this->enrollmentRepository->save($enrollment);

        // ── Free course ───────────────────────────────────────────────────────
        if ($course->isFree()) {
            $payment = Payment::free(
                userId:       $studentId,
                enrollmentId: $enrollment->getId(),
                courseId:     (string) $courseId,
            );
            $this->paymentRepository->save($payment);
            $enrollment->linkPayment($payment->getId());
            $this->enrollmentRepository->save($enrollment);

            return PurchaseResult::success($enrollment->getId(), $payment->getId());
        }

        // ── Paid course ───────────────────────────────────────────────────────
        $payment = Payment::initiate(
            userId:       $studentId,
            enrollmentId: $enrollment->getId(),
            courseId:     (string) $courseId,
            amount:       $course->getPrice(),
            method:       PaymentMethod::Stripe,
        );
        $this->paymentRepository->save($payment);

        $result = $this->gateway->charge($course->getPrice(), 'EUR', $paymentData);

        if ($result->success) {
            $payment->complete($result->transactionId, $result->paymentIntentId, $result->metadata);
            $enrollment->linkPayment($payment->getId());
        } else {
            $payment->fail(['error' => $result->errorMessage]);
            $enrollment->cancel();
        }

        $this->paymentRepository->save($payment);
        $this->enrollmentRepository->save($enrollment);

        return $result->success
            ? PurchaseResult::success($enrollment->getId(), $payment->getId())
            : PurchaseResult::failure($result->errorMessage ?? 'Paiement refusé.');
    }
}
