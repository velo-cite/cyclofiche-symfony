<?php

namespace App\Model\Admin;

use App\Entity\IssueCategory;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contrôle d'une cyclofiche par un modérateur.
 */
class IssueControlled
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $title = null,
        #[Assert\NotNull]
        public ?IssueCategory $category = null,
    ) {
    }
}
