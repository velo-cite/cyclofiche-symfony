<?php

namespace App\Model\Issue;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Changement de statut demandé depuis l'admin.
 */
class IssueTransition
{
    public function __construct(
        public string $transition,
        #[Assert\NotBlank(message: 'Une explication est obligatoire.')]
        public ?string $comment = null,
    ) {
    }
}
