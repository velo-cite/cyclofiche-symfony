<?php

namespace App\Model\Admin;

use Symfony\Component\HttpFoundation\Request;

/**
 * Filtres et tri de la liste des cyclofiches dans l'admin (et de son export CSV).
 */
final class IssueFilter
{
    public const SORT_DATE = 'date';
    public const SORT_CATEGORY = 'category';
    public const SORT_VOTES = 'votes';

    public function __construct(
        public readonly ?string $city = null,
        public readonly ?int $category = null,
        public readonly ?string $state = null,
        public readonly string $sort = self::SORT_DATE,
        public readonly string $direction = 'desc',
        public readonly bool $onlyVisibleByOrganisation = false,
    ) {
    }

    /**
     * Restreint la liste aux fiches transmises à la collectivité (agents de la métropole).
     */
    public function forOrganisation(): self
    {
        return new self($this->city, $this->category, $this->state, $this->sort, $this->direction, true);
    }

    public static function fromRequest(Request $request): self
    {
        $query = $request->query;

        return new self(
            $query->getString('city') ?: null,
            $query->getInt('category') ?: null,
            $query->getString('state') ?: null,
            in_array($query->getString('sort'), [self::SORT_CATEGORY, self::SORT_VOTES], true) ? $query->getString('sort') : self::SORT_DATE,
            'asc' === $query->getString('direction') ? 'asc' : 'desc',
        );
    }

    /**
     * @return array<string, string|int>
     */
    public function toQuery(): array
    {
        return array_filter([
            'city' => $this->city,
            'category' => $this->category,
            'state' => $this->state,
            'sort' => $this->sort,
            'direction' => $this->direction,
        ]);
    }
}
