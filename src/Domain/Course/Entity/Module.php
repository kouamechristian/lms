<?php

declare(strict_types=1);

namespace App\Domain\Course\Entity;

use App\Domain\Shared\Trait\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'modules')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['position'], name: 'idx_module_position')]
class Module
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: Course::class, inversedBy: 'modules')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Course $course;

    #[ORM\Column(type: 'string', length: 255)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private int $position;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isFree = false;

    #[ORM\OneToMany(
        targetEntity: Lesson::class,
        mappedBy: 'module',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $lessons;

    public function __construct(
        Course $course,
        string $title,
        int $position,
        ?string $description = null,
    ) {
        $this->id          = (string) Uuid::v7();
        $this->course      = $course;
        $this->title       = $title;
        $this->position    = $position;
        $this->description = $description;
        $this->lessons     = new ArrayCollection();
        $this->createdAt   = new \DateTimeImmutable();
    }

    // ─── Lessons ──────────────────────────────────────────────────────────────

    public function addLesson(
        string $title,
        string $type,
        ?string $content = null,
        ?string $videoUrl = null,
        int $durationMinutes = 0,
    ): Lesson {
        $position = $this->lessons->count() + 1;
        $lesson   = new Lesson($this, $title, $type, $position, $content, $videoUrl, $durationMinutes);
        $this->lessons->add($lesson);
        return $lesson;
    }

    public function reorderLessons(): void
    {
        $position = 1;
        foreach ($this->lessons as $lesson) {
            $lesson->reorder($position++);
        }
    }

    // ─── Updates ──────────────────────────────────────────────────────────────

    public function update(string $title, ?string $description): void
    {
        $this->title       = $title;
        $this->description = $description;
        $this->touch();
    }

    public function reorder(int $position): void
    {
        $this->position = $position;
        $this->touch();
    }

    public function makePreview(): void  { $this->isFree = true; $this->touch(); }
    public function lockContent(): void  { $this->isFree = false; $this->touch(); }

    // ─── Computed ─────────────────────────────────────────────────────────────

    public function getTotalDurationMinutes(): int
    {
        return array_sum(
            $this->lessons->map(fn(Lesson $l) => $l->getDurationMinutes())->toArray()
        );
    }

    public function getPublishedLessonsCount(): int
    {
        return $this->lessons->count();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string          { return $this->id; }
    public function getCourse(): Course      { return $this->course; }
    public function getTitle(): string       { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getPosition(): int       { return $this->position; }
    public function isFree(): bool           { return $this->isFree; }

    /** @return Collection<int, Lesson> */
    public function getLessons(): Collection { return $this->lessons; }
}
