# ACOGEMA API — Gestion des factures d'eau

API REST Laravel 11 pour la facturation mensuelle de la consommation en eau
(relevés, clients, sites/lieux d'exploitation, factures, paiements, tableau
récapitulatif), construite d'après le cahier des charges et les objectifs du
projet fournis.

## 1. Installation

```bash
cd acogema-api
composer install
cp .env.example .env      # déjà fait si vous partez de ce zip
php artisan key:generate
```

Configurez votre base de données dans `.env` (MySQL par défaut, ou Postgres /
Supabase — voir les lignes commentées dans `.env.example`), puis :

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Dans un second terminal, lancez le worker de queue (nécessaire pour l'envoi
des emails de facture/récapitulatif, voir section 10.4) :

```bash
php artisan queue:work --tries=3 --backoff=10
```

Le seeder crée automatiquement :
- les 4 sites (BEFORONA, AMBOHITSIMANOVA, AMBOHIMANAMBOLA, AMBATOMARINA) avec
  leurs tarifs BP/BS ;
- la configuration des taxes par défaut (2% / 2% / 2% / 6% / 2% / 20%) ;
- un compte administrateur : `admin@acogema.mg` / `password` (à changer !).

## 2. Authentification

L'API utilise **Laravel Sanctum** (tokens Bearer).

| Action | Endpoint |
|---|---|
| Inscription | `POST /api/auth/register` |
| Connexion | `POST /api/auth/login` → renvoie `token` |
| Déconnexion | `POST /api/auth/logout` (Bearer requis) |
| Profil courant | `GET /api/auth/me` |
| Mot de passe oublié | `POST /api/auth/forgot-password` |
| Réinitialisation | `POST /api/auth/reset-password` |

