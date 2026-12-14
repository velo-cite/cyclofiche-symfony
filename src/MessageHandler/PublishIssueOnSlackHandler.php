<?php

namespace App\MessageHandler;

use App\Entity\Issue;
use App\Message\PublishIssueOnSlack;
use App\Model\Issue\IssueStatut;
use App\Repository\IssueRepository;
use App\Slack\SlackClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsMessageHandler]
final class PublishIssueOnSlackHandler
{
    public function __construct(
        private readonly SlackClient $slack,
        private readonly IssueRepository $issueRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(PublishIssueOnSlack $message): void
    {
        $issue = $this->issueRepository->find($message->issueId);
        if (!$issue instanceof Issue || !$this->slack->isEnabled()) {
            return;
        }

        try {
            if (null === $issue->getSlackTs()) {
                $this->publish($issue);
            } else {
                $this->reply($issue, $message);
            }
        } catch (\Throwable $e) {
            // Slack est un complément : une erreur ne doit pas bloquer le traitement de la fiche
            $this->logger->error('Publication Slack impossible pour la cyclofiche {id} : {error}', ['id' => $issue->getId(), 'error' => $e->getMessage()]);
        }
    }

    private function publish(Issue $issue): void
    {
        $adminUrl = $this->urlGenerator->generate('app_admin_issue_show', ['id' => $issue->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
        $text = sprintf(
            ":bike: Nouvelle cyclofiche *%s* — %s\n%s\n%s, %s\n<%s|Voir la fiche>",
            $issue->getReference(),
            $issue->getCategory()?->getLibelle() ?? 'Sans catégorie',
            $issue->getTitle() ?? mb_strimwidth((string) $issue->getDescription(), 0, 200, '…'),
            $issue->getAddress(),
            $issue->getCity(),
            $adminUrl,
        );

        $posted = $this->slack->postMessage($text);
        $issue->attachSlackMessage($posted['channel'], $posted['ts'], $this->slack->getPermalink($posted['channel'], $posted['ts']));
        $this->entityManager->flush();
    }

    private function reply(Issue $issue, PublishIssueOnSlack $message): void
    {
        $text = sprintf('Nouveau statut : *%s*', IssueStatut::labelOf((string) $issue->getState()));
        if (null !== $message->comment && '' !== $message->comment) {
            $text .= "\n> ".str_replace("\n", "\n> ", $message->comment);
        }

        $this->slack->postMessage($text, $issue->getSlackChannel(), $issue->getSlackTs());
    }
}
