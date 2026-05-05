<?php

declare(strict_types=1);

namespace App\Domain\Enrollment\Entity;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\ValueObject\EnrollmentStatus;
use App\Domain\Shared\Trait\TimestampableTrait;
use App\Domain\User\ValueObject\UserId;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'enrollments')]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'unique_enrollment', columns: ['student_id', 'course_id'])]
#[ORM\Index(columns: ['student_id'], name: 'idx_enrollment_student')]
#[ORM\Index(columns: ['status'], name: 'idx_enrollment_status')]
class Enrollment
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    /** Cross-context reference to User */
    #[ORM\Column(name: 'student_id', type: 'uuid')]
    private string $studentId;

    /** ORM relation — Enrollment belongs to Course (same bounded context) */
    #[ORM\ManyToOne(targetEntity: Course::class, inversedBy: 'enrollments')]
    #[ORM\JoinColumn(name: 'course_id', nullable: false, onDelete: 'RESTRICT')]
    private Course $course;

    #[ORM\Column(type: 'string', length: 50, enumType: EnrollmentStatus::class)]
    private EnrollmentStatus $status;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, options: ['default' => '0.00'])]
    private string $pricePaid = '0.00';

    /** UUID of the associated Payment — stored as string (cross-context) */
    #[ORM\Column(name: 'payment_id', type: 'uuid', nullable: true)]
    private ?string $paymentId = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $progressPercent = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $enrolledAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastAccessedAt = null;

    /** URL to the completion certificate, generated after 100% */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $certificateUrl = null;

    private function __construct(
        string $studentId,
        Course $course,
        float $pricePaid,
        ?\DateTimeImmutable $expiresAt,
    ) {
        $this->id          = (string) Uuid::v7();
        $this->studentId   = $studentId;
        $this->course      = $course;
        $this->status      = EnrollmentStatus::Active;
        $this->pricePaid   = number_format($pricePaid, 2, '.', '');
        $this->expiresAt   = $expiresAt;
        $this->enrolledAt  = new \DateTimeImmutable();
        $this->createdAt   = new \DateTimeImmutable();
    }

    public static function create(
        UserId $studentId,
        Course $course,
        float $pricePaid = 0.0,
        ?\DateTimeImmutable $expiresAt = null,
    ): self {
        return new self(
            studentId: (string) $studentId,
            course: $course,
            pricePaid: $pricePaid,
            expiresAt: $expiresAt,
        );
    }

    // ─── Progress ─────────────────────────────────────────────────────────────

    public function updateProgress(int $percent): void
    {
        if ($percent < 0 || $percent > 100) {
            throw new \InvalidArgumentException('Progress must be between 0 and 100.');
        }
        if ($this->status->isTerminal()) {
            throw new \DomainException('Cannot update progress on a terminal enrollment.');
        }

        $this->progressPercent  = $percent;
        $this->lastAccessedAt   = new \DateTimeImmutable();

        if ($percent === 100 && $this->status === EnrollmentStatus::Active) {
            $this->complete();
        }

        $this->touch();
    }

    public function recordAccess(): void
    {
        $this->lastAccessedAt = new \DateTimeImmutable();
        $this->touch();
    }

    // ─── Lifecycle ────────────────────────────────────────────────────────────

    private function complete(): void
    {
        $this->status      = EnrollmentStatus::Completed;
        $this->completedAt = new \DateTimeImmutable();
    }

    public function cancel(): void
    {
        if ($this->status->isTerminal()) {
            throw new \DomainException("Cannot cancel an enrollment with status '{$this->status->label()}'.");
        }
        $this->status = EnrollmentStatus::Cancelled;
        $this->touch();
    }

    public function markExpired(): void
    {
        if ($this->status !== EnrollmentStatus::Active) {
            return;
        }
        $this->status = EnrollmentStatus::Expired;
        $this->touch();
    }

    // ─── Payment ──────────────────────────────────────────────────────────────

    public function linkPayment(string $paymentId): void
    {
        $this->paymentId = $paymentId;
        $this->touch();
    }

    // ─── Certificate ──────────────────────────────────────────────────────────

    public function issueCertificate(string $certificateUrl): void
    {
        if ($this->status !== EnrollmentStatus::Completed) {
            throw new \DomainException('Certificate can only be issued for completed enrollments.');
        }
        $this->certificateUrl = $certificateUrl;
        $this->touch();
    }

    // ─── Computed ─────────────────────────────────────────────────────────────

    public function isExpired(): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }
        return $this->expiresAt < new \DateTimeImmutable();
    }

    public function hasCertificate(): bool { return $this->certificateUrl !== null; }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string                 { return $this->id; }
    public function getStudentId(): UserId          { return UserId::fromString($this->studentId); }
    public function getCourse(): Course             { return $this->course; }
    public function getCourseId(): CourseId         { return $this->course->getId(); }
    public function getStatus(): EnrollmentStatus   { return $this->status; }
    public function getPricePaid(): float           { return (float) $this->pricePaid; }
    public function getPaymentId(): ?string         { return $this->paymentId; }
    public function getProgressPercent(): int       { return $this->progressPercent; }
    public function getEnrolledAt(): \DateTimeImmutable { return $this->enrolledAt; }
    public function getCompletedAt(): ?\DateTimeImmutable { return $this->completedAt; }
    public function getExpiresAt(): ?\DateTimeImmutable   { return $this->expiresAt; }
    public function getLastAccessedAt(): ?\DateTimeImmutable { return $this->lastAccessedAt; }
    public function getCertificateUrl(): ?string    { return $this->certificateUrl; }
}
