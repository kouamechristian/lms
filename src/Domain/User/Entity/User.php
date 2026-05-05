<?php

declare(strict_types=1);

namespace App\Domain\User\Entity;

use App\Domain\Shared\Trait\TimestampableTrait;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['email'], name: 'idx_user_email')]
#[ORM\Index(columns: ['is_active'], name: 'idx_user_active')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private string $id;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private string $email;

    #[ORM\Column(type: 'string', length: 100)]
    private string $firstName;

    #[ORM\Column(type: 'string', length: 100)]
    private string $lastName;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(type: 'string')]
    private string $password;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isEmailVerified = false;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $emailVerificationToken = null;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(type: 'string', length: 10, options: ['default' => 'fr'])]
    private string $locale = 'fr';

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $passwordResetToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $passwordResetExpiresAt = null;

    private function __construct(
        string $id,
        string $email,
        string $firstName,
        string $lastName,
        Role $role,
    ) {
        $this->id = $id;
        $this->email = $email;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->roles = [$role->value];
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function register(
        UserId $id,
        string $email,
        string $firstName,
        string $lastName,
        Role $role = Role::Student,
    ): self {
        return new self(
            id: (string) $id,
            email: $email,
            firstName: $firstName,
            lastName: $lastName,
            role: $role,
        );
    }

    // ─── Identity ────────────────────────────────────────────────────────────

    public function getId(): UserId
    {
        return UserId::fromString($this->id);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    // ─── Names ───────────────────────────────────────────────────────────────

    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string  { return $this->lastName; }

    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function getInitials(): string
    {
        return strtoupper(substr($this->firstName, 0, 1) . substr($this->lastName, 0, 1));
    }

    // ─── Roles ───────────────────────────────────────────────────────────────

    public function getRoles(): array
    {
        return array_unique([...$this->roles, 'ROLE_USER']);
    }

    public function hasRole(Role $role): bool
    {
        return in_array($role->value, $this->roles, true);
    }

    public function isAdmin(): bool    { return $this->hasRole(Role::Admin); }
    public function isTeacher(): bool  { return $this->hasRole(Role::Teacher); }
    public function isStudent(): bool  { return $this->hasRole(Role::Student); }

    public function promoteToTeacher(): void
    {
        if (!$this->hasRole(Role::Teacher)) {
            $this->roles[] = Role::Teacher->value;
            $this->touch();
        }
    }

    public function revokeRole(Role $role): void
    {
        $this->roles = array_values(array_filter($this->roles, fn($r) => $r !== $role->value));
        $this->touch();
    }

    public function syncRoles(array $roleValues): void
    {
        $this->roles = array_values(array_unique(
            array_filter($roleValues, fn($r) => $r !== 'ROLE_USER')
        ));
        $this->touch();
    }

    // ─── Password ─────────────────────────────────────────────────────────────

    public function getPassword(): string { return $this->password; }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
        $this->touch();
    }

    public function eraseCredentials(): void {}

    public function setPasswordResetToken(string $token, \DateTimeImmutable $expiresAt): void
    {
        $this->passwordResetToken   = $token;
        $this->passwordResetExpiresAt = $expiresAt;
        $this->touch();
    }

    public function clearPasswordResetToken(): void
    {
        $this->passwordResetToken   = null;
        $this->passwordResetExpiresAt = null;
    }

    public function isPasswordResetTokenValid(string $token): bool
    {
        return $this->passwordResetToken === $token
            && $this->passwordResetExpiresAt > new \DateTimeImmutable();
    }

    // ─── Email verification ───────────────────────────────────────────────────

    public function isEmailVerified(): bool { return $this->isEmailVerified; }

    public function setEmailVerificationToken(string $token): void
    {
        $this->emailVerificationToken = $token;
    }

    public function verifyEmail(string $token): void
    {
        if ($this->emailVerificationToken !== $token) {
            throw new \DomainException('Invalid email verification token.');
        }
        $this->isEmailVerified        = true;
        $this->emailVerificationToken = null;
        $this->touch();
    }

    // ─── Status ───────────────────────────────────────────────────────────────

    public function isActive(): bool      { return $this->isActive; }
    public function activate(): void      { $this->isActive = true; $this->touch(); }
    public function deactivate(): void    { $this->isActive = false; $this->touch(); }

    public function recordLogin(): void
    {
        $this->lastLoginAt = new \DateTimeImmutable();
    }

    // ─── Profile ──────────────────────────────────────────────────────────────

    public function updateProfile(
        string $firstName,
        string $lastName,
        ?string $bio = null,
        ?string $phone = null,
        ?string $locale = null,
    ): void {
        $this->firstName = $firstName;
        $this->lastName  = $lastName;
        $this->bio       = $bio;
        $this->phone     = $phone;
        if ($locale !== null) {
            $this->locale = $locale;
        }
        $this->touch();
    }

    public function changeEmail(string $email): void
    {
        $this->email          = $email;
        $this->isEmailVerified = false;
        $this->touch();
    }

    public function setAvatarUrl(?string $url): void
    {
        $this->avatarUrl = $url;
        $this->touch();
    }

    // ─── Getters ──────────────────────────────────────────────────────────────

    public function getAvatarUrl(): ?string    { return $this->avatarUrl; }
    public function getBio(): ?string          { return $this->bio; }
    public function getPhone(): ?string        { return $this->phone; }
    public function getLocale(): string        { return $this->locale; }
    public function getLastLoginAt(): ?\DateTimeImmutable { return $this->lastLoginAt; }
}
