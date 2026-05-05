<?php

declare(strict_types=1);

namespace App\Domain\Quiz\Entity;

use App\Domain\Shared\Trait\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'answers')]
#[ORM\HasLifecycleCallbacks]
class Answer
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: Question::class, inversedBy: 'answers')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Question $question;

    #[ORM\Column(type: 'text')]
    private string $text;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isCorrect = false;

    /** Shown after submission to explain why this answer is correct/incorrect */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $explanation = null;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private int $position;

    public function __construct(
        Question $question,
        string $text,
        bool $isCorrect,
        int $position,
        ?string $explanation = null,
    ) {
        $this->id          = (string) Uuid::v7();
        $this->question    = $question;
        $this->text        = $text;
        $this->isCorrect   = $isCorrect;
        $this->position    = $position;
        $this->explanation = $explanation;
        $this->createdAt   = new \DateTimeImmutable();
    }

    public function update(string $text, bool $isCorrect, ?string $explanation, int $position): void
    {
        $this->text        = $text;
        $this->isCorrect   = $isCorrect;
        $this->explanation = $explanation;
        $this->position    = $position;
        $this->touch();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string           { return $this->id; }
    public function getQuestion(): Question   { return $this->question; }
    public function getText(): string         { return $this->text; }
    public function isCorrect(): bool         { return $this->isCorrect; }
    public function getExplanation(): ?string { return $this->explanation; }
    public function getPosition(): int        { return $this->position; }
}
