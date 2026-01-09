<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Repository\ModuleRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ContenuApprenantController extends AbstractController
{
    #[Route('/ContenuApprenants', name: 'contenu_apprenants')]
    public function contenu(UserRepository $userRepository, ModuleRepository $moduleRepo, RequestStack $requestStack): Response
    {
       
        if ($this->isGranted('ROLE_FORMATEUR')) {
            $user = $this->getUser();
            $apprenants = [];
            $allApprenants = $userRepository->findBy([
                'isApprenant' => true,
                'deletedAt' => null
            ]);
            foreach ($allApprenants as $apprenant) {
                foreach ($apprenant->getInscriptions() as $inscription) {
                    $formation = $inscription->getFormation();
                    if ($formation && $formation->getUserForm() && $formation->getUserForm()->getId() === $user->getId()) {
                        $apprenants[] = $apprenant;
                        break;
                    }
                }
            }
        } else {
            $apprenants = $userRepository->findBy([
                'isApprenant' => true,
                'deletedAt' => null
            ]);
        }
        
        // Filtrer les modules liés au formateur connecté
        $user = $this->getUser();
        if ($this->isGranted('ROLE_FORMATEUR')) {
            $modules = $moduleRepo->createQueryBuilder('m')
                ->join('m.formation', 'f')
                ->where('f.userForm = :formateur')
                ->setParameter('formateur', $user)
                ->getQuery()
                ->getResult();
        } else {
            $modules = $moduleRepo->findAll();
        }
        $sessionMap = $requestStack->getSession()->get('evaluation_module_map', []);
        $evaluationModuleMap = [];

        foreach ($apprenants as $apprenant) {
            foreach ($apprenant->getInscriptions() as $inscription) {
                $formation = $inscription->getFormation();
                if (!$formation) continue;

                // collect modules for this formation
                $candidateModules = [];
                foreach ($modules as $m) {
                    $mf = $m->getFormation();
                    if ($mf && $formation && $mf->getId() === $formation->getId()) {
                        $candidateModules[] = $m;
                    }
                }
                // iterate evaluations of this formation
                foreach ($formation->getEvaluations() as $eval) {
                    $eid = $eval->getId();
                    // priority: session map
                    if (!empty($sessionMap) && isset($sessionMap[$eid]) && $sessionMap[$eid]) {
                        $m = $moduleRepo->find($sessionMap[$eid]);
                        if ($m) {
                            $evaluationModuleMap[$eid] = $m->getTitreMod();
                            continue;
                        }
                    }
                    // otherwise try to match by date
                    $label = '-';
                    $ed = $eval->getDate();
                    if ($ed) {
                        $matches = [];
                        foreach ($candidateModules as $m) {
                            $mdStart = $m->getDateDebutMod();
                            $mdEnd = $m->getDateFinMod();
                            if ($mdStart && $mdEnd && $ed >= $mdStart && $ed <= $mdEnd) {
                                $matches[] = $m;
                            }
                        }
                        if (count($matches) > 0) {
                            usort($matches, function($a, $b) {
                                $aStart = $a->getDateDebutMod() ? $a->getDateDebutMod()->getTimestamp() : 0;
                                $bStart = $b->getDateDebutMod() ? $b->getDateDebutMod()->getTimestamp() : 0;
                                return $bStart <=> $aStart;
                            });
                            $label = $matches[0]->getTitreMod();
                        }
                    }

                    if ($label === '-' && count($candidateModules) > 0) {
                        $label = $candidateModules[0]->getTitreMod();
                    }

                    $evaluationModuleMap[$eid] = $label;
                }
            }
        }

        return $this->render('contenu/contenu_apprenants.html.twig', [
            'apprenants' => $apprenants,
            'evaluationModuleMap' => $evaluationModuleMap,
        ]);
    }
}
