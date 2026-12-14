<?php

namespace App\Service;

use App\Entity\Issue;
use App\Repository\IssueRepository;

/**
 * Recherche les cyclofiches proches d'un point (localisation "latitude,longitude").
 */
class NearbyIssueFinder
{
    private const EARTH_RADIUS_METERS = 6371000;

    public function __construct(private readonly IssueRepository $issueRepository)
    {
    }

    /**
     * @return list<array{issue: Issue, distance: int}> triées par distance croissante
     */
    public function findNear(string $location, int $radiusMeters = 300, ?Issue $exclude = null, int $limit = 10): array
    {
        $origin = self::parse($location);
        if (null === $origin) {
            return [];
        }

        // Pré-filtre grossier sur un carré autour du point, puis distance exacte
        $latDelta = rad2deg($radiusMeters / self::EARTH_RADIUS_METERS);
        $lngDelta = $latDelta / max(cos(deg2rad($origin[0])), 0.01);

        $results = [];
        foreach ($this->issueRepository->findWithLocation() as $issue) {
            if ($exclude && $issue->getId() === $exclude->getId()) {
                continue;
            }
            $point = self::parse((string) $issue->getLocation());
            if (null === $point || abs($point[0] - $origin[0]) > $latDelta || abs($point[1] - $origin[1]) > $lngDelta) {
                continue;
            }
            $distance = self::distance($origin, $point);
            if ($distance <= $radiusMeters) {
                $results[] = ['issue' => $issue, 'distance' => (int) round($distance)];
            }
        }

        usort($results, fn ($a, $b) => $a['distance'] <=> $b['distance']);

        return array_slice($results, 0, $limit);
    }

    /**
     * @return array{float, float}|null
     */
    public static function parse(string $location): ?array
    {
        $parts = array_map('trim', explode(',', $location));
        if (2 !== count($parts) || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
            return null;
        }

        return [(float) $parts[0], (float) $parts[1]];
    }

    /**
     * @param array{float, float} $a
     * @param array{float, float} $b
     */
    public static function distance(array $a, array $b): float
    {
        $dLat = deg2rad($b[0] - $a[0]);
        $dLng = deg2rad($b[1] - $a[1]);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_METERS * asin(min(1, sqrt($h)));
    }
}
