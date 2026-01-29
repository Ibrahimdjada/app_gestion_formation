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
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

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
        #[Route('/forgot-password', name: 'app_forgot_password')]
    public function forgotPassword(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $email = $request->request->get('email');
        $success = null;
        $error = null;
        $resetUrl = null;
        if ($request->isMethod('POST')) {
            if (!$email) {
                $error = "Veuillez entrer votre adresse email.";
            } else {
                $user = $userRepository->findOneBy(['email' => $email]);
                if (!$user) {
                    $error = "Aucun utilisateur trouvé avec cet email.";
                } else {
                    // Toujours générer un nouveau token et écraser l'ancien
                    $token = bin2hex(random_bytes(32));
                    $user->setResetToken($token);
                    $user->setResetTokenCreatedAt(new \DateTimeImmutable());
                    $entityManager->persist($user);
                    $entityManager->flush();

                    // Générer l'URL absolue
                    $resetUrl = $this->generateUrl('app_reset_password', ['token' => $token], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);

                    // Envoi du mail avec le lien
                    $emailMessage = (new Email())
                        ->from('no-reply@app-gestion-formation.com')
                        ->to($user->getEmail())
                        ->subject('Réinitialisation de votre mot de passe')
                        ->html('<p>Bonjour,</p>' .
                            '<p>Pour réinitialiser votre mot de passe, cliquez sur le bouton ci-dessous :</p>' .
                            '<p><a href="' . $resetUrl . '" style="display:inline-block;padding:10px 20px;background:#28a745;color:#fff;text-decoration:none;border-radius:5px;">Réinitialiser mon mot de passe</a></p>' .
                            '<p>Ce lien expirera dans 1 heure.</p>');
                    try {
                        $mailer->send($emailMessage);
                        $success = "Un lien de réinitialisation a été envoyé à votre adresse.";
                    } catch (\Exception $e) {
                        $error = "Erreur lors de l'envoi de l'email : " . $e->getMessage();
                    }
                }
            }
        }
        return $this->render('security/forgot_password.html.twig', [
            'success' => $success,
            'error' => $error,
            'email' => $email,
            'resetUrl' => $resetUrl,
        ]);
    }
    #[Route('/reset-password/{token}', name: 'app_reset_password')]
    public function resetPassword(Request $request, string $token, UserRepository $userRepository, EntityManagerInterface $entityManager, UserPasswordHasherInterface $userPasswordHasher): Response
    {
        $user = $userRepository->findOneBy(['resetToken' => $token]);
        $error = null;
        if (!$user) {
            $error = "Lien invalide ou expiré.";
        } else {
            // Vérifier la validité du token (1h)
            $createdAt = $user->getResetTokenCreatedAt();
            if (!$createdAt || (new \DateTimeImmutable()) > $createdAt->modify('+1 hour')) {
                $error = "Lien expiré. Veuillez refaire la demande.";
            } elseif ($request->isMethod('POST')) {
                $password = $request->request->get('password');
                $confirmPassword = $request->request->get('confirm_password');
                if (!$password || !$confirmPassword) {
                    $error = "Veuillez remplir les deux champs.";
                } elseif ($password !== $confirmPassword) {
                    $error = "Les mots de passe ne correspondent pas.";
                } else {
                    $user->setPassword($userPasswordHasher->hashPassword($user, $password));
                    $user->setResetToken(null);
                    $user->setResetTokenCreatedAt(null);
                    $entityManager->persist($user);
                    $entityManager->flush();
                    $this->addFlash('success', 'Votre mot de passe a été réinitialisé avec succès.');
                    return $this->redirectToRoute('app_login');
                }
            }
        }
        return $this->render('security/reset_password.html.twig', [
            'error' => $error,
            'token' => $token,
        ]);
    }

}
