<?php

namespace App\Message;

/**
 * Publication (nouvelle fiche) ou réponse dans le fil Slack (changement de statut) d'une cyclofiche.
 */
final readonly class PublishIssueOnSlack
{
    public function __construct(
        public int $issueId,
        public string $transition,
        public ?string $comment = null,
    ) {
    }
}
