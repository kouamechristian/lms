<?php

declare(strict_types=1);

namespace App\Domain\Quiz\Entity;

use App\Domain\Quiz\ValueObject\QuestionType;
use App\Domain\Shared\Trait\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'questions')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['position'], name: 'idx_question_position')]
class Question
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: Quiz::class, inversedBy: 'questions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Quiz $quiz;

    #[ORM\Column(type: 'text')]
    private string $text;

    #[ORM\Column(type: 'string', length: 30, enumType: QuestionType::class)]
    private QuestionType $type;

    /** Shown after submission to explain the correct answer */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $explanation = null;

    /** Illustration image for the question */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private int $points = 1;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private int $position;

    #[ORM\OneToMany(
        targetEntity: Answer::class,
        mappedBy: 'question',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $answers;

    public function __construct(Quiz $quiz, string $text, QuestionType $type, int $position, int $points = 1)
    {
        $this->id        = (string) Uuid::v7();
        $this->quiz      = $quiz;
        $this->text      = $text;
        $this->type      = $type;
        $this->position  = $position;
        $this->points    = max(1, $points);
        $this->answers   = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    // ─── Answers ──────────────────────────────────────────────────────────────

    public function addAnswer(string $text, bool $isCorrect, ?string $explanation = null): Answer
    {
        $position = $this->answers->count() + 1;
        $answer   = new Answer($this, $text, $isCorrect, $position, $explanation);
        $this->answers->add($answer);
        return $answer;
    }

    public function getCorrectAnswers(): Collection
    {
        return $this->answers->filter(fn(Answer $a) => $a->isCorrect());
    }

    public function validateStudentAnswer(array $selectedAnswerIds): bool
    {
        if (!$this->type->hasAutomaticCorrection()) {
            return false;
        }

        $correctIds = $this->getCorrectAnswers()->map(fn(Answer $a) => $a->getId())->toArray();
        sort($correctIds);
        sort($selectedAnswerIds);

        return $correctIds === $selectedAnswerIds;
    }

    // ─── Updates ──────────────────────────────────────────────────────────────

    public function update(
        string $text,
        QuestionType $type,
        ?string $explanation,
        int $points,
        int $position,
    ): void {
        $this->text        = $text;
        $this->type        = $type;
        $this->explanation = $explanation;
        $this->points      = max(1, $points);
        $this->position    = $position;
        $this->touch();
    }

    public function reorder(int $position): void
    {
        $this->position = $position;
        $this->touch();
    }

    public function setImageUrl(?string $url): void
    {
        $this->imageUrl = $url;
        $this->touch();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string           { return $this->id; }
    public function getQuiz(): Quiz           { return $this->quiz; }
    public function getText(): string         { return $this->text; }
    public function getType(): QuestionType   { return $this->type; }
    public function getExplanation(): ?string { return $this->explanation; }
    public function getImageUrl(): ?string    { return $this->imageUrl; }
    public function getPoints(): int          { return $this->points; }
    public function getPosition(): int        { return $this->position; }

    /** @return Collection<int, Answer> */
    public function getAnswers(): Collection { return $this->answers; }
}
