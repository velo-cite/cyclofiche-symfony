<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Issue;
use App\Entity\User;
use App\Repository\IssueRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Cyclofiches de l'utilisateur connecté : celles créées avec son compte et celles signalées avec son email.
 *
 * @implements ProviderInterface<Issue>
 */
final readonly class MyIssuesProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private IssueRepository $issueRepository,
    ) {
    }

    /**
     * @return list<Issue>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return [];
        }

        return $this->issueRepository->findForUser($user);
    }
}
