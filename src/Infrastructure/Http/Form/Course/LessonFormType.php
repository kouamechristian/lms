<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Form\Course;

use App\Domain\Course\Entity\Lesson;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class LessonFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = $options['is_edit'];

        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de la leçon',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 3, max: 255),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => [
                    'Vidéo'      => Lesson::TYPE_VIDEO,
                    'Texte'      => Lesson::TYPE_TEXT,
                    'Quiz'       => Lesson::TYPE_QUIZ,
                    'Devoir'     => Lesson::TYPE_ASSIGNMENT,
                    'Live'       => Lesson::TYPE_LIVE,
                ],
                'disabled' => $isEdit,
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu (texte / description)',
                'required' => false,
                'attr' => [
                    'rows' => 8,
                    'placeholder' => 'Contenu textuel de la leçon, instructions, transcription…',
                ],
            ])
            ->add('videoUrl', UrlType::class, [
                'label' => 'URL de la vidéo',
                'required' => false,
                'attr' => ['placeholder' => 'https://www.youtube.com/watch?v=…'],
                'constraints' => [new Assert\Url()],
            ])
            ->add('videoProvider', ChoiceType::class, [
                'label' => 'Hébergeur vidéo',
                'required' => false,
                'placeholder' => 'Choisir…',
                'choices' => [
                    'YouTube'     => 'youtube',
                    'Vimeo'       => 'vimeo',
                    'Bunny CDN'   => 'bunny',
                    'Auto-hébergé' => 'self-hosted',
                ],
            ])
            ->add('durationMinutes', IntegerType::class, [
                'label' => 'Durée (minutes)',
                'required' => false,
                'empty_data' => 0,
                'constraints' => [new Assert\PositiveOrZero()],
            ])
            ->add('isFree', CheckboxType::class, [
                'label' => 'Aperçu gratuit (accessible sans achat)',
                'required' => false,
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Publier cette leçon',
                'required' => false,
            ])
            ->add('attachmentFile', FileType::class, [
                'label' => 'Pièce jointe PDF (max 20 Mo)',
                'required' => false,
                'mapped' => false,
                'constraints' => [
                    new Assert\File(
                        maxSize: '20M',
                        mimeTypes: ['application/pdf'],
                        mimeTypesMessage: 'Seuls les fichiers PDF sont acceptés.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'is_edit'    => false,
        ]);

        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
