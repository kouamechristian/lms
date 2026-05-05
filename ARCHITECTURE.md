# LMS Platform — Architecture DDD / Symfony 7

## Structure du projet

```
src/
├── Domain/                    ← Cœur métier (0 dépendance Symfony)
│   ├── User/
│   │   ├── Entity/User.php           # Agrégat racine
│   │   ├── ValueObject/
│   │   │   ├── UserId.php            # UUID v7
│   │   │   ├── Email.php             # Validation + normalisation
│   │   │   └── Role.php              # Enum: Admin | Instructor | Student
│   │   ├── Repository/UserRepositoryInterface.php
│   │   ├── Event/UserRegisteredEvent.php
│   │   └── Exception/UserNotFoundException.php
│   │
│   ├── Course/
│   │   ├── Entity/
│   │   │   ├── Course.php            # Agrégat racine
│   │   │   ├── Module.php            # Entité enfant
│   │   │   └── Lesson.php            # Entité enfant (video|text|quiz)
│   │   ├── ValueObject/
│   │   │   ├── CourseId.php
│   │   │   ├── CourseStatus.php      # Enum: Draft → Published → Archived
│   │   │   └── CourseLevel.php       # Enum: Beginner | Intermediate | Advanced
│   │   ├── Repository/CourseRepositoryInterface.php
│   │   ├── Event/CoursePublishedEvent.php
│   │   └── Exception/CoursePublishException.php
│   │
│   ├── Enrollment/
│   │   ├── Entity/Enrollment.php     # Relation Student ↔ Course
│   │   ├── ValueObject/EnrollmentStatus.php
│   │   ├── Repository/EnrollmentRepositoryInterface.php
│   │   └── Event/StudentEnrolledEvent.php
│   │
│   └── Progress/
│       ├── Entity/LessonProgress.php # Suivi par leçon
│       └── Repository/LessonProgressRepositoryInterface.php
│
├── Application/               ← Orchestration (CQRS)
│   ├── User/
│   │   ├── Command/RegisterUser/{Command,Handler}.php
│   │   ├── Command/UpdateUser/{Command,Handler}.php
│   │   ├── Query/GetUser/{Query,Handler}.php
│   │   ├── Query/ListUsers/{Query,Handler}.php
│   │   └── DTO/UserDTO.php
│   ├── Course/
│   │   ├── Command/CreateCourse/{Command,Handler}.php
│   │   ├── Command/PublishCourse/{Command,Handler}.php
│   │   ├── Query/GetCourse/{Query,Handler}.php
│   │   ├── Query/ListCourses/{Query,Handler}.php
│   │   └── DTO/CourseDTO.php
│   ├── Enrollment/
│   │   ├── Command/EnrollStudent/{Command,Handler}.php
│   │   ├── Command/CancelEnrollment/{Command,Handler}.php
│   │   └── DTO/EnrollmentDTO.php
│   └── Progress/
│       └── Command/UpdateProgress/{Command,Handler}.php
│
└── Infrastructure/            ← Adapters (Doctrine, HTTP, Mail…)
    ├── Persistence/Doctrine/Repository/
    │   ├── DoctrineUserRepository.php
    │   ├── DoctrineCourseRepository.php
    │   ├── DoctrineEnrollmentRepository.php
    │   └── DoctrineLessonProgressRepository.php
    ├── Http/Controller/
    │   ├── Api/V1/
    │   │   ├── UserController.php        # POST /api/v1/users, GET /me
    │   │   ├── CourseController.php      # CRUD cours + publish
    │   │   ├── EnrollmentController.php  # Inscription étudiant
    │   │   └── ProgressController.php    # Suivi avancement
    │   └── Web/DashboardController.php   # Interface Twig (login, dashboard)
    ├── Security/
    │   ├── Voter/CourseVoter.php         # COURSE_EDIT, COURSE_PUBLISH…
    │   └── Voter/EnrollmentVoter.php     # ENROLLMENT_VIEW, CANCEL
    └── EventSubscriber/
        ├── UserRegisteredSubscriber.php  # Envoie email de vérification
        └── CoursePublishedSubscriber.php # Notifie le formateur
```

## Principes appliqués

| Principe | Implémentation |
|---|---|
| **DDD** | Agrégats (Course, User, Enrollment), Value Objects immuables, Domain Events |
| **CQRS** | Commands (mutations) séparées des Queries (lecture) via Symfony Messenger |
| **Clean Architecture** | Domain sans dépendance Symfony, Infrastructure injectable |
| **Repository Pattern** | Interfaces dans Domain, implémentations Doctrine dans Infrastructure |
| **Hex Architecture** | Ports (interfaces) + Adapters (Doctrine, Mailer, HTTP) |

## Flux d'une inscription (Enrollment)

```
POST /api/v1/enrollments
        │
        ▼
EnrollmentController (HTTP adapter)
        │ dispatch(EnrollStudentCommand)
        ▼
EnrollStudentHandler (Application)
        │ Domain check: course published? already enrolled?
        │ Enrollment::create()
        │ enrollmentRepository.save()
        │ eventBus.dispatch(StudentEnrolledEvent)
        ▼
DoctrineEnrollmentRepository (Infrastructure)
        │ em.persist() + flush()
        ▼
StudentEnrolledEvent → (async Messenger) → notification email
```

## Rôles et hiérarchie

```
ROLE_ADMIN
  └─ ROLE_INSTRUCTOR
       └─ ROLE_STUDENT
            └─ ROLE_USER (automatique)
```

## Installation

```bash
cd C:/xampp/htdocs/lms
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console lexik:jwt:generate-keypair
php bin/console doctrine:fixtures:load  # (dev uniquement)
```

## Endpoints API

| Méthode | URL | Rôle requis | Description |
|---|---|---|---|
| POST | /api/v1/auth/login | PUBLIC | Authentification JWT |
| POST | /api/v1/users | PUBLIC | Inscription |
| GET | /api/v1/users/me | STUDENT | Profil courant |
| GET | /api/v1/courses | PUBLIC | Liste des cours publiés |
| POST | /api/v1/courses | INSTRUCTOR | Créer un cours |
| POST | /api/v1/courses/{id}/publish | INSTRUCTOR | Publier un cours |
| POST | /api/v1/enrollments | STUDENT | S'inscrire à un cours |
| GET | /api/v1/enrollments/my | STUDENT | Mes inscriptions |
| POST | /api/v1/progress/lesson | STUDENT | Mettre à jour la progression |
