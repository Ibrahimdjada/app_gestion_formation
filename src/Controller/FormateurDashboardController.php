<?php

namespace App\Controller;

use App\Repository\FormationRepository;
use App\Repository\ModuleRepository;
use App\Repository\UserRepository;
use App\Repository\EvaluationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class FormateurDashboardController extends AbstractController
{
    #[Route('/formateur/dashboard', name: 'formateur_dashboard')]
    public function index(
        FormationRepository $formationRepository,
        ModuleRepository $moduleRepository,
        UserRepository $userRepository,
        EvaluationRepository $evaluationRepository
    ): Response {
        $user = $this->getUser();
        if (!$user || !in_array('ROLE_FORMATEUR', $user->getRoles())) {
            return $this->redirectToRoute('app_login');
        }
        $formations = $formationRepository->findBy(['userForm' => $user]);
        $modules = [];
        $evaluations = [];
        $inscriptions = [];
        $formationsDebutees = [];
        $now = new \DateTimeImmutable();
        foreach ($formations as $formation) {
            // Modules
            foreach ($formation->getModule() as $mod) {
                if ($mod->getDeletedAt() === null) {
                    $modules[] = $mod;
                }
            }
            // Evaluations
            foreach ($formation->getEvaluations() as $eval) {
                if ($eval->getDeletedAt() === null) {
                    $evaluations[] = $eval;
                }
            }
            // Inscriptions
            foreach ($formation->getInscriptions() as $insc) {
                if ($insc->getDeletedAt() === null) {
                    $inscriptions[] = $insc;
                }
            }
            // Formations débutées
            if ($formation->getDateDebut() && $formation->getDateDebut() <= $now) {
                $formationsDebutees[] = $formation;
            }
        }
        $apprenants = $userRepository->findApprenantsByFormateur($user);
        return $this->render('formateur/dashboard.html.twig', [
            'formations' => $formations,
            'modules' => $modules,
            'apprenants' => $apprenants,
            'evaluations' => $evaluations,
            'inscriptions' => $inscriptions,
            'formationsDebutees' => $formationsDebutees
        ]);
    }
}
