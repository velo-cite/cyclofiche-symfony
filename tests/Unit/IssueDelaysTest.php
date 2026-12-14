<?php

namespace App\Tests\Unit;

use App\Entity\Issue;
use App\Entity\IssueCategory;
use App\Model\Issue\IssueCreated;
use App\Twig\DurationExtension;
use PHPUnit\Framework\TestCase;

final class IssueDelaysTest extends TestCase
{
    private function issueCreatedAt(string $date): Issue
    {
        $created = new IssueCreated();
        $created->category = new IssueCategory('Chantiers');
        $created->description = 'Trou';
        $created->location = '44.8,-0.5';
        $created->city = 'Bordeaux';
        $created->address = '1 rue';
        $created->firstname = 'Jeanne';
        $created->lastname = 'Vélo';
        $created->email = 'jeanne@example.com';
        $issue = Issue::createFromIssueCreated($created);
        (new \ReflectionProperty(Issue::class, 'createdAt'))->setValue($issue, new \DateTimeImmutable($date));
        $issue->recordStatusChange('submitted', 'pending', changedAt: new \DateTimeImmutable($date));
        $issue->setState('pending');

        return $issue;
    }

    private function change(Issue $issue, string $to, string $date): void
    {
        $issue->recordStatusChange((string) $issue->getState(), $to, changedAt: new \DateTimeImmutable($date));
        $issue->setState($to);
    }

    public function testPendingIssueIsWaitingForModeration(): void
    {
        $issue = $this->issueCreatedAt('2026-01-01 10:00');
        $now = new \DateTimeImmutable('2026-01-04 10:00');

        self::assertNull($issue->getModerationDelay());
        self::assertSame(3 * 86400, $issue->getWaitingDelay($now));
        self::assertSame('moderation', $issue->getWaitingFor());
    }

    public function testTransmittedIssueWithoutAnswerIsWaitingForResponse(): void
    {
        $issue = $this->issueCreatedAt('2026-01-01 10:00');
        $this->change($issue, 'transmitted', '2026-01-02 10:00');
        $now = new \DateTimeImmutable('2026-01-12 10:00');

        self::assertSame(86400, $issue->getModerationDelay());
        self::assertNull($issue->getResponseDelay());
        self::assertSame(10 * 86400, $issue->getWaitingDelay($now));
        self::assertSame('response', $issue->getWaitingFor());
    }

    public function testAnsweredIssueHasResponseDelay(): void
    {
        $issue = $this->issueCreatedAt('2026-01-01 10:00');
        $this->change($issue, 'transmitted', '2026-01-02 10:00');
        $this->change($issue, 'under_study', '2026-01-07 10:00');
        $this->change($issue, 'resolved', '2026-03-01 10:00');

        self::assertSame(5 * 86400, $issue->getResponseDelay());
        self::assertNull($issue->getWaitingDelay(new \DateTimeImmutable('2026-04-01')));
        self::assertNull($issue->getWaitingFor());
    }

    public function testRefusedIssueOnlyHasModerationDelay(): void
    {
        $issue = $this->issueCreatedAt('2026-01-01 10:00');
        $this->change($issue, 'refused', '2026-01-01 16:00');

        self::assertSame(6 * 3600, $issue->getModerationDelay());
        self::assertNull($issue->getResponseDelay());
        self::assertNull($issue->getWaitingDelay(new \DateTimeImmutable('2026-02-01')));
    }

    /**
     * @dataProvider durations
     */
    public function testDurationFormatting(?int $seconds, string $expected): void
    {
        self::assertSame($expected, (new DurationExtension())->formatDuration($seconds));
    }

    public static function durations(): iterable
    {
        yield [null, '—'];
        yield [45, '< 1 min'];
        yield [25 * 60, '25 min'];
        yield [5 * 3600 + 120, '5 h'];
        yield [3 * 86400 + 4 * 3600, '3 j 4 h'];
        yield [40 * 86400, '40 j'];
    }
}
