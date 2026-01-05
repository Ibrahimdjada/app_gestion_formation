<?php

namespace App\Form;

use App\Entity\TicketSupport;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TicketSupportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('typeTick', TextType::class, [
                'label' => 'Type',
                'required' => true,
            ])
            ->add('descTick', \Symfony\Component\Form\Extension\Core\Type\TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => ['rows' => 4, 'class' => 'form-control'],
            ])
            ->add('fichierTick', FileType::class, [
                'label' => 'Fichier',
                'required' => false,
                'mapped' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TicketSupport::class,
        ]);
    }
}
