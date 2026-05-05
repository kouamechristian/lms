<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Form\Quiz;

use App\Domain\Quiz\ValueObject\QuestionType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Flat form for adding a question with up to 6 inline answer slots.
 * Empty answer slots are ignored in the controller.
 */
final class AddQuestionFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('text', TextareaType::class, [
                'label'       => 'Énoncé de la question',
                'attr'        => ['rows' => 3, 'placeholder' => 'Posez votre question...'],
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('type', EnumType::class, [
                'label'    => 'Type de question',
                'class'    => QuestionType::class,
                'choice_label' => fn(QuestionType $t) => $t->label(),
            ])
            ->add('points', IntegerType::class, [
                'label' => 'Points',
                'data'  => 1,
                'attr'  => ['min' => 1],
            ])
            ->add('explanation', TextareaType::class, [
                'label'    => 'Explication (affichée après correction)',
                'required' => false,
                'attr'     => ['rows' => 2],
            ]);

        // 6 static answer slots: answer1…answer6
        for ($i = 1; $i <= 6; $i++) {
            $builder
                ->add("answer{$i}Text", TextType::class, [
                    'label'    => "Réponse {$i}",
                    'required' => false,
                    'attr'     => ['placeholder' => "Texte de la réponse {$i}"],
                ])
                ->add("answer{$i}Correct", CheckboxType::class, [
                    'label'    => 'Correcte',
                    'required' => false,
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
    }
}
