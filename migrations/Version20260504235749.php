<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260504235749 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE answers (id BINARY(16) NOT NULL, text LONGTEXT NOT NULL, is_correct TINYINT DEFAULT 0 NOT NULL, explanation LONGTEXT DEFAULT NULL, position INT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, question_id BINARY(16) NOT NULL, INDEX IDX_50D0C6061E27F6BF (question_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE categories (id BINARY(16) NOT NULL, name VARCHAR(150) NOT NULL, slug VARCHAR(180) NOT NULL, description LONGTEXT DEFAULT NULL, icon_url VARCHAR(255) DEFAULT NULL, color VARCHAR(7) DEFAULT NULL, position INT DEFAULT 0 NOT NULL, is_active TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, parent_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_3AF34668989D9B62 (slug), INDEX IDX_3AF34668727ACA70 (parent_id), INDEX idx_category_slug (slug), INDEX idx_category_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE courses (id BINARY(16) NOT NULL, instructor_id BINARY(16) NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(300) NOT NULL, description LONGTEXT NOT NULL, short_description LONGTEXT DEFAULT NULL, status VARCHAR(50) NOT NULL, level VARCHAR(50) NOT NULL, price NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, thumbnail_url VARCHAR(255) DEFAULT NULL, preview_video_url VARCHAR(255) DEFAULT NULL, language VARCHAR(10) DEFAULT \'fr\' NOT NULL, requirements JSON NOT NULL, objectives JSON NOT NULL, tags JSON NOT NULL, average_rating NUMERIC(3, 2) DEFAULT \'0.00\' NOT NULL, total_ratings INT DEFAULT 0 NOT NULL, is_featured TINYINT DEFAULT 0 NOT NULL, published_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, category_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_A9A55A4C989D9B62 (slug), INDEX IDX_A9A55A4C12469DE2 (category_id), INDEX idx_course_slug (slug), INDEX idx_course_status (status), INDEX idx_course_instructor (instructor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE enrollments (id BINARY(16) NOT NULL, student_id BINARY(16) NOT NULL, status VARCHAR(50) NOT NULL, price_paid NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, payment_id BINARY(16) DEFAULT NULL, progress_percent INT DEFAULT 0 NOT NULL, enrolled_at DATETIME NOT NULL, completed_at DATETIME DEFAULT NULL, expires_at DATETIME DEFAULT NULL, last_accessed_at DATETIME DEFAULT NULL, certificate_url VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, course_id BINARY(16) NOT NULL, INDEX IDX_CCD8C132591CC992 (course_id), INDEX idx_enrollment_student (student_id), INDEX idx_enrollment_status (status), UNIQUE INDEX unique_enrollment (student_id, course_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lesson_progress (id BINARY(16) NOT NULL, student_id BINARY(16) NOT NULL, lesson_id BINARY(16) NOT NULL, course_id BINARY(16) NOT NULL, is_completed TINYINT NOT NULL, watched_seconds INT NOT NULL, completed_at DATETIME DEFAULT NULL, started_at DATETIME NOT NULL, last_accessed_at DATETIME DEFAULT NULL, UNIQUE INDEX unique_lesson_progress (student_id, lesson_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lessons (id BINARY(16) NOT NULL, title VARCHAR(255) NOT NULL, content LONGTEXT DEFAULT NULL, type VARCHAR(30) NOT NULL, video_url VARCHAR(255) DEFAULT NULL, video_provider VARCHAR(255) DEFAULT NULL, video_external_id VARCHAR(255) DEFAULT NULL, duration_minutes INT DEFAULT 0 NOT NULL, position INT DEFAULT 1 NOT NULL, is_free TINYINT DEFAULT 0 NOT NULL, is_published TINYINT DEFAULT 0 NOT NULL, attachments JSON NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, module_id BINARY(16) NOT NULL, INDEX IDX_3F4218D9AFC2B591 (module_id), INDEX idx_lesson_position (position), INDEX idx_lesson_type (type), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE modules (id BINARY(16) NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, position INT DEFAULT 1 NOT NULL, is_free TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, course_id BINARY(16) NOT NULL, INDEX IDX_2EB743D7591CC992 (course_id), INDEX idx_module_position (position), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE payments (id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, enrollment_id BINARY(16) NOT NULL, course_id BINARY(16) NOT NULL, amount NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL, status VARCHAR(50) NOT NULL, method VARCHAR(50) NOT NULL, transaction_id VARCHAR(255) DEFAULT NULL, payment_intent_id VARCHAR(255) DEFAULT NULL, metadata JSON NOT NULL, coupon_code VARCHAR(50) DEFAULT NULL, discount_amount NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, invoice_url VARCHAR(255) DEFAULT NULL, paid_at DATETIME DEFAULT NULL, refunded_at DATETIME DEFAULT NULL, refund_reason VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_65D29B328F7DB25B (enrollment_id), INDEX idx_payment_user (user_id), INDEX idx_payment_status (status), INDEX idx_payment_transaction (transaction_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE questions (id BINARY(16) NOT NULL, text LONGTEXT NOT NULL, type VARCHAR(30) NOT NULL, explanation LONGTEXT DEFAULT NULL, image_url VARCHAR(255) DEFAULT NULL, points INT DEFAULT 1 NOT NULL, position INT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, quiz_id BINARY(16) NOT NULL, INDEX IDX_8ADC54D5853CD175 (quiz_id), INDEX idx_question_position (position), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quiz_attempts (id BINARY(16) NOT NULL, student_id BINARY(16) NOT NULL, score NUMERIC(5, 2) DEFAULT \'0.00\' NOT NULL, is_passed TINYINT DEFAULT 0 NOT NULL, answers JSON NOT NULL, feedback JSON NOT NULL, started_at DATETIME NOT NULL, completed_at DATETIME DEFAULT NULL, time_taken_seconds INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, quiz_id BINARY(16) NOT NULL, INDEX IDX_69031E21853CD175 (quiz_id), INDEX idx_attempt_student (student_id), INDEX idx_attempt_passed (is_passed), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quizzes (id BINARY(16) NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, passing_score INT DEFAULT 70 NOT NULL, time_limit_minutes INT DEFAULT NULL, allow_retakes TINYINT DEFAULT 1 NOT NULL, max_attempts INT DEFAULT 0 NOT NULL, shuffle_questions TINYINT DEFAULT 0 NOT NULL, shuffle_answers TINYINT DEFAULT 0 NOT NULL, show_correct_answers TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, lesson_id BINARY(16) NOT NULL, UNIQUE INDEX UNIQ_94DC9FB5CDF80196 (lesson_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id BINARY(16) NOT NULL, email VARCHAR(180) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, is_active TINYINT DEFAULT 1 NOT NULL, is_email_verified TINYINT DEFAULT 0 NOT NULL, email_verification_token VARCHAR(255) DEFAULT NULL, avatar_url VARCHAR(500) DEFAULT NULL, bio LONGTEXT DEFAULT NULL, phone VARCHAR(20) DEFAULT NULL, locale VARCHAR(10) DEFAULT \'fr\' NOT NULL, last_login_at DATETIME DEFAULT NULL, password_reset_token VARCHAR(255) DEFAULT NULL, password_reset_expires_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), INDEX idx_user_email (email), INDEX idx_user_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE answers ADD CONSTRAINT FK_50D0C6061E27F6BF FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE categories ADD CONSTRAINT FK_3AF34668727ACA70 FOREIGN KEY (parent_id) REFERENCES categories (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE courses ADD CONSTRAINT FK_A9A55A4C12469DE2 FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE enrollments ADD CONSTRAINT FK_CCD8C132591CC992 FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE lessons ADD CONSTRAINT FK_3F4218D9AFC2B591 FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE modules ADD CONSTRAINT FK_2EB743D7591CC992 FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE questions ADD CONSTRAINT FK_8ADC54D5853CD175 FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE quiz_attempts ADD CONSTRAINT FK_69031E21853CD175 FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE quizzes ADD CONSTRAINT FK_94DC9FB5CDF80196 FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE answers DROP FOREIGN KEY FK_50D0C6061E27F6BF');
        $this->addSql('ALTER TABLE categories DROP FOREIGN KEY FK_3AF34668727ACA70');
        $this->addSql('ALTER TABLE courses DROP FOREIGN KEY FK_A9A55A4C12469DE2');
        $this->addSql('ALTER TABLE enrollments DROP FOREIGN KEY FK_CCD8C132591CC992');
        $this->addSql('ALTER TABLE lessons DROP FOREIGN KEY FK_3F4218D9AFC2B591');
        $this->addSql('ALTER TABLE modules DROP FOREIGN KEY FK_2EB743D7591CC992');
        $this->addSql('ALTER TABLE questions DROP FOREIGN KEY FK_8ADC54D5853CD175');
        $this->addSql('ALTER TABLE quiz_attempts DROP FOREIGN KEY FK_69031E21853CD175');
        $this->addSql('ALTER TABLE quizzes DROP FOREIGN KEY FK_94DC9FB5CDF80196');
        $this->addSql('DROP TABLE answers');
        $this->addSql('DROP TABLE categories');
        $this->addSql('DROP TABLE courses');
        $this->addSql('DROP TABLE enrollments');
        $this->addSql('DROP TABLE lesson_progress');
        $this->addSql('DROP TABLE lessons');
        $this->addSql('DROP TABLE modules');
        $this->addSql('DROP TABLE payments');
        $this->addSql('DROP TABLE questions');
        $this->addSql('DROP TABLE quiz_attempts');
        $this->addSql('DROP TABLE quizzes');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
