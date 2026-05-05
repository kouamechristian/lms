<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Course;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\Exception\CoursePublishException;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Course\ValueObject\CourseLevel;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\User\ValueObject\UserId;
use PHPUnit\Framework\TestCase;

final class CourseTest extends TestCase
{
    private function createCourse(): Course
    {
        return Course::create(
            id: CourseId::generate(),
            instructorId: UserId::generate(),
            title: 'Introduction à Symfony',
            description: 'Un cours complet sur Symfony 7.',
            level: CourseLevel::Beginner,
        );
    }

    public function testCourseStartsAsDraft(): void
    {
        $course = $this->createCourse();
        $this->assertSame(CourseStatus::Draft, $course->getStatus());
    }

    public function testCannotPublishWithoutModules(): void
    {
        $course = $this->createCourse();

        $this->expectException(CoursePublishException::class);
        $course->publish();
    }

    public function testPublishSucceedsWithModules(): void
    {
        $course = $this->createCourse();
        $course->addModule('Module 1 : Les bases');
        $course->publish();

        $this->assertSame(CourseStatus::Published, $course->getStatus());
        $this->assertNotNull($course->getPublishedAt());
    }

    public function testCannotPublishAlreadyPublishedCourse(): void
    {
        $course = $this->createCourse();
        $course->addModule('Module 1');
        $course->publish();

        $this->expectException(CoursePublishException::class);
        $course->publish();
    }

    public function testArchivesAfterPublishing(): void
    {
        $course = $this->createCourse();
        $course->addModule('Module 1');
        $course->publish();
        $course->archive();

        $this->assertSame(CourseStatus::Archived, $course->getStatus());
    }

    public function testIsOwnedByInstructor(): void
    {
        $instructorId = UserId::generate();
        $otherId = UserId::generate();

        $course = Course::create(
            id: CourseId::generate(),
            instructorId: $instructorId,
            title: 'Test',
            description: 'Test',
        );

        $this->assertTrue($course->isOwnedBy($instructorId));
        $this->assertFalse($course->isOwnedBy($otherId));
    }

    public function testAddModuleAndLesson(): void
    {
        $course = $this->createCourse();
        $module = $course->addModule('Bases de PHP');
        $lesson = $module->addLesson('Introduction', 'video');

        $this->assertCount(1, $course->getModules());
        $this->assertCount(1, $module->getLessons());
        $this->assertSame('Introduction', $lesson->getTitle());
    }
}
