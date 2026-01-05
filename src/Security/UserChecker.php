<?php

namespace App\Security;

use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Entity\User;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && !$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('Votre compte a été désactivé. Veuillez contacter l\'administrateur.');
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
        // Optionnel : même vérification après authentification
        if ($user instanceof User && !$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('Votre compte a été désactivé. Veuillez contacter l\'administrateur.');
        }
    }
}
