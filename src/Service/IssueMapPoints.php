<?php

namespace App\Service;

use App\Entity\Issue;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Points de la carte réduite du back-office (fiches d'un cycliste).
 * Les positions invalides sont filtrées côté carte, comme sur le front.
 */
final class IssueMapPoints
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    /**
     * @param iterable<Issue> $issues
     *
     * @return list<array{id: ?int, title: ?string, location: ?string, state: ?string, stateLabel: string, url: string, current: bool}>
     */
    public function build(iterable $issues, ?Issue $current = null): array
    {
        $points = [];
        foreach ($issues as $issue) {
            $points[] = [
                'id' => $issue->getId(),
                'title' => $issue->getTitle() ?: $issue->getCategory()?->getLibelle(),
                'location' => $issue->getLocation(),
                'state' => $issue->getState(),
                'stateLabel' => $issue->getStateLabel(),
                'url' => $this->urlGenerator->generate('app_admin_issue_show', ['id' => $issue->getId()]),
                'current' => null !== $current && $issue->getId() === $current->getId(),
            ];
        }

        return $points;
    }
}
