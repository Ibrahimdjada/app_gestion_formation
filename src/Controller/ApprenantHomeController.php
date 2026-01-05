<?php

namespace App\Controller;

use App\Repository\FormationRepository;
use App\Repository\InscriptionRepository;
use App\Repository\ModuleRepository;
use App\Repository\NoteRepository;
use App\Repository\EvaluationRepository;
use App\Repository\PaiementRepository;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ApprenantHomeController extends AbstractController
{
    #[Route('/apprenant/accueil', name: 'apprenant_home')]
    public function index(
        FormationRepository $formationRepository,
        InscriptionRepository $inscriptionRepository,
        ModuleRepository $moduleRepository,
        NoteRepository $noteRepository,
        EvaluationRepository $evaluationRepository,
        PaiementRepository $paiementRepository
    ): Response {
        if (!$this->isGranted('ROLE_APPRENANT')) {
            return $this->redirectToRoute('app_home');
        }

        $today = new DateTimeImmutable('today');
        $user = $this->getUser();

        // inscriptions of the current apprenant (not deleted)
        $userInscriptions = $inscriptionRepository->findBy(['apprenant' => $user, 'deletedAtInsc' => null]);

        // upcoming formations (not started yet)
        $allFormations = $formationRepository->createQueryBuilder('f')
            ->andWhere('f.dateDebut > :today')
            ->setParameter('today', $today)
            ->orderBy('f.dateDebut', 'ASC')
            ->getQuery()
            ->getResult();

        // filter out conflicting formations
        $availableFormations = [];
        foreach ($allFormations as $formation) {
            $skip = false;
            foreach ($userInscriptions as $insc) {
                $inscFormation = $insc->getFormation();
                if (!$inscFormation) continue;
                if ($inscFormation->getId() === $formation->getId()) { $skip = true; break; }

                $dDeb1 = $formation->getDateDebut();
                $dFin1 = $formation->getDateFin();
                $dDeb2 = $inscFormation->getDateDebut();
                $dFin2 = $inscFormation->getDateFin();

                if (($dDeb1 >= $dDeb2 && $dDeb1 <= $dFin2)
                    || ($dFin1 >= $dDeb2 && $dFin1 <= $dFin2)
                    || ($dDeb2 >= $dDeb1 && $dDeb2 <= $dFin1)) {
                    $skip = true;
                    break;
                }
            }
            if (!$skip) $availableFormations[] = $formation;
        }

        // modules for user's formations
        $apprenantModules = [];
        foreach ($userInscriptions as $insc) {
            $formation = $insc->getFormation();
            if (!$formation) continue;
            $mods = $moduleRepository->findBy(['formation' => $formation, 'deletedAtMod' => null]);
            foreach ($mods as $m) $apprenantModules[] = $m;
        }

        // evaluations for the apprenant (via inscription relation)
        $apprenantEvaluations = $evaluationRepository->createQueryBuilder('e')
            ->join('e.inscription', 'i')
            ->andWhere('i.apprenant = :user')
            ->setParameter('user', $user)
            ->orderBy('e.dateEval', 'DESC')
            ->getQuery()
            ->getResult();

        // notes linked to the apprenant
        $apprenantNotes = $noteRepository->findBy(['apprenant' => $user]);

        // paiements liés à l'apprenant via l'inscription
        $apprenantPaiements = $paiementRepository->createQueryBuilder('p')
            ->join('p.inscription', 'i')
            ->andWhere('i.apprenant = :user')
            ->andWhere('p.deletedAtPaie IS NULL')
            ->setParameter('user', $user)
            ->orderBy('p.datePaiement', 'DESC')
            ->getQuery()
            ->getResult();

        $ticketSupportForm = $this->createForm(\App\Form\TicketSupportType::class);

        return $this->render('apprenant/home.html.twig', [
            'inscriptions' => $userInscriptions,
            'availableFormations' => $availableFormations,
            'modules' => $apprenantModules,
            'evaluations' => $apprenantEvaluations,
            'notes' => $apprenantNotes,
            'paiements' => $apprenantPaiements,
            'form' => $ticketSupportForm->createView(),
        ]);
    }
}
