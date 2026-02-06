<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;

/**
 * Vérifie que l'utilisateur peut se connecter (compte actif).
 */
class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        if (!$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('Votre compte a été désactivé. Contactez l\'administrateur.');
        }

        // Vérifier que l'email est vérifié (sauf pour les admins)
        if (!in_array('ROLE_ADMIN', $user->getRoles()) && !$user->isEmailVerified()) {
            throw new CustomUserMessageAccountStatusException('Votre email n\'a pas été vérifié. Veuillez vérifier votre boîte mail et cliquer sur le lien de confirmation.');
        }
        
    }

    public function checkPostAuth(UserInterface $user): void
    {
        // Vérifications après authentification si nécessaire
    }
}
