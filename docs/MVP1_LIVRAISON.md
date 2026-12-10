# PRIMA Phase 2 — Rapport de livraison MVP1

**Date** : 2026-12-03
**Statut** : MVP1 **prêt à recette**
**Référence CDC** : PRIMA Phase 2 v1.0 + V1.4 Architecture Fonctionnelle

---

## 1. Périmètre livré

### 1.1 Fonctionnalités MVP1 (11 modules)

| Code | Fonctionnalité | Routes | État |
|------|----------------|:------:|:----:|
| **F42** | Référentiels versionnés (socle) | 11 | OK |
| **F41** | Grille modèles véhicules (historisée) | 16 | OK |
| **F01** | Import programme budgétaire annuel | 10 | OK |
| **F02** | Renouvellement + rapprochement théorique | 6 | OK |
| **F03** | Besoins hors budget (workflow DBCG/DCGFL) | 18 | OK |
| **F04** | Sourcing + offres comparatives | 14 | OK |
| **F05** | Lettre de commande (PDF + Word versionné) | 17 | OK |
| **F06** | Financement (fonds propres / crédit-bail) | 8 | OK |
| **F07** | Réception + contrôle conformité + réserves | 12 | OK |
| **F08** | Immatriculation provisoire + définitive | 10 | OK |
| **F09** | Dossier photographique progressif | 5 | OK |
| | **Total routes MVP1** | **127** | |

### 1.2 Processus métier couverts

Processus complet d'incorporation d'un véhicule, du budget à la mise en service :

```
Programme (F01) → Grille (F41) → Renouvellement/Hors-budget (F02/F03)
  → Sourcing (F04) → Lettre commande (F05) → Financement (F06)
  → Réception + réserves (F07) → Immatriculation (F08) → Photos (F09)
                                                        ↓
                                             Vehicle "in_service"
```

---

## 2. Base de données

### 2.1 Migrations

- **89 migrations** totales, dont **25 pour Phase 2** (toutes `Ran`)
- Préfixe Phase 2 : `2026_12_03_*`
- Clés primaires UUID v7 via `HasUuids` (compatible stripping)
- JSON pour payloads dynamiques (options_json, delivery_terms, review_payload)

### 2.2 Tables créées Phase 2

| Table | Rôle |
|-------|------|
| `referentials` | Catalogue familles F42 (115 référentiels) |
| `referential_values` | Valeurs courantes F42 (157 valeurs) |
| `referential_value_versions` | Historique F42 (RG-F42-11 non-rétroactivité) |
| `vehicle_grids` | Grilles véhicules annuelles |
| `grid_models` | Modèles de la grille |
| `grid_model_versions` | Versions de modèle (RG-F41-11 inactivation) |
| `vehicle_programs` | Programmes budgétaires |
| `program_lines` | Lignes programme par structure |
| `out_of_budget_requests` | Besoins hors budget |
| `out_of_budget_attachments` | Pièces jointes HB |
| `sourcings` | Dossiers sourcing |
| `sourcing_offers` | Offres comparatives (RG-F04-03) |
| `sourcing_attachments` | PV concessionnaires |
| `orders` | Commandes/lettres de commande |
| `order_lines` | Lignes commande |
| `order_versions` | Versions commande (snapshot JSON) |
| `order_attachments` | PDF/Word générés |
| `financings` | Dossiers financement |
| `deliveries` | Fiches réception |
| `delivery_reserves` | Réserves (défauts constatés) |
| `registrations` | Immatriculations provisoires + définitives |
| + ajouts | `vehicles`, `vehicle_photos`, `audit_logs` (hash chain) |

### 2.3 Référentiels seedés

- **115 familles** référentielles (ORG, VEH, STA, BUD, PRM, MOT, RGL, etc.)
- **157 valeurs** initiales (126 actives, 31 draft)
- **44 paramètres PRM** (délais, seuils, versions documentaires)

---

## 3. Architecture

### 3.1 Code produit

| Catégorie | Nombre | Localisation |
|-----------|-------:|--------------|
| Controllers Web | 44 | `app/Domain/*/Controllers/Web/` |
| Services métier | 22 | `app/Domain/*/Services/` |
| Models Eloquent | 54 | `app/Domain/*/Models/` |
| Vues Blade MVP1 | 67 | `resources/views/f0*` + `f4*` |
| Form Requests | ~60 | `app/Domain/*/Requests/` |
| Artisan Commands | 4 | `app/Console/Commands/` |
| Seeders Phase 2 | 4 | `database/seeders/Phase2/` |

### 3.2 Domain-Driven Design

```
app/Domain/
├── Audit/            ← Hash chain SHA-256 (RG-L1-08)
├── Auth/
├── Compliance/
├── Dashboard/
├── Fuel/
├── Incorporation/    ← F01-F09 (socle MVP1)
│   ├── Models/
│   ├── Services/
│   ├── Controllers/Web/F01..F09/
│   └── Requests/F01..F09/
├── Maintenance/
├── Notification/
├── Ocr/
├── Referential/      ← F42 socle
├── Report/
├── User/
├── Vehicle/
└── VehicleGrid/      ← F41
```

