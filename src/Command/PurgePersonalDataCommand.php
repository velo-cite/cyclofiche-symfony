<?php

namespace App\Command;

use App\Entity\Issue;
use App\Entity\User;
use App\Model\Issue\IssueStatut;
use App\Service\AccountDeleter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Durées de conservation (RGPD), annoncées sur /confidentialite. À lancer chaque nuit (cron).
 */
#[AsCommand(name: 'app:purge-personal-data', description: 'Supprime ou anonymise les données personnelles arrivées à échéance')]
final class PurgePersonalDataCommand extends Command
{
    private const CLOSED_STATES = [IssueStatut::RESOLVED, IssueStatut::REFUSED, IssueStatut::INTERVENTION_REFUSED];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AccountDeleter $accountDeleter,
        #[Autowire('%app.photo_dir%')]
        private readonly string $photoDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche ce qui serait fait, sans rien modifier')
            ->addOption('unconfirmed-report-days', null, InputOption::VALUE_REQUIRED, 'Signalement sans compte non confirmé : supprimé après N jours', '7')
            ->addOption('unverified-account-days', null, InputOption::VALUE_REQUIRED, 'Compte jamais confirmé : supprimé après N jours', '30')
            ->addOption('closed-issue-months', null, InputOption::VALUE_REQUIRED, 'Fiche sans compte close : coordonnées effacées après N mois', '24');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $now = new \DateTimeImmutable();

        $reports = $this->unconfirmedReports($now->modify(sprintf('-%d days', (int) $input->getOption('unconfirmed-report-days'))));
        $accounts = $this->unverifiedAccounts($now->modify(sprintf('-%d days', (int) $input->getOption('unverified-account-days'))));
        $closed = $this->closedIssuesToAnonymize($now->modify(sprintf('-%d months', (int) $input->getOption('closed-issue-months'))));

        if (!$dryRun) {
            foreach ($reports as $issue) {
                foreach ($issue->getPhotos() as $photo) {
                    @unlink($this->photoDir.'/'.$photo->getFilename());
                }
                $this->entityManager->remove($issue);
            }
            foreach ($accounts as $user) {
                $this->accountDeleter->delete($user, anonymizeIssues: false, flush: false);
            }
            foreach ($closed as $issue) {
                $issue->anonymize();
            }
            $this->entityManager->flush();
        }

        $io->success(sprintf(
            '%s%d signalement(s) non confirmé(s) supprimé(s), %d compte(s) jamais confirmé(s) supprimé(s), %d cyclofiche(s) anonymisée(s).',
            $dryRun ? '[simulation] ' : '',
            count($reports),
            count($accounts),
            count($closed),
        ));

        return Command::SUCCESS;
    }

    /** @return list<Issue> */
    private function unconfirmedReports(\DateTimeImmutable $before): array
    {
        return $this->entityManager->getRepository(Issue::class)->createQueryBuilder('i')
            ->where('i.state = :submitted')
            ->andWhere('i.createdAt < :before')
            ->setParameter('submitted', IssueStatut::SUBMITTED->value)
            ->setParameter('before', $before)
            ->getQuery()
            ->getResult();
    }

    /** @return list<User> */
    private function unverifiedAccounts(\DateTimeImmutable $before): array
    {
        return $this->entityManager->getRepository(User::class)->createQueryBuilder('u')
            ->where('u.isVerified = false')
            ->andWhere('u.createdAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->getResult();
    }

    /**
     * Fiches envoyées sans compte, closes depuis avant $before, dont les coordonnées n'ont pas encore été effacées.
     *
     * @return list<Issue>
     */
    private function closedIssuesToAnonymize(\DateTimeImmutable $before): array
    {
        /** @var list<Issue> $issues */
        $issues = $this->entityManager->getRepository(Issue::class)->createQueryBuilder('i')
            ->where('i.state IN (:closed)')
            ->andWhere('i.creator IS NULL')
            ->andWhere("i.email <> ''")
            ->setParameter('closed', array_map(fn (IssueStatut $state) => $state->value, self::CLOSED_STATES))
            ->getQuery()
            ->getResult();

        return array_values(array_filter($issues, function (Issue $issue) use ($before) {
            // date de clôture : dernier passage dans l'état actuel (à défaut, date de la fiche)
            $closedAt = null;
            foreach ($issue->getStatusChanges() as $change) {
                if ($change->getToState() === $issue->getState() && (null === $closedAt || $change->getChangedAt() > $closedAt)) {
                    $closedAt = $change->getChangedAt();
                }
            }

            return ($closedAt ?? $issue->getCreatedAt()) < $before;
        }));
    }
}
