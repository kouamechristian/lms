<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class ProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'constraints' => [
                    new Assert\NotBlank(message: 'Le prénom est obligatoire.'),
                    new Assert\Length(min: 2, max: 100),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom',
                'constraints' => [
                    new Assert\NotBlank(message: 'Le nom est obligatoire.'),
                    new Assert\Length(min: 2, max: 100),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'constraints' => [
                    new Assert\NotBlank(message: "L'e-mail est obligatoire."),
                    new Assert\Email(message: "L'adresse e-mail n'est pas valide."),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Biographie',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => 'Parlez un peu de vous…'],
                'constraints' => [new Assert\Length(max: 1000)],
            ])
            ->add('phone', TextType::class, [
                'label' => 'Téléphone',
                'required' => false,
                'attr' => ['autocomplete' => 'tel', 'placeholder' => '+33 6 00 00 00 00'],
                'constraints' => [
                    new Assert\Length(max: 20),
                    new Assert\Regex(
                        pattern: '/^[\d\s\+\-\(\)]*$/',
                        message: 'Numéro de téléphone invalide.',
                    ),
                ],
            ])
            ->add('locale', ChoiceType::class, [
                'label' => 'Langue',
                'choices' => ['Français' => 'fr', 'English' => 'en'],
            ])
            ->add('avatarFile', FileType::class, [
                'label' => 'Photo de profil (JPEG / PNG / WebP, max 2 Mo)',
                'required' => false,
                'mapped' => false,
                'constraints' => [
                    new Assert\File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez uploader une image JPEG, PNG ou WebP.',
                        maxSizeMessage: 'L\'image ne doit pas dépasser 2 Mo.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
    }
}
