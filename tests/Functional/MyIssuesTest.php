<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use App\Model\Issue\IssueCreated;

final class MyIssuesTest extends AppWebTestCase
{
    public function testAnonymousCannotListMyIssues(): void
    {
        $this->jsonRequest('GET', '/api/me/issues');

        self::assertResponseStatusCodeSame(401);
    }

    public function testUserListsOwnIssuesIncludingThoseReportedWithTheirEmail(): void
    {
        $user = $this->createUser('cycliste@example.com');
        $category = $this->createCategory();

        $mine = $this->createIssueFor($category, 'cycliste@example.com', $user);
        $reportedBeforeAccount = $this->createIssueFor($category, 'cycliste@example.com');
        $this->createIssueFor($category, 'autre@example.com');

        $token = $this->apiLogin('cycliste@example.com')['token'];
        $data = $this->jsonRequest('GET', '/api/me/issues', token: $token);

        self::assertResponseIsSuccessful();
        $references = array_column($data['member'], 'reference');
        sort($references);
        $expected = [$mine->getReference(), $reportedBeforeAccount->getReference()];
        sort($expected);
        self::assertSame($expected, $references);
        self::assertArrayHasKey('stateLabel', $data['member'][0]);
        self::assertArrayHasKey('statusChanges', $data['member'][0]);
    }

    private function createIssueFor($category, string $email, $creator = null): Issue
    {
        $created = new IssueCreated();
        $created->category = $category;
        $created->description = 'Trou';
        $created->location = '44.8,-0.5';
        $created->city = 'Bordeaux';
        $created->address = '1 rue';
        $created->firstname = 'Jeanne';
        $created->lastname = 'Vélo';
        $created->email = $email;
        $created->creator = $creator;
        $issue = Issue::createFromIssueCreated($created);
        $issue->setState('pending');
        $this->em->persist($issue);
        $this->em->flush();

        return $issue;
    }
}
