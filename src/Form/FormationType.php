<?php

namespace App\Form;

use App\Entity\Formation;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class FormationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le titre est obligatoire']),
                    new Assert\Length(['max' => 255]),
                ],
            ])
            ->add('description', TextType::class, [
                'required' => false,
                'label' => 'Description',
            ])
            ->add('tarif', MoneyType::class, [
                'label' => 'Tarif (FCFA)',
                'currency' => false,
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le tarif est obligatoire']),
                    new Assert\Positive(['message' => 'Le tarif doit être supérieur à zéro'])
                ],
            ])
            ->add('dateDebut', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de début'
            ])
            ->add('dateFin', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de fin',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La date de fin est obligatoire']),
                ],
            ])
            ->add('userForm', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $user) {
                    return $user->getFirstname() . ' ' . $user->getLastname() . ' - ' . $user->getSpecialite();
                },
                'label' => 'Formateur',
                'query_builder' => function ($er) {
                    return $er->createQueryBuilder('u')
                              ->where('u.isFormateur = :val')
                              ->setParameter('val', true);
                },
                'placeholder' => 'Sélectionnez un formateur',
                'disabled' => (isset($options['formateur_edit']) && $options['formateur_edit'] === true),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Formation::class,
            'formateur_edit' => false,
        ]);
    }
}
