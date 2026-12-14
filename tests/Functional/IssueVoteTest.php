<?php

namespace App\Tests\Functional;

use App\Entity\Issue;

final class IssueVoteTest extends AppWebTestCase
{
    private function vote(Issue $issue, string $token, string $method = 'POST'): array
    {
        return $this->jsonRequest($method, '/api/issues/'.$issue->getId().'/votes', [], $token);
    }

    public function testUsersCanUpvoteOnce(): void
    {
        $issue = $this->createIssue();
        $this->createUser('a@example.com');
        $this->createUser('b@example.com');
        $tokenA = $this->apiLogin('a@example.com')['token'];
        $tokenB = $this->apiLogin('b@example.com')['token'];

        self::assertSame(1, $this->vote($issue, $tokenA)['voteCount']);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(2, $this->vote($issue, $tokenB)['voteCount']);

        $this->vote($issue, $tokenA);
        self::assertResponseStatusCodeSame(409);

        $data = $this->jsonRequest('GET', '/api/issues');
        self::assertSame(2, $data['member'][0]['voteCount']);
    }

    public function testUserCanRemoveTheirVote(): void
    {
        $issue = $this->createIssue();
        $this->createUser('a@example.com');
        $token = $this->apiLogin('a@example.com')['token'];
        $this->vote($issue, $token);

        $data = $this->vote($issue, $token, 'DELETE');

        self::assertResponseIsSuccessful();
        self::assertSame(0, $data['voteCount']);
    }

    public function testReporterCannotVoteForTheirOwnIssue(): void
    {
        $this->createUser('jeanne@example.com');
        $issue = $this->createIssue(); // signalée avec jeanne@example.com
        $token = $this->apiLogin('jeanne@example.com')['token'];

        $this->vote($issue, $token);

        self::assertResponseStatusCodeSame(422);
    }

    public function testAnonymousCannotVote(): void
    {
        $issue = $this->createIssue();

        $this->jsonRequest('POST', '/api/issues/'.$issue->getId().'/votes', []);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMyVotesAreListed(): void
    {
        $voted = $this->createIssue();
        $this->createIssue();
        $this->createUser('a@example.com');
        $token = $this->apiLogin('a@example.com')['token'];
        $this->vote($voted, $token);

        $data = $this->jsonRequest('GET', '/api/me/votes', token: $token);

        self::assertSame([$voted->getId()], $data['issueIds']);
    }

    public function testVotesAreDisplayedInAdmin(): void
    {
        $issue = $this->createIssue();
        $this->createUser('a@example.com');
        $this->vote($issue, $this->apiLogin('a@example.com')['token']);
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue?sort=votes');

        self::assertSame('1', $crawler->filter('table.issues tbody tr td.votes')->first()->text());
    }
}
