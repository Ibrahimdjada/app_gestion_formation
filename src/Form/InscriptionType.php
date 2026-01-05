<?php

namespace App\Form;

use App\Entity\Inscription;
use App\Entity\Formation;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class InscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('formation', EntityType::class, [
                'class' => Formation::class,
                'choice_label' => function (Formation $formation) {
                    return $formation->getTitre() . ' qui débutera le ' . $formation->getDateDebut()->format('d/m/Y');
                },
                'label' => 'Intitulé de la formation',
                'placeholder' => 'Sélectionnez une formation',
            ])
            ->add('apprenant', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $user) { return $user->getFirstName() . ' ' . $user->getLastName(); },
                'label' => 'Apprenant',
                'query_builder' => function ($er) {
                    return $er->createQueryBuilder('u')
                              ->where('u.isApprenant = :val')
                              ->setParameter('val', true);
                },
                'placeholder' => 'Sélectionnez un apprenant',
            ])
            
            ->add('dateInsc', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date',
                'constraints' => [new Assert\NotBlank()],
            ]);
            
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Inscription::class,
        ]);
    }
}