Toutes les autres routes exigent l'en-tête `Authorization: Bearer {token}`.
La gestion des utilisateurs (`/api/users`) est réservée au rôle `admin`
(middleware `role:admin`), pour isoler les informations par utilisateur
comme demandé ("User système isomatrix, filtrer information à chaque
utilisateur").

## 3. Règles métier de facturation (cf. cahier des charges)

Le calcul est centralisé dans `app/Services/FactureService.php` :

```
A = Consommation (m3)        = Nouvel Index - Ancien Index
B = Prix unitaire (Ar/m3)     selon le site + catégorie (BP/BS)
C = A * B                     = Consommation hors taxe
E = C * taux_renouvellement           (2% par défaut)
G = C * taux_assainissement           (2% par défaut)
I = C * taux_branchement_social       (2% par défaut)
K = C * taux_taxe_communale           (6% — clients solvables uniquement)
   + C * taux_compte_commun           (2% — clients solvables, extension)
L = Location compteur (montant fixe, configurable)
M = 20% de surtaxe si A > seuil (10 m3) ET catégorie = BP (jamais pour BS)
O = (A - seuil) * B * M
TOTAL TTC = C + E + G + I + K + CompteCommun + L + O
```

Tous les taux/seuils sont modifiables via `/api/config-taxes` (globalement ou
par site), sans toucher au code — conformément à la demande du cahier des
charges (colonne "Variable").

**Report automatique de l'index** : chaque relevé mensuel stocke son propre
`ancien_index`/`nouvel_index`. `GET /api/releves/ancien-index?client_id=` (ou
directement `POST /api/releves` sans `ancien_index`) récupère automatiquement
le `nouvel_index` du dernier relevé du client comme ancien index du mois
courant, exactement comme demandé ("la nouvelle index de ce mois doit être
redirigée automatiquement comme l'ancienne index du mois prochain").

## 4. Principaux endpoints

### Lieux d'exploitation (sites)
`GET/POST /api/sites`, `GET/PUT/DELETE /api/sites/{id}`

### Clients (CRUD complet + import/export + suppression multiple)
- `GET/POST /api/clients`, `GET/PUT/DELETE /api/clients/{id}`
- `GET /api/clients/export` → fichier Excel
- `GET /api/clients/import/template` → modèle Excel vierge à remplir
- `POST /api/clients/import` (multipart, champ `file`, .xlsx/.xls/.csv) →
  import en masse (création **+ mise à jour** si `ref_client` existe déjà).
  `?dry_run=1` : valide le fichier et retourne le rapport sans rien écrire en
  base. Réponse : `{ crees, mis_a_jour, lignes_en_erreur, erreurs: [{ligne, erreurs}] }`
- `POST /api/clients/bulk-delete` `{ "ids": [1,2,3] }`

### Relevés (index compteur)
- `GET/POST /api/releves`, `GET/PUT/DELETE /api/releves/{id}`
- `GET /api/releves/ancien-index?client_id=` → ancien index par défaut
- `GET /api/releves/export`, `POST /api/releves/bulk-delete`
- `GET /api/releves/import/template` → modèle Excel
- `POST /api/releves/import` (multipart `file`, `?dry_run=1` disponible) →
  import en masse de relevés (client identifié par `code_client`), pratique
  avant un `factures/generer-lot`

### Factures
- `POST /api/factures/generer` `{ "releve_id": 1 }` — génère une facture à
  partir d'un relevé (recommandé, respecte le report d'index)
- `POST /api/factures/generer-lot` `{ "mois":1, "annee":2026, "site_id":? }`
  — génère en une fois toutes les factures manquantes du mois
- `POST /api/factures` — génération manuelle (index saisis directement)
- `GET /api/factures`, `GET/DELETE /api/factures/{id}`
- `GET /api/factures/{id}/pdf` — facture + recépissé en PDF (mise en page
  conforme au cahier des charges : entête agence, infos client, détail des
  taxes, total TTC, récépissé détachable)
- `POST /api/factures/export-pdf` `{ "ids":[...] }` → zip de PDF
- `GET /api/factures/export` → Excel
- `GET /api/factures/import/template` → modèle Excel (code_client, mois,
  année, ancien index, nouvel index)
- `POST /api/factures/import` (multipart `file`, `?dry_run=1` disponible) →
  import en masse : les montants (taxes, total TTC...) sont **recalculés**
  automatiquement via le même moteur que la génération manuelle, jamais
  importés tels quels, pour rester cohérents avec la config de taxe actuelle.
  Une facture déjà existante (même client + mois + année) est mise à jour
  sans perdre son numéro ni l'historique de paiement déjà enregistré.
- `POST /api/factures/{id}/envoyer-email` → envoie la facture PDF par email
  au client
- `POST /api/factures/bulk-delete`

### Paiements
- `GET/POST /api/factures/{facture}/paiements`
- `DELETE /api/paiements/{id}`

### Tableau récapitulatif (objectif principal n°2 du projet)
- `GET /api/recapitulatif?mois=&annee=&site_id=` → JSON (sans colonne
  STATUT, retirée comme demandé)
- `GET /api/recapitulatif/export` → Excel
- `GET /api/recapitulatif/pdf` → PDF
- `POST /api/recapitulatif/envoyer-email` `{ "email":"...", "mois":, "annee": }`

### Configuration des taxes
- `GET /api/config-taxes`, `GET /api/config-taxes/actuelle?site_id=`
- `POST /api/config-taxes`, `PUT /api/config-taxes/{id}`

## 5. Emails

Configuration SMTP Gmail déjà renseignée dans `.env.example` (à sécuriser en
production — ne jamais committer de vrais mots de passe applicatifs). Les
emails sont envoyés de façon synchrone ici ; pour la production, passez
`QUEUE_CONNECTION=database` en file d'attente réelle et lancez
`php artisan queue:work`.

## 6. Notes de migration depuis Supabase

Le cahier des charges mentionnait une architecture Nuxt.js + Supabase. Cette
API Laravel reprend le même modèle de données (tables `sites`, `clients`,
`releves`, `factures`, `paiements`, `config_taxes`) mais utilise l'ORM
Eloquent et l'authentification Sanctum. Vous pouvez brancher n'importe quel
frontend (Nuxt.js, Vue, React...) dessus via ces routes JSON. Si vous
souhaitez malgré tout rester sur la base Postgres de Supabase, changez
simplement `DB_CONNECTION=pgsql` dans `.env` et adaptez les identifiants —
les migrations restent compatibles (types standards, pas de fonctions
spécifiques à MySQL).

## 7. Structure du projet

```
app/
  Models/            Site, Client, Releve, Facture, Paiement, ConfigTaxe, User
  Services/          FactureService.php   (moteur de calcul des factures)
  Http/Controllers/Api/   Auth, Site, Client, Releve, Facture, Paiement,
                          Recapitulatif, ConfigTaxe, User
  Http/Requests/     validation par formulaire
  Http/Resources/    sérialisation JSON
  Http/Middleware/   CheckRole (admin/agent/lecteur)
  Exports/           Clients, Releves, Factures, Recapitulatif (Excel)
                     + modèles d'import (*ImportTemplateExport)
  Imports/           ClientsImport, RelevesImport, FacturesImport (import Excel/CSV)
  Mail/              FactureMail, RelevesMail
database/
  migrations/        schéma complet
  seeders/           sites, taxes, admin par défaut
routes/api.php        toutes les routes ci-dessus
resources/views/pdf/  templates PDF (facture, récapitulatif)
resources/views/emails/  templates email
```

## 8. Déploiement sur Render + Neon

Le projet inclut tout ce qu'il faut pour un déploiement Docker sur
[Render](https://render.com) avec une base [Neon](https://neon.tech)
(Postgres serverless) : `Dockerfile`, `docker/entrypoint.sh` et `render.yaml`.

### 8.1 Créer la base Neon

1. Créez un projet sur [neon.tech](https://neon.tech) (offre gratuite ok).
2. Dans **Connection Details**, choisissez la **"Pooled connection"** et
   copiez l'URL, de la forme :
   ```
   postgresql://user:password@ep-xxxx-pooler.eu-central-1.aws.neon.tech/neondb?sslmode=require
   ```
3. Neon impose TLS : c'est déjà géré (`DB_SSLMODE=require` par défaut en
   production, voir `config/database.php`).

### 8.2 Déployer sur Render

**Option A — via le Blueprint (`render.yaml`), le plus simple :**

1. Poussez ce projet sur un dépôt Git (GitHub/GitLab).
2. Sur Render : **New → Blueprint**, sélectionnez le dépôt. Render détecte
   `render.yaml` et crée le service `acogema-api` (type Docker).
3. Render vous demandera de renseigner les variables marquées `sync: false` :
   - `DATABASE_URL` → collez l'URL Neon copiée à l'étape précédente
   - `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` → vos identifiants SMTP
4. `APP_KEY` est généré automatiquement par Render (`generateValue: true`).
5. Cliquez sur **Apply** : Render construit l'image (`Dockerfile`), démarre
   le conteneur, qui exécute automatiquement `php artisan migrate --force`
   (via `docker/entrypoint.sh`) avant de lancer Apache.
6. Une fois en ligne, testez `https://<votre-service>.onrender.com/up`
   (health check Laravel) et `https://<votre-service>.onrender.com/api/auth/login`.

**Option B — manuellement (sans Blueprint) :**

1. **New → Web Service**, connectez le dépôt, environnement **Docker**.
2. Renseignez les mêmes variables d'environnement que dans `render.yaml`
   (section `envVars`), en particulier `DB_CONNECTION=pgsql` et
   `DATABASE_URL` (chaîne Neon).
3. Définissez le **Health Check Path** sur `/up`.
4. Déployez.

### 8.3 Premier peuplement des données (sites, taxes, admin)

Au premier déploiement, passez temporairement `RUN_SEED=true` dans les
variables d'environnement Render (puis redéployez), ou lancez-le manuellement
depuis le **Shell** de Render :

```bash
php artisan db:seed --force
```

Repassez ensuite `RUN_SEED=false` pour éviter de re-seeder à chaque déploiement.

### 8.4 Notes importantes

- Le disque du conteneur Render **n'est pas persistant** entre les déploiements :
  n'utilisez pas `storage/app/public` pour stocker des fichiers durables
  (photos, PDF archivés...). Si besoin, ajoutez plus tard un disque persistant
  Render ou un stockage S3-compatible.
- Le plan gratuit Render met le service en veille après inactivité (cold
  start à la requête suivante) — normal, pas un bug.
- `docker/entrypoint.sh` exécute `config:cache`, `route:cache` et
  `view:cache` à chaque démarrage : toute variable d'environnement modifiée
  dans le dashboard Render est donc bien prise en compte au redéploiement.
- Pour repasser sur MySQL/Supabase plus tard, il suffit de changer
  `DB_CONNECTION` et les variables associées, sans toucher au code.

## 9. Prochaines étapes suggérées (fonctionnalités listées mais non couvertes ici)

- CRUD "lieu" avancé avec géolocalisation si besoin.
- UI responsive Nuxt.js consommant cette API.
- Tâche planifiée (`php artisan schedule`) pour générer les factures en lot
  automatiquement chaque début de mois.

## 10. Optimisations de performance

Cette section documente les optimisations appliquées (index SQL, cache, eager
loading, queues, pagination) : ce qui a changé, pourquoi, et ce qu'il faut
savoir pour exploiter le projet correctement après ces changements.

### 10.1 Index SQL (`2026_02_01_000001_add_performance_indexes.php`)

Les clés étrangères (`foreignId()->constrained()`) créent déjà un index sur
la colonne seule. La nouvelle migration ajoute les index **composites**
correspondant aux filtres réellement utilisés par les contrôleurs :

| Table | Index ajouté | Pourquoi |
|---|---|---|
| `releves` | `(mois, annee)`, `(site_id, mois, annee)` | filtres `?mois=&annee=` très fréquents |
| `factures` | `(mois, annee)`, `(site_id, mois, annee)`, `created_at` | idem + récapitulatif + génération du numéro de facture |
| `clients` | `nom`, `(site_id, is_active)` | `ORDER BY nom` sur liste clients |
| `paiements` | `date_paiement` | tri des paiements |
| `users` | `role` | filtre `?role=` |

**À exécuter** : `php artisan migrate` (nouvelle migration, non destructive).

> Note : la recherche clients (`nom LIKE '%...%'`) garde un joker en début de
> chaîne, ce qu'aucun index B-Tree classique ne peut accélérer. Si la table
> clients dépasse plusieurs dizaines de milliers de lignes, envisager une
> recherche full-text (Postgres `pg_trgm`/`GIN`, ou Meilisearch/Scout).

### 10.2 Cache applicatif

- **`ConfigTaxe::pour()`** (appelée à *chaque* calcul de facture) est mise en
  cache 1h. Invalidée automatiquement dans `ConfigTaxeController::store/update`.
- **Récapitulatif mensuel** (`RecapitulatifController::index`) : mis en cache
  5 min par `(mois, annee, site_id)` via `app/Support/RecapitulatifCache.php`.
  Invalidé précisément à chaque création/modification/suppression de facture
  ou de paiement concernant ce mois/site (`FactureController`,
  `PaiementController`).
- **Liste des sites** (1ère page sans filtre) : cache 10 min, invalidé sur
  écriture (`SiteController`).
- ⚠️ **Pas de `Cache::tags()`** : le driver par défaut (`CACHE_STORE=database`,
  cf. `render.yaml`) ne les supporte pas. L'invalidation se fait donc par clé
  explicite (`Cache::forget`), câblée à la main aux bons endroits — si vous
  ajoutez un nouveau point d'écriture sur `factures`/`paiements`, pensez à
  appeler `RecapitulatifCache::forget($mois, $annee, $siteId)`.
- Un store **`redis` optionnel** est prêt dans `config/cache.php` /
  `config/database.php` : `CACHE_STORE=redis` dans `.env` suffit à l'activer,
  aucun changement de code requis (utile sous forte charge concurrente).

### 10.3 Eager loading / élimination des N+1

- `FactureService::genererEnLot` (génération de factures en masse) faisait
  **une requête `ConfigTaxe` et un `COUNT(*)` par facture**. Désormais : la
  config est résolue une fois par site distinct du lot, et le numéro de
  facture est réservé **une seule fois** pour tout le lot
  (`FactureService::prochaineSequence`) puis incrémenté en mémoire.
- Tout le lot est généré dans **une seule transaction** (`DB::transaction`)
  au lieu d'une transaction par facture.
- `genererNumero()` utilisait `whereYear('created_at', ...)`, qui empêche
  l'utilisation de l'index sur la plupart des SGBD (fonction appliquée à la
  colonne). Remplacé par un `whereBetween` sargable, protégé par un
  `Cache::lock` contre les doublons en cas de requêtes concurrentes.
- `exportPdfLot` (export PDF groupé) utilise désormais `->lazy(200)` au lieu
  de `->get()` : les factures sont traitées par paquets de 200 sans jamais
  charger tout le lot sélectionné en mémoire (important si un agent
  sélectionne des centaines de factures).
- Les listes (`Client`, `Facture`, `Releve`, `Site`, `User`) utilisaient déjà
  `with()` correctement — aucun changement nécessaire là.

### 10.4 Queues

- `FactureMail` et le nouveau `RecapitulatifMail` (extrait du code inline
  précédemment dans le contrôleur) implémentent désormais `ShouldQueue`.
- Les contrôleurs appellent `Mail::to(...)->queue(...)` au lieu de `->send(...)` :
  la génération du PDF (DomPDF) et l'envoi SMTP se font en tâche de fond, la
  requête HTTP répond immédiatement.
- **⚠️ Un worker doit tourner** pour que ces jobs soient réellement traités :
  ```bash
  php artisan queue:work --tries=3 --backoff=10
  ```
  En local/dev, lancez cette commande dans un terminal à côté de `artisan serve`.
  En production sur Render, un second service **`acogema-api-worker`** a été
  ajouté à `render.yaml` (même image Docker, lance `queue:work` au lieu
  d'Apache) — pensez à le déployer, sinon les emails resteront en attente
  dans la table `jobs` indéfiniment.
- Si vous préférez ne pas payer/gérer un service supplémentaire, vous pouvez
  repasser ponctuellement `->queue()` en `->send()` dans `FactureController`
  et `RecapitulatifController` (envoi synchrone, comportement d'origine).

### 10.5 Pagination / mémoire

- `RecapitulatifController::index` calcule désormais les totaux (`SUM`) via
  une requête SQL agrégée (`->reorder()->selectRaw(...)`) plutôt qu'en
  sommant une `Collection` PHP — plus rapide et moins de mémoire quand le
  nombre de clients grossit. Compatible MySQL **et** Postgres (le `reorder()`
  est nécessaire car Postgres rejette un `ORDER BY` sur des colonnes absentes
  du `SELECT` agrégé).
- Support d'un paramètre `?per_page=` optionnel sur le récapitulatif pour ne
  renvoyer qu'une page de `lignes` (les totaux restent calculés sur
  l'ensemble). Le payload complet reste mis en cache une seule fois, la
  pagination est appliquée après lecture du cache.
- Les exports Excel (`ClientsExport`, `FacturesExport`, `RelevesExport`,
  `RecapitulatifExport`) sont passés de `FromCollection` (charge toute la
  table en mémoire) à `FromQuery + WithChunkReading` (lecture par paquets de
  500 lignes) — évite les dépassements de mémoire sur de gros volumes.

### 10.6 Ce qui n'a pas été changé (volontairement)

- Les endpoints déjà paginés (`Client`, `Facture`, `Releve`, `Site`, `User`
  `index()`) gardaient déjà `->paginate()` — inchangés.
- Le générateur de PDF unitaire (`FactureController::pdf`) reste synchrone
  (streaming direct au navigateur) : c'est le comportement attendu pour un
  clic "Voir le PDF", pas un candidat à la mise en queue.
- Aucune dépendance à Redis n'est **obligatoire** : tout fonctionne avec le
  driver `database` (cache + queue), conformément au choix de déploiement
  Render/Neon documenté dans ce projet. Redis reste une option activable
  sans changement de code si la charge le justifie un jour.
