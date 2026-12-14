<?php

namespace App\Tests\Functional;

use App\Entity\FieldReport;
use App\Entity\Issue;
use App\Entity\IssueStatusChange;
use App\Model\Issue\IssueCreated;

final class IssueResolutionByUsersTest extends AppWebTestCase
{
    private function issueOf(string $email, string $state = 'transmitted'): Issue
    {
        $created = new IssueCreated();
        $created->category = $this->createCategory();
        $created->description = 'Trou';
        $created->location = '44.8,-0.5';
        $created->city = 'Bordeaux';
        $created->address = '1 rue';
        $created->firstname = 'Jeanne';
        $created->lastname = 'Vélo';
        $created->email = $email;
        $issue = Issue::createFromIssueCreated($created);
        $issue->setState($state);
        $this->em->persist($issue);
        $this->em->flush();

        return $issue;
    }

    public function testReporterMarksTheirIssueAsResolved(): void
    {
        $this->createUser('cycliste@example.com');
        $issue = $this->issueOf('cycliste@example.com');
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $data = $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/resolve', ['comment' => 'Le marquage a été refait'], $token);

        self::assertResponseIsSuccessful();
        self::assertSame('resolved', $data['state']);
        $change = $this->em->getRepository(IssueStatusChange::class)->findOneBy(['issue' => $issue->getId(), 'toState' => 'resolved']);
        self::assertStringContainsString('Le marquage a été refait', $change->getComment());
        self::assertSame('Jeanne Vélo', $change->getAuthorName());
    }

    public function testOtherUserCannotResolveIssue(): void
    {
        $this->createUser('autre@example.com');
        $issue = $this->issueOf('cycliste@example.com');
        $token = $this->apiLogin('autre@example.com')['token'];

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/resolve', [], $token);

        self::assertResponseStatusCodeSame(403);
        self::assertSame('transmitted', $this->reload($issue)->getState());
    }

    public function testAnonymousCannotResolveIssue(): void
    {
        $issue = $this->issueOf('cycliste@example.com');

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/resolve', []);

        self::assertResponseStatusCodeSame(401);
    }

    public function testFinalIssueCannotBeResolvedAgain(): void
    {
        $this->createUser('cycliste@example.com');
        $issue = $this->issueOf('cycliste@example.com', 'refused');
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/resolve', [], $token);

        self::assertResponseStatusCodeSame(422);
    }

    public function testOtherUserReportsTreatmentObservedOnSite(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->createUser('passant@example.com');
        $issue = $this->issueOf('cycliste@example.com');
        $token = $this->apiLogin('passant@example.com')['token'];

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/field-reports', ['comment' => 'Les barrières ont été retirées'], $token);

        self::assertResponseStatusCodeSame(201);
        $report = $this->em->getRepository(FieldReport::class)->findOneBy(['issue' => $issue->getId()]);
        self::assertSame('Les barrières ont été retirées', $report->getComment());
        self::assertSame('transmitted', $this->reload($issue)->getState(), "Le statut n'est changé que par un modérateur");

        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage(), 'To', 'moderateur@velo-cite.org');

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/field-reports', ['comment' => 'Encore'], $token);
        self::assertResponseStatusCodeSame(409);

        $data = $this->jsonRequest('GET', '/api/issues');
        self::assertSame(1, $data['member'][0]['fieldReportCount']);
    }

    public function testFieldReportsAreDisplayedInAdmin(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->createUser('passant@example.com');
        $issue = $this->issueOf('cycliste@example.com');
        $token = $this->apiLogin('passant@example.com')['token'];
        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/field-reports', ['comment' => 'Les barrières ont été retirées'], $token);
        $this->adminLogin('moderateur@velo-cite.org');

        $this->client->request('GET', '/admin/issue/'.$issue->getId());

        self::assertSelectorTextContains('.issue-field-reports', 'Les barrières ont été retirées');
    }

    public function testAnonymousCannotReportTreatment(): void
    {
        $issue = $this->issueOf('cycliste@example.com');

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/field-reports', ['comment' => 'Fait']);

        self::assertResponseStatusCodeSame(401);
    }
}
