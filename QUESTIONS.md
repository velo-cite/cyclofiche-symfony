# Questions et hypothèses à valider

Fichier tenu pendant l'implémentation autonome de la TODO du README (décembre 2026).
Pour chaque point : l'hypothèse retenue dans le code, et la question à trancher ensemble.

## Statuts et workflow

- **Correspondance des statuts** : les statuts du README sont implémentés ainsi (code → libellé) :
  `submitted` (brouillon technique, avant envoi), `pending` En attente de traitement, `refused` Refusé (par Vélo-Cité),
  `transmitted` En cours de traitement / fiche transmise au service compétent, `under_study` À l'étude,
  `scheduled` Intervention programmée, `planned_medium_term` Intervention prévue à moyen terme (2 ans),
  `planned_long_term` Intervention prévue à long terme, `intervention_refused` Intervention refusée ou impossible,
  `resolved` Intervention effectuée / résolu.
  ➜ Est-ce que « En attente de traitement » correspond bien à « en attente de modération Vélo-Cité » ?
- **Explication obligatoire** : un commentaire est exigé à chaque changement de statut fait depuis l'admin.
  ➜ Le garder obligatoire partout, ou seulement pour les refus ?
- **Qui peut faire quoi** : les modérateurs Vélo-Cité transmettent ou refusent. Les statuts de traitement
  (à l'étude, programmée, résolu...) peuvent être posés par la métropole **et** par les modérateurs
  (pour relayer une réponse reçue par mail). ➜ Faut-il réserver ces statuts à la métropole ?
- **Commentaires publics** : les explications des changements de statut sont visibles dans l'API publique
  (historique de la fiche), sans le nom de leur auteur. ➜ OK, ou faut-il distinguer commentaire interne / public ?
- Les données existantes sont migrées : `review_moderator` → `pending`, `review_metropole` → `transmitted`,
  `done` → `resolved`, `ignored` → `intervention_refused`.
- L'ancien « Rejeter » (retour au demandeur pour complément) est remplacé par « Refuser » (statut final).
  ➜ A-t-on besoin d'un statut « demande de complément » ?
