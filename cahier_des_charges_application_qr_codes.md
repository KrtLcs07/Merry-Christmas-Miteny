# Cahier des charges --- Application de génération et de vente de QR Codes

**Version :** 1.0\
**Objectif :** document de référence à fournir à un agent de
développement (vibe coding).

------------------------------------------------------------------------

## 1. Présentation du projet

Développer une application web responsive permettant de générer des QR
Codes uniques, de les distribuer et d'enregistrer leur vente à un
acheteur identifié par son ETU.

Chaque QR Code contient un token secret aléatoire permettant de
retrouver le code correspondant dans la base de données. Le token n'est
pas un identifiant séquentiel et ne doit pas être devinable.

L'application comporte deux espaces :

-   **Administration :** génération et gestion des codes, gestion des
    vendeurs, statistiques, consultation sécurisée des ETU.
-   **Vendeur :** scan d'un QR Code, saisie de l'ETU et enregistrement
    d'une vente.

La confidentialité est une exigence centrale : l'ETU associé à une vente
ne doit pas être visible dans les interfaces ordinaires. Sa révélation
nécessite la saisie successive de cinq mots de passe de sécurité
distincts.

## 2. Stack technique imposée

Construire une application monolithique, simple à déployer et à
maintenir.

  -----------------------------------------------------------------------
  Élément                             Technologie
  ----------------------------------- -----------------------------------
  Backend                             Laravel (PHP)

  Interface                           Blade + Livewire

  CSS                                 Tailwind CSS

  Base de données                     MariaDB

  Génération QR                       Endroid QR Code

  Lecture QR                          ZXing ou html5-qrcode

  Export ZIP                          PHP ZipArchive

  Hachage des mots de passe           Argon2id (ou mécanisme Laravel
                                      équivalent correctement configuré)

  Chiffrement des ETU                 Chiffrement authentifié AES-256-GCM
                                      ou libsodium

  Tests                               Pest ou PHPUnit
  -----------------------------------------------------------------------

Ne pas ajouter React, microservices, Redis ou une API séparée sans
besoin démontré. L'application doit fonctionner sur ordinateur et
smartphone dans un navigateur.

## 3. Rôles et authentification

### 3.1 Administrateur

L'administrateur peut :

-   accéder au tableau de bord ;
-   générer, consulter, télécharger et révoquer des codes ;
-   gérer les utilisateurs vendeurs ;
-   consulter les informations de vente non confidentielles ;
-   lancer une demande de révélation d'ETU ;
-   configurer les cinq mots de passe de sécurité ;
-   consulter les journaux d'audit.

### 3.2 Vendeur

Le vendeur peut :

-   se connecter et se déconnecter ;
-   scanner un QR Code disponible ;
-   enregistrer une vente ;
-   consulter ses propres ventes et statistiques.

Le vendeur ne peut pas générer des codes, gérer les utilisateurs,
révoquer des codes, ni consulter l'ETU d'une vente après son
enregistrement.

### 3.3 Comptes utilisateurs

Un utilisateur possède au minimum :

-   identifiant ;
-   nom d'utilisateur unique ;
-   mot de passe haché ;
-   nom complet ;
-   promotion facultative ;
-   rôle (`admin` ou `vendeur`) ;
-   état actif/inactif ;
-   dates de création et de modification.

Prévoir la protection des routes et des actions côté serveur. Un compte
désactivé ne peut plus se connecter.

## 4. Module administrateur

### 4.1 Tableau de bord

Afficher au minimum :

-   nombre d'utilisateurs ;
-   nombre total de codes générés ;
-   nombre de codes vendus ;
-   nombre de codes disponibles ;
-   nombre de codes révoqués ;
-   nombre de ventes du jour ;
-   évolution des ventes ;
-   dernières opérations importantes.

Les statistiques doivent être calculées à partir de la base de données.

### 4.2 Génération des QR Codes

Interface :

-   champ numérique « Nombre de codes à générer » ;
-   bouton « Générer ».

Déroulement :

1.  L'administrateur saisit le nombre souhaité.
2.  Le serveur génère un token cryptographiquement aléatoire d'au moins
    256 bits pour chaque code.
3.  Le serveur calcule l'empreinte HMAC-SHA-256 du token pour permettre
    sa recherche ultérieure.
4.  Le serveur prépare les QR Codes correspondants.
5.  L'interface affiche un aperçu réduit des QR Codes et leurs
    références internes.
