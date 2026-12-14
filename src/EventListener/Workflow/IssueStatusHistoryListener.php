<?php

namespace App\EventListener\Workflow;

use App\Entity\Admin\Moderator;
use App\Entity\Admin\OrganisationUser;
use App\Entity\Issue;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Workflow\Event\TransitionEvent;

/**
 * Horodate chaque changement de statut d'une cyclofiche (avec son explication et son auteur).
 * Le commentaire est transmis dans le contexte du workflow : $workflow->apply($issue, $t, ['comment' => '...']).
 */
final readonly class IssueStatusHistoryListener
{
    public function __construct(private Security $security)
    {
    }

    #[AsEventListener(event: 'workflow.cyclofiche.transition')]
    public function onTransition(TransitionEvent $event): void
    {
        /** @var Issue $issue */
        $issue = $event->getSubject();
        $transition = $event->getTransition();
        $user = $this->security->getUser();

        $issue->recordStatusChange(
            (string) $issue->getState(),
            $transition->getTos()[0],
            $event->getContext()['comment'] ?? null,
            $this->authorName($user),
        );

        if ($user instanceof Moderator && in_array($transition->getName(), ['transmit', 'refuse'], true)) {
            $issue->assignModerator($user);
        }
    }

    private function authorName(mixed $user): ?string
    {
        return match (true) {
            $user instanceof Moderator, $user instanceof OrganisationUser, $user instanceof User => trim($user->getFirstname().' '.$user->getLastname()),
            default => null,
        };
    }
}
