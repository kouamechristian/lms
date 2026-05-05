<?php

declare(strict_types=1);

namespace App\Domain\Quiz\ValueObject;

enum QuestionType: string
{
    case SingleChoice   = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case TrueFalse      = 'true_false';
    case OpenText       = 'open_text';

    public function label(): string
    {
        return match($this) {
            self::SingleChoice   => 'Choix unique',
            self::MultipleChoice => 'Choix multiple',
            self::TrueFalse      => 'Vrai / Faux',
            self::OpenText       => 'Réponse libre',
        };
    }

    public function hasAutomaticCorrection(): bool
    {
        return $this !== self::OpenText;
    }

    public function allowsMultipleCorrectAnswers(): bool
    {
        return $this === self::MultipleChoice;
    }
}
