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

class EvaluationType extends AbstractType
{
    private FormationRepository $formationRepository;

    public function __construct(FormationRepository $formationRepository)
    {
        $this->formationRepository = $formationRepository;
    }

    private function getFormationModuleChoices($formateur = null): array
    {
        $qb = $this->formationRepository->createQueryBuilder('f')
            ->leftJoin('f.inscriptions', 'i')
            ->leftJoin('f.modules', 'm')
            ->addSelect('m');
        if ($formateur) {
            $qb->andWhere('f.userForm = :formateur')
                ->setParameter('formateur', $formateur)
                ->andWhere('i.deletedAtInsc IS NULL');
        }
        // Pour admin, ne filtre pas sur userForm ni sur inscription
        $formations = $qb->getQuery()->getResult();

        $options = [];
        foreach ($formations as $f) {
            if (is_iterable($f->getModule())) {
                foreach ($f->getModule() as $m) {
                    $options[$f->getTitre() . ' du ' . $m->getDateFinMod()->format('d/m/Y') . ' - ' . $m->getTitreMod()] = $m->getId();
                }
            }
        }
        return $options;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $formateur = $options['formateur'] ?? null;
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
                    'choices' => $this->getFormationModuleChoices($formateur),
                    'mapped' => false, // on ne touche pas à l'entité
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
             ->add('fichierEval', FileType::class, [
                'label' => 'Fichier evaluation',
                'mapped' => false,  
                'required' => true,
                'constraints' => [
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger un fichier valide (PDF, Word, Excel).',
                    ])
                ],
            ])
            ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evaluation::class,
            'formateur' => null,
        ]);
    }
}
