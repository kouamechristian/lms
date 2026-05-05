<?php

declare(strict_types=1);

namespace App\Domain\Progress\Entity;

use App\Domain\User\ValueObject\UserId;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'lesson_progress')]
#[ORM\UniqueConstraint(name: 'unique_lesson_progress', columns: ['student_id', 'lesson_id'])]
class LessonProgress
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private string $id;

    #[ORM\Column(type: 'uuid')]
    private string $studentId;

    #[ORM\Column(type: 'uuid')]
    private string $lessonId;

    #[ORM\Column(type: 'uuid')]
    private string $courseId;

    #[ORM\Column(type: 'boolean')]
    private bool $isCompleted = false;

    #[ORM\Column(type: 'integer')]
    private int $watchedSeconds = 0;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastAccessedAt = null;

    public function __construct(UserId $studentId, string $lessonId, string $courseId)
    {
        $this->id = (string) Uuid::v7();
        $this->studentId = (string) $studentId;
        $this->lessonId = $lessonId;
        $this->courseId = $courseId;
        $this->startedAt = new \DateTimeImmutable();
    }

    public function updateProgress(int $watchedSeconds, bool $markCompleted = false): void
    {
        $this->watchedSeconds = max($this->watchedSeconds, $watchedSeconds);
        $this->lastAccessedAt = new \DateTimeImmutable();

        if ($markCompleted && !$this->isCompleted) {
            $this->isCompleted = true;
            $this->completedAt = new \DateTimeImmutable();
        }
    }

    public function getId(): string { return $this->id; }
    public function getStudentId(): UserId { return UserId::fromString($this->studentId); }
    public function getLessonId(): string { return $this->lessonId; }
    public function getCourseId(): string { return $this->courseId; }
    public function isCompleted(): bool { return $this->isCompleted; }
    public function getWatchedSeconds(): int { return $this->watchedSeconds; }
    public function getCompletedAt(): ?\DateTimeImmutable { return $this->completedAt; }
    public function getStartedAt(): \DateTimeImmutable { return $this->startedAt; }
}
