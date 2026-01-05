<?php

namespace App\Form;

use App\Entity\Evaluation;
use App\Entity\Inscription;
use App\Repository\FormationRepository;
use App\Repository\InscriptionRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints as Assert;

class EditEvaluationType extends AbstractType
{
    private FormationRepository $formationRepository;

    public function __construct(FormationRepository $formationRepository)
    {
        $this->formationRepository = $formationRepository;
    }

    private function getFormationModuleChoices(): array
    {
        $formations = $this->formationRepository->createQueryBuilder('f')
            ->innerJoin('f.inscriptions', 'i')
            ->andWhere('i.deletedAtInsc IS NULL')
            ->leftJoin('f.modules', 'm')
            ->addSelect('m')
            ->getQuery()
            ->getResult();

        $options = [];
        foreach ($formations as $f) {
            foreach ($f->getModule() as $m) {
                $options[$f->getTitre() . ' du ' . $m->getDateFinMod()->format('d/m/Y') . ' sur ' . $m->getTitreMod()] = $m->getId();
            }
        }
        return $options;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'choices' => [
                    'Test niveau' => 'Test niveau',
                    'Evaluation' => 'Evaluation',
                    'Test final' => 'Test final',
                ],
                'label' => 'Type d\'évaluation',
            ])
            ->add('date', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date',
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('formation_module', ChoiceType::class, [
                'label' => 'Formation et module',
                'placeholder' => 'Sélectionnez une formation et un module',
                'choices' => $this->getFormationModuleChoices(), // tableau préparé
                'mapped' => false,
            ])
            ->add('inscription', EntityType::class, [
                'class' => Inscription::class,
                'choice_label' => function (Inscription $insc) {
                    return ($insc->getNumeroInsc() ?: '-') . ' - ' .
                           ($insc->getApprenant()?->getFirstName() ?: '') . ' ' .
                           ($insc->getApprenant()?->getLastName() ?: '');
                },
                'label' => 'Apprenant (inscription)',
                'placeholder' => 'Sélectionnez un apprenant inscrit',
                'query_builder' => function (InscriptionRepository $ir) {
                    return $ir->createQueryBuilder('i')
                        ->andWhere('i.deletedAtInsc IS NULL')
                        ->orderBy('i.id', 'DESC');
                },
                'choice_attr' => function (Inscription $insc) {
                    return ['data-formation' => $insc->getFormation()?->getId()];
                },
            ])
            ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evaluation::class,
        ]);
    }
}
