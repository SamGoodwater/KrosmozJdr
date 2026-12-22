# Routes — IA

> Organisation des routes Laravel.

## Fichiers pivots

- `routes/web.php`
- `routes/api.php`
- `routes/api/generative-ai.php` — `GET /api/ia/status` (usage + estimés, admin + `password.confirm`)
- `routes/auth.php`
- `routes/web/page.php`
- `routes/web/play-log.php` — journal de table (`auth`)
- `routes/api/scrapping.php` — API atelier `/api/dofusdb` (redirect 307 depuis `/api/scrapping`).
- `routes/api/types.php` — registres races / types de sorts (`role:admin`).
- `routes/api/cms.php`
- `routes/entities/*.php`
- `routes/admin/*.php` — back-office ; référentiels contenu sous `/admin/content/{characteristics,effects,ia-generation,…}` (anciennes URLs `/admin/…` redirigent). Les langues ne sont plus dans cette zone : `/admin/languages` et `/admin/content/languages` renvoient vers `/pages/bibliotheque-language`. La fiche est `entities/languages/{id}` (écriture admin+).
