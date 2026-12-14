<?php

namespace App\Service;

use App\Entity\Issue;

/**
 * Export CSV des cyclofiches (séparateur « ; » et BOM UTF-8 pour une ouverture directe dans Excel).
 */
class IssueCsvExporter
{
    private const HEADERS = ['Numéro', 'Date', 'Statut', 'Catégorie', 'Titre', 'Commune', 'Adresse', 'Localisation', 'Description', 'Prénom', 'Nom', 'Email', 'Téléphone'];

    /**
     * @param iterable<Issue> $issues
     */
    public function export(iterable $issues): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS, ';', '"', '');

        foreach ($issues as $issue) {
            fputcsv($handle, [
                $issue->getReference(),
                $issue->getCreatedAt()->format('d/m/Y H:i'),
                $issue->getStateLabel(),
                $issue->getCategory()?->getLibelle(),
                $issue->getTitle(),
                $issue->getCity(),
                $issue->getAddress(),
                $issue->getLocation(),
                $issue->getDescription(),
                $issue->getFirstname(),
                $issue->getLastname(),
                $issue->getEmail(),
                $issue->getPhone(),
            ], ';', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
