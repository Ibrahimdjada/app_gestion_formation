<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Form\EditUserType;
use App\Form\UserProfileType;
use App\Constante\Constantes;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserRepository;
use App\Form\UserPermissionsType;
use App\Controller\ChangePasswordType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Form\FormError;

class UserController extends AbstractController 
{
    #[Route('/aff_users', name: 'list_user')]
public function index(EntityManagerInterface $entityManager): Response
{
    $currentUser = $this->getUser();
    if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_SUPER, Constantes::ROLE_ADMIN])) {
        return $this->render('ErrorPage.html.twig');
    }

    // Récupérer tous les utilisateurs non supprimés
    $users = $entityManager->getRepository(User::class)->findBy(['deletedAt' => null,'isSuper' => false]);
    $disabledUsers = $entityManager->getRepository(User::class)->findBy(['isActive' => false]);
    // Formulaire d'ajout
    $newUser = new User();
    $addForm = $this->createForm(UserType::class, $newUser);

    // Formulaires d'édition
    $editForms = [];
    foreach ($users as $user) {
        $editForms[$user->getId()] = $this->createForm(EditUserType::class, $user)->createView();
    }

    return $this->render('user/IndexUser.html.twig', [
        'users' => $users,
        'form' => $addForm->createView(),
        'editForms' => $editForms,
        'disabledUsers' => $disabledUsers,
    ]);
}

    #[Route('/mon-profil', name: 'user_profile')]
    public function updaterUser(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        // Récupérer l'utilisateur connecté
        $user = $this->getUser();
        
        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour accéder à cette page.');
        }

        // Créer un formulaire pour modifier les informations de l'utilisateur
        $form = $this->createForm(UserProfileType::class, $user);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            
            $user=$this->getuser();
            
            $plainPassword=$form->get('password')->getData();
            if($plainPassword){
                
                $hashedPassword= $passwordHasher->hashPassword($user, $plainPassword);
                
                $user->setPassword($hashedPassword);
            }
            
            $entityManager->persist($user);
            $entityManager->flush(); // Sauvegarder les changements
            $this->addFlash('success', 'Votre profil a été mis à jour.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profil.html.twig', [
            'form' => $form->createView(),
        ]);
    }



#[Route('/ajout_users/new', name: 'add_user', methods:['POST'])]
public function add(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
{
    $currentUser = $this->getUser();
    if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
        return $this->render('ErrorPage.html.twig');
    }
    $user = new User();
    $form = $this->createForm(UserType::class, $user);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {

       $roleChoice = $form->get('roleChoice')->getData();

            // 🔹 Reset rôles
            $user->setRoles([]);
            // $user->setIsAdmin(false);
            $user->setIsFormateur(false);
            $user->setIsApprenant(false);
            $user->setIsResponsableFin(false);

            // if ($roleChoice === 'admin') {
            //     $user->setRoles(['ROLE_ADMIN']);
            //     $user->setIsAdmin(true);
            // }

            if ($roleChoice === 'formateur') {
                $user->setRoles(['ROLE_FORMATEUR']);
                $user->setIsFormateur(true);

                if (!$user->getSpecialite()) {
                    $form->get('specialite')->addError(
                        new FormError('La spécialité est obligatoire pour un formateur.')
                    );
                    return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form->createView(),
                    ]);
                }
            }

            if ($roleChoice === 'apprenant') {
                $user->setRoles(['ROLE_APPRENANT']);
                $user->setIsApprenant(true);

                // 🔹 Auto-génération du matricule
                $matricule = 'APP-' . date('Y') . '-' . strtoupper(uniqid());
                $user->setMatricule($matricule);
            }

            if ($roleChoice === 'responsable_financier') {
                $user->setRoles(['ROLE_RESPONSABLEFIN']);
                $user->setIsResponsableFin(true);

                // 🔹 Auto-génération du code financier
                $codeFinancier = 'FIN-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
                $user->setCodeFinancier($codeFinancier);
            }


        // Hachage mot de passe
        $hashedPassword = $passwordHasher->hashPassword($user, $form->get('password')->getData());
        $user->setPassword($hashedPassword);

        $entityManager->persist($user);
        $entityManager->flush(); // <-- PrePersist se déclenche ici

        $this->addFlash('success', 'Utilisateur ajouté avec succès.');
    } else {
        $this->addFlash('error', 'Certains champs sont invalides. Vérifiez les informations.');
    }

    return $this->redirectToRoute('list_user');
}

