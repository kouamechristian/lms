<?php

declare(strict_types=1);

namespace App\Application\Course\DTO;

use App\Domain\Course\Entity\Course;

final readonly class CourseDTO
{
    public function __construct(
        public string $id,
        public string $instructorId,
        public string $title,
        public string $slug,
        public string $description,
        public ?string $shortDescription,
        public string $status,
        public string $level,
        public float $price,
        public ?string $thumbnailUrl,
        public ?string $category,
        public array $tags,
        public int $totalModules,
        public int $totalDurationMinutes,
        public string $createdAt,
        public ?string $publishedAt,
    ) {}

    public static function fromEntity(Course $course): self
    {
        return new self(
            id: (string) $course->getId(),
            instructorId: (string) $course->getInstructorId(),
            title: $course->getTitle(),
            slug: $course->getSlug(),
            description: $course->getDescription(),
            shortDescription: $course->getShortDescription(),
            status: $course->getStatus()->value,
            level: $course->getLevel()->value,
            price: $course->getPrice(),
            thumbnailUrl: $course->getThumbnailUrl(),
            category: $course->getCategory(),
            tags: $course->getTags(),
            totalModules: $course->getModules()->count(),
            totalDurationMinutes: $course->getTotalDurationMinutes(),
            createdAt: $course->getCreatedAt()->format(\DateTimeInterface::ATOM),
            publishedAt: $course->getPublishedAt()?->format(\DateTimeInterface::ATOM),
        );
    }
}
