<?php

namespace App\Form;

use App\Entity\EarlyAccessSignup;
use App\Enum\Platform;
use App\Enum\Profile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;

class EarlyAccessType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['placeholder' => 'Camille', 'autocomplete' => 'given-name', 'maxlength' => 50],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['placeholder' => 'toi@exemple.com', 'autocomplete' => 'email'],
            ])
            ->add('platform', EnumType::class, [
                'class' => Platform::class,
                'label' => 'Sur quel appareil veux-tu tester ?',
                'expanded' => true,
                'choice_label' => static fn (Platform $platform) => $platform->label(),
            ])
            ->add('profile', EnumType::class, [
                'class' => Profile::class,
                'label' => 'Tu es plutôt…',
                'required' => false,
                'placeholder' => 'Je préfère ne pas le dire',
                'choice_label' => static fn (Profile $profile) => $profile->label(),
            ])
            ->add('motivation', TextareaType::class, [
                'label' => 'Qu’attends-tu de MyRoutine ?',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'maxlength' => 500,
                    'placeholder' => 'Mieux organiser mes révisions, tenir mes séances de sport…',
                ],
            ])
            ->add('consent', CheckboxType::class, [
                'mapped' => false,
                'label' => 'J’accepte que MyRoutine conserve ces informations pour me contacter au sujet de l’accès anticipé.',
                'constraints' => [new IsTrue(message: 'Coche cette case pour t’inscrire.')],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => EarlyAccessSignup::class]);
    }
}
