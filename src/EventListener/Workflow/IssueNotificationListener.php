<?php

namespace App\EventListener\Workflow;

use App\Entity\Issue;
use App\Message\PublishIssueOnSlack;
use App\Notification\IssueNotifier;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Workflow\Event\CompletedEvent;

/**
 * Les notifications sont mémorisées lors du changement de statut puis envoyées après l'enregistrement
 * en base (postFlush) : la fiche a alors son numéro et le changement est bien persisté.
 */
#[AsDoctrineListener(event: Events::postFlush)]
final class IssueNotificationListener
{
    /** @var list<array{Issue, string, ?string}> */
    private array $pending = [];

    public function __construct(
        private readonly IssueNotifier $notifier,
        private readonly MessageBusInterface $bus,
    ) {
    }

    #[AsEventListener(event: 'workflow.cyclofiche.completed')]
    public function onCompleted(CompletedEvent $event): void
    {
        /** @var Issue $issue */
        $issue = $event->getSubject();

        $this->pending[] = [$issue, $event->getTransition()->getName(), $event->getContext()['comment'] ?? null];
    }

    public function postFlush(): void
    {
        $pending = $this->pending;
        $this->pending = [];

        foreach ($pending as [$issue, $transition, $comment]) {
            $this->notifier->onStatusChanged($issue, $transition, $comment);
            $this->bus->dispatch(new PublishIssueOnSlack($issue->getId(), $transition, $comment));
        }
    }
}
