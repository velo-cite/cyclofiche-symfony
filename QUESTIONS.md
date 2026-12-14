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

## Numérotation

- Format retenu : `F-AAAA-MM-NN` (ex. `F-2026-12-03`), sur 2 chiffres minimum, remis à 01 chaque mois,
  attribué dès l'enregistrement de la fiche (avant modération). Les fiches refusées consomment donc un numéro.
  ➜ Format exact souhaité (avec ou sans tirets) ? Numéroter plutôt à la validation par Vélo-Cité ?
- Deux fiches créées exactement en même temps pourraient obtenir le même numéro : l'index unique
  provoque alors une erreur pour la seconde. Acceptable vu le volume ? (sinon : séquence par mois en base)

## Emails

- Destinataires par étape :
  - nouvelle fiche → le cycliste (accusé de réception), tous les modérateurs, et `NOTIFY_NEW_ISSUE_EMAILS`
    (par défaut `contact@velo-cite.org`) ;
  - fiche transmise → **tous** les membres de **toutes** les organisations, et `NOTIFY_TRANSMITTED_ISSUE_EMAILS` ;
  - fiche refusée → le cycliste uniquement ;
  - suivi par l'organisation (à l'étude, programmée, résolu...) → le cycliste et le modérateur qui a traité la fiche.
  ➜ Quelle est l'adresse de « ludo » ? Il suffit de l'ajouter dans `NOTIFY_NEW_ISSUE_EMAILS` (ou `NOTIFY_TRANSMITTED_ISSUE_EMAILS`).
  ➜ Les « antennes locales » dépendent-elles de la commune de la fiche ? Si oui il faudra rattacher
    les communes aux antennes (et aux organisations) pour router les mails ; pour l'instant c'est une liste fixe.
  ➜ Faut-il n'envoyer à l'organisation que si la commune la concerne (Bordeaux Métropole vs Gironde) ?
