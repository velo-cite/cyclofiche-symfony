<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Durées de conservation annoncées sur /confidentialite.
 */
final class PurgePersonalDataTest extends AppWebTestCase
{
    private function purge(array $options = []): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find('app:purge-personal-data'));
        $tester->execute($options);
        $tester->assertCommandIsSuccessful();
        $this->em->clear();

        return $tester;
    }

    private function backdate(object $entity, string $property, string $when): void
    {
        (new \ReflectionProperty($entity, $property))->setValue($entity, new \DateTimeImmutable($when));
    }

    public function testUnconfirmedReportsAreDeletedAfterSevenDays(): void
    {
        $old = $this->createIssue(state: 'submitted');
        $this->backdate($old, 'createdAt', '-8 days');
        $recent = $this->createIssue(state: 'submitted');
        $this->backdate($recent, 'createdAt', '-6 days');
        $this->em->flush();
        [$oldId, $recentId] = [$old->getId(), $recent->getId()];

        $this->purge();

        self::assertNull($this->em->getRepository(Issue::class)->find($oldId));
        self::assertNotNull($this->em->getRepository(Issue::class)->find($recentId));
    }

    public function testNeverConfirmedAccountsAreDeletedAfterThirtyDays(): void
    {
        $old = $this->createUser('ancien@example.com', verified: false);
        $this->backdate($old, 'createdAt', '-31 days');
        $this->createUser('recent@example.com', verified: false);
        $verified = $this->createUser('verifie@example.com');
        $this->backdate($verified, 'createdAt', '-2 years');
        $this->em->flush();

        $this->purge();

        $users = $this->em->getRepository(User::class);
        self::assertNull($users->findOneBy(['email' => 'ancien@example.com']));
        self::assertNotNull($users->findOneBy(['email' => 'recent@example.com']));
        self::assertNotNull($users->findOneBy(['email' => 'verifie@example.com']));
    }

    public function testContactDetailsOfReportsWithoutAccountAreErasedTwoYearsAfterClosure(): void
    {
        $old = $this->createIssue(state: 'resolved');
        $old->recordStatusChange('scheduled', 'resolved', changedAt: new \DateTimeImmutable('-25 months'));
        $recent = $this->createIssue(state: 'resolved');
        $recent->recordStatusChange('scheduled', 'resolved', changedAt: new \DateTimeImmutable('-23 months'));
        $open = $this->createIssue(state: 'transmitted');
        $open->recordStatusChange('pending', 'transmitted', changedAt: new \DateTimeImmutable('-3 years'));
        $this->em->flush();
        [$oldId, $recentId, $openId] = [$old->getId(), $recent->getId(), $open->getId()];

        $tester = $this->purge();

        $issues = $this->em->getRepository(Issue::class);
        self::assertSame('', $issues->find($oldId)->getEmail());
        self::assertSame('jeanne@example.com', $issues->find($recentId)->getEmail());
        self::assertSame('jeanne@example.com', $issues->find($openId)->getEmail());
        self::assertStringContainsString('1 cyclofiche(s) anonymisée(s)', $tester->getDisplay());
    }

    public function testDryRunChangesNothing(): void
    {
        $old = $this->createIssue(state: 'submitted');
        $this->backdate($old, 'createdAt', '-8 days');
        $this->em->flush();
        $id = $old->getId();

        $tester = $this->purge(['--dry-run' => true]);

        self::assertNotNull($this->em->getRepository(Issue::class)->find($id));
        self::assertStringContainsString('1 signalement(s) non confirmé(s) supprimé(s)', $tester->getDisplay());
    }
}
