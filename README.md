# Installation
```bash
git clone git@github.com:velo-cite/cyclofiche-symfony.git
composer install
docker compose up
symfony server:start
php bin/console doctrine:migration:migrate
php bin/console doctrine:fixtures:load
php bin/console lexik:jwt:generate-keypair
php bin/console tailwind:build
```

# Tests
```bash
php bin/phpunit                 # back (base de test PostgreSQL, cf. .env.test)
node --test tests/js/*.test.js  # front : logique JS sans DOM (navigation des menus, positions), Node ≥ 20
```

# TODO list 

Les tâches terminées sont marquées ✅. Les hypothèses et questions en suspens sont dans [QUESTIONS.md](QUESTIONS.md).


- ✅ 3 rôles (utilisateurs, modérateurs, modérateurs Bordeaux Métropole) — fait : cyclistes (API, `ROLE_USER`), modérateurs Vélo-Cité (`ROLE_MODERATOR`, tout l'admin), agents de la métropole (`ROLE_METROPOLE`, uniquement les fiches transmises, réponses aux fiches)
- ✅ la possibilité de se connecter en simple utilisateur pour consulter ses propres observations — fait : `GET /api/me/issues` et « Mes cyclofiches » dans « Mon compte »
- ✅ un site qui s'adapte à tous les écrans — fait : front mobile d'abord (vérifié en 390 px), tableaux de l'admin défilant horizontalement sur petit écran
- ✅ un envoi automatique de mail aux personnes qui doivent intervenir (l'un des 3 rôles en fonction de ce qui vient d'être réalisé) — fait : `IssueNotifier`
- ✅ des catégories que l'on peut ajouter / supprimer — fait : une catégorie utilisée par des fiches est archivée (plus proposée) au lieu d'être supprimée

- ✅ pwa (site qui s'installe comme une application) + notification de maj de l'observation. — fait : manifeste, icônes, service worker (accueil hors ligne), notification quand le statut d'une de ses fiches change (« 🔔 Me prévenir » dans « Mes cyclofiches »)

✅ automatiser envoie de mail à la métropole — fait : à la transmission, tous les membres des organisations
✅ automatiser envoie aux antennes locales
+ contact@velo-cite.org + ludo — fait : adresses configurables `NOTIFY_NEW_ISSUE_EMAILS` / `NOTIFY_TRANSMITTED_ISSUE_EMAILS` (cf. QUESTIONS.md)

✅ avoir la possibilité d'envoyer 3 photos — fait : `POST /api/issues/{id}/photos`, étape photos du front, galerie dans l'admin

✅ controle de la cyclo (titre, catégorie) — fait : titre facultatif à la saisie, « Contrôler » dans l'admin pour les modérateurs

✅ lors de la validation : afficher les autres cyclofiches lors de la validation — fait : fiches dans un rayon de 300 m sur la fiche admin
✅ nommer automatiquement la cyclo (numéro : F ANNÉE MOIS 03) — fait : `F-2026-12-03`, numérotation remise à 01 chaque mois

✅ automatiser envoie sur slack
 + lien du message slack dans le canal — fait : nouvelle fiche publiée dans le canal (`SLACK_BOT_TOKEN`, `SLACK_CHANNEL`), changements de statut en fil, lien vers le message dans l'admin

✅ pas de gestion des priorités — respecté : aucun champ priorité ; le nombre de soutiens permet seulement de trier la liste admin

Bo : 
✅ filtre par commune et tri par date ou type — fait (+ filtres par type et statut)
✅ export csv (avec filtre) — fait : bouton « Export CSV » de la liste, filtres appliqués

✅ Affichage du délai de traitement / temps de (non) réponse ? — fait : délais sur la fiche et la liste admin, tableau de bord, « Mes cyclofiches »

✅ Utilisateur : possibilité de marquer l'observation comme résolue — fait : « C'est résolu ! » dans « Mes cyclofiches » (`POST /api/issues/{id}/resolve`)
✅ Pour les autres utilisateurs : signaler le traitement effectué (observation de terrain) — fait : bouton sur la carte, modérateurs prévenus, observations visibles dans l'admin

✅ Suivi par mail à chaque changement d'état (de la part de VC ou de la métropole) — fait : mail au cycliste à chaque statut, avec l'explication

✅ Possibilité d'"upvote" de la part d'autre utilisateur·rice — fait : bouton « Je soutiens » sur la carte (connecté, pas pour sa propre fiche), nombre de soutiens et tri dans l'admin
✅ voir pour éviter les doublons à la saisie — fait : `GET /api/issues/nearby` (fiches ouvertes à moins de 100 m), avertissement avant l'envoi avec invitation à soutenir la fiche existante

✅ Statut : (avec une explication obligatoire ?) — fait : workflow `cyclofiche`, explication obligatoire dans l'admin (cf. QUESTIONS.md)
- Refusé (par Vélo-Cité)
- En attente de traitement
- En cours de traitement / fiche transmise au service compétent
- A l’étude
- Intervention programmée
- Intervention prévue à moyen terme (2 ans)
- Intervention prévue à long terme
- Intervention refusée ou impossible / résolu
- Intervention effectuée / résolu

Travaux : "merci de penser à prendre en photo l'arrêté affiché sur la barrière" ✅ — fait : message d'aide par catégorie (renseigné pour « Chantiers »), affiché au choix du type et à l'étape photos

✅ Stationnement auto gênant illicite — fait : catégories « carte de chaleur » (cochée pour « Stationnement sauvage »), exclues de la carte de base et des doublons, carte de chaleur sur une page dédiée `/stationnement-genant` (lien depuis le menu) : 
- traitement différencié, heatmap de stationnement gênant. 
- Pas d'affichage sur la carte de base

✅ Heurodaté les évolutions de status — fait : historique `IssueStatusChange` (date, explication, auteur)
