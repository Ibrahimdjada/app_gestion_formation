<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\SecurityAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Form\FormError;
use App\Repository\UserRepository;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, Security $security, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
         $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $telephone = $user->getTelephone();

            $existingUser = $userRepository->findOneBy(['telephone' => $telephone]);

            if ($existingUser) {
                $form->get('telephone')->addError(
                    new FormError('Ce numéro de téléphone est déjà utilisé.')
                );

                return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form->createView(),
                ]);
            }
            $roleChoice = $form->get('roleChoice')->getData();

            
            $user->setRoles([]);
            $user->setIsAdmin(false);
            $user->setIsFormateur(false);
            $user->setIsApprenant(false);
            $user->setIsResponsableFin(false);

            if ($roleChoice === 'admin') {
                $user->setRoles(['ROLE_ADMIN']);
                $user->setIsAdmin(true);
            }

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

                
                $matricule = 'APP-' . date('Y') . '-' . strtoupper(uniqid());
                $user->setMatricule($matricule);
            }

            if ($roleChoice === 'responsable_financier') {
                $user->setRoles(['ROLE_RESPONSABLEFIN']);
                $user->setIsResponsableFin(true);

               
                $codeFinancier = 'FIN-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
                $user->setCodeFinancier($codeFinancier);
            }

            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $confirmPassword = $form->get('confirmPassword')->getData();

            if ($plainPassword !== $confirmPassword) {
                $form->get('confirmPassword')->addError(new FormError('Passwords do not match.'));
            } else {
                $user->setFirstName(ucfirst(strtolower($user->getFirstName())));
                $user->setLastName(ucfirst(strtolower($user->getLastName())));
                
                $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));
                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Registration successful! You can now log in.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}
