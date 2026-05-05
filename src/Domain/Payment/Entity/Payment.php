<?php

declare(strict_types=1);

namespace App\Domain\Payment\Entity;

use App\Domain\Payment\ValueObject\PaymentMethod;
use App\Domain\Payment\ValueObject\PaymentStatus;
use App\Domain\Shared\Trait\TimestampableTrait;
use App\Domain\User\ValueObject\UserId;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'payments')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['user_id'], name: 'idx_payment_user')]
#[ORM\Index(columns: ['status'], name: 'idx_payment_status')]
#[ORM\Index(columns: ['transaction_id'], name: 'idx_payment_transaction')]
class Payment
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    /** Cross-context UUID reference to User */
    #[ORM\Column(name: 'user_id', type: 'uuid')]
    private string $userId;

    /** Cross-context UUID reference to Enrollment */
    #[ORM\Column(name: 'enrollment_id', type: 'uuid', unique: true)]
    private string $enrollmentId;

    /** Cross-context UUID reference to Course */
    #[ORM\Column(name: 'course_id', type: 'uuid')]
    private string $courseId;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $amount;

    #[ORM\Column(type: 'string', length: 3, options: ['default' => 'EUR'])]
    private string $currency = 'EUR';

    #[ORM\Column(type: 'string', length: 50, enumType: PaymentStatus::class)]
    private PaymentStatus $status;

    #[ORM\Column(type: 'string', length: 50, enumType: PaymentMethod::class)]
    private PaymentMethod $method;

    /** External transaction ID (Stripe charge ID, PayPal transaction ID…) */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $transactionId = null;

    /** Stripe payment_intent_id for refunds / dispute management */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $paymentIntentId = null;

    /** Raw provider webhook / API response for audit */
    #[ORM\Column(type: 'json')]
    private array $metadata = [];

    /** Coupon code applied, if any */
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $couponCode = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, options: ['default' => '0.00'])]
    private string $discountAmount = '0.00';

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $invoiceUrl = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $refundedAt = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $refundReason = null;

    private function __construct(
        string $userId,
        string $enrollmentId,
        string $courseId,
        float $amount,
        string $currency,
        PaymentMethod $method,
    ) {
        $this->id           = (string) Uuid::v7();
        $this->userId       = $userId;
        $this->enrollmentId = $enrollmentId;
        $this->courseId     = $courseId;
        $this->amount       = number_format($amount, 2, '.', '');
        $this->currency     = strtoupper($currency);
        $this->method       = $method;
        $this->status       = PaymentStatus::Pending;
        $this->createdAt    = new \DateTimeImmutable();
    }

    public static function initiate(
        UserId $userId,
        string $enrollmentId,
        string $courseId,
        float $amount,
        PaymentMethod $method,
        string $currency = 'EUR',
    ): self {
        return new self(
            userId: (string) $userId,
            enrollmentId: $enrollmentId,
            courseId: $courseId,
            amount: $amount,
            currency: $currency,
            method: $method,
        );
    }

    public static function free(UserId $userId, string $enrollmentId, string $courseId): self
    {
        $payment         = new self((string) $userId, $enrollmentId, $courseId, 0.00, 'EUR', PaymentMethod::Free);
        $payment->status = PaymentStatus::Completed;
        $payment->paidAt = new \DateTimeImmutable();
        return $payment;
    }

    // ─── State transitions ────────────────────────────────────────────────────

    public function complete(string $transactionId, ?string $paymentIntentId = null, array $metadata = []): void
    {
        if ($this->status !== PaymentStatus::Pending) {
            throw new \DomainException("Cannot complete a payment with status '{$this->status->label()}'.");
        }
        $this->status          = PaymentStatus::Completed;
        $this->transactionId   = $transactionId;
        $this->paymentIntentId = $paymentIntentId;
        $this->metadata        = $metadata;
        $this->paidAt          = new \DateTimeImmutable();
        $this->touch();
    }

    public function fail(array $metadata = []): void
    {
        $this->status   = PaymentStatus::Failed;
        $this->metadata = array_merge($this->metadata, $metadata);
        $this->touch();
    }

    public function refund(string $reason): void
    {
        if (!$this->status->canBeRefunded()) {
            throw new \DomainException("Cannot refund a payment with status '{$this->status->label()}'.");
        }
        $this->status        = PaymentStatus::Refunded;
        $this->refundedAt    = new \DateTimeImmutable();
        $this->refundReason  = $reason;
        $this->touch();
    }

    public function cancel(): void
    {
        if ($this->status->isTerminal()) {
            throw new \DomainException("Cannot cancel a terminal payment.");
        }
        $this->status = PaymentStatus::Cancelled;
        $this->touch();
    }

    public function applyCoupon(string $couponCode, float $discountAmount): void
    {
        $this->couponCode      = $couponCode;
        $this->discountAmount  = number_format($discountAmount, 2, '.', '');
        $newAmount             = max(0, (float) $this->amount - $discountAmount);
        $this->amount          = number_format($newAmount, 2, '.', '');
        $this->touch();
    }

    public function setInvoiceUrl(string $url): void
    {
        $this->invoiceUrl = $url;
        $this->touch();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string              { return $this->id; }
    public function getUserId(): UserId          { return UserId::fromString($this->userId); }
    public function getEnrollmentId(): string    { return $this->enrollmentId; }
    public function getCourseId(): string        { return $this->courseId; }
    public function getAmount(): float           { return (float) $this->amount; }
    public function getCurrency(): string        { return $this->currency; }
    public function getStatus(): PaymentStatus   { return $this->status; }
    public function getMethod(): PaymentMethod   { return $this->method; }
    public function getTransactionId(): ?string  { return $this->transactionId; }
    public function getPaymentIntentId(): ?string { return $this->paymentIntentId; }
    public function getMetadata(): array         { return $this->metadata; }
    public function getCouponCode(): ?string     { return $this->couponCode; }
    public function getDiscountAmount(): float   { return (float) $this->discountAmount; }
    public function getInvoiceUrl(): ?string     { return $this->invoiceUrl; }
    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function getRefundedAt(): ?\DateTimeImmutable { return $this->refundedAt; }
    public function getRefundReason(): ?string   { return $this->refundReason; }
    public function isCompleted(): bool          { return $this->status === PaymentStatus::Completed; }
}
