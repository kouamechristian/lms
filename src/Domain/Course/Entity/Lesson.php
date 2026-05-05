<?php

declare(strict_types=1);

namespace App\Domain\Course\Entity;

use App\Domain\Quiz\Entity\Quiz;
use App\Domain\Shared\Trait\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'lessons')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['position'], name: 'idx_lesson_position')]
#[ORM\Index(columns: ['type'], name: 'idx_lesson_type')]
class Lesson
{
    use TimestampableTrait;

    public const TYPE_VIDEO      = 'video';
    public const TYPE_TEXT       = 'text';
    public const TYPE_QUIZ       = 'quiz';
    public const TYPE_ASSIGNMENT = 'assignment';
    public const TYPE_LIVE       = 'live';

    public const ALLOWED_TYPES = [
        self::TYPE_VIDEO,
        self::TYPE_TEXT,
        self::TYPE_QUIZ,
        self::TYPE_ASSIGNMENT,
        self::TYPE_LIVE,
    ];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: Module::class, inversedBy: 'lessons')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Module $module;

    #[ORM\Column(type: 'string', length: 255)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;

    #[ORM\Column(type: 'string', length: 30)]
    private string $type;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $videoUrl = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $videoProvider = null;  // youtube | vimeo | bunny | self-hosted

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $videoExternalId = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $durationMinutes = 0;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private int $position;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isFree = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isPublished = false;

    /** Downloadable resources attached to the lesson */
    #[ORM\Column(type: 'json')]
    private array $attachments = [];

    /** OneToOne — a lesson of type "quiz" links to a Quiz aggregate */
    #[ORM\OneToOne(targetEntity: Quiz::class, mappedBy: 'lesson', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private ?Quiz $quiz = null;

    public function __construct(
        Module $module,
        string $title,
        string $type,
        int $position,
        ?string $content = null,
        ?string $videoUrl = null,
        int $durationMinutes = 0,
    ) {
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid lesson type: {$type}");
        }

        $this->id              = (string) Uuid::v7();
        $this->module          = $module;
        $this->title           = $title;
        $this->type            = $type;
        $this->position        = $position;
        $this->content         = $content;
        $this->videoUrl        = $videoUrl;
        $this->durationMinutes = $durationMinutes;
        $this->createdAt       = new \DateTimeImmutable();
    }

    // ─── Updates ──────────────────────────────────────────────────────────────

    public function update(
        string $title,
        ?string $content,
        ?string $videoUrl,
        int $durationMinutes,
        ?string $videoProvider = null,
        ?string $videoExternalId = null,
    ): void {
        $this->title           = $title;
        $this->content         = $content;
        $this->videoUrl        = $videoUrl;
        $this->durationMinutes = $durationMinutes;
        $this->videoProvider   = $videoProvider;
        $this->videoExternalId = $videoExternalId;
        $this->touch();
    }

    public function addAttachment(string $name, string $url, string $mimeType): void
    {
        $this->attachments[] = ['name' => $name, 'url' => $url, 'mimeType' => $mimeType];
        $this->touch();
    }

    public function removeAttachment(string $url): void
    {
        $this->attachments = array_values(
            array_filter($this->attachments, fn($a) => $a['url'] !== $url)
        );
        $this->touch();
    }

    public function publish(): void    { $this->isPublished = true; $this->touch(); }
    public function unpublish(): void  { $this->isPublished = false; $this->touch(); }
    public function makePreview(): void { $this->isFree = true; $this->touch(); }
    public function lockAccess(): void  { $this->isFree = false; $this->touch(); }

    public function reorder(int $position): void
    {
        $this->position = $position;
        $this->touch();
    }

    public function setQuiz(?Quiz $quiz): void
    {
        $this->quiz = $quiz;
        $this->touch();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string              { return $this->id; }
    public function getModule(): Module          { return $this->module; }
    public function getTitle(): string           { return $this->title; }
    public function getContent(): ?string        { return $this->content; }
    public function getType(): string            { return $this->type; }
    public function getVideoUrl(): ?string       { return $this->videoUrl; }
    public function getVideoProvider(): ?string  { return $this->videoProvider; }
    public function getVideoExternalId(): ?string { return $this->videoExternalId; }
    public function getDurationMinutes(): int    { return $this->durationMinutes; }
    public function getPosition(): int           { return $this->position; }
    public function isFree(): bool               { return $this->isFree; }
    public function isPublished(): bool          { return $this->isPublished; }
    public function getAttachments(): array      { return $this->attachments; }
    public function getQuiz(): ?Quiz             { return $this->quiz; }
    public function isQuizType(): bool           { return $this->type === self::TYPE_QUIZ; }
}