- Un email est envoyé par destinataire (pas de liste d'adresses visibles par tous).

## Mes cyclofiches

- « Mes cyclofiches » liste les fiches créées avec le compte **et** celles signalées sans compte avec le même email.
  ➜ OK ? (cela suppose que l'email du compte a été vérifié ; aujourd'hui un compte non vérifié peut se connecter)
- Les boutons « Modifier mes infos personnelles » et « Changer de mot de passe » du menu ne font toujours rien
  (hors TODO du README). ➜ À implémenter ou à masquer ?

## Contrôle et validation

- « Autres cyclofiches » à la validation : fiches situées à moins de **300 m**, quel que soit leur statut ou leur catégorie.
  ➜ Rayon adapté ? Faut-il plutôt filtrer sur la même catégorie ?
- Le contrôle permet de modifier le titre et la catégorie (pas la description ni l'adresse), par les modérateurs uniquement,
  quel que soit le statut. ➜ Faut-il aussi pouvoir corriger la description / la localisation ?

## Back-office : liste et export

- Les membres des organisations (métropole) voient toutes les cyclofiches, y compris en attente de modération
  ou refusées, et peuvent les exporter avec les coordonnées des cyclistes.
  ➜ Faut-il limiter la métropole aux fiches transmises (et masquer les données personnelles) ?
- L'export CSV utilise le séparateur « ; » (Excel en français) et contient email et téléphone. OK ?

## Délais

- Délai de modération = création → transmission ou refus. Délai de réponse = transmission → premier statut posé
  ensuite (à l'étude, programmée, résolu...). Une fiche transmise sans réponse depuis plus de **30 jours** est
  signalée en retard sur le tableau de bord. ➜ Seuil à ajuster ? Faut-il relancer automatiquement par mail ?
- Les délais sont calculés en jours calendaires (week-ends compris).
- Le tableau de bord de démonstration AdminLTE a été remplacé par ces indicateurs.

## Photos

- Les photos sont envoyées après la création de la fiche, avec un jeton remis uniquement à son auteur et valable
  **24 h** (3 photos max, 10 Mo max chacune). Elles sont stockées dans `public/uploads/photos/` et donc publiques
  (affichées sur la carte). ➜ OK ? Faut-il les redimensionner / supprimer les métadonnées EXIF (position GPS) ?
- Un modérateur ne peut pas encore supprimer une photo inappropriée. ➜ À prévoir ?
- Pensez à sauvegarder `public/uploads/` et à le rendre persistant en production.

## Résolution par les cyclistes

- L'auteur peut déclarer sa fiche résolue à tout moment (même en attente de modération) : elle passe directement
  au statut « Intervention effectuée / résolu ». ➜ Faut-il plutôt un statut « résolu selon le cycliste » à valider ?
- Les observations de terrain des autres cyclistes **ne changent pas** le statut : les modérateurs sont prévenus
  par mail et décident. Il faut être connecté, une observation par cycliste et par fiche.
  ➜ Faut-il passer automatiquement en « résolu » au-delà de N observations ?

## Soutiens (upvotes)

- Il faut être connecté pour soutenir une fiche ; on ne peut pas soutenir la sienne ; un soutien peut être retiré.
- Le nombre de soutiens est public (carte, API) et sert de tri dans l'admin. Il ne modifie pas la priorité
  (le README précise « pas de gestion des priorités »). ➜ OK ? Faut-il aussi soutenir les fiches clôturées ?

## Doublons

- Avant l'envoi, le front liste les fiches **encore ouvertes** à moins de **100 m** (toutes catégories confondues)
  et demande confirmation. Sans position GPS/marqueur (adresse saisie à la main), aucune vérification n'est faite.
  ➜ Rayon et filtre par catégorie à ajuster ? Faut-il géocoder les adresses saisies à la main ?
- Les modérateurs voient aussi les fiches proches (300 m) sur la page d'une fiche.

## Stationnement gênant

- J'ai supposé que « Stationnement auto gênant illicite » correspond à la catégorie existante **« Stationnement sauvage »**
  (cochée « carte de chaleur » par la migration). Toute catégorie peut être cochée dans l'admin.
- « Traitement différencié » : pour l'instant ces fiches suivent le même workflow (modération, transmission…) mais
  n'apparaissent pas sur la carte de base ; la carte de chaleur n'expose que des points anonymes.
  ➜ Faut-il les clôturer automatiquement, ne pas les transmettre à la métropole, ou les exporter à part ?

## Slack

- Il faut créer une application Slack avec un **bot** (droit `chat:write`), l'inviter dans le canal, puis renseigner
  `SLACK_BOT_TOKEN` et `SLACK_CHANNEL` (ex. `'#cyclofiches'`, entre guillemets à cause du `#`) dans `.env.local`.
  Vide = désactivé. J'ai utilisé l'API Web plutôt qu'un webhook pour récupérer le lien du message.
- Publié : chaque fiche qui arrive en modération ; puis chaque changement de statut en réponse dans le fil.
  ➜ Quel canal ? Publier plutôt à la transmission à la métropole ? Les fiches « carte de chaleur » aussi ?
- La publication passe par Messenger (asynchrone) : il faut un worker `messenger:consume async` en production
  (déjà nécessaire pour les mails).

## PWA et notifications

- Les notifications de mise à jour sont vérifiées **quand l'application est ouverte** (au lancement, au retour sur
  l'onglet et toutes les 5 min) puis affichées en notification système si autorisée, sinon dans l'application.
  Le mail reste envoyé à chaque changement de statut.
  ➜ Faut-il de vraies notifications push (application fermée) ? Il faudrait du Web Push (clés VAPID, abonnements
  enregistrés en base, librairie `minishlink/web-push`) — je ne l'ai pas ajouté sans votre accord.
- Icônes générées à partir du pictogramme du logo (`public/icons/`). ➜ Fournir des icônes officielles ?

## Rôles

- Les agents de la métropole ne voient (liste, export, fiche) que les fiches **transmises** et celles auxquelles une
  réponse a été donnée. Une fiche déclarée résolue par son auteur avant transmission leur est donc aussi visible.
  ➜ OK ? Faut-il limiter un agent aux fiches de sa commune / de son organisation ?

## Page publique d'une fiche

- `/cyclofiche/F-AAAA-MM-NN` affiche tout ce qui est public : description, photos, suivi avec les explications,
  soutiens, délais. Elle n'affiche **ni le nom ni les coordonnées** du cycliste, ni le nom du modérateur
  (la popup affichait le nom du créateur). ➜ OK ? Les fiches « carte de chaleur » n'ont pas de page (404).
- La popup de la carte se limite au numéro, au titre, au statut, à une photo et au lien « Voir la fiche » ; les
  boutons « Je soutiens » / « Le traitement a été fait » / « C'est résolu ! » sont sur la page.

## Mon compte

- « Modifier mes infos personnelles » permet de changer prénom, nom et téléphone ; **l'email n'est pas modifiable**
  (identifiant du compte, il faudrait revalider la nouvelle adresse). ➜ Faut-il permettre le changement d'email ?
- Les fiches déjà envoyées gardent le nom et les coordonnées saisis au moment du signalement.

## Navigation des menus du bas

- Tous les menus ont le même en-tête : « ‹ » (retour d'un cran), titre, « ✕ » (retour à l'accueil). Le bouton
  « retour » du téléphone / navigateur et la touche Échap reviennent aussi d'un cran au lieu de quitter l'appli.
- Fermer « Signaler un problème » (✕, retour depuis la 1re étape, Échap) abandonne le signalement en cours (saisie
  effacée, marqueur retiré). ✅ Décidé : confirmation demandée dès qu'un champ, une position ou une photo a été
  saisi (rien n'est demandé sur un formulaire vide).
- « Mon compte » déconnecté ouvre directement Connexion / Inscription ; le bouton de l'accueil affiche alors
  « Se connecter ».
- L'ancien bouton « Tutoriel » (inactif) est remplacé par « Comment ça marche ? », une aide courte rédigée par mes
  soins. ➜ Texte à relire / compléter par Vélo-Cité.


## Référence des fiches

- La référence (F-AAAA-MM-NN) n'est plus affichée dans l'application des cyclistes (popup, page de la fiche,
  « Mes cyclofiches », alerte de doublon, notifications) : la fiche est nommée par son titre, sinon sa catégorie.
- Elle reste : dans le back-office (modération), dans les emails, dans la réponse de l'API et **dans l'adresse
  de la page publique** `/cyclofiche/F-AAAA-MM-NN`. ➜ Faut-il aussi la retirer des emails et de l'URL
  (ex : `/cyclofiche/{id}` ou un identifiant opaque) ?

## Stationnement gênant

- Le lien vers la carte de chaleur a été retiré des menus (demande de Paul). La page `/stationnement-genant` existe
  toujours mais n'est plus accessible depuis l'application. ➜ La supprimer, ou la réserver au back-office ?

## Back-office : fiche utilisateur

- La fiche d'un utilisateur (`/admin/user/{id}`) affiche une carte réduite (fond du front) de toutes ses cyclofiches
  (créées connecté ou avec son email), en couleur selon le statut (rouge en cours, vert résolu, gris refusé),
  et leur liste. Les fiches sans position sont dans la liste mais pas sur la carte.
- ✅ Thème unique : AdminLTE 3.2 (Bootstrap 4.6, `public/css/adminlte.min.css`) + Font Awesome 6. Bootstrap 5,
  AdminLTE 4 bêta et le JS d'AdminLTE (qui demande jQuery) ont été retirés de l'importmap. `assets/admin.js` gère
  le menu latéral, les lignes cliquables, la fermeture des messages et charge la carte à la demande.

## Back-office : rendu

- Toutes les pages sont en français, en cartes AdminLTE, avec en-tête (titre, sous-titre, bouton d'action),
  menu latéral avec page active, lignes de tableau cliquables, états vides.
- Tableau de bord : « À traiter en priorité » = les plus anciennes à modérer (modérateurs) ou transmises
  (Métropole). ➜ Autre critère souhaité (ex. nombre de soutiens) ?
- Formulaires : thème Bootstrap 4 (le thème global Bootstrap 5 reste pour les pages publiques de
  réinitialisation du mot de passe), libellés en français.
- Supprimé : `admin/moderator/show.html.twig` (aucune route ne l'utilisait).
- Corrigé : la page « nouvelle catégorie » renvoyait vers la liste des organisations.


## Comptes non vérifiés

- Un compte dont l'email n'est pas confirmé peut se connecter mais **ne peut pas envoyer de cyclofiche** (refus 403
  de l'API ; dans l'appli, « Signaler un problème » affiche « Confirmez votre adresse email » avec un bouton
  « Renvoyer l'email de confirmation », `POST /api/me/verification-email`).
- ✅ Signalement **sans compte** : la fiche reste « À confirmer par email » (`submitted`) jusqu'au clic sur le
  lien reçu (`/signalement/confirmer/{jeton}`) ; elle est alors « en attente de traitement » et les notifications
  habituelles partent (cycliste, modérateurs, Slack). Avant confirmation, elle n'apparaît ni sur la carte, ni
  dans l'API publique, ni dans la liste du back-office (sauf filtre « À confirmer par email »).
- Le numéro de fiche est attribué à l'envoi : une fiche jamais confirmée (supprimée au bout de 7 jours, cf.
  purge) laisse un trou dans la numérotation. ➜ Acceptable ? Sinon, numéroter à la confirmation.
- Le compte de dev paul@velo-cite.org n'est pas vérifié : il ne peut donc plus signaler.

## RGPD : suppression de compte

- « Mon compte › Supprimer mon compte » (mot de passe demandé) et, dans le back-office, « Supprimer le compte »
  sur la fiche utilisateur (demande reçue par email).
- Les cyclofiches sont **conservées** (utiles à tous, suivi de la collectivité) mais anonymisées : « Compte
  supprimé », sans email ni téléphone ; cela vaut aussi pour les fiches envoyées sans compte avec la même
  adresse. Soutiens, observations de terrain, demandes de mot de passe et jetons de connexion sont supprimés.
  ➜ Faut-il plutôt supprimer aussi les fiches encore « en attente de traitement » ?

## RGPD : page de confidentialité

- Page `/confidentialite` (données personnelles + mentions légales), liée depuis l'aide, l'étape « Vos
  coordonnées » du signalement et l'inscription.
- ➜ **À compléter** dans `templates/privacy.html.twig` : adresse de l'association, directeur·rice de la
  publication, hébergeur. ➜ À relire par l'association (contact RGPD : contact@velo-cite.org, supposé).
- Durées annoncées (et appliquées par la purge `app:purge-personal-data`) : 7 jours pour un signalement non
  confirmé, 30 jours pour un compte jamais confirmé, coordonnées effacées 2 ans après la clôture d'une fiche.
  ➜ À valider.

## RGPD : purge automatique

- `php bin/console app:purge-personal-data` (option `--dry-run` pour simuler) : supprime les signalements non
  confirmés après 7 jours (photos comprises) et les comptes jamais confirmés après 30 jours ; efface les
  coordonnées des fiches envoyées sans compte 2 ans après leur clôture (résolue, refusée, intervention refusée).
  Durées modifiables par options.
- ➜ **À planifier en production** (cron quotidien), par exemple :
  `0 3 * * * php /chemin/du/projet/bin/console app:purge-personal-data --env=prod`
- Les comptes existants ont reçu comme date de création la date de la migration (pas de date connue avant).
