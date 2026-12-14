<?php

namespace App\Notification;

use App\Entity\FieldReport;
use App\Entity\Issue;
use App\Repository\Admin\ModeratorRepository;
use App\Repository\OrganisationUserRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Envoie les emails liés à la vie d'une cyclofiche :
 * - au cycliste à chaque étape (suivi) ;
 * - aux modérateurs (et adresses configurées) à chaque nouvelle fiche ;
 * - aux organisations (et antennes locales configurées) quand la fiche leur est transmise ;
 * - au modérateur en charge quand l'organisation fait évoluer la fiche.
 */
class IssueNotifier
{
    /**
     * @param list<string> $newIssueEmails
     * @param list<string> $transmittedIssueEmails
     */
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ModeratorRepository $moderatorRepository,
        private readonly OrganisationUserRepository $organisationUserRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $mailerFrom,
        #[Autowire(param: 'app.notification.new_issue_emails')]
        private readonly array $newIssueEmails = [],
        #[Autowire(param: 'app.notification.transmitted_issue_emails')]
        private readonly array $transmittedIssueEmails = [],
    ) {
    }

    public function onStatusChanged(Issue $issue, string $transition, ?string $comment): void
    {
        $this->notifyReporter($issue, $transition, $comment);

        match ($transition) {
            'to_check' => $this->notifyStaff(
                $issue,
                [...$this->moderatorEmails(), ...$this->newIssueEmails],
                sprintf('Nouvelle cyclofiche à modérer : %s', $issue->getReference()),
                'email/issue/new_for_moderators.html.twig',
                $comment,
            ),
            'transmit' => $this->notifyStaff(
                $issue,
                [...$this->organisationEmails(), ...$this->transmittedIssueEmails],
                sprintf('Cyclofiche %s transmise par Vélo-Cité', $issue->getReference()),
                'email/issue/transmitted.html.twig',
                $comment,
            ),
            'refuse' => null,
            default => $this->notifyStaff(
                $issue,
                array_filter([$issue->getModerator()?->getEmail()]),
                sprintf('Cyclofiche %s : %s', $issue->getReference(), $issue->getStateLabel()),
                'email/issue/follow_up_for_moderator.html.twig',
                $comment,
            ),
        };
    }

    /**
     * Signalement sans compte : lien à cliquer pour confirmer l'adresse email et envoyer la fiche.
     */
    public function askEmailConfirmation(Issue $issue): void
    {
        $this->mailer->send((new TemplatedEmail())
            ->from(new Address($this->mailerFrom, 'Cyclofiches Vélo-Cité'))
            ->to($issue->getEmail())
            ->subject('Confirmez votre signalement')
            ->htmlTemplate('email/issue/reporter_confirm_email.html.twig')
            ->context([
                'firstname' => $issue->getFirstname(),
                'category' => $issue->getCategory()?->getLibelle(),
                'address' => trim($issue->getAddress().', '.$issue->getCity(), ' ,'),
                'confirmUrl' => $this->urlGenerator->generate('app_issue_confirm_email', ['token' => $issue->getEmailConfirmationToken()], UrlGeneratorInterface::ABSOLUTE_URL),
            ])
        );
    }

    /**
     * Observation de terrain : les modérateurs sont prévenus pour mettre à jour le statut.
     */
    public function onFieldReport(FieldReport $report): void
    {
        $issue = $report->getIssue();
        $this->notifyStaff(
            $issue,
            $this->moderatorEmails(),
            sprintf('Cyclofiche %s : traitement signalé sur le terrain', $issue->getReference()),
            'email/issue/field_report.html.twig',
            $report->getComment(),
        );
    }

    private function notifyReporter(Issue $issue, string $transition, ?string $comment): void
    {
        if (!$issue->getEmail()) {
            return;
        }

        $subject = 'to_check' === $transition
            ? sprintf('Votre cyclofiche %s a bien été enregistrée', $issue->getReference())
            : sprintf('Votre cyclofiche %s : %s', $issue->getReference(), $issue->getStateLabel());

        $this->send($issue->getEmail(), $subject, 'email/issue/reporter_status_changed.html.twig', $issue, $comment, $transition);
    }

    /**
     * @param array<string|null> $recipients
     */
    private function notifyStaff(Issue $issue, array $recipients, string $subject, string $template, ?string $comment): void
    {
        $recipients = array_unique(array_filter(array_map('trim', array_map('strval', $recipients))));

        foreach ($recipients as $recipient) {
            $this->send($recipient, $subject, $template, $issue, $comment);
        }
    }

    private function send(string $to, string $subject, string $template, Issue $issue, ?string $comment, ?string $transition = null): void
    {
        $this->mailer->send((new TemplatedEmail())
            ->from(new Address($this->mailerFrom, 'Cyclofiches Vélo-Cité'))
            ->to($to)
            ->subject($subject)
            ->htmlTemplate($template)
            // Uniquement des valeurs scalaires : l'email peut être sérialisé pour un envoi asynchrone
            ->context([
                'issue' => [
                    'reference' => $issue->getReference(),
                    'stateLabel' => $issue->getStateLabel(),
                    'category' => $issue->getCategory()?->getLibelle(),
                    'description' => $issue->getDescription(),
                    'address' => $issue->getAddress(),
                    'city' => $issue->getCity(),
                    'firstname' => $issue->getFirstname(),
                    'createdAt' => $issue->getCreatedAt()->format('d/m/Y'),
                    'adminUrl' => $this->urlGenerator->generate('app_admin_issue_show', ['id' => $issue->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                    'appUrl' => $this->urlGenerator->generate('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL),
                ],
                'comment' => $comment,
                'transition' => $transition,
            ])
        );
    }

    /**
     * @return list<string>
     */
    private function moderatorEmails(): array
    {
        return array_map(fn ($moderator) => $moderator->getEmail(), $this->moderatorRepository->findAll());
    }

    /**
     * @return list<string>
     */
    private function organisationEmails(): array
    {
        return array_map(fn ($user) => (string) $user->getEmail(), $this->organisationUserRepository->findAll());
    }
}
