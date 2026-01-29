<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Form\InscriptionType;
use App\Repository\InscriptionRepository;
use App\Constante\Constantes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Routing\Annotation\Route;

class InscriptionController extends AbstractController
{
    #[Route('/inscription', name: 'list_inscription')]
    public function index(InscriptionRepository $repo): Response
    {
        
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_RESPONSABLEFIN, Constantes::ROLE_APPRENANT])) {
                return $this->render('ErrorPage.html.twig');
            }

        $currentUserRoles = $currentUser ? $currentUser->getRoles() : [];
        // Si responsable financier, ne voir que les inscriptions en attente
        if (in_array(Constantes::ROLE_RESPONSABLEFIN, $currentUserRoles)) {
            $inscriptions = $repo->findBy([
                'deletedAtInsc' => null,
                'statutInsc' => 'En attente',
            ]);
        } else {
            $inscriptions = $repo->findBy(['deletedAtInsc' => null]);
        }
        $new = new Inscription();
        $form = $this->createForm(InscriptionType::class, $new);

        $editForms = [];
        foreach ($inscriptions as $insc) {
            $editForms[$insc->getId()] = $this->createForm(InscriptionType::class, $insc)->createView();
        }

        // Paiement rapide forms pour chaque inscription
        $paiementRapideForms = [];
        foreach ($inscriptions as $insc) {
            $paiementRapideForms[$insc->getId()] = $this->createForm(\App\Form\PaiementRapideType::class)->createView();
        }

        return $this->render('inscription/index.html.twig', [
            'inscriptions' => $inscriptions,
            'form' => $form->createView(),
            'editForms' => $editForms,
            'paiementRapideForms' => $paiementRapideForms,
        ]);
    }

    #[Route('/dash_inscription', name: 'dash_inscription')]
    public function AffInscription(InscriptionRepository $repo): Response
    {
        
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_RESPONSABLEFIN, Constantes::ROLE_APPRENANT])) {
                return $this->render('ErrorPage.html.twig');
            }

        $inscriptions = $repo->findBy(['deletedAtInsc' => null]);
        

        return $this->render('inscription/Affindex.html.twig', [
            'inscriptions' => $inscriptions,
            
        ]);
    }

    #[Route('/inscription/new', name: 'add_inscription', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_RESPONSABLEFIN, Constantes::ROLE_APPRENANT])) {
                return $this->render('ErrorPage.html.twig');
            }
             $dateJour = new \DateTime();
            
        $insc = new Inscription();
        $form = $this->createForm(InscriptionType::class, $insc);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $insc->setCreatedBy($this->getUser());

            $insc->setStatutInsc('En attente');
            $insc->setDateInsc($dateJour);
            if ($insc->getDateInsc() >= $insc->getFormation()->getDateDebut()) {
                $this->addFlash('error', 'La date d\'inscription doit être postérieure à la date de début de la formation.');
                return $this->redirectToRoute('list_inscription');
            }

            $existing = $em->getRepository(Inscription::class)->findOneBy([
                'apprenant' => $insc->getApprenant(),
                'formation' => $insc->getFormation(),
                'deletedAtInsc' => null
            ]);

            if ($existing) {
                $this->addFlash('error', 'Cet apprenant est déjà inscrit à cette formation.');
                return $this->redirectToRoute('list_inscription');
            }

            $formation = $insc->getFormation();
            $dateDebut = $formation->getDateDebut();
            $dateFin   = $formation->getDateFin();

            $qb = $em->getRepository(Inscription::class)->createQueryBuilder('i')
                ->join('i.formation', 'f')
                ->where('i.apprenant = :apprenant')
                ->andWhere('i.deletedAtInsc IS NULL')
                ->andWhere(
                    '( :dateDebut BETWEEN f.dateDebut AND f.dateFin )
                    OR ( :dateFin BETWEEN f.dateDebut AND f.dateFin )
                    OR ( f.dateDebut BETWEEN :dateDebut AND :dateFin )'
                )
                ->setParameter('apprenant', $insc->getApprenant())
                ->setParameter('dateDebut', $dateDebut)
                ->setParameter('dateFin', $dateFin);

            $conflict = $qb->getQuery()->getOneOrNullResult();

            if ($conflict) {
                $this->addFlash(
                    'error',
                    'Cet apprenant à déja une autre formation sur la même période.'
                );
                return $this->redirectToRoute('list_inscription');
            }

            $em->persist($insc);
            $em->flush();

            // If the apprenant already has a previous numeroInsc, reuse it
            $existingNumeroRow = $em->getRepository(Inscription::class)->createQueryBuilder('i')
                ->select('i.numeroInsc')
                ->andWhere('i.apprenant = :apprenant')
                ->andWhere('i.deletedAtInsc IS NULL')
                ->andWhere('i.numeroInsc IS NOT NULL')
                ->andWhere('i.id != :currentId')
                ->setParameter('apprenant', $insc->getApprenant())
                ->setParameter('currentId', $insc->getId())
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();

            if ($existingNumeroRow && isset($existingNumeroRow['numeroInsc'])) {
                $insc->setNumeroInsc($existingNumeroRow['numeroInsc']);
            } else {
                $insc->setNumeroInsc(sprintf('Insc%04d', $insc->getId()));
            }
            $em->flush();

            $this->addFlash('success', 'Inscription ajoutée.');
        } else {
            $this->addFlash('error', 'Erreur lors de la création de l\'inscription.');
        }

        return $this->redirectToRoute('list_inscription');
    }

    #[Route('/inscription/ajax/new', name: 'add_inscription_ajax', methods: ['POST'])]
    public function addAjax(Request $request, EntityManagerInterface $em, CsrfTokenManagerInterface $csrfManager): JsonResponse
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_RESPONSABLEFIN, Constantes::ROLE_APPRENANT])) {
            return new JsonResponse(['status' => 'error', 'message' => 'Accès non autorisé.'], 403);
        }

        $token = $request->request->get('_token');
        if (!$csrfManager->isTokenValid(new CsrfToken('inscription_ajax', $token))) {
            return new JsonResponse(['status' => 'error', 'message' => 'Jeton CSRF invalide.'], 400);
        }

        $apprenantId = $request->request->get('apprenant');
        $formationId = $request->request->get('formation');
        $dateInsc = $request->request->get('dateInsc');

        if (!$apprenantId || !$formationId || !$dateInsc) {
            return new JsonResponse(['status' => 'error', 'message' => 'Données manquantes.'], 400);
        }

        // build Inscription entity
        $insc = new Inscription();
        $userRepo = $em->getRepository(\App\Entity\User::class);
        $formationRepo = $em->getRepository(\App\Entity\Formation::class);

        $apprenant = $userRepo->find($apprenantId);
        $formation = $formationRepo->find($formationId);

        if (!$apprenant || !$formation) {
            return new JsonResponse(['status' => 'error', 'message' => 'Apprenant ou formation introuvable.'], 404);
        }

        try {
            $date = new \DateTime($dateInsc);
        } catch (\Exception $e) {
            return new JsonResponse(['status' => 'error', 'message' => 'Date invalide.'], 400);
        }

        $insc->setApprenant($apprenant);
        $insc->setFormation($formation);
        $insc->setDateInsc($date);
        $insc->setCreatedBy($this->getUser());
        $insc->setStatutInsc('En attente');

        // validation: must be after formation start
        if ($insc->getDateInsc() >= $formation->getDateDebut()) {
            return new JsonResponse(['status' => 'error', 'message' => 'La date d\'inscription doit être postérieure à la date de début de la formation.'], 400);
        }

        $existing = $em->getRepository(Inscription::class)->findOneBy([
            'apprenant' => $apprenant,
            'formation' => $formation,
            'deletedAtInsc' => null
        ]);
        if ($existing) {
            return new JsonResponse(['status' => 'error', 'message' => 'Cet apprenant est déjà inscrit à cette formation.'], 400);
        }

        // conflict check (same as add())
        $dateDebut = $formation->getDateDebut();
        $dateFin   = $formation->getDateFin();

        $qb = $em->getRepository(Inscription::class)->createQueryBuilder('i')
            ->join('i.formation', 'f')
            ->where('i.apprenant = :apprenant')
            ->andWhere('i.deletedAtInsc IS NULL')
            ->andWhere(
                '( :dateDebut BETWEEN f.dateDebut AND f.dateFin )
                OR ( :dateFin BETWEEN f.dateDebut AND f.dateFin )
                OR ( f.dateDebut BETWEEN :dateDebut AND :dateFin )'
            )
            ->setParameter('apprenant', $apprenant)
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin);

        $conflict = $qb->getQuery()->getOneOrNullResult();
        if ($conflict) {
            return new JsonResponse(['status' => 'error', 'message' => 'Cet apprenant a déjà une autre formation sur la même période.'], 400);
        }

        $em->persist($insc);
        $em->flush();

        // reuse existing numeroInsc for this apprenant if present
        $existingNumeroRow = $em->getRepository(Inscription::class)->createQueryBuilder('i')
            ->select('i.numeroInsc')
            ->andWhere('i.apprenant = :apprenant')
            ->andWhere('i.deletedAtInsc IS NULL')
            ->andWhere('i.numeroInsc IS NOT NULL')
            ->andWhere('i.id != :currentId')
            ->setParameter('apprenant', $apprenant)
            ->setParameter('currentId', $insc->getId())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($existingNumeroRow && isset($existingNumeroRow['numeroInsc'])) {
            $insc->setNumeroInsc($existingNumeroRow['numeroInsc']);
        } else {
            $insc->setNumeroInsc(sprintf('Insc%04d', $insc->getId()));
        }
        $em->flush();

        return new JsonResponse(['status' => 'success', 'message' => 'Inscription ajoutée.', 'inscriptionId' => $insc->getId()]);
    }

    #[Route('/inscription/{id}/edit', name: 'edit_inscription', methods: ['POST'])]
    public function edit(Request $request, Inscription $insc, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
                return $this->render('ErrorPage.html.twig');
            }
        $form = $this->createForm(InscriptionType::class, $insc);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
             $insc->setStatutInsc('En attente');
            $insc->setUpdatedBy($this->getUser());
            $insc->setUpdatedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Inscription mise à jour.');
        }

        return $this->redirectToRoute('list_inscription');
    }

    #[Route('/inscription/{id}/delete', name: 'delete_inscription', methods: ['POST'])]
    public function delete(Request $request, Inscription $insc, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
                return $this->render('ErrorPage.html.twig');
            }
        if ($this->isCsrfTokenValid('delete'.$insc->getId(), $request->request->get('_token'))) {
            $insc->setDeletedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Inscription annulée.');
        }
        
        return $this->redirectToRoute('list_inscription');
    }
}
