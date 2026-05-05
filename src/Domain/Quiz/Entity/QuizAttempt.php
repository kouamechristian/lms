<?php

declare(strict_types=1);

namespace App\Domain\Quiz\Entity;

use App\Domain\Shared\Trait\TimestampableTrait;
use App\Domain\User\ValueObject\UserId;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'quiz_attempts')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['student_id'], name: 'idx_attempt_student')]
#[ORM\Index(columns: ['is_passed'], name: 'idx_attempt_passed')]
class QuizAttempt
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: Quiz::class, inversedBy: 'attempts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Quiz $quiz;

    /** Cross-context UUID reference to User */
    #[ORM\Column(name: 'student_id', type: 'uuid')]
    private string $studentId;

    /** Percent score (0–100) */
    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, options: ['default' => '0.00'])]
    private string $score = '0.00';

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isPassed = false;

    /**
     * Stores the student's selected answer IDs per question.
     * Structure: { "questionId": ["answerId1", ...] }
     */
    #[ORM\Column(type: 'json')]
    private array $answers = [];

    /** Grader feedback for open-text questions */
    #[ORM\Column(type: 'json')]
    private array $feedback = [];

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $timeTakenSeconds = null;

    public function __construct(Quiz $quiz, UserId $studentId)
    {
        $this->id        = (string) Uuid::v7();
        $this->quiz      = $quiz;
        $this->studentId = (string) $studentId;
        $this->startedAt = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
    }

    // ─── Submission ───────────────────────────────────────────────────────────

    public function submit(array $answers): void
    {
        if ($this->completedAt !== null) {
            throw new \DomainException('This attempt has already been submitted.');
        }

        $this->answers      = $answers;
        $scoreFloat         = $this->quiz->calculateScore($answers);
        $this->score        = number_format($scoreFloat, 2, '.', '');
        $this->isPassed     = $this->quiz->isPassing($scoreFloat);
        $this->completedAt  = new \DateTimeImmutable();
        $this->timeTakenSeconds = (int) ($this->completedAt->getTimestamp() - $this->startedAt->getTimestamp());
        $this->touch();
    }

    public function addFeedback(string $questionId, string $feedback): void
    {
        $this->feedback[$questionId] = $feedback;
        $this->touch();
    }

    // ─── State ────────────────────────────────────────────────────────────────

    public function isCompleted(): bool
    {
        return $this->completedAt !== null;
    }

    public function isExpired(): bool
    {
        if ($this->quiz->getTimeLimitMinutes() === null || $this->completedAt !== null) {
            return false;
        }
        $limit = $this->quiz->getTimeLimitMinutes() * 60;
        return (time() - $this->startedAt->getTimestamp()) > $limit;
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string        { return $this->id; }
    public function getQuiz(): Quiz        { return $this->quiz; }
    public function getStudentId(): UserId { return UserId::fromString($this->studentId); }
    public function getScore(): float      { return (float) $this->score; }
    public function isPassed(): bool       { return $this->isPassed; }
    public function getAnswers(): array    { return $this->answers; }
    public function getFeedback(): array   { return $this->feedback; }
    public function getStartedAt(): \DateTimeImmutable { return $this->startedAt; }
    public function getCompletedAt(): ?\DateTimeImmutable { return $this->completedAt; }
    public function getTimeTakenSeconds(): ?int { return $this->timeTakenSeconds; }
}
