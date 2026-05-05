<?php

declare(strict_types=1);

namespace App\Domain\Course\Entity;

use App\Domain\Course\Exception\CoursePublishException;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Course\ValueObject\CourseLevel;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Shared\Trait\TimestampableTrait;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'courses')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['slug'], name: 'idx_course_slug')]
#[ORM\Index(columns: ['status'], name: 'idx_course_status')]
#[ORM\Index(columns: ['instructor_id'], name: 'idx_course_instructor')]
class Course
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    /** Cross-context reference — stored as UUID string (DDD) */
    #[ORM\Column(name: 'instructor_id', type: 'uuid')]
    private string $instructorId;

    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'courses')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Category $category = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $title;

    #[ORM\Column(type: 'string', length: 300, unique: true)]
    private string $slug;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(type: 'string', length: 50, enumType: CourseStatus::class)]
    private CourseStatus $status;

    #[ORM\Column(type: 'string', length: 50, enumType: CourseLevel::class)]
    private CourseLevel $level;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, options: ['default' => '0.00'])]
    private string $price = '0.00';

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $thumbnailUrl = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $previewVideoUrl = null;

    #[ORM\Column(type: 'string', length: 10, options: ['default' => 'fr'])]
    private string $language = 'fr';

    /** What students need before taking this course */
    #[ORM\Column(type: 'json')]
    private array $requirements = [];

    /** What students will learn */
    #[ORM\Column(type: 'json')]
    private array $objectives = [];

    #[ORM\Column(type: 'json')]
    private array $tags = [];

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2, options: ['default' => '0.00'])]
    private string $averageRating = '0.00';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $totalRatings = 0;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isFeatured = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    // ─── Relations ─────────────────────────────────────────────────────────────

    #[ORM\OneToMany(targetEntity: Module::class, mappedBy: 'course', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $modules;

    #[ORM\OneToMany(targetEntity: Enrollment::class, mappedBy: 'course')]
    private Collection $enrollments;

    // ─── Constructor ──────────────────────────────────────────────────────────

    private function __construct(
        string $id,
        string $instructorId,
        string $title,
        string $description,
        CourseLevel $level,
    ) {
        $this->id           = $id;
        $this->instructorId = $instructorId;
        $this->title        = $title;
        $this->slug         = $this->buildSlug($title);
        $this->description  = $description;
        $this->level        = $level;
        $this->status       = CourseStatus::Draft;
        $this->modules      = new ArrayCollection();
        $this->enrollments  = new ArrayCollection();
        $this->createdAt    = new \DateTimeImmutable();
    }

    public static function create(
        CourseId $id,
        UserId $instructorId,
        string $title,
        string $description,
        CourseLevel $level = CourseLevel::Beginner,
    ): self {
        return new self(
            id: (string) $id,
            instructorId: (string) $instructorId,
            title: $title,
            description: $description,
            level: $level,
        );
    }

    // ─── Lifecycle ────────────────────────────────────────────────────────────

    public function publish(): void
    {
        if (!$this->status->canTransitionTo(CourseStatus::Published)) {
            throw CoursePublishException::invalidTransition($this->status, CourseStatus::Published);
        }
        if ($this->modules->isEmpty()) {
            throw CoursePublishException::noModules();
        }
        $this->status      = CourseStatus::Published;
        $this->publishedAt = new \DateTimeImmutable();
        $this->touch();
    }

    public function archive(): void
    {
        if (!$this->status->canTransitionTo(CourseStatus::Archived)) {
            throw CoursePublishException::invalidTransition($this->status, CourseStatus::Archived);
        }
        $this->status = CourseStatus::Archived;
        $this->touch();
    }

    public function backToDraft(): void
    {
        $this->status      = CourseStatus::Draft;
        $this->publishedAt = null;
        $this->touch();
    }

    // ─── Modules ──────────────────────────────────────────────────────────────

    public function addModule(string $title, ?string $description = null): Module
    {
        $position = $this->modules->count() + 1;
        $module   = new Module($this, $title, $position, $description);
        $this->modules->add($module);
        $this->touch();
        return $module;
    }

    // ─── Rating ───────────────────────────────────────────────────────────────

    public function addRating(float $rating): void
    {
        if ($rating < 0.0 || $rating > 5.0) {
            throw new \InvalidArgumentException('Rating must be between 0.0 and 5.0');
        }
        $current = (float) $this->averageRating * $this->totalRatings;
        $this->totalRatings++;
        $this->averageRating = number_format(($current + $rating) / $this->totalRatings, 2, '.', '');
    }

    // ─── Updates ──────────────────────────────────────────────────────────────

    public function update(
        string $title,
        string $description,
        CourseLevel $level,
        ?string $shortDescription = null,
        ?string $language = null,
        array $requirements = [],
        array $objectives = [],
        array $tags = [],
    ): void {
        $this->title            = $title;
        $this->slug             = $this->buildSlug($title);
        $this->description      = $description;
        $this->level            = $level;
        $this->shortDescription = $shortDescription;
        $this->requirements     = $requirements;
        $this->objectives       = $objectives;
        $this->tags             = $tags;
        if ($language !== null) {
            $this->language = $language;
        }
        $this->touch();
    }

    public function setPrice(float $price): void
    {
        if ($price < 0) {
            throw new \InvalidArgumentException('Price cannot be negative.');
        }
        $this->price = number_format($price, 2, '.', '');
        $this->touch();
    }

    public function setCategory(?Category $category): void
    {
        $this->category = $category;
        $this->touch();
    }

    public function setThumbnailUrl(?string $url): void
    {
        $this->thumbnailUrl = $url;
        $this->touch();
    }

    public function setPreviewVideoUrl(?string $url): void
    {
        $this->previewVideoUrl = $url;
        $this->touch();
    }

    public function feature(): void   { $this->isFeatured = true; $this->touch(); }
    public function unfeature(): void { $this->isFeatured = false; $this->touch(); }

    // ─── Computed ─────────────────────────────────────────────────────────────

    public function isPublished(): bool  { return $this->status === CourseStatus::Published; }
    public function isDraft(): bool      { return $this->status === CourseStatus::Draft; }
    public function isArchived(): bool   { return $this->status === CourseStatus::Archived; }
    public function isFree(): bool       { return (float) $this->price === 0.0; }
    public function isFeatured(): bool   { return $this->isFeatured; }

    public function isOwnedBy(UserId $userId): bool
    {
        return $this->instructorId === (string) $userId;
    }

    public function getTotalLessonsCount(): int
    {
        return array_sum(
            $this->modules->map(fn(Module $m) => $m->getLessons()->count())->toArray()
        );
    }

    public function getTotalDurationMinutes(): int
    {
        return array_sum(
            $this->modules->map(fn(Module $m) => $m->getTotalDurationMinutes())->toArray()
        );
    }

    public function getEnrollmentsCount(): int
    {
        return $this->enrollments->count();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): CourseId        { return CourseId::fromString($this->id); }
    public function getInstructorId(): UserId { return UserId::fromString($this->instructorId); }
    public function getCategory(): ?Category  { return $this->category; }
    public function getTitle(): string        { return $this->title; }
    public function getSlug(): string         { return $this->slug; }
    public function getDescription(): string  { return $this->description; }
    public function getShortDescription(): ?string  { return $this->shortDescription; }
    public function getStatus(): CourseStatus { return $this->status; }
    public function getLevel(): CourseLevel   { return $this->level; }
    public function getPrice(): float         { return (float) $this->price; }
    public function getThumbnailUrl(): ?string { return $this->thumbnailUrl; }
    public function getPreviewVideoUrl(): ?string { return $this->previewVideoUrl; }
    public function getLanguage(): string     { return $this->language; }
    public function getRequirements(): array  { return $this->requirements; }
    public function getObjectives(): array    { return $this->objectives; }
    public function getTags(): array          { return $this->tags; }
    public function getAverageRating(): float { return (float) $this->averageRating; }
    public function getTotalRatings(): int    { return $this->totalRatings; }
    public function getPublishedAt(): ?\DateTimeImmutable { return $this->publishedAt; }

    /** @return Collection<int, Module> */
    public function getModules(): Collection { return $this->modules; }

    /** @return Collection<int, Enrollment> */
    public function getEnrollments(): Collection { return $this->enrollments; }

    private function buildSlug(string $title): string
    {
        $base = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title) ?? '', '-'));
        return $base . '-' . substr(md5($this->id), 0, 6);
    }
}
