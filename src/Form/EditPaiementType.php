<?php

namespace App\Form;

use App\Entity\Paiement;
use App\Entity\Inscription;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use App\Repository\InscriptionRepository;

class EditPaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('inscription', EntityType::class, [
                'class' => Inscription::class,
                'query_builder' => function (InscriptionRepository $repo) {
                    return $repo->createQueryBuilder('i')
                        ->andWhere('i.deletedAtInsc IS NULL')
                        ->orderBy('i.id', 'DESC');
                },
                'choice_label' => function (Inscription $insc) {
                    return $insc->getNumeroInsc()
                        . ' - ' . $insc->getFormation()?->getTitre()
                        . ' - ' . $insc->getFormation()?->getTarif();
                },
                'label' => 'Inscription',
                'placeholder' => 'Sélectionnez une inscription',
            ])

            ->add('avance', MoneyType::class, [
                'currency' => 'XOF',
                'constraints' => [
                    new Assert\Regex([
                        'pattern' => '/^\d+$/',
                        'message' => 'Veuillez saisir uniquement des chiffres',
                    ]),
                ],
            ])
            
            ->add('moyen', ChoiceType::class, [
                'choices' => [
                    'Especes' => 'Especes',
                    'Mobile Money' => 'Mobile Money',
                ],
                'label' => 'Moyen de paiement',
            ])
          
           ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Paiement::class,
        ]);
    }
}