#[Route('/mod_users/{id}/edit', name: 'edit_user', methods:['POST'])]
public function edit(Request $request, User $user, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
{
    $currentUser = $this->getUser();
    if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
        return $this->render('ErrorPage.html.twig');
    }
    $form = $this->createForm(EditUserType::class, $user);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // Synchronisation des booléens à partir des rôles
        $roles = $user->getRoles();
        $user->setIsAdmin(in_array('ROLE_ADMIN', $roles));
        $user->setIsFormateur(in_array('ROLE_FORMATEUR', $roles));
        $user->setIsApprenant(in_array('ROLE_APPRENANT', $roles));
        $user->setIsResponsableFin(in_array('ROLE_RESPONSABLEFIN', $roles));

        $entityManager->flush(); // <-- PreUpdate se déclenche ici

        $this->addFlash('success', 'Utilisateur modifié avec succès.');
    }

    return $this->redirectToRoute('list_user');
}

#[Route('/sup_users/{id}/delete', name: 'delete_user', methods: ['POST'])]
public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
{
    $currentUser = $this->getUser();
    if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN])) {
        return $this->render('ErrorPage.html.twig');
    }
    if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
        // Soft delete
        $user->setDeletedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');
    }

    return $this->redirectToRoute('list_user');
}

#[Route('/aff_users/trash', name: 'list_user_trash')]
    public function trash(EntityManagerInterface $em): Response
    {
        $users = $em->getRepository(User::class)->findBy(['isActive' => false]);
        return $this->render('user/_trash_modal.html.twig', [
            'users' => $users
        ]);
    }

        #[Route('/activate_user/{id}', name: 'activate_user', methods: ['POST'])]
        public function activate(User $user, EntityManagerInterface $em): Response
        {
            $user->setIsActive(true);
            $user->setDeletedAt(null);
            $em->flush();
            return $this->redirectToRoute('list_user');
        }


    #[Route('/desact_user/{id}/desactiver', name: 'desact_user', methods: ['POST'])]
    public function desactiver(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        $users = $this->getUser();

        if (!$users) {
            return $this->redirectToRoute('app_login');
        }

        if (!\App\Security\RoleChecker::hasAny($users, [Constantes::ROLE_ADMIN, Constantes::ROLE_SUPER])) {
            return $this->render('ErrorPage.html.twig');
        }
        

        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            // Empêcher la désactivation de l'utilisateur connecté
            if ($user->getId() === $users->getId()) {
                $this->addFlash('danger', 'Vous ne pouvez pas désactiver votre propre compte.');
                return $this->redirectToRoute('list_user');
            }
            // ❌ au lieu de remove(), on désactive
            $user->setIsActive(false);
            $user->setDeletedAt(new \DateTime()); // optionnel si tu veux garder une date de désactivation

            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur désactivé avec succès.');
        }
        return $this->redirectToRoute('list_user');
    }

    #[Route('/param/users/permissions', name: 'user_permissions')]
    public function permissionsList(UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        // Only admins can access the permissions UI
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $users = $entityManager->getRepository(User::class)->findBy(['isActive' => true, 'deletedAt' => null,'isSuper' => false]);
        return $this->render('user/permissions_list.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/param/users/{id}/permissions', name: 'user_set_permissions', methods: ['GET','POST'])]
    public function setPermissions(Request $request, User $user, EntityManagerInterface $em): Response
    {
        // Only admins may set permissions
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form = $this->createForm(UserPermissionsType::class, $user);
        $form->handleRequest($request);

        // Soumission AJAX dans le modal
        if ($form->isSubmitted() && $form->isValid()) {

            $perms = [];

            // Récupération dynamique selon ton form builder
            foreach ($form as $name => $field) {
                if ($field->getData()) {
                    $perms[] = $name;
                }
            }

            $user->setPermissions($perms);
            $em->flush();

            return new Response("OK");
        }

        return $this->render('user/_permissions_modal_content.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }
    private function generateUniqueUsername(string $base, EntityManagerInterface $em): string
    {
        $username = strtolower($base);
        $original = $username;
        $i = 1;

        // Vérifie si déjà utilisé
        while ($em->getRepository(User::class)->findOneBy(['username' => $username])) {
            $username = $original . $i;
            $i++;
        }

        return $username;
    }


}