6.  L'administrateur clique sur « Valider la génération ».
7.  Après validation, les codes sont enregistrés définitivement en base.
8.  L'interface propose le téléchargement d'une archive ZIP contenant un
    fichier PNG par QR Code.

Exemple de contenu ZIP :

``` text
generation_2026_001.zip
├── QR_00001.png
├── QR_00002.png
└── QR_00003.png
```

Règles :

-   Les tokens doivent être uniques et impossibles à deviner
    raisonnablement.
-   Le token brut ne doit jamais être affiché dans les listes ni écrit
    dans les logs.
-   La génération validée doit être atomique : soit tous les codes sont
    enregistrés, soit aucun ne l'est.
-   Une génération ne peut pas être validée deux fois.
-   L'aperçu non confirmé est temporaire et doit expirer après une durée
    configurable.
-   L'archive ne contient que les codes de la génération concernée.
-   Prévoir une limite raisonnable du nombre de codes générés en une
    seule opération, configurable côté serveur.
-   Le QR Code contient uniquement le token ou une URL de scan contenant
    ce token, jamais l'ETU.

**Point de conception important :** pour permettre un nouveau
téléchargement ultérieur, choisir explicitement une stratégie sûre.
Option recommandée : conserver le token chiffré côté serveur avec une
clé distincte de celle utilisée pour chiffrer les ETU, et conserver
également son empreinte HMAC pour la recherche. Ne jamais stocker le
token en clair.

### 4.3 Liste et gestion des codes

Afficher un tableau avec :

-   référence interne ;
-   date de génération ;
-   état (`disponible`, `vendu`, `révoqué`) ;
-   date de vente si applicable ;
-   vendeur si applicable ;
-   actions autorisées.

Filtres :

-   tous les codes ;
-   disponibles ;
-   vendus ;
-   révoqués ;
-   période de génération ;
-   vendeur.

Fonctionnalités :

-   recherche par référence ;
-   tri par date ;
-   pagination ;
-   téléchargement des QR Codes d'une génération ou d'une sélection ;
-   accès à la fiche d'un code et à son historique non confidentiel.

**Ne jamais afficher l'ETU dans cette liste**, même pour un
administrateur.

Un code vendu ne peut pas être remis en vente. Un code révoqué ne peut
pas être vendu.

### 4.4 Scan et consultation d'un code

L'administrateur peut scanner un QR Code depuis la caméra de l'appareil
ou rechercher sa référence.

Afficher :

-   référence ;
-   état ;
-   date de génération ;
-   date de vente si applicable ;
-   vendeur si applicable.

Si le code est vendu, proposer « Demander la révélation de l'ETU ».
Cette action déclenche le processus des cinq mots de passe décrit à la
section 6.

Si le code n'est pas vendu, ne pas proposer la révélation.

### 4.5 Gestion des utilisateurs

CRUD complet des utilisateurs :

-   créer un vendeur ;
-   modifier nom, nom d'utilisateur et promotion ;
-   activer/désactiver un compte ;
-   réinitialiser le mot de passe ;
-   consulter les informations du compte et ses statistiques de vente.

Ne jamais afficher un mot de passe existant. Une réinitialisation
remplace le mot de passe par un nouveau secret défini par une procédure
sûre.

## 5. Module vendeur

### 5.1 Tableau de bord

Afficher :

-   nom du vendeur connecté ;
-   nombre de ventes du jour ;
-   nombre total de ventes personnelles ;
-   dernières ventes ;
-   bouton principal « Vendre un code ».

Le vendeur ne voit que ses propres ventes et statistiques.

### 5.2 Processus de vente

1.  Le vendeur ouvre l'écran de vente.
2.  Il appuie sur « Scanner un QR Code ».
3.  Le navigateur demande l'autorisation d'utiliser la caméra.
4.  Le vendeur scanne le QR Code.
5.  Le serveur recherche le code à partir de l'empreinte du token.
6.  Le serveur vérifie que le code existe, qu'il est disponible et qu'il
    n'est pas révoqué.
7.  Si le code est disponible, afficher un formulaire de saisie de
    l'ETU.
8.  Afficher un récapitulatif et demander une confirmation explicite.
9.  Après confirmation, enregistrer la vente et afficher le résultat.

Données enregistrées :

-   code concerné ;
-   ETU chiffré ;
-   vendeur connecté ;
-   date et heure de vente ;
-   état du code mis à jour à `vendu`.

Règles :

-   Le vendeur ne peut pas modifier l'ETU après confirmation.
-   Le vendeur ne peut pas vendre un code déjà vendu ou révoqué.
-   La vérification et l'enregistrement doivent être protégés contre les
    ventes simultanées, au moyen d'une transaction SQL et d'un
    verrouillage ou d'une mise à jour conditionnelle.
-   Prévoir une protection contre les doubles soumissions et les
    répétitions de requêtes.
-   Si la connexion est interrompue, le vendeur doit pouvoir vérifier si
    la vente a été enregistrée avant de recommencer.
-   Ne pas renvoyer l'ETU dans une réponse inutile ou dans l'historique
    du navigateur.

## 6. Révélation de l'ETU avec cinq mots de passe

### 6.1 Principe retenu

**Ne pas créer cinq comptes utilisateurs supplémentaires.** Le système
de révélation utilise cinq mots de passe de sécurité indépendants,
distincts du mot de passe de connexion administrateur.

Chaque mot de passe correspond à un emplacement/personne identifié par
un libellé, par exemple :

-   Mot de passe 1 --- Responsable A ;
-   Mot de passe 2 --- Responsable B ;
-   Mot de passe 3 --- Responsable C ;
-   Mot de passe 4 --- Responsable D ;
-   Mot de passe 5 --- Responsable E.

Les libellés servent uniquement à savoir quel responsable doit saisir
son secret. Ils ne constituent pas des comptes et ne remplacent pas une
authentification individuelle.

### 6.2 Initialisation

Lors de la première configuration de l'application, si les cinq mots de
passe ne sont pas encore définis, afficher un assistant de configuration
réservé à l'administrateur.

Pour chaque emplacement :

-   saisir le libellé du responsable ;
-   saisir le mot de passe ;
-   confirmer le mot de passe.

Enregistrer uniquement les empreintes sécurisées des mots de passe avec
Argon2id. Ne jamais conserver les mots de passe en clair.

Une fois configurés, les mots de passe ne sont pas consultables. Prévoir
une procédure explicite de remplacement/réinitialisation, avec
journalisation et confirmation.

Ne pas utiliser de phrase secrète codée en dur, de mot de passe par
défaut commun, ni de secret inscrit dans le code source.

### 6.3 Processus de révélation

1.  Un administrateur ouvre la fiche d'un code vendu.
2.  Il clique sur « Demander la révélation de l'ETU ».
3.  Le serveur crée une demande temporaire liée à la vente et à
    l'administrateur demandeur.
4.  L'écran demande successivement les cinq mots de passe, dans l'ordre
    des cinq emplacements.
5.  Chaque mot de passe est vérifié côté serveur avec son empreinte
    Argon2id.
6.  Une validation réussie est enregistrée pour l'emplacement
    correspondant.
7.  Après cinq validations correctes, le serveur déchiffre l'ETU et
    l'affiche.
8.  La consultation réussie est inscrite dans le journal d'audit.

Contraintes :

-   Les cinq mots de passe sont tous obligatoires.
-   Un emplacement ne peut être validé qu'une seule fois par demande.
-   Une validation incorrecte bloque la progression et déclenche une
    limitation des tentatives.
-   Une demande expire après une durée configurable.
-   Une demande expirée ou annulée doit être recommencée depuis le
    début.
-   Une nouvelle consultation nécessite une nouvelle demande et les cinq
    mots de passe.
-   Le serveur, et non le navigateur, décide si les cinq validations
    sont acquises.
-   Ne jamais envoyer l'ETU au navigateur avant la cinquième validation.
-   Ne jamais stocker les mots de passe saisis dans les logs, la base ou
    les messages d'erreur.
-   Enregistrer la date, l'identifiant de la demande, le résultat et
    l'emplacement validé, sans enregistrer le secret.
-   Après révélation, limiter l'affichage de l'ETU au strict nécessaire
    et ne pas le conserver dans le stockage local du navigateur.

### 6.4 Limite de sécurité à documenter

Cinq mots de passe ne prouvent pas à eux seuls que cinq personnes
différentes ont participé. Une personne qui connaît les cinq secrets
pourrait effectuer les cinq validations.

