<?php

namespace App\Controller;

use App\Constante\Constantes;
use App\Entity\User;
use App\Form\FormateurType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Repository\FormationRepository;

class FormateurController extends AbstractController
{
    #[Route('/aff_formateurs', name: 'list_formateur')]
    public function list(EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
            return $this->render('ErrorPage.html.twig');
        }

        $formateurs = $entityManager->getRepository(User::class)->findBy(['isFormateur' => true, 'deletedAt' => null]);

        $newFormateur = new User();
        $newFormateur->setIsFormateur(true);
        $addForm = $this->createForm(FormateurType::class, $newFormateur);

        $editForms = [];
        foreach ($formateurs as $formateur) {
            $editForms[$formateur->getId()] = $this->createForm(FormateurType::class, $formateur)->createView();
        }

        return $this->render('user/IndexFormateur.html.twig', [
            'formateurs' => $formateurs,
            'form' => $addForm->createView(),
            'editForms' => $editForms,
        ]);
    }

    #[Route('/dash_formateurs', name: 'dash_formateur')]
    public function AffFormation(EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
            return $this->render('ErrorPage.html.twig');
        }

        $formateurs = $entityManager->getRepository(User::class)->findBy(['isFormateur' => true, 'deletedAt' => null]);

        

        return $this->render('user/AffIndexFormateur.html.twig', [
            'formateurs' => $formateurs,
            
        ]);
    }

    #[Route('/ajout_formateur/add', name: 'add_formateur', methods:['POST'])]
    public function add(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = new User();
        $user->setIsFormateur(true);

        $form = $this->createForm(FormateurType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hashedPassword = $passwordHasher->hashPassword($user, $user->getTelephone());
        $user->setPassword($hashedPassword);

            $user->setRoles(['ROLE_FORMATEUR']);
            $user->setIsFormateur(true);
            $user->setIsApprenant(false);

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Formateur ajouté avec succès.');
        } else {
            $this->addFlash('error', 'Erreur lors de l\'ajout du formateur.');
        }

        return $this->redirectToRoute('list_formateur');
    }

    #[Route('/mod_formateur/edit/{id}', name: 'edit_formateur', methods:['POST'])]
    public function edit(Request $request, User $formateur, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(FormateurType::class, $formateur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Vérifie si mot de passe changé
           

            $entityManager->flush();
            $this->addFlash('success', 'Formateur modifié avec succès.');
        }

        return $this->redirectToRoute('list_formateur');
    }

    #[Route('/sup_formateur/delete/{id}', name: 'delete_formateur', methods:['POST'])]
    public function delete(Request $request, EntityManagerInterface $entityManager, User $formateur): Response
    {
        $currentUser = $this->getUser();
        if ($currentUser && !in_array(Constantes::ROLE_ADMIN, $currentUser->getRoles())) {
            return $this->render('ErrorPage.html.twig');
        }

        // Soft delete
        $formateur->setDeletedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'Formateur supprimé avec succès.');
        return $this->redirectToRoute('list_formateur');
    }

    #[Route('/details_formateur/{id}', name: 'formateur_details')]
    public function formations(User $formateur, FormationRepository $formationRepository): Response
    {
        $currentUser = $this->getUser();
        if (!$currentUser || !\App\Security\RoleChecker::hasAny($currentUser, [
            Constantes::ROLE_ADMIN,
            Constantes::ROLE_FORMATEUR,
            Constantes::ROLE_RESPONSABLEFIN
        ])) {
            return $this->render('ErrorPage.html.twig');
        }
        $formations = $formationRepository->findBy(['userForm' => $formateur, 'deletedAtForm' => null]);
        return $this->render('user/formateur_details.html.twig', [
            'formateur' => $formateur,
            'formations' => $formations,
        ]);
    }

}