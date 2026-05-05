<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Form\Course;

use App\Domain\Course\Entity\Category;
use App\Domain\Course\ValueObject\CourseLevel;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class CourseFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre du cours',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 5, max: 255),
                ],
            ])
            ->add('shortDescription', TextareaType::class, [
                'label' => 'Description courte',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'Accroche affichée dans les listes de cours…'],
                'constraints' => [new Assert\Length(max: 300)],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description complète',
                'attr' => ['rows' => 6],
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 20),
                ],
            ])
            ->add('level', ChoiceType::class, [
                'label' => 'Niveau',
                'choices' => [
                    'Débutant'      => CourseLevel::Beginner,
                    'Intermédiaire' => CourseLevel::Intermediate,
                    'Avancé'        => CourseLevel::Advanced,
                ],
                'constraints' => [new Assert\NotNull()],
            ])
            ->add('language', ChoiceType::class, [
                'label' => 'Langue',
                'choices' => ['Français' => 'fr', 'English' => 'en', 'Español' => 'es'],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix',
                'currency' => 'EUR',
                'required' => false,
                'empty_data' => '0',
                'constraints' => [new Assert\PositiveOrZero()],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Category::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Aucune catégorie',
            ])
            ->add('requirements', TextareaType::class, [
                'label' => 'Prérequis',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => "Un prérequis par ligne\nExemple : Connaître les bases de PHP"],
            ])
            ->add('objectives', TextareaType::class, [
                'label' => 'Objectifs pédagogiques',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => "Un objectif par ligne\nExemple : Créer une API REST"],
            ])
            ->add('tags', TextType::class, [
                'label' => 'Tags',
                'required' => false,
                'attr' => ['placeholder' => 'php, symfony, api (séparés par des virgules)'],
            ])
            ->add('thumbnailFile', FileType::class, [
                'label' => 'Miniature (JPEG/PNG/WebP, max 5 Mo)',
                'required' => false,
                'mapped' => false,
                'constraints' => [
                    new Assert\File(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez envoyer une image JPEG, PNG ou WebP.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
    }
}
