<?php

namespace App\Security\Voter;

use App\Entity\Issue;
use App\Model\Issue\IssueStatut;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Consultation d'une fiche dans l'admin : les modérateurs voient tout, les agents de la collectivité
 * uniquement les fiches que Vélo-Cité leur a transmises.
 *
 * @extends Voter<string, Issue>
 */
final class IssueVoter extends Voter
{
    public const VIEW = 'ISSUE_VIEW';

    public function __construct(private readonly Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VIEW === $attribute && $subject instanceof Issue;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        if ($this->security->isGranted('ROLE_MODERATOR')) {
            return true;
        }

        return $this->security->isGranted('ROLE_METROPOLE')
            && in_array(IssueStatut::tryFrom((string) $subject->getState()), IssueStatut::visibleByOrganisation(), true);
    }
}
