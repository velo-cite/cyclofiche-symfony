<?php

namespace App\Model\User;

use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

final class PasswordChanged
{
    public function __construct(
        #[Assert\NotBlank]
        #[UserPassword(message: 'Mot de passe actuel incorrect.')]
        public string $currentPassword = '',
        #[Assert\NotBlank]
        #[Assert\PasswordStrength]
        #[Assert\NotCompromisedPassword]
        public string $newPassword = '',
    ) {
    }
}
