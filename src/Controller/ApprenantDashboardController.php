<?php

namespace App\Controller;

use App\Repository\FormationRepository;
use App\Repository\InscriptionRepository;
use App\Repository\ModuleRepository;
use App\Repository\NoteRepository;
use App\Repository\EvaluationRepository;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

class ApprenantDashboardController extends AbstractController
{
    #[Route('/apprenant/data', name: 'apprenant_data', methods: ['GET'])]
    public function data(
        Request $request,
        FormationRepository $formationRepository,
        InscriptionRepository $inscriptionRepository,
        ModuleRepository $moduleRepository,
        NoteRepository $noteRepository,
        EvaluationRepository $evaluationRepository
    ) {
        if (!$this->isGranted('ROLE_APPRENANT')) {
            return new JsonResponse(['error' => 'Access denied'], 403);
        }

        $today = new DateTimeImmutable('today');
        $user = $this->getUser();

        // user's inscriptions
        $userInscriptions = $inscriptionRepository->findBy(['apprenant' => $user, 'deletedAtInsc' => null]);
        $inscriptionsJson = [];
        foreach ($userInscriptions as $insc) {
            $formation = $insc->getFormation();
            $inscriptionsJson[] = [
                'id' => $insc->getId(),
                'numero' => $insc->getNumeroInsc() ?: sprintf('Insc%04d', $insc->getId()),
                'formation' => $formation ? ['id' => $formation->getId(), 'titre' => $formation->getTitre()] : null,
                'dateInsc' => $insc->getDateInsc() ? $insc->getDateInsc()->format('Y-m-d') : null,
                'statut' => $insc->getStatutInsc(),
            ];
        }

        // upcoming formations
        $allFormations = $formationRepository->createQueryBuilder('f')
            ->andWhere('f.dateFin >= :today')
            ->setParameter('today', $today)
            ->orderBy('f.dateDebut', 'ASC')
            ->getQuery()
            ->getResult();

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
            if (!$skip) {
                $availableFormations[] = [
                    'id' => $formation->getId(),
                    'titre' => $formation->getTitre(),
                    'dateDebut' => $formation->getDateDebut() ? $formation->getDateDebut()->format('Y-m-d') : null,
                    'dateFin' => $formation->getDateFin() ? $formation->getDateFin()->format('Y-m-d') : null,
                ];
            }
        }

        // modules for user's formations
        $apprenantModules = [];
        foreach ($userInscriptions as $insc) {
            $formation = $insc->getFormation();
            if (!$formation) continue;
            $mods = $moduleRepository->findBy(['formation' => $formation, 'deletedAt' => null]);
            foreach ($mods as $m) {
                $apprenantModules[] = [
                    'id' => $m->getId(),
                    'titre' => $m->getTitreMod(),
                    'formation_id' => $formation->getId(),
                ];
            }
        }

        // evaluations (via inscription -> apprenant)
        $evaluations = [];
        try {
            $evs = $evaluationRepository->createQueryBuilder('e')
                ->join('e.inscription', 'i')
                ->andWhere('i.apprenant = :user')
                ->setParameter('user', $user)
                ->orderBy('e.dateEval', 'DESC')
                ->getQuery()
                ->getResult();

            foreach ($evs as $e) {
                $evaluations[] = [
                    'id' => $e->getId(),
                    'type' => $e->getType(),
                    'date' => $e->getDate() ? $e->getDate()->format('Y-m-d') : null,
                    'formation' => $e->getFormation() ? ['id' => $e->getFormation()->getId(), 'titre' => $e->getFormation()->getTitre()] : null,
                ];
            }
        } catch (\Throwable $ex) {
            // ignore
        }

        $notes = [];
        $nset = $noteRepository->findBy(['apprenant' => $user]);
        foreach ($nset as $n) {
            $notes[] = [
                'id' => $n->getId(),
                'note' => $n->getValeur() ?? $n->getAppreciation(),
                'evaluation_id' => $n->getEvaluation() ? $n->getEvaluation()->getId() : null,
            ];
        }

        return new JsonResponse([
            'inscriptions' => $inscriptionsJson,
            'availableFormations' => $availableFormations,
            'modules' => $apprenantModules,
            'evaluations' => $evaluations,
            'notes' => $notes,
        ]);
    }
}
