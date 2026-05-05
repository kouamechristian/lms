<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Voter;

use App\Domain\Course\Entity\Course;
use App\Domain\User\Entity\User;
use App\Domain\User\ValueObject\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Course>
 */
final class CourseVoter extends Voter
{
    public const EDIT = 'COURSE_EDIT';
    public const PUBLISH = 'COURSE_PUBLISH';
    public const DELETE = 'COURSE_DELETE';
    public const VIEW_STUDENTS = 'COURSE_VIEW_STUDENTS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::PUBLISH, self::DELETE, self::VIEW_STUDENTS], true)
            && $subject instanceof Course;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var Course $course */
        $course = $subject;

        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return match($attribute) {
            self::EDIT, self::PUBLISH, self::DELETE, self::VIEW_STUDENTS =>
                $course->isOwnedBy($user->getId()),
            default => false,
        };
    }
}
