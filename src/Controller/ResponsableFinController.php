<?php

namespace App\Controller;

use App\Constante\Constantes;
use App\Entity\User;
use App\Form\ResponsableFinType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Repository\InscriptionRepository;
use App\Repository\PaiementRepository;
use App\Repository\NoteRepository;

class ResponsableFinController extends AbstractController
{
    #[Route('/aff_responsableFins', name: 'list_responsableFin')]
    public function list(EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }

        $responsableFins = $entityManager->getRepository(User::class)->findBy(['isResponsableFin' => true, 'deletedAt' => null]);

        $newresponsableFin = new User();
        $newresponsableFin->setIsResponsableFin(true);
        $addForm = $this->createForm(ResponsableFinType::class, $newresponsableFin);

        $editForms = [];
        foreach ($responsableFins as $responsableFin) {
            $editForms[$responsableFin->getId()] = $this->createForm(ResponsableFinType::class, $responsableFin)->createView();
        }

        return $this->render('user/IndexresponsableFin.html.twig', [
            'responsableFins' => $responsableFins,
            'form' => $addForm->createView(),
            'editForms' => $editForms,
        ]);
    }

    #[Route('/ajout_responsableFin/add', name: 'add_responsableFin', methods:['POST'])]
    public function add(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $user = new User();
        $user->setIsResponsableFin(true);

        $form = $this->createForm(ResponsableFinType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hashedPassword = $passwordHasher->hashPassword($user, $user->getTelephone());
        $user->setPassword($hashedPassword);

            $user->setRoles(['ROLE_RESPONSABLEFIN']);
            
            $user->setIsAdmin(false);
            $user->setIsFormateur(false);
            $user->setIsApprenant(false);
            $user->setIsResponsableFin(true);
            
            $matricule = 'APP-' . date('Y') . '-' . strtoupper(uniqid());
            $user->setMatricule($matricule);
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'responsableFin ajouté avec succès.');
        } else {
            $this->addFlash('error', 'Erreur lors de l\'ajout de l\'responsableFin.');
        }

        return $this->redirectToRoute('list_responsableFin');
    }

    #[Route('/mod_responsableFin/edit/{id}', name: 'edit_responsableFin', methods:['POST'])]
    public function edit(Request $request, User $responsableFin, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $form = $this->createForm(ResponsableFinType::class, $responsableFin);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            

            $entityManager->flush();
            $this->addFlash('success', 'responsableFin modifié avec succès.');
        }

        return $this->redirectToRoute('list_responsableFin');
    }

    #[Route('/sup_responsableFin/delete/{id}', name: 'delete_responsableFin', methods:['POST'])]
    public function delete(Request $request, EntityManagerInterface $entityManager, User $responsableFin): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }

        $responsableFin->setDeletedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'responsableFin supprimé avec succès.');
        return $this->redirectToRoute('list_responsableFin');
    }

    #[Route('/responsableFin/{id}/details', name: 'responsableFin_details')]
    public function details(User $responsableFin, InscriptionRepository $inscriptionRepo, PaiementRepository $paiementRepo, NoteRepository $noteRepo): Response
    {
        $inscriptions = $inscriptionRepo->findBy(['responsableFin' => $responsableFin, 'deletedAt' => null]);

       
        $paiements = $paiementRepo->createQueryBuilder('p')
            ->join('p.inscription', 'i')
            ->andWhere('i.responsableFin = :responsableFin')
            ->setParameter('responsableFin', $responsableFin)
            ->getQuery()
            ->getResult();

        $notes = $noteRepo->findBy(['responsableFin' => $responsableFin]);

        return $this->render('user/responsableFin_details.html.twig', [
            'responsableFin' => $responsableFin,
            'inscriptions' => $inscriptions,
            'paiements' => $paiements,
            'notes' => $notes,
        ]);
    }
        #[Route('/responsablefin/dashboard', name: 'dashboard_responsablefin')]
    public function dashboard(PaiementRepository $paiementRepository): Response
    {
        $currentUser = $this->getUser();
        if (!$this->isGranted('ROLE_RESPONSABLEFIN')) {
            return $this->render('ErrorPage.html.twig');
        }

        $totalPaiements = $paiementRepository->count([]);
        $qb = $paiementRepository->createQueryBuilder('p');
        $paiementsNonPaye = $qb
            ->select('COUNT(p.id)')
            ->where("p.statutPaiement LIKE 'Non payé%' OR p.statutPaiement LIKE 'Payé%'")
            ->getQuery()
            ->getSingleScalarResult();

        $paiementsValides = $paiementRepository->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where("p.statutPaiement LIKE '%Validé'")
            ->getQuery()
            ->getSingleScalarResult();

        $paiementsRefuses = $paiementRepository->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where("p.statutPaiement LIKE '%Refusé'")
            ->getQuery()
            ->getSingleScalarResult();

        $montantTotalValide = $paiementRepository->createQueryBuilder('p')
            ->select('SUM(p.avance)')
            ->where("p.statutPaiement LIKE '%Validé'")
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $montantTotalPaiements = $paiementRepository->createQueryBuilder('p')
            ->select('SUM(p.avance)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        return $this->render('responsablefin/dashboard.html.twig', [
            'totalPaiements' => $totalPaiements,
            'paiementsNonPaye' => $paiementsNonPaye,
            'paiementsValides' => $paiementsValides,
            'paiementsRefuses' => $paiementsRefuses,
            'montantTotalValide' => $montantTotalValide,
            'montantTotalPaiements' => $montantTotalPaiements,
        ]);
    }
}