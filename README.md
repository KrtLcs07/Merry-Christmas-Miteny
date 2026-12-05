# QR Campus

Application web Laravel destinée à générer des QR Codes uniques, enregistrer les ventes par des vendeurs et protéger l’ETU associé. L’ETU est chiffré avec libsodium et ne peut être révélé qu’après validation successive des trois mots de passe configurés.

## Stack

- PHP 8.3 ou ultérieur et Laravel 13
- MariaDB (SQLite est pratique pour les tests)
- Blade, Livewire et Tailwind CSS
- Endroid QR Code, `ZipArchive` et `html5-qrcode`
- Hachage Argon2id et chiffrement authentifié libsodium

## Prérequis Linux

Installer PHP avec les extensions `cli`, `curl`, `mbstring`, `xml`, `zip`, `gd`, `pdo_mysql`, `sodium`, `fileinfo`, `tokenizer` et `openssl`, Composer, Node.js/npm et MariaDB.

Sur Debian/Ubuntu, les paquets PHP peuvent être installés avec :

```bash
sudo apt install php-cli php-curl php-mbstring php-xml php-zip php-gd php-mysql php-sodium mariadb-server unzip
```

Le navigateur doit être récent. L’accès à la caméra requiert HTTPS, sauf en développement sur `localhost`.

## Installation locale

1. Créer une base et un utilisateur MariaDB dédiés, avec des droits limités à cette base.
2. Installer les dépendances PHP et JavaScript :

```bash
composer install
npm install
cp .env.example .env
```

3. Renseigner les identifiants MariaDB dans `.env`, puis initialiser Laravel et les clés :

```bash
php artisan key:generate
php artisan app:generate-keys
```

La seconde commande affiche trois clés indépendantes à placer dans `.env` : `QR_TOKEN_HMAC_KEY`, `QR_TOKEN_ENCRYPTION_KEY` et `QR_ETU_ENCRYPTION_KEY`. Garder ces valeurs hors du dépôt Git et en faire une sauvegarde chiffrée, séparée des sauvegardes MariaDB. Ne pas les régénérer après les premières ventes.

4. Créer le schéma et le premier administrateur :

```bash
php artisan migrate
php artisan app:create-admin
```

La création du premier administrateur est interactive; aucun mot de passe n’est prédéfini. Connectez-vous, ouvrez **Sécurité** et configurez les trois secrets distincts avant toute révélation.

5. Compiler les ressources et démarrer :

```bash
npm run build
php artisan serve
```

L’application locale est disponible sur `http://localhost:8000`. Pour le développement avec compilation à chaud, lancer `npm run dev` dans un terminal et `php artisan serve` dans un autre.

## Configuration importante

| Variable | Description |
|---|---|
| `DB_*` | Connexion MariaDB |
| `APP_KEY` | Clé Laravel pour les sessions et mécanismes applicatifs |
| `QR_TOKEN_HMAC_KEY` | Clé HMAC dédiée à la recherche des tokens |
| `QR_TOKEN_ENCRYPTION_KEY` | Clé libsodium dédiée aux tokens récupérables pour les QR |
| `QR_ETU_ENCRYPTION_KEY` | Clé libsodium dédiée aux ETU |
| `QR_PREVIEW_MINUTES` | Durée de validité d’un aperçu, 20 minutes par défaut |
| `QR_REVELATION_MINUTES` | Durée d’une demande de révélation, 10 minutes par défaut |
| `QR_GENERATION_LIMIT` | Maximum de codes par génération, 250 par défaut |

Utiliser `APP_DEBUG=false`, des cookies sécurisés et HTTPS en production. Sauvegarder la base et chacune des clés séparément, dans des emplacements protégés et à accès restreint. Restaurer les bonnes clés avec la base correspondante avant de remettre l’application en service : la perte ou la rotation non planifiée d’une clé de chiffrement rend les données correspondantes irrécupérables. Une rotation de clés requiert une migration explicite des données.

## Fonctionnement

- Un administrateur crée un aperçu temporaire, puis confirme explicitement la génération. Seule la confirmation crée le lot et les codes en base. Les QR sont téléchargeables en ZIP depuis les lots.
- Les QR contiennent un token aléatoire; seul son HMAC est utilisé pour la recherche et sa version chiffrée est conservée pour permettre un nouveau téléchargement.
- Un vendeur scanne le QR, saisit l’ETU et confirme la vente. La transaction et les contraintes SQL empêchent une seconde vente. Les vendeurs ne voient que leurs propres ventes, sans ETU.
- L’administrateur peut révoquer un code et consulter son historique. L’ETU n’apparaît pas sur les listes ou fiches.
- Une révélation crée une demande à usage unique et à durée limitée. Chaque mauvais mot de passe bloque la demande. Les trois mots de passe sont hachés avec Argon2id et ne sont jamais journalisés.
- Les trois secrets établissent la connaissance de trois secrets distincts, pas la présence ou l’identité effective de trois personnes.

## Tests

```bash
php artisan test
```

Les tests utilisent une base SQLite en mémoire configurée dans `phpunit.xml`. MariaDB reste requis pour le déploiement.

## Sauvegarde et restauration

Créer des sauvegardes cohérentes de la base MariaDB avec `mariadb-dump`, puis chiffrer et copier les fichiers de clés dans un emplacement séparé et sécurisé. Pour restaurer, restaurer d’abord une copie de la base puis remettre exactement les mêmes valeurs `APP_KEY` et `QR_*_KEY`; ne pas générer de nouvelles clés.

Exemple à adapter à l’environnement :

```bash
mariadb-dump --single-transaction -u qr_app -p qr_codes > qr_codes.sql
mariadb -u qr_app -p qr_codes < qr_codes.sql
```

Ne pas committer le fichier `.env`, les exports SQL, les ZIP de QR ou les sauvegardes contenant des données réelles.

## Réinitialisation

- Pour effacer les données et reconstruire intégralement le schéma de développement : `php artisan migrate:fresh`. **Cette commande supprime toutes les tables et leurs données**; ne pas l’utiliser en production.
- Pour repartir avec un administrateur neuf après une réinitialisation locale, exécuter ensuite `php artisan app:create-admin`.
- Aucun seeder ne crée de compte ou de donnée de démonstration.
- Ne jamais effacer les clés pour « réinitialiser » l’application. Les rotations cryptographiques doivent être faites par une procédure de migration testée.

Les comptes et secrets de sécurité peuvent être remplacés depuis les interfaces administrateur; toute modification des trois secrets est journalisée. Les mots de passe existants ne sont jamais consultables.