Le système garantit donc que cinq secrets distincts sont nécessaires,
mais pas l'identité réelle ni la présence physique de cinq personnes.
Cette limite doit être clairement documentée et acceptée. Si une preuve
de participation individuelle devient nécessaire, il faudra
ultérieurement ajouter une authentification nominative ou un second
facteur.

### 6.5 Récupération et remplacement des mots de passe

-   Aucun mot de passe ne peut être récupéré en clair.
-   Prévoir une procédure administrative de remplacement des secrets.
-   Journaliser toute modification.
-   Exiger une confirmation explicite et, si possible, une procédure de
    récupération hors ligne conservée séparément.
-   Ne pas créer de mot de passe de secours universel ou codé en dur.
-   Ne jamais permettre à une simple phrase connue de contourner les
    cinq validations.

## 7. Révocation des codes

L'administrateur peut révoquer un code disponible ou vendu, avec motif
obligatoire.

-   Un code révoqué ne peut plus être vendu.
-   Un code vendu puis révoqué conserve son historique de vente.
-   La révocation ne supprime pas l'enregistrement de vente ni l'ETU
    chiffré.
-   Toute révocation est journalisée.
-   L'interface doit demander une confirmation avant la révocation.

## 8. Modèle de données proposé

Adapter les noms et types aux conventions Laravel, mais préserver les
contraintes métier.

### 8.1 `users`

-   `id` : clé primaire ;
-   `username` : unique ;
-   `password` : hash ;
-   `name` ;
-   `promotion` : nullable ;
-   `role` : `admin` ou `vendeur` ;
-   `is_active` ;
-   `created_at`, `updated_at`.

### 8.2 `code_batches`

Permet de regrouper les codes d'une même génération.

-   `id` ;
-   `reference` : unique ;
-   `generated_by` : FK vers `users` ;
-   `quantity` ;
-   `created_at`.

### 8.3 `codes`

-   `id` ;
-   `batch_id` : FK vers `code_batches` ;
-   `reference` : unique ;
-   `token_hash` : empreinte HMAC-SHA-256, unique ;
-   `token_encrypted` : token chiffré pour permettre une régénération du
    QR ;
-   `status` : `available`, `sold`, `revoked` ;
-   `generated_by` : FK vers `users` ;
-   `generated_at` ;
-   `revoked_at` : nullable ;
-   `revocation_reason` : nullable.

### 8.4 `sales`

-   `id` ;
-   `code_id` : FK unique vers `codes` (une seule vente par code) ;
-   `etu_encrypted` : ETU chiffré ;
-   `seller_id` : FK vers `users` ;
-   `sold_at`.

### 8.5 `revelation_requests`

-   `id` ;
-   `sale_id` : FK vers `sales` ;
-   `requested_by` : FK vers `users` ;
-   `status` : `pending`, `approved`, `rejected`, `expired`, `cancelled`
    ;
-   `created_at` ;
-   `expires_at` ;
-   `completed_at` : nullable.

### 8.6 `revelation_approvals`

-   `id` ;
-   `request_id` : FK vers `revelation_requests` ;
-   `slot_number` : entier de 1 à 5 ;
-   `status` : `approved` ou `rejected` ;
-   `validated_at`.

Contrainte unique : `(request_id, slot_number)`. Ne pas stocker le mot
de passe saisi.

### 8.7 `security_passwords`

-   `id` ;
-   `slot_number` : unique, de 1 à 5 ;
-   `label` ;
-   `password_hash` ;
-   `configured_at` ;
-   `updated_at`.

### 8.8 `audit_logs`

-   `id` ;
-   `user_id` : nullable si action système ;
-   `action` ;
-   `entity_type` ;
-   `entity_id` ;
-   `details` : JSON ne contenant aucune donnée secrète ;
-   `ip_address` ;
-   `created_at`.

Journaliser notamment : connexion, échec de connexion, génération,
téléchargement, vente, révocation, demande de révélation, validation
réussie/échouée, révélation, réinitialisation des mots de passe de
sécurité et modification des utilisateurs.

Ne jamais journaliser les ETU, tokens bruts ou mots de passe.

## 9. Cryptographie et sécurité

Règles obligatoires :

-   Mot de passe de connexion : Argon2id, jamais chiffré de façon
    réversible.
