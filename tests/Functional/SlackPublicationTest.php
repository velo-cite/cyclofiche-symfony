<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Workflow\WorkflowInterface;

final class SlackPublicationTest extends AppWebTestCase
{
    /** @var list<array{string, string, array}> */
    private array $calls = [];

    private function mockSlack(): void
    {
        $mock = new MockHttpClient(function (string $method, string $url, array $options) {
            $body = isset($options['body']) && '' !== $options['body'] ? json_decode($options['body'], true) : [];
            $this->calls[] = [$method, $url, $body ?? []];

            return match (true) {
                str_contains($url, 'chat.postMessage') => new JsonMockResponse(['ok' => true, 'channel' => 'C123', 'ts' => '1765712345.000100']),
                str_contains($url, 'chat.getPermalink') => new JsonMockResponse(['ok' => true, 'permalink' => 'https://velo-cite.slack.com/archives/C123/p1765712345000100']),
                default => new JsonMockResponse(['ok' => false], ['http_code' => 404]),
            };
        }, 'https://slack.com/api/');
        static::getContainer()->set('slack.client', $mock);
    }

    private function apply(Issue $issue, string $transition, ?string $comment = null): void
    {
        /** @var WorkflowInterface $workflow */
        $workflow = static::getContainer()->get('state_machine.cyclofiche');
        $workflow->apply($issue, $transition, ['comment' => $comment]);
        $this->em->flush();
    }

    public function testNewIssueIsPostedOnSlackAndTheLinkIsKept(): void
    {
        $this->mockSlack();
        $issue = $this->createIssue(state: 'submitted');

        $this->apply($issue, 'to_check');

        self::assertSame('POST', $this->calls[0][0]);
        self::assertStringEndsWith('chat.postMessage', $this->calls[0][1]);
        self::assertSame('#cyclofiches-test', $this->calls[0][2]['channel']);
        self::assertStringContainsString($issue->getReference(), $this->calls[0][2]['text']);
        self::assertStringContainsString('/admin/issue/'.$issue->getId(), $this->calls[0][2]['text']);

        $issue = $this->reload($issue);
        self::assertSame('https://velo-cite.slack.com/archives/C123/p1765712345000100', $issue->getSlackUrl());

        $this->moderatorAdminSees($issue);
    }

    public function testStatusChangesAreRepliedInTheSlackThread(): void
    {
        $this->mockSlack();
        $issue = $this->createIssue(state: 'submitted');
        $this->apply($issue, 'to_check');
        $this->calls = [];

        $issue = $this->reload($issue);
        $moderator = $this->createModerator();
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($moderator, 'admin', $moderator->getRoles()));
        $this->apply($issue, 'transmit', 'Transmis au pôle territorial');

        self::assertCount(1, $this->calls);
        self::assertSame('1765712345.000100', $this->calls[0][2]['thread_ts']);
        self::assertSame('C123', $this->calls[0][2]['channel']);
        self::assertStringContainsString('Transmis au pôle territorial', $this->calls[0][2]['text']);
    }

    public function testSlackFailureDoesNotBreakTheWorkflow(): void
    {
        static::getContainer()->set('slack.client', new MockHttpClient(new JsonMockResponse(['ok' => false, 'error' => 'channel_not_found'])));
        $issue = $this->createIssue(state: 'submitted');

        $this->apply($issue, 'to_check');

        self::assertSame('pending', $this->reload($issue)->getState());
        self::assertNull($this->reload($issue)->getSlackUrl());
    }

    private function moderatorAdminSees(Issue $issue): void
    {
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');
        $this->client->request('GET', '/admin/issue/'.$issue->getId());
        self::assertSelectorExists('a.issue-slack[href="https://velo-cite.slack.com/archives/C123/p1765712345000100"]');
    }
}
