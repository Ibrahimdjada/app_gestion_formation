<?php

namespace App\Controller;

use App\Entity\Evaluation;
use App\Form\EvaluationType;
use App\Form\EditEvaluationType;
use App\Repository\EvaluationRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use App\Repository\ModuleRepository;
use App\Constante\Constantes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\NoteRepository;
use App\Entity\Note;
use App\Form\NoteType;

class EvaluationController extends AbstractController
{
    #[Route('/evaluation', name: 'list_evaluation')]
    public function index(EvaluationRepository $repo, ModuleRepository $moduleRepo, RequestStack $requestStack): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
            return $this->render('ErrorPage.html.twig');
        }
        if ($this->isGranted('ROLE_FORMATEUR')) {
            $items = $repo->createQueryBuilder('e')
                ->join('e.formation', 'f')
                ->where('e.deletedAtEval IS NULL')
                ->andWhere('f.userForm = :formateur')
                ->setParameter('formateur', $currentUser)
                ->getQuery()
                ->getResult();
        } else {
            $items = $repo->findBy(['deletedAtEval' => null]);
        }
        $new = new Evaluation();
        $form = $this->createForm(EvaluationType::class, $new, [
            'formateur' => $this->isGranted('ROLE_FORMATEUR') ? $currentUser : null
        ]);
        $editForms = [];
        foreach ($items as $it) {
            $editForms[$it->getId()] = $this->createForm(EvaluationType::class, $it, [
                'formateur' => $this->isGranted('ROLE_FORMATEUR') ? $currentUser : null
            ])->createView();
        }
        $noteForms = [];
        foreach ($items as $evaluation) {
            $note = new Note();
            $note->setEvaluation($evaluation);
            $note->setFormateur($this->getUser());

            $noteForms[$evaluation->getId()] = $this->createForm(NoteType::class, $note)->createView();
        }
        // Préparer une map moduleId => formationId pour le filtrage côté client
        $moduleFormationMap = [];
        $modules = $moduleRepo->findAll();
        foreach ($modules as $m) {
            $modId = $m->getId();
            $formation = $m->getFormation();
            $formationId = $formation ? $formation->getId() : null;
            $moduleFormationMap[$modId] = $formationId;
        }
        // Récupérer map sauvegardée en session (module sélectionné lors de la création)
        $sessionMap = $requestStack->getSession()->get('evaluation_module_map', []);

        // Préparer une map evaluationId => module title (priorité à la sélection en session)
        $evaluationModuleMap = [];
        foreach ($items as $evaluation) {
            $label = '-';
            // priorité : si on a enregistré le module choisi en session lors de l'ajout, l'utiliser
            if (!empty($sessionMap) && isset($sessionMap[$evaluation->getId()]) && $sessionMap[$evaluation->getId()]) {
                $mSession = $moduleRepo->find($sessionMap[$evaluation->getId()]);
                if ($mSession) {
                    $evaluationModuleMap[$evaluation->getId()] = $mSession->getTitreMod();
                    continue;
                }
            }
            $ed = $evaluation->getDate();

            // Déterminer la formation de référence 
            $evalFormation = $evaluation->getFormation();
            if (!$evalFormation && $evaluation->getInscription()) {
                $evalFormation = $evaluation->getInscription()->getFormation();
            }

            if ($evalFormation) {
                // rassembler les modules appartenant à cette formation
                $candidateModules = [];
                foreach ($modules as $m) {
                    $mf = $m->getFormation();
                    if ($mf && $mf->getId() === $evalFormation->getId()) {
                        $candidateModules[] = $m;
                    }
                }

                // recherche par intervalle date — si plusieurs modules correspondent et choisir le module le plus "récent" commencé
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
                            // trier descendant — garder le plus récent (max)
                            return $bStart <=> $aStart;
                        });
                        $label = $matches[0]->getTitreMod();
                    }
                }

                //  si rien trouvé, choisir le module le plus proche par date (milieu intervalle)
                if ($label === '-' && $ed && count($candidateModules) > 0) {
                    $best = null;
                    $bestDiff = null;
                    foreach ($candidateModules as $m) {
                        $mdStart = $m->getDateDebutMod();
                        $mdEnd = $m->getDateFinMod();
                        if ($mdStart && $mdEnd) {
                            $mid = \DateTime::createFromFormat('U', (string)(($mdStart->getTimestamp() + $mdEnd->getTimestamp()) / 2));
                            $diff = abs($ed->getTimestamp() - $mid->getTimestamp());
                        } elseif ($mdEnd) {
                            $diff = abs($ed->getTimestamp() - $mdEnd->getTimestamp());
                        } elseif ($mdStart) {
                            $diff = abs($ed->getTimestamp() - $mdStart->getTimestamp());
                        } else {
                            $diff = PHP_INT_MAX;
                        }
                        if ($bestDiff === null || $diff < $bestDiff) {
                            $bestDiff = $diff;
                            $best = $m;
                        }
                    }
                    if ($best) {
                        $label = $best->getTitreMod();
                    }
                }

                // si toujours rien, prendre le premier module disponible
                if ($label === '-' && count($candidateModules) > 0) {
                    $label = $candidateModules[0]->getTitreMod();
                }
            }

            $evaluationModuleMap[$evaluation->getId()] = $label;
        }

        return $this->render('evaluation/index.html.twig', [
            'evaluations' => $items,
            'form' => $form->createView(),
            'editForms' => $editForms,
            'noteForms' => $noteForms,
            'moduleFormationMap' => $moduleFormationMap,
            'evaluationModuleMap' => $evaluationModuleMap,
        ]);
    }

    #[Route('/evaluation/new', name: 'add_evaluation', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em, ModuleRepository $moduleRepo, \App\Repository\EvaluationRepository $evaluationRepo): Response
    {
        $evaluation = new Evaluation();
        $form = $this->createForm(EvaluationType::class, $evaluation, [
            'formateur' => $this->getUser()
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            //  Gestion du module et de la formation
            $moduleId = $form->get('formation_module')->getData(); // ID du module choisi
            $module = null;
            if ($moduleId) {
                $module = $moduleRepo->find($moduleId);
                if ($module) {
                    $evaluation->setFormation($module->getFormation()); // on récupère la formation du module
                }
            }

            // Gestion de l'inscription
            $inscription = $form->get('inscription')->getData();
            if ($inscription) {
                $evaluation->setInscription($inscription);
            }

            // Création par l'utilisateur courant
            $evaluation->setCreatedBy($this->getUser());

            // Upload du fichier
            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $form['fichierEval']->getData();
            if ($uploadedFile) {
                $filename = uniqid('evaluation_') . '.' . $uploadedFile->guessExtension();
                $uploadedFile->move($this->getParameter('evaluation_upload_dir'), $filename);
                $evaluation->setFichierEval($filename);
            }
            // Vérifier s'il existe déjà une évaluation du même type pour ce module (heuristique : date dans l'intervalle du module)
            $duplicate = null;
            if ($module) {
                $qb = $evaluationRepo->createQueryBuilder('e')
                    ->andWhere('e.type = :type')
                    ->andWhere('e.inscription = :insc')
                    ->andWhere('e.dateEval BETWEEN :start AND :end')
                    ->setParameter('type', $evaluation->getType())
                    ->setParameter('insc', $evaluation->getInscription())
                    ->setParameter('start', $module->getDateDebutMod())
                    ->setParameter('end', $module->getDateFinMod())
                    ->setMaxResults(1);

                $duplicate = $qb->getQuery()->getOneOrNullResult();
            }

            if ($duplicate) {
                $this->addFlash('error', 'Une évaluation de ce type pour ce module existe déjà.');
            } else {
                $em->persist($evaluation);
                $em->flush();

                // enregistrer en session le module sélectionné pour pouvoir l'afficher exactement
                if ($module && $request->hasSession()) {
                    $map = $request->getSession()->get('evaluation_module_map', []);
                    $map[$evaluation->getId()] = $module->getId();
                    $request->getSession()->set('evaluation_module_map', $map);
                }

                $this->addFlash('success', 'Évaluation ajoutée avec succès.');
            }
        } else {
            $this->addFlash('error', 'Erreur lors de la création de l’évaluation.');
        }

        return $this->redirectToRoute('list_evaluation');
    }


    #[Route('/evaluation/{id}/edit', name: 'edit_evaluation', methods: ['POST'])]
    public function edit(Request $request, Evaluation $item, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
            return $this->render('ErrorPage.html.twig');
        }
        $form = $this->createForm(EditEvaluationType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $item->setUpdatedBy($this->getUser());
            $item->setUpdatedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Évaluation mise à jour.');
        }

        return $this->redirectToRoute('list_evaluation');
    }

    #[Route('/evaluation/{id}/delete', name: 'delete_evaluation', methods: ['POST'])]
    public function delete(Request $request, Evaluation $item, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
            return $this->render('ErrorPage.html.twig');
        }
        if ($this->isCsrfTokenValid('delete'.$item->getId(), $request->request->get('_token'))) {
            $item->setDeletedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Évaluation supprimée.');
        }

        return $this->redirectToRoute('list_evaluation');
    }

    #[Route('/evaluation/{id}/note', name: 'add_note_evaluation', methods: ['POST'])]
        public function addNote(Evaluation $evaluation, Request $request, EntityManagerInterface $em): Response
        {
                $note = new Note();
            $form = $this->createForm(\App\Form\NoteType::class, $note);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $note->setEvaluation($evaluation);
                $note->setFormateur($this->getUser());

                // récupère l'apprenant depuis l'évaluation
                $apprenant = $evaluation->getInscription()?->getApprenant();
                if (!$apprenant) {
                    $this->addFlash('error', 'Impossible de récupérer l’apprenant pour cette évaluation.');
                    return $this->redirectToRoute('list_evaluation');
                }
                $note->setApprenant($apprenant);

                // calculer l'appréciation automatiquement
                $val = $note->getValeur();
                if ($val < 10) $note->setAppreciation('Passable');
                elseif ($val < 12) $note->setAppreciation('Assez bien');
                elseif ($val < 14) $note->setAppreciation('Bien');
                elseif ($val < 16) $note->setAppreciation('Très bien');
                else $note->setAppreciation('Excellente');

                $note->setCreatedBy($this->getUser());
                $em->persist($note);
                $em->flush();

                $this->addFlash('success', 'Note ajoutée avec succès.');
            } else {
                $this->addFlash('error', 'Erreur lors de l’ajout de la note.');
            }

            return $this->redirectToRoute('list_evaluation');
        }
 
        #[Route('/note/{id}/delete', name: 'delete_note', methods: ['POST'])]
            public function deleteNote(
                Request $request,
                Note $note,
                EntityManagerInterface $em
            ): Response {

                // Vérification CSRF pour la suppression du Note
            if (!$this->isCsrfTokenValid('delete_note' . $note->getId(), $request->request->get('_token'))) {
                $this->addFlash('error', 'Token CSRF invalide.');
                return $this->redirectToRoute('list_formation');
            }

            

            // Supprimer le note
            $note->setDeletedAt(new \DateTime()); // Optionnel si tu veux soft delete
            $em->remove($note);

            $em->flush();

            $this->addFlash('success', 'Note supprimé avec succès.');

            return $this->redirectToRoute('list_eval');

        }



    #[Route('/evaluation/{id}/notes', name: 'evaluation_notes')]
    public function notes(Evaluation $item, NoteRepository $noteRepo): Response
    {
        $notes = $noteRepo->findBy(['evaluation' => $item]);

        return $this->render('evaluation/notes.html.twig', [
            'evaluation' => $item,
            'notes' => $notes,
        ]);
    }

}
