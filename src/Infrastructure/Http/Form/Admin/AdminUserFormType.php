<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Form\Admin;

use App\Domain\User\ValueObject\Role;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class AdminUserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isCreate = $options['is_create'];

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
            ->add('plainPassword', PasswordType::class, [
                'label'    => $isCreate ? 'Mot de passe' : 'Nouveau mot de passe (laisser vide pour ne pas changer)',
                'required' => $isCreate,
                'mapped'   => false,
                'attr'     => ['autocomplete' => 'new-password'],
                'constraints' => $isCreate ? [
                    new Assert\NotBlank(message: 'Le mot de passe est obligatoire.'),
                    new Assert\Length(min: 8, minMessage: 'Minimum {{ limit }} caractères.'),
                    new Assert\Regex(
                        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
                        message: 'Le mot de passe doit contenir une majuscule, une minuscule et un chiffre.',
                    ),
                ] : [
                    new Assert\AtLeastOneOf([
                        new Assert\Blank(),
                        new Assert\Sequentially([
                            new Assert\Length(min: 8, minMessage: 'Minimum {{ limit }} caractères.'),
                            new Assert\Regex(
                                pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
                                message: 'Le mot de passe doit contenir une majuscule, une minuscule et un chiffre.',
                            ),
                        ]),
                    ]),
                ],
            ])
            ->add('roles', ChoiceType::class, [
                'label'    => 'Rôles',
                'choices'  => [
                    Role::Admin->label()   => Role::Admin->value,
                    Role::Teacher->label() => Role::Teacher->value,
                    Role::Student->label() => Role::Student->value,
                ],
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('isActive', CheckboxType::class, [
                'label'    => 'Compte actif',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'is_create'  => false,
        ]);
        $resolver->setAllowedTypes('is_create', 'bool');
    }
}
