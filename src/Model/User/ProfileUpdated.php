<?php

namespace App\Model\User;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Informations personnelles modifiables par le cycliste (l'email, identifiant du compte, n'en fait pas partie).
 */
final class ProfileUpdated
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $firstname = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $lastname = '',
        #[Assert\Length(max: 15)]
        #[Assert\Regex('/^[0-9 +().-]*$/', message: 'Numéro de téléphone invalide.')]
        public ?string $phone = null,
    ) {
    }
}
