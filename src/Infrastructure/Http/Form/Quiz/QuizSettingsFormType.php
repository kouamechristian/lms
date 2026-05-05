<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Form\Quiz;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class QuizSettingsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label'       => 'Titre du quiz',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            ])
            ->add('description', TextareaType::class, [
                'label'    => 'Description (optionnelle)',
                'required' => false,
                'attr'     => ['rows' => 3],
            ])
            ->add('passingScore', IntegerType::class, [
                'label' => 'Score de passage (%)',
                'data'  => 70,
                'attr'  => ['min' => 0, 'max' => 100],
                'constraints' => [new Assert\Range(min: 0, max: 100)],
            ])
            ->add('timeLimitMinutes', IntegerType::class, [
                'label'    => 'Limite de temps (minutes, 0 = illimité)',
                'required' => false,
                'attr'     => ['min' => 0],
            ])
            ->add('allowRetakes', CheckboxType::class, [
                'label'    => 'Permettre les reprises',
                'required' => false,
                'data'     => true,
            ])
            ->add('maxAttempts', IntegerType::class, [
                'label' => 'Nb. max de tentatives (0 = illimité)',
                'data'  => 0,
                'attr'  => ['min' => 0],
            ])
            ->add('shuffleQuestions', CheckboxType::class, [
                'label'    => 'Mélanger les questions',
                'required' => false,
            ])
            ->add('shuffleAnswers', CheckboxType::class, [
                'label'    => 'Mélanger les réponses',
                'required' => false,
            ])
            ->add('showCorrectAnswers', CheckboxType::class, [
                'label'    => 'Afficher la correction après soumission',
                'required' => false,
                'data'     => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
    }
}