-   Cinq mots de passe de sécurité : Argon2id, jamais en clair.
-   ETU : chiffrement authentifié (AES-256-GCM ou libsodium).
-   Token QR : token aléatoire d'au moins 256 bits.
-   Recherche d'un token : HMAC-SHA-256 avec une clé secrète dédiée.
-   Token conservé pour régénérer le QR : chiffré avec une clé
    distincte.
-   Clés cryptographiques : variables secrètes hors base de données et
    hors dépôt Git.
-   HTTPS obligatoire en production.
-   Protection CSRF, limitation des tentatives, validation serveur et
    contrôle des permissions.
-   Ne jamais placer de secret dans une URL, un log ou un message
    d'erreur.
-   Sauvegarder la base et les clés de chiffrement séparément, dans des
    emplacements sécurisés.

La perte de la clé de chiffrement rend les ETU chiffrés irrécupérables.
Documenter la sauvegarde et la restauration des clés. Ne pas remplacer
une clé sans procédure de migration des données existantes.

## 10. Interface utilisateur

### Administration --- ordinateur prioritaire

-   Navigation latérale.
-   Tableau de bord statistique.
-   Tableaux paginés et filtrables.
-   Formulaires clairs.
-   Prévisualisation des QR Codes.
-   Gestion des utilisateurs.
-   Interface de révélation en cinq étapes.

### Vendeur --- smartphone prioritaire, PC compatible

-   Interface simple et responsive.
-   Bouton de scan très visible.
-   Formulaire de vente adapté au tactile.
-   Confirmation avant enregistrement.
-   Résultat de vente clair.
-   Accès rapide aux statistiques personnelles.

Le scan utilise la caméra du navigateur. En production, prévoir HTTPS ;
`localhost` est généralement autorisé pour le développement local.

## 11. Architecture du code

Conserver une architecture Laravel organisée :

``` text
app/
├── Models/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Seller/
│   │   └── Auth/
│   └── Middleware/
├── Services/
│   ├── CodeGeneratorService.php
│   ├── QrCodeService.php
│   ├── SaleService.php
│   ├── EncryptionService.php
│   └── RevelationService.php
└── Policies/

database/
├── migrations/
└── seeders/

resources/
└── views/
    ├── admin/
    ├── seller/
    ├── auth/
    └── layouts/

routes/
tests/
storage/
```

Responsabilités :

-   Controllers : réception des requêtes et réponses HTTP.
-   Services : logique métier.
-   Models : accès aux données.
-   Policies/Middleware : permissions.
-   Form Requests : validation des entrées.
-   Tests : vérification des règles métier et de sécurité.

Éviter de placer toute la logique métier dans les Controllers ou dans
les vues.

## 12. Tests obligatoires

Prévoir des tests automatisés pour les cas suivants :

### Génération

-   Deux tokens générés sont différents.
-   Un token inconnu ne retrouve aucun code.
-   Une génération annulée n'enregistre aucun code.
-   Une génération confirmée enregistre exactement le nombre demandé.
-   Une double confirmation ne crée pas de doublons.
-   Le ZIP contient les bons fichiers PNG.

### Vente

-   Un code disponible peut être vendu.
-   Un code vendu ne peut pas être revendu.
-   Un code révoqué ne peut pas être vendu.
-   Deux ventes concurrentes du même code ne peuvent pas réussir.
-   Un vendeur ne peut pas consulter les ventes d'un autre vendeur.
-   L'ETU n'est jamais stocké en clair.

### Révélation

-   Quatre mots de passe corrects sur cinq ne suffisent pas.
-   Cinq mots de passe corrects permettent la révélation.
-   Un mauvais mot de passe bloque la demande.
-   Un même emplacement ne peut pas être validé deux fois.
-   Une demande expirée ne peut pas être réutilisée.
-   Un vendeur ne peut pas lancer ou terminer une révélation.
-   L'ETU n'est jamais renvoyé avant la cinquième validation.
-   Les secrets ne sont pas présents dans les logs.

### Permissions et sécurité

-   Un utilisateur non connecté ne peut pas accéder aux espaces
    protégés.
-   Un vendeur ne peut pas accéder aux routes administrateur.
-   Un compte désactivé ne peut plus se connecter.
-   Les entrées utilisateur sont validées côté serveur.
-   Les tentatives de connexion et de validation sont limitées.

## 13. Installation et livraison

L'application doit pouvoir être installée sur une nouvelle machine
Linux.

Commandes de référence en développement :

``` bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan app:create-admin
php artisan serve
```

