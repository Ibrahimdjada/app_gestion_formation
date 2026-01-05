<?php

namespace App\Form;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\EmailType;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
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
        ->add('adresse', TextType::class, [
            'label' => 'Address',
            'attr' => ['class' => 'form-control']
        ])
        ->add('password', RepeatedType::class, [
            'type' => PasswordType::class,
            'invalid_message' => 'The password fields must match.',
            'required' => true,
            'first_options'  => ['label' => 'Password', 'attr' => ['class' => 'form-control']],
            'second_options' => ['label' => 'Confirm Password', 'attr' => ['class' => 'form-control']],
        ])
      

            ->add('roleChoice', ChoiceType::class, [
                'mapped' => false,
                'label' => 'Rôle',
                'choices' => [
                    'Administrateur' => 'admin',
                    'Formateur' => 'formateur',
                    'Apprenant' => 'apprenant',
                    'Responsable Financier' => 'responsable_financier',
                ],
                'placeholder' => '--- Choisir un rôle ---',
                'attr' => ['id' => 'role-select']
            ])

            ->add('specialite', TextType::class, [
                'required' => false,
                'label' => 'Spécialité',
                'attr' => [
                    'class' => 'form-control'
                ]
            ])
;    
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
