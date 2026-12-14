<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use App\Entity\User;

final class AdminUserIssuesMapTest extends AppWebTestCase
{
    public function testUserPageShowsAllHisIssuesOnAMap(): void
    {
        $user = $this->createUser('marie@example.com');
        $mine = $this->issueFor($user, 'Piste coupée', '44.8400,-0.5800');
        $byEmail = $this->issueFor(null, 'Bordure dangereuse', '44.8500,-0.5700', 'marie@example.com');
        $other = $this->issueFor(null, 'Pas à moi', '44.8600,-0.5600', 'autre@example.com');
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/user/'.$user->getId());

        self::assertResponseIsSuccessful();
        $map = $crawler->filter('[data-user-issues-map]');
        self::assertCount(1, $map);
        $points = json_decode((string) $map->attr('data-issues'), true, flags: JSON_THROW_ON_ERROR);
        self::assertEqualsCanonicalizing([$mine->getId(), $byEmail->getId()], array_column($points, 'id'));

        $point = $points[array_search($mine->getId(), array_column($points, 'id'), true)];
        self::assertSame('44.8400,-0.5800', $point['location']);
        self::assertSame('Piste coupée', $point['title']);
        self::assertSame('En attente de traitement', $point['stateLabel']);
        self::assertSame('/admin/issue/'.$mine->getId(), $point['url']);

        // la liste des fiches sous la carte renvoie vers leur fiche d'administration
        self::assertSelectorExists('.user-issues a[href="/admin/issue/'.$mine->getId().'"]');
        self::assertSelectorNotExists('.user-issues a[href="/admin/issue/'.$other->getId().'"]');
    }

    public function testUserWithoutIssuesHasNoMap(): void
    {
        $user = $this->createUser();
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->client->request('GET', '/admin/user/'.$user->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-user-issues-map]');
        self::assertSelectorTextContains('.user-issues', 'Aucune cyclofiche');
    }

    private function issueFor(?User $creator, string $title, string $location, string $email = 'jeanne@example.com'): Issue
    {
        $issue = $this->createIssue();
        $issue->control($title, $issue->getCategory());
        $issue->setCreator($creator);
        $this->setProperty($issue, 'location', $location);
        $this->setProperty($issue, 'email', $email);
        $this->em->flush();

        return $issue;
    }

    private function setProperty(object $object, string $property, mixed $value): void
    {
        (new \ReflectionProperty($object, $property))->setValue($object, $value);
    }
}