Adapter les commandes réellement nécessaires au projet et documenter les
prérequis PHP, extensions PHP, Composer, Node.js si nécessaire et
MariaDB.

Créer une commande Artisan dédiée à la création du premier
administrateur. Ne jamais créer un compte administrateur avec un mot de
passe connu et codé en dur.

### Scripts et commandes attendus

-   Installation des dépendances.
-   Initialisation de l'environnement.
-   Création du premier administrateur.
-   Migration de la base.
-   Exécution des tests.
-   Sauvegarde.
-   Restauration.
-   Réinitialisation des données de démonstration.

La réinitialisation doit distinguer clairement :

1.  réinitialisation des données de test ;
2.  réinitialisation des comptes ;
3.  reconstruction complète de la base ;
4.  rotation des clés cryptographiques.

Ne jamais supprimer ou remplacer silencieusement les clés nécessaires au
déchiffrement des anciennes ventes.

### README

Fournir une documentation détaillée avec :

-   présentation du projet ;
-   stack technique ;
-   prérequis ;
-   installation sur Linux ;
-   configuration MariaDB ;
-   variables d'environnement ;
-   création du premier administrateur ;
-   démarrage en développement ;
-   déploiement en production ;
-   configuration HTTPS ;
-   sauvegarde et restauration ;
-   gestion des clés ;
-   réinitialisation ;
-   fonctionnement des cinq mots de passe ;
-   dépannage courant.

## 14. Ordre de développement demandé

Développer par étapes et tester chaque étape avant de passer à la
suivante.

1.  **Fondations :** Laravel, MariaDB, migrations, authentification,
    rôles et permissions.
2.  **Génération :** tokens, QR Codes, aperçu, validation, export ZIP et
    liste.
3.  **Vente :** interface mobile, scan, saisie ETU, confirmation et
    transaction anti-doublon.
4.  **Sécurité :** chiffrement ETU, cinq mots de passe, révélation,
    audit et récupération.
5.  **Administration :** CRUD utilisateurs, tableaux de bord, filtres,
    révocation et historique.
6.  **Livraison :** tests, correction des problèmes, responsive,
    documentation et scripts.

À chaque étape :

-   exécuter les tests ;
-   corriger les erreurs ;
-   vérifier les permissions ;
-   ne pas laisser de fonctionnalités simulées ou de boutons sans action
    ;
-   ne pas déclarer une fonctionnalité terminée tant qu'elle n'a pas été
    testée.

## 15. Critères d'acceptation finaux

L'application est considérée comme livrée lorsque :

-   un administrateur peut générer et télécharger des QR Codes uniques ;
-   un vendeur peut scanner et vendre un code disponible depuis un
    smartphone ;
-   un code ne peut être vendu qu'une seule fois ;
-   l'ETU est chiffré en base ;
-   l'ETU n'est pas visible dans les écrans ordinaires ;
-   la révélation nécessite les cinq mots de passe corrects ;
-   les opérations sensibles sont journalisées sans enregistrer de
    secrets ;
-   les permissions administrateur/vendeur sont vérifiées côté serveur ;
-   les tests métier et de sécurité passent ;
-   l'installation et la réinitialisation sont documentées ;
-   l'application est utilisable sur ordinateur et smartphone.

------------------------------------------------------------------------

## 16. Consignes générales à l'agent de développement

Tu dois agir comme un développeur full-stack expérimenté. Respecte ce
cahier des charges comme référence fonctionnelle.

Avant de coder :

1.  Examine les exigences et identifie les éventuelles ambiguïtés.
2.  Propose un plan technique et les migrations nécessaires.
3.  Identifie les risques de sécurité.
4.  Signale les contradictions avant de choisir arbitrairement un
    comportement.

Pendant le développement :

-   privilégie la simplicité et la maintenabilité ;
-   utilise des bibliothèques existantes pour la cryptographie et les QR
    Codes ;
-   n'implémente jamais toi-même un algorithme cryptographique ;
-   ne contourne jamais une règle métier pour faire fonctionner une
    interface ;
-   vérifie les autorisations côté serveur ;
-   écris des tests pour les opérations sensibles ;
-   ne laisse pas de données de démonstration ou de secrets dans le code
    de production.

À la fin, fournis un résumé des fonctionnalités réalisées, des tests
exécutés, des éventuels points non terminés et des instructions exactes
pour démarrer l'application.
