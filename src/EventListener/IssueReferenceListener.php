<?php

namespace App\EventListener;

use App\Entity\Issue;
use App\Service\IssueReferenceGenerator;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::prePersist, entity: Issue::class)]
final readonly class IssueReferenceListener
{
    public function __construct(private IssueReferenceGenerator $generator)
    {
    }

    public function prePersist(Issue $issue): void
    {
        if (null === $issue->getReference()) {
            $issue->defineReference($this->generator->generate($issue->getCreatedAt()));
        }
    }
}
