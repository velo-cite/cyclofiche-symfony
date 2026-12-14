<?php

namespace App\Service;

use App\Repository\IssueRepository;

/**
 * Indicateurs du tableau de bord : fiches en attente et délais moyens de traitement.
 */
class IssueStatistics
{
    /** Au-delà, une fiche transmise sans réponse est signalée comme en retard. */
    public const LATE_RESPONSE_DAYS = 30;

    public function __construct(private readonly IssueRepository $issueRepository)
    {
    }

    /**
     * @return array{pending: int, waitingResponse: int, lateResponse: int, averageModerationDelay: ?int, averageResponseDelay: ?int}
     */
    public function compute(?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $pending = $waitingResponse = $lateResponse = 0;
        $moderationDelays = $responseDelays = [];

        foreach ($this->issueRepository->findAll() as $issue) {
            match ($issue->getWaitingFor()) {
                'moderation' => ++$pending,
                'response' => ++$waitingResponse,
                default => null,
            };
            if ('response' === $issue->getWaitingFor() && $issue->getWaitingDelay($now) > self::LATE_RESPONSE_DAYS * 86400) {
                ++$lateResponse;
            }
            if (null !== $delay = $issue->getModerationDelay()) {
                $moderationDelays[] = $delay;
            }
            if (null !== $delay = $issue->getResponseDelay()) {
                $responseDelays[] = $delay;
            }
        }

        return [
            'pending' => $pending,
            'waitingResponse' => $waitingResponse,
            'lateResponse' => $lateResponse,
            'averageModerationDelay' => self::average($moderationDelays),
            'averageResponseDelay' => self::average($responseDelays),
        ];
    }

    /**
     * @param list<int> $values
     */
    private static function average(array $values): ?int
    {
        return $values ? (int) round(array_sum($values) / count($values)) : null;
    }
}