### 3.3 Services clés

- **`ReferentialResolver`** : résolution F42 + transitions journalières (RG-F42-12)
- **`PrmResolver`** : 15 méthodes typées pour tous les paramètres PRM
- **`EquipmentCodeGenerator`** : `YY{STRUCT}NN` avec SELECT FOR UPDATE
- **`OrderNumberGenerator`** : `CMD-YYYY-NNNN` séquentiel
- **`AuditLogObserver`** : chaîne SHA-256 automatique
- **`OrderVersionService`** : snapshot JSON pour non-rétroactivité
- **`OrderPdfGenerator` / `OrderWordGenerator`** : génération lettre commande
- **`RenewalMatchingService`** : rapprochement théorique
- **`OutOfBudgetWorkflowService`** : 9 transitions d'état
- **`SourcingService` / `FinancingService` / `DeliveryService` / `RegistrationService` / `PhotoService`**

---

## 4. Sécurité & Audit (Phase 0 L1)

### 4.1 Audit immutable (RG-L1-08)

- **Hash chain SHA-256** : chaque `audit_logs.current_hash` dépend de `previous_hash`
- Observer automatique `AuditLogObserver` sur `creating`
- Commande vérification : `php artisan audit:verify-chain [--fix-missing] [--limit=N]`
- Vérifié : **32/32 entrées intègres** au moment de la livraison

### 4.2 Permissions (RBAC)

- **84 permissions** seeded (dont 30 pour Phase 2 MVP1)
- **15 rôles** (dont 9 ajoutés Phase 2 : `admin_sodeci`, `admin_fonctionnel`, `agent_dbcg`, `validateur_dbcg`, `agent_dla`, `validateur_dla`, `agent_dfc`, `agent_dcgfl`, `consultation`)
- Modèles customs `App\Domain\User\Models\Permission|Role` étendant Spatie avec UUID
- Middleware `permission:*` sur toutes les routes Phase 2

### 4.3 Utilisateurs test

| Login | Password | Rôle |
|-------|----------|------|
| `admin.sodeci` | `Admin@2026!` | admin_sodeci (30 permissions) |
| `supervisor.sodeci.01` | `Super@2026!` | supervisor_sodeci |
| `supervisor.cidec.01` | `Super@2026!` | supervisor_cidec |
| `agent.cidec.01` | `Agent@2026!` | agent_cidec |

---

## 5. RG et CT couverts

### 5.1 Règles de gestion

Modules RG couverts (extrait non exhaustif) :

- **F42** : 12 RG (versioning temporel, rétro-compatibilité, transitions quotidiennes)
- **F41** : 11 RG (grille annuelle, substitution modèles, inactivation)
- **F01** : 6 RG (import programme, validation DBCG, lignes par structure)
- **F02** : 7 RG (rapprochement théorique, anticipation, justificatif)
- **F03** : 9 RG (workflow DBCG→DCGFL, annulation, réexamen, pièces jointes)
- **F04** : 7 RG (3 offres mini, variance prix, retention offre, validation DBCG)
- **F05** : 11 RG (numérotation, génération PDF/Word, versions snapshot, modifs limitées)
- **F06** : 8 RG (orientation financement, fonds propres vs crédit-bail, dérogation)
- **F07** : 8 RG (contrôle conformité, réserves, levée, validation DLA)
- **F08** : 7 RG (provisoire 14j, définitive avec carte grise, vérif DBCG, divergence chassis)
- **F09** : 6 RG (étape 'reception' MVP1, max taille/format, géo-tag, non-suppression)

### 5.2 Contrôles techniques

Exemples CT implémentés : unicité des numéros, formats date ISO, upload MIME types, taille max fichiers, validation chassis 17 car., cohérence dates, références FK.

---

## 6. Interfaces documentaires

- **Lettre de commande F05** : PDF (DomPDF) + Word (PhpWord TemplateProcessor)
  - Template Word à fournir dans `storage/app/templates/lettre_commande.docx`
  - Fallback Word dynamique si template absent
- **Export CSV** véhicules (23 champs, V1.4)
- **Snapshots JSON** pour versions commandes (RG-F42-11 non-rétroactivité)

---

## 7. Décisions techniques (hypothèses de travail)

5 hypothèses prises pour débloquer le dev — à valider avec le client :

| Code | Sujet | Hypothèse H* |
|------|-------|--------------|
| H1 | Répartition DBCG vs DCGFL | DBCG = métier/opérationnel ; DCGFL = contrôle budgétaire post-signature |
| H2 | Enum financement | `funds_own` vs `credit_bail` (motos→propre par défaut) |
| H3 | Dealer dans F04 | Texte libre dans `options_json.dealer_name` (pas de référentiel dédié MVP1) |
| H4 | Date théorique renouvellement | `theoretical_renewal_date` calculée à partir `incorporation_date + renewal_delay_months` |
| H5 | Photos obligatoires MVP1 | Seule l'étape `reception` est bloquante en MVP1 |

