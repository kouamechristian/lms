<?php

declare(strict_types=1);

namespace App\Domain\Quiz\Entity;

use App\Domain\Course\Entity\Lesson;
use App\Domain\Quiz\ValueObject\QuestionType;
use App\Domain\Shared\Trait\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'quizzes')]
#[ORM\HasLifecycleCallbacks]
class Quiz
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\OneToOne(targetEntity: Lesson::class, inversedBy: 'quiz')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE', unique: true)]
    private Lesson $lesson;

    #[ORM\Column(type: 'string', length: 255)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    /** Minimum score (in %) to pass the quiz */
    #[ORM\Column(type: 'integer', options: ['default' => 70])]
    private int $passingScore = 70;

    /** Time limit in minutes — null = unlimited */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $timeLimitMinutes = null;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $allowRetakes = true;

    /** 0 = unlimited */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $maxAttempts = 0;

    /** Whether to shuffle questions on each attempt */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $shuffleQuestions = false;

    /** Whether to shuffle answer options */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $shuffleAnswers = false;

    /** Show correct answers after submission */
    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $showCorrectAnswers = true;

    #[ORM\OneToMany(
        targetEntity: Question::class,
        mappedBy: 'quiz',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $questions;

    #[ORM\OneToMany(targetEntity: QuizAttempt::class, mappedBy: 'quiz')]
    private Collection $attempts;

    public function __construct(Lesson $lesson, string $title, int $passingScore = 70)
    {
        $this->id           = (string) Uuid::v7();
        $this->lesson       = $lesson;
        $this->title        = $title;
        $this->passingScore = max(0, min(100, $passingScore));
        $this->questions    = new ArrayCollection();
        $this->attempts     = new ArrayCollection();
        $this->createdAt    = new \DateTimeImmutable();
    }

    // ─── Questions ────────────────────────────────────────────────────────────

    public function addQuestion(
        string $text,
        QuestionType $type,
        int $points = 1,
    ): Question {
        $position = $this->questions->count() + 1;
        $question = new Question($this, $text, $type, $position, $points);
        $this->questions->add($question);
        return $question;
    }

    public function reorderQuestions(): void
    {
        $position = 1;
        foreach ($this->questions as $q) {
            $q->reorder($position++);
        }
    }

    // ─── Scoring ──────────────────────────────────────────────────────────────

    public function getTotalPoints(): int
    {
        return array_sum($this->questions->map(fn(Question $q) => $q->getPoints())->toArray());
    }

    public function calculateScore(array $studentAnswers): float
    {
        $totalPoints   = $this->getTotalPoints();
        $earnedPoints  = 0;

        foreach ($this->questions as $question) {
            $selected = $studentAnswers[$question->getId()] ?? [];
            if (!is_array($selected)) {
                $selected = [$selected];
            }

            if ($question->validateStudentAnswer($selected)) {
                $earnedPoints += $question->getPoints();
            }
        }

        return $totalPoints > 0 ? ($earnedPoints / $totalPoints) * 100 : 0.0;
    }

    public function isPassing(float $score): bool
    {
        return $score >= $this->passingScore;
    }

    public function canAttempt(int $existingAttempts): bool
    {
        if (!$this->allowRetakes && $existingAttempts > 0) {
            return false;
        }
        return $this->maxAttempts === 0 || $existingAttempts < $this->maxAttempts;
    }

    // ─── Updates ──────────────────────────────────────────────────────────────

    public function update(
        string $title,
        ?string $description,
        int $passingScore,
        ?int $timeLimitMinutes,
        bool $allowRetakes,
        int $maxAttempts,
        bool $shuffleQuestions,
        bool $shuffleAnswers,
        bool $showCorrectAnswers,
    ): void {
        $this->title              = $title;
        $this->description        = $description;
        $this->passingScore       = max(0, min(100, $passingScore));
        $this->timeLimitMinutes   = $timeLimitMinutes;
        $this->allowRetakes       = $allowRetakes;
        $this->maxAttempts        = max(0, $maxAttempts);
        $this->shuffleQuestions   = $shuffleQuestions;
        $this->shuffleAnswers     = $shuffleAnswers;
        $this->showCorrectAnswers = $showCorrectAnswers;
        $this->touch();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string          { return $this->id; }
    public function getLesson(): Lesson      { return $this->lesson; }
    public function getTitle(): string       { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getPassingScore(): int   { return $this->passingScore; }
    public function getTimeLimitMinutes(): ?int { return $this->timeLimitMinutes; }
    public function isAllowRetakes(): bool   { return $this->allowRetakes; }
    public function getMaxAttempts(): int    { return $this->maxAttempts; }
    public function isShuffleQuestions(): bool { return $this->shuffleQuestions; }
    public function isShuffleAnswers(): bool  { return $this->shuffleAnswers; }
    public function isShowCorrectAnswers(): bool { return $this->showCorrectAnswers; }

    /** @return Collection<int, Question> */
    public function getQuestions(): Collection { return $this->questions; }

    /** @return Collection<int, QuizAttempt> */
    public function getAttempts(): Collection  { return $this->attempts; }
}
