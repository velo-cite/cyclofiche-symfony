<?php

namespace App\Model\Issue;

enum IssueStatut: string
{
    case SUBMITTED = 'submitted';
    case PENDING = 'pending';
    case REFUSED = 'refused';
    case TRANSMITTED = 'transmitted';
    case UNDER_STUDY = 'under_study';
    case SCHEDULED = 'scheduled';
    case PLANNED_MEDIUM_TERM = 'planned_medium_term';
    case PLANNED_LONG_TERM = 'planned_long_term';
    case INTERVENTION_REFUSED = 'intervention_refused';
    case RESOLVED = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'À confirmer par email',
            self::PENDING => 'En attente de traitement',
            self::REFUSED => 'Refusé (par Vélo-Cité)',
            self::TRANSMITTED => 'En cours de traitement / fiche transmise au service compétent',
            self::UNDER_STUDY => 'À l\'étude',
            self::SCHEDULED => 'Intervention programmée',
            self::PLANNED_MEDIUM_TERM => 'Intervention prévue à moyen terme (2 ans)',
            self::PLANNED_LONG_TERM => 'Intervention prévue à long terme',
            self::INTERVENTION_REFUSED => 'Intervention refusée ou impossible',
            self::RESOLVED => 'Intervention effectuée / résolu',
        };
    }

    /**
     * Statuts qui constituent une réponse du service compétent.
     *
     * @return list<self>
     */
    public static function responses(): array
    {
        return [self::UNDER_STUDY, self::SCHEDULED, self::PLANNED_MEDIUM_TERM, self::PLANNED_LONG_TERM, self::INTERVENTION_REFUSED, self::RESOLVED];
    }

    /**
     * Statuts visibles par la collectivité : la fiche lui a été transmise par Vélo-Cité.
     *
     * @return list<self>
     */
    public static function visibleByOrganisation(): array
    {
        return [self::TRANSMITTED, ...self::responses()];
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::REFUSED, self::INTERVENTION_REFUSED, self::RESOLVED], true);
    }

    public static function labelOf(?string $state): string
    {
        return self::tryFrom((string) $state)?->label() ?? (string) $state;
    }
}
