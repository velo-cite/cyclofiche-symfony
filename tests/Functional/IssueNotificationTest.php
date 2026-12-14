<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use Symfony\Component\Mime\Email;

final class IssueNotificationTest extends AppWebTestCase
{
    /**
     * @return array<string, string> destinataire => sujet
     */
    private function sentEmails(): array
    {
        $sent = [];
        foreach (self::getMailerMessages() as $message) {
            self::assertInstanceOf(Email::class, $message);
            foreach ($message->getTo() as $address) {
                $sent[$address->getAddress()] = $message->getSubject();
            }
        }
        ksort($sent);

        return $sent;
    }

    private function applyTransition(Issue $issue, string $transition, string $comment): void
    {
        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId().'/transition/'.$transition);
        $this->client->submit($crawler->selectButton('Valider')->form(['issue_transition[comment]' => $comment]));
        self::assertResponseRedirects();
    }

    public function testNewIssueNotifiesReporterModeratorsAndVeloCite(): void
    {
        $this->createModerator('moderateur1@velo-cite.org');
        $this->createModerator('moderateur2@velo-cite.org');
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $category = $this->createCategory();

        $data = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Voiture garée sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
        ], contentType: 'application/ld+json');
        self::assertResponseStatusCodeSame(201);
        // sans compte : seul le mail de confirmation part, le reste après le clic sur le lien
        self::assertSame(['jeanne@example.com'], array_keys($this->sentEmails()));
        $this->confirmReportByEmail();

        $sent = $this->sentEmails();
        self::assertSame(['contact@velo-cite.org', 'jeanne@example.com', 'moderateur1@velo-cite.org', 'moderateur2@velo-cite.org'], array_keys($sent));
        self::assertStringContainsString($data['reference'], $sent['jeanne@example.com']);
        self::assertStringContainsString('à modérer', $sent['moderateur1@velo-cite.org']);
    }

    public function testTransmittedIssueNotifiesOrganisationLocalBranchesAndReporter(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->applyTransition($issue, 'transmit', 'Merci de traiter ce point dangereux');

        $sent = $this->sentEmails();
        self::assertSame(['agent@bordeaux-metropole.fr', 'antenne@velo-cite.org', 'jeanne@example.com'], array_keys($sent));

        $reporterEmail = $this->emailTo('jeanne@example.com');
        self::assertEmailHtmlBodyContains($reporterEmail, 'En cours de traitement');
        self::assertEmailHtmlBodyContains($reporterEmail, 'Merci de traiter ce point dangereux');
        self::assertEmailHtmlBodyContains($this->emailTo('agent@bordeaux-metropole.fr'), '/admin/issue/'.$issue->getId());
    }

    public function testRefusedIssueOnlyNotifiesReporter(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->applyTransition($issue, 'refuse', 'Hors périmètre');

        self::assertSame(['jeanne@example.com'], array_keys($this->sentEmails()));
        self::assertEmailHtmlBodyContains($this->emailTo('jeanne@example.com'), 'Hors périmètre');
    }

    public function testFollowUpByOrganisationNotifiesReporterAndModerator(): void
    {
        $moderator = $this->createModerator('moderateur@velo-cite.org');
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $issue = $this->createIssue(state: 'transmitted');
        $issue->assignModerator($moderator);
        $this->em->flush();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->applyTransition($issue, 'resolve', 'Marquage refait');

        self::assertSame(['jeanne@example.com', 'moderateur@velo-cite.org'], array_keys($this->sentEmails()));
        self::assertEmailHtmlBodyContains($this->emailTo('jeanne@example.com'), 'Intervention effectuée');
    }

    private function emailTo(string $address): Email
    {
        foreach (self::getMailerMessages() as $message) {
            foreach ($message->getTo() as $to) {
                if ($to->getAddress() === $address) {
                    return $message;
                }
            }
        }
        self::fail('Aucun email envoyé à '.$address);
    }
}
