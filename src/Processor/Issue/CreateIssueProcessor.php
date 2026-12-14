<?php

namespace App\Processor\Issue;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Issue;
use App\Entity\User;
use App\Model\Issue\IssueCreated;
use App\Notification\IssueNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * @implements ProcessorInterface<IssueCreated, Issue>
 */
final class CreateIssueProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private WorkflowInterface $cycloficheStateMachine,
        private IssueNotifier $notifier,
    ) {
    }

    /**
     * @param IssueCreated $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Issue
    {
        $user = $this->security->getUser();

        if ($user instanceof User && !$user->isVerified()) {
            throw new AccessDeniedHttpException('Confirmez votre adresse email (lien reçu à l\'inscription) avant d\'envoyer une cyclofiche.');
        }

        if ($user instanceof User && $data instanceof IssueCreated) {
            $data->setCreatedBy($user);
        }

        if (!$data->creator && (!$data->firstname || !$data->lastname || !$data->email)) {
            throw new UnprocessableEntityHttpException('Les champs prénom, nom et email sont obligatoires sans compte utilisateur.');
        }

        if ($data->category->isArchived()) {
            throw new UnprocessableEntityHttpException('Cette catégorie n\'est plus proposée.');
        }

        $issue = Issue::createFromIssueCreated($data);

        if (null === $issue->getCreator()) {
            // Sans compte : la fiche n'est prise en compte qu'une fois l'adresse email confirmée
            $issue->requireEmailConfirmation();
            $this->entityManager->persist($issue);
            $this->entityManager->flush();
            $this->notifier->askEmailConfirmation($issue);
        } else {
            try {
                $this->cycloficheStateMachine->apply($issue, 'to_check');
            } catch (\LogicException) {
                throw new AccessDeniedHttpException('Forbidden to report an issue');
            }

            $this->entityManager->persist($issue);
            $this->entityManager->flush();
        }

        $issue->setCreator(null);

        return $issue;
    }
}
