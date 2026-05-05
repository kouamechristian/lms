<?php

declare(strict_types=1);

namespace App\Domain\Course\Entity;

use App\Domain\Shared\Trait\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'categories')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['slug'], name: 'idx_category_slug')]
#[ORM\Index(columns: ['is_active'], name: 'idx_category_active')]
class Category
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private string $slug;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $iconUrl = null;

    #[ORM\Column(type: 'string', length: 7, nullable: true)]
    private ?string $color = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $position = 0;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $isActive = true;

    // ─── Self-referential hierarchy ────────────────────────────────────────────

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?self $parent = null;

    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $children;

    // ─── Courses ───────────────────────────────────────────────────────────────

    #[ORM\OneToMany(targetEntity: Course::class, mappedBy: 'category')]
    private Collection $courses;

    public function __construct(string $name, ?self $parent = null)
    {
        $this->id       = (string) Uuid::v7();
        $this->name     = $name;
        $this->slug     = $this->generateSlug($name);
        $this->parent   = $parent;
        $this->children = new ArrayCollection();
        $this->courses  = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    // ─── Business methods ─────────────────────────────────────────────────────

    public function update(string $name, ?string $description, ?string $color, int $position): void
    {
        $this->name        = $name;
        $this->slug        = $this->generateSlug($name);
        $this->description = $description;
        $this->color       = $color;
        $this->position    = $position;
        $this->touch();
    }

    public function activate(): void   { $this->isActive = true; $this->touch(); }
    public function deactivate(): void { $this->isActive = false; $this->touch(); }

    public function isRoot(): bool { return $this->parent === null; }

    public function getDepth(): int
    {
        if ($this->parent === null) {
            return 0;
        }
        return 1 + $this->parent->getDepth();
    }

    public function getPublishedCoursesCount(): int
    {
        return $this->courses->filter(fn(Course $c) => $c->isPublished())->count();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getId(): string              { return $this->id; }
    public function getName(): string            { return $this->name; }
    public function getSlug(): string            { return $this->slug; }
    public function getDescription(): ?string    { return $this->description; }
    public function getIconUrl(): ?string        { return $this->iconUrl; }
    public function getColor(): ?string          { return $this->color; }
    public function getPosition(): int           { return $this->position; }
    public function isActive(): bool             { return $this->isActive; }
    public function getParent(): ?self           { return $this->parent; }

    /** @return Collection<int, self> */
    public function getChildren(): Collection { return $this->children; }

    /** @return Collection<int, Course> */
    public function getCourses(): Collection  { return $this->courses; }

    public function setParent(?self $parent): void { $this->parent = $parent; }
    public function setIconUrl(?string $url): void { $this->iconUrl = $url; $this->touch(); }

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name) ?? '', '-'));
        return $slug;
    }
}
