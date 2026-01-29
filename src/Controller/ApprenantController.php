<?php

namespace App\Controller;

use App\Constante\Constantes;
use App\Entity\User;
use App\Form\ApprenantType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Repository\InscriptionRepository;
use App\Repository\PaiementRepository;
use App\Repository\NoteRepository;

class ApprenantController extends AbstractController
{
    #[Route('/aff_apprenants', name: 'list_apprenant')]
    public function list(EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
            return $this->render('ErrorPage.html.twig');
        }

        $apprenants = $entityManager->getRepository(User::class)->findBy(['isApprenant' => true, 'deletedAt' => null]);

        $newApprenant = new User();
        $newApprenant->setIsApprenant(true);
        $addForm = $this->createForm(ApprenantType::class, $newApprenant);

        $editForms = [];
        foreach ($apprenants as $apprenant) {
            $editForms[$apprenant->getId()] = $this->createForm(ApprenantType::class, $apprenant)->createView();
        }

        return $this->render('user/IndexApprenant.html.twig', [
            'apprenants' => $apprenants,
            'form' => $addForm->createView(),
            'editForms' => $editForms,
        ]);
    }

    #[Route('/dash_apprenants', name: 'dash_apprenant')]
    public function AffApprenant(EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }

        $apprenants = $entityManager->getRepository(User::class)->findBy(['isApprenant' => true, 'deletedAt' => null]);

        

        return $this->render('user/AffIndexApprenant.html.twig', [
            'apprenants' => $apprenants,
           
        ]);
    }

    #[Route('/ajout_apprenant/add', name: 'add_apprenant', methods:['POST'])]
    public function add(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $user = new User();
        $user->setIsApprenant(true);

        $form = $this->createForm(ApprenantType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hashedPassword = $passwordHasher->hashPassword($user, $user->getTelephone());
        $user->setPassword($hashedPassword);

            $user->setRoles(['ROLE_APPRENANT']);
            $user->setIsFormateur(false);
            $user->setIsApprenant(true);
            
            $matricule = 'APP-' . date('Y') . '-' . strtoupper(uniqid());
            $user->setMatricule($matricule);
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Apprenant ajouté avec succès.');
        } else {
            $this->addFlash('error', 'Erreur lors de l\'ajout de l\'apprenant.');
        }

        return $this->redirectToRoute('list_apprenant');
    }

    #[Route('/mod_apprenant/edit/{id}', name: 'edit_apprenant', methods:['POST'])]
    public function edit(Request $request, User $apprenant, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $currentUser = $this->getUser();
        if ($currentUser) {
        $roles = $currentUser->getRoles();
        $role = $roles[0] ?? null;
       if ($role == Constantes::ROLE_ADMIN && $role == Constantes::ROLE_FORMATEUR) {
                return $this->render('ErrorPage.html.twig');
            }
        }
        $form = $this->createForm(ApprenantType::class, $apprenant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            

            $entityManager->flush();
            $this->addFlash('success', 'Apprenant modifié avec succès.');
        }

        return $this->redirectToRoute('list_apprenant');
    }

    #[Route('/sup_apprenant/delete/{id}', name: 'delete_apprenant', methods:['POST'])]
    public function delete(Request $request, EntityManagerInterface $entityManager, User $apprenant): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $currentUser = $this->getUser();
        if ($currentUser && !in_array(Constantes::ROLE_ADMIN, $currentUser->getRoles())) {
            return $this->render('ErrorPage.html.twig');
        }

        $apprenant->setDeletedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'Apprenant supprimé avec succès.');
        return $this->redirectToRoute('list_apprenant');
    }

    #[Route('/details_apprenant/{id}', name: 'apprenant_details')]
    public function details(User $apprenant, InscriptionRepository $inscriptionRepo, PaiementRepository $paiementRepo, NoteRepository $noteRepo): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $inscriptions = $inscriptionRepo->findBy(['apprenant' => $apprenant, 'deletedAtInsc' => null]);

        $paiements = $paiementRepo->createQueryBuilder('p')
            ->join('p.inscription', 'i')
            ->andWhere('i.apprenant = :apprenant')
            ->setParameter('apprenant', $apprenant)
            ->getQuery()
            ->getResult();

        $notes = $noteRepo->findBy(['apprenant' => $apprenant]);

        return $this->render('user/apprenant_details.html.twig', [
            'apprenant' => $apprenant,
            'inscriptions' => $inscriptions,
            'paiements' => $paiements,
            'notes' => $notes,
        ]);
    }

    

}