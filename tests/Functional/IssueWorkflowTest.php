<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use App\Entity\IssueStatusChange;

final class IssueWorkflowTest extends AppWebTestCase
{
    private function applyTransition(Issue $issue, string $transition, string $comment = 'Explication'): void
    {
        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId().'/transition/'.$transition);
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Valider')->form([
            'issue_transition[comment]' => $comment,
        ]));
    }

    public function testModeratorTransmitsIssueAndChangeIsTimestamped(): void
    {
        $moderator = $this->createModerator('moderateur@velo-cite.org');
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->applyTransition($issue, 'transmit', 'Transmis au service voirie');

        self::assertResponseRedirects('/admin/issue/'.$issue->getId());
        $issue = $this->reload($issue);
        self::assertSame('transmitted', $issue->getState());
        self::assertSame($moderator->getId(), $issue->getModerator()?->getId());

        $change = $this->em->getRepository(IssueStatusChange::class)->findOneBy(['issue' => $issue]);
        self::assertSame('pending', $change->getFromState());
        self::assertSame('transmitted', $change->getToState());
        self::assertSame('Transmis au service voirie', $change->getComment());
        self::assertSame('Paul Modo', $change->getAuthorName());
        self::assertEqualsWithDelta(time(), $change->getChangedAt()->getTimestamp(), 10);
    }

    public function testModeratorRefusesIssue(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->applyTransition($issue, 'refuse', 'Hors périmètre');

        self::assertSame('refused', $this->reload($issue)->getState());
    }

    public function testCommentIsMandatory(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->applyTransition($issue, 'refuse', '');

        self::assertResponseStatusCodeSame(422);
        self::assertSame('pending', $this->reload($issue)->getState());
    }

    public function testOrganisationUserFollowsUpTransmittedIssue(): void
    {
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $issue = $this->createIssue(state: 'transmitted');
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->applyTransition($issue, 'study', 'Étude en cours');
        self::assertSame('under_study', $this->reload($issue)->getState());

        $this->applyTransition($issue, 'plan_medium_term', 'Inscrit au programme 2027');
        self::assertSame('planned_medium_term', $this->reload($issue)->getState());

        $this->applyTransition($issue, 'schedule', 'Travaux en mars');
        self::assertSame('scheduled', $this->reload($issue)->getState());

        $this->applyTransition($issue, 'resolve', 'Travaux terminés');
        self::assertSame('resolved', $this->reload($issue)->getState());

        $changes = $this->em->getRepository(IssueStatusChange::class)->findBy(['issue' => $issue], ['changedAt' => 'ASC', 'id' => 'ASC']);
        self::assertSame(['under_study', 'planned_medium_term', 'scheduled', 'resolved'], array_map(fn ($c) => $c->getToState(), $changes));
    }

    public function testOrganisationUserCannotModeratePendingIssue(): void
    {
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $issue = $this->createIssue();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->client->request('GET', '/admin/issue/'.$issue->getId().'/transition/refuse');

        self::assertResponseRedirects('/admin/issue/'.$issue->getId());
        self::assertSame('pending', $this->reload($issue)->getState());
    }

    /**
     * @dataProvider finalStates
     */
    public function testFinalStatesHaveNoTransition(string $state): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $issue = $this->createIssue(state: $state);
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId());

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('a[href*="/transition/"]'));
    }

    public static function finalStates(): iterable
    {
        yield ['refused'];
        yield ['intervention_refused'];
        yield ['resolved'];
    }

    public function testShowPageDisplaysAvailableTransitionsAndHistory(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');
        $this->applyTransition($issue, 'transmit', 'Transmis au service voirie');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId());

        self::assertSelectorTextContains('.issue-state', 'En cours de traitement');
        self::assertSelectorTextContains('.issue-history', 'Transmis au service voirie');
        self::assertCount(1, $crawler->filter('a[href$="/transition/study"]'));
        self::assertCount(0, $crawler->filter('a[href$="/transition/transmit"]'));
    }
}
