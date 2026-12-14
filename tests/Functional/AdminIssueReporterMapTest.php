<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use App\Entity\User;

final class AdminIssueReporterMapTest extends AppWebTestCase
{
    public function testIssuePageShowsAllIssuesOfTheSameReporterWithTheCurrentOneHighlighted(): void
    {
        $user = $this->createUser('marie@example.com');
        $current = $this->issueFor($user, 'Piste coupée', '44.8400,-0.5800');
        $sibling = $this->issueFor(null, 'Bordure dangereuse', '44.8500,-0.5700', 'MARIE@example.com');
        $other = $this->issueFor(null, 'Pas à elle', '44.8600,-0.5600', 'autre@example.com');
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$current->getId());

        self::assertResponseIsSuccessful();
        $points = $this->points($crawler);
        self::assertEqualsCanonicalizing([$current->getId(), $sibling->getId()], array_column($points, 'id'));
        $byId = array_column($points, null, 'id');
        self::assertTrue($byId[$current->getId()]['current']);
        self::assertFalse($byId[$sibling->getId()]['current']);
        self::assertSelectorExists('.user-issues a[href="/admin/issue/'.$sibling->getId().'"]');
        self::assertSelectorNotExists('.user-issues a[href="/admin/issue/'.$other->getId().'"]');
    }

    public function testAnonymousReporterIsMatchedByEmail(): void
    {
        $current = $this->issueFor(null, 'Trou', '44.8400,-0.5800', 'lucie@example.com');
        $sibling = $this->issueFor(null, 'Autre trou', '44.8500,-0.5700', 'lucie@example.com');
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$current->getId());

        self::assertEqualsCanonicalizing([$current->getId(), $sibling->getId()], array_column($this->points($crawler), 'id'));
    }

    public function testMetropoleOnlySeesTransmittedIssuesOfTheReporter(): void
    {
        $current = $this->issueFor(null, 'Transmise', '44.8400,-0.5800', 'lucie@example.com', 'transmitted');
        $hidden = $this->issueFor(null, 'Pas transmise', '44.8500,-0.5700', 'lucie@example.com', 'pending');
        $this->createOrganisationUser();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $crawler = $this->client->request('GET', '/admin/issue/'.$current->getId());

        self::assertResponseIsSuccessful();
        self::assertSame([$current->getId()], array_column($this->points($crawler), 'id'));
        self::assertSelectorNotExists('.user-issues a[href="/admin/issue/'.$hidden->getId().'"]');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function points($crawler): array
    {
        $map = $crawler->filter('[data-user-issues-map]');
        self::assertCount(1, $map);

        return json_decode((string) $map->attr('data-issues'), true, flags: JSON_THROW_ON_ERROR);
    }

    private function issueFor(?User $creator, string $title, string $location, string $email = 'jeanne@example.com', string $state = 'pending'): Issue
    {
        $issue = $this->createIssue(state: $state);
        $issue->control($title, $issue->getCategory());
        $issue->setCreator($creator);
        foreach (['location' => $location, 'email' => $email] as $property => $value) {
            (new \ReflectionProperty($issue, $property))->setValue($issue, $value);
        }
        $this->em->flush();

        return $issue;
    }
}
