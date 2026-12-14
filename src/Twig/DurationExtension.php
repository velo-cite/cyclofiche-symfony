<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Filtre « duration » : affiche une durée en secondes de façon lisible (3 j 4 h, 5 h, 25 min).
 */
class DurationExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('duration', $this->formatDuration(...))];
    }

    public function formatDuration(?int $seconds): string
    {
        if (null === $seconds) {
            return '—';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return match (true) {
            $days >= 7 => sprintf('%d j', $days),
            $days > 0 => $hours > 0 ? sprintf('%d j %d h', $days, $hours) : sprintf('%d j', $days),
            $hours > 0 => sprintf('%d h', $hours),
            $minutes > 0 => sprintf('%d min', $minutes),
            default => '< 1 min',
        };
    }
}
