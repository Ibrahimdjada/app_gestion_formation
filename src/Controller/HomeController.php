<?php

namespace App\Controller;

use App\Repository\FormationRepository;
use App\Repository\InscriptionRepository;
use App\Repository\UserRepository;
use App\Repository\ModuleRepository;
use App\Repository\NoteRepository;
use App\Repository\PaiementRepository;
use App\Repository\EvaluationRepository;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/accueil', name: 'app_home')]
    public function index(
        FormationRepository $formationRepository,
        UserRepository $userRepository,
        InscriptionRepository $inscriptionRepository,
        ModuleRepository $moduleRepository,
        NoteRepository $noteRepository,
        PaiementRepository $paiementRepository,
        EvaluationRepository $evaluationRepository
    ): Response {
        $today = new DateTimeImmutable('today');

        // Redirection selon le rôle
        if ($this->isGranted('ROLE_APPRENANT')) {
            return $this->redirectToRoute('apprenant_home');
        }
        if ($this->isGranted('ROLE_FORMATEUR')) {
            return $this->redirectToRoute('formateur_dashboard');
        }
        if ($this->isGranted('ROLE_RESPONSABLEFIN')) {
            return $this->redirectToRoute('dashboard_responsablefin');
        }
        if ($this->isGranted('ROLE_SUPER')) {
            return $this->redirectToRoute('dashboard_superadmin');
        }

    

        $totalFormations   = $formationRepository->count([]);
        $totalApprenants   = $userRepository->count(['isApprenant' => true]);
        $totalInscriptions = $inscriptionRepository->count([]);
        $inscriptionsEnAttente = $inscriptionRepository->count(['statutInsc' => 'En attente']);

        
        $prochainesFormations = $formationRepository->createQueryBuilder('f')
            ->where('f.dateDebut >= :today')
            ->setParameter('today', $today)
            ->orderBy('f.dateDebut', 'ASC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        $annee = (int) $today->format('Y');

        // On récupère toutes les inscriptions de l'année en cours
        $inscriptionsAnnee = $inscriptionRepository->createQueryBuilder('i')
            ->where('i.dateInsc BETWEEN :debut AND :fin')
            ->setParameter('debut', new \DateTimeImmutable($annee . '-01-01'))
            ->setParameter('fin', new \DateTimeImmutable($annee . '-12-31'))
            ->getQuery()
            ->getResult();

        $inscriptionsParMois = array_fill(1, 12, 0);

        foreach ($inscriptionsAnnee as $inscription) {
            /** @var \App\Entity\Inscription $inscription */
            $mois = (int) $inscription->getDateInsc()->format('n'); // 1..12
            $inscriptionsParMois[$mois]++;
        }
        $inscriptionsParMoisValues = array_values($inscriptionsParMois);

        $totalModules = $moduleRepository->count([]);
       
        $totalFormateurs = $userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_FORMATEUR%')
            ->getQuery()->getSingleScalarResult();

        $totalNotes = $noteRepository->count([]);
        $totalPaiements = $paiementRepository->count([]);

       
        $qb = $paiementRepository->createQueryBuilder('p')
            ->select('SUM(p.avance) as totalAvance')
            ->andWhere('p.avance IS NOT NULL');
        $totalAvance = $qb->getQuery()->getSingleScalarResult() ?: 0;

        
        $recentEvaluations = $evaluationRepository->createQueryBuilder('e')
            ->orderBy('e.dateEval', 'DESC')
            ->setMaxResults(5)
            ->getQuery()->getResult();

        $recentPaiements = $paiementRepository->createQueryBuilder('p')
            ->orderBy('p.datePaiement', 'DESC')
            ->setMaxResults(5)
            ->getQuery()->getResult();

        return $this->render('dashboard.html.twig', [
            'totalFormations'       => $totalFormations,
            'totalApprenants'       => $totalApprenants,
            'totalInscriptions'     => $totalInscriptions,
            'inscriptionsEnAttente' => $inscriptionsEnAttente,
            'prochainesFormations'  => $prochainesFormations,
            'inscriptionsParMois'   => $inscriptionsParMois,       
            'inscriptionsParMoisValues' => $inscriptionsParMoisValues, 
            'annee'                 => $annee,
            'totalModules'          => $totalModules,
            'totalFormateurs'       => $totalFormateurs,
            'totalNotes'            => $totalNotes,
            'totalPaiements'        => $totalPaiements,
            'totalAvance'           => $totalAvance,
            'recentEvaluations'     => $recentEvaluations,
            'recentPaiements'       => $recentPaiements,
            // Apprenant-specific data (if user is apprenant, these keys may be used by the template)
            'apprenantView'         => $this->isGranted('ROLE_APPRENANT'),
            'userInscriptions'      => null,
            'availableFormations'   => null,
            'apprenantModules'      => null,
            'apprenantEvaluations'  => null,
            'apprenantNotes'        => null,
        ]);
    }
}
