<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Nom',
                'constraints' => [
                    new NotBlank(['message' => 'Le nom est obligatoire.']),
                    new Length(['max' => 50, 'maxMessage' => 'Le nom ne doit pas dépasser {{ limit }} caractères.']),
                ],
                'attr' => ['class' => 'form-control', 'maxlength' => 50]
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Prénom',
                'constraints' => [
                    new NotBlank(['message' => 'Le prénom est obligatoire.']),
                    new Length(['max' => 50]),
                ],
                'attr' => ['class' => 'form-control', 'maxlength' => 50]
            ])
        ->add('email', EmailType::class, [
            'label' => 'Email',
            'attr' => ['class' => 'form-control']
        ])
        ->add('telephone', TextType::class, [
            'label' => 'Téléphone',
            'attr' => [
                'class' => 'form-control',
                'placeholder' => 'Ex : 9....... ou 8....... ou 7.......',
                'pattern' => '^(9|8|7)[0-9]{7}$',
                'title' => 'Le numéro doit commencer par 9, 8 ou 7 et contenir 8 chiffres maximum.'
            ]
        ])
        ->add('specialite', TextType::class, [
            'label' => 'Specialite',
            'attr' => ['class' => 'form-control']
        ])
        ->add('adresse', TextType::class, [
            'label' => 'Address',
            'attr' => ['class' => 'form-control']
        ])
          
            ->add('isFormateur', HiddenType:: class,['data' => true, // Par défaut, ce champ est coché
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