Détails dans `docs/HYPOTHESES_TRAVAIL_MVP1.md`.

Contradictions CDC listées dans `docs/CDC_RELECTURE_PRECISIONS.md` (15 points à arbitrer).

---

## 8. Instructions test client

### 8.1 Pré-requis

```powershell
# MySQL doit tourner (Laragon)
# php 8.3.30, composer installé
cd C:\laragon\www\rima-project\api
php artisan migrate:fresh --seed
php artisan db:seed --class="Database\Seeders\Phase2\Phase2Seeder"
php artisan serve
```

### 8.2 Scénario de test complet (parcours véhicule)

1. **Login** : `http://127.0.0.1:8000/login` avec `admin.sodeci` / `Admin@2026!`
2. **F42** → créer un référentiel ORG, ajouter une valeur, activer
3. **F41** → créer grille 2026, ajouter modèle
4. **F01** → importer programme budgétaire (fichier Excel), valider DBCG
5. **F02** → marquer un véhicule comme renouvelable, rapprocher à une ligne programme
6. **F04** → créer dossier sourcing, ajouter 3 offres, retenir offre, valider
7. **F05** → créer lettre de commande, générer PDF + Word
8. **F06** → orienter financement (crédit-bail pour un véhicule >5M), workflow 8 étapes
9. **F07** → créer fiche réception, ajouter réserve, lever la réserve, valider DLA
10. **F08** → immatriculation provisoire (14j), puis définitive avec carte grise, vérifier DBCG
11. **F09** → uploader photos étape 'reception' pour le véhicule

### 8.3 Vérifications administrateur

- **Journal d'audit** : `/audit` — vérifier traçabilité
- **Intégrité hash chain** : `php artisan audit:verify-chain`
- **Export véhicules** : lien dans la section Rapports
- **Suivi financier** : `/reports/financial-tracking`

---

## 9. Hors périmètre MVP1 (phases suivantes)

Non livré en MVP1 — prévu MVP2+ :

- F10 Dossier véhicule complet (vue consolidée)
- F11 Mise en service avec user_matricule, user_driver_license
- F12-F20 Suivi exploitation (sinistres, garantie, visites techniques)
- F21+ Fin de vie (cession, mise au rebut)
- OCR carte grise (désactivé — module `Ocr/` prévu mais non activé MVP1)
- Notifications email/SMS (seul le bell UI est opérationnel)
- Dashboards exécutifs avancés (seuls les dashboards techniques sont là)
- API externes (interfaces 19 listées CDC à cadrer avec DSI SODECI)

---

## 10. Livrables

### 10.1 Code

- Branche principale (répertoire `C:\laragon\www\rima-project\api`)
- 127 routes MVP1 sur 387 routes totales
- Lint PHP 100% OK sur modules MVP1
- Blade templates compilés sans erreur

### 10.2 Documentation

- `docs/MVP1_LIVRAISON.md` (ce document)
- `docs/MVP1_PLAN_TECHNIQUE.md` (architecture détaillée)
- `docs/CDC_RELECTURE_PRECISIONS.md` (contradictions CDC)
- `docs/CDC_DONNEES_REFERENCE.md` (référence 115 référentiels + 44 PRM)
- `docs/HYPOTHESES_TRAVAIL_MVP1.md` (5 hypothèses)
- `docs/CDC_BRIEFING_EQUIPES.md` (répartition équipes)
- `docs/TEAM_PRIMA.md` (organisation 12 équipes)
- `docs/SECURITY_PHASE0_ROADMAP.md` (Phase 0 sécurité)

### 10.3 Points de contrôle

| Vérification | Statut |
|--------------|:------:|
| Migrations BDD (25/25 Phase 2) | OK |
| Seeders Phase 2 (référentiels + permissions) | OK |
| Lint PHP sur modules MVP1 | OK |
| Routes 127/127 enregistrées | OK |
| Navigation ajoutée au menu principal | OK |
| Hash chain intègre (32/32 audit_logs) | OK |
| Serveur démarre sans erreur | OK |

---

## 11. Points d'attention / prochaines étapes

### 11.1 À valider avec le client avant go-live

- Hypothèses H1–H5 (voir §7)
- Template Word lettre de commande (format définitif à fournir)
- Noms de rôles finaux (notamment `agent_dla` vs `agent_cidec` conservé)
- Processus F09 : critères `completion_percentage` à préciser

### 11.2 Tests recommandés par le client

1. **Jeu d'essai métier** : parcours bout-en-bout 1 véhicule (motos + autos)
2. **Jeu de charge** : import 100 lignes programme Excel
3. **Jeu de conformité** : chassis divergent + levée réserve
4. **Jeu permissions** : chaque rôle testé sur ses écrans autorisés

### 11.3 Dépendances externes

- MySQL 8+ (Laragon OK)
- PHP 8.3.30 avec extensions : gd, mbstring, openssl, pdo_mysql, xml, zip, fileinfo
- Composer, Node.js (pour `npm run build` → assets Vite)

---

**Fin du rapport.** Le MVP1 est fonctionnellement complet et prêt pour une phase de recette structurée.
