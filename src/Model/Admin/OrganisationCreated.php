<?php

namespace App\Model\Admin;

use Symfony\Component\Validator\Constraints as Assert;

class OrganisationCreated
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public ?string $libelle = null,
    ) {
    }
}
