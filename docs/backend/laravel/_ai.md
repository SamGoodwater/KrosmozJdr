# Laravel — IA

> Structure backend classique, pas de `app/Modules`.

## Fichiers pivots

- `bootstrap/app.php` — middlewares et routing.
- `app/Providers/AppServiceProvider.php` — singletons et boot.
- `app/Http/Middleware/HandleInertiaRequests.php` — props partagées. Les erreurs de validation Inertia sont aussi gardées 60 s en cache, indexées par session, pour qu’une requête concurrente n’efface pas le message flashé.
- `app/Support/Http/InertiaValidationErrorCache.php` — copie courte des erreurs de validation pour les visites Inertia.
- `app/Services/` — logique métier.
- `app/Services/Jdr/DiceFormulaService.php` — formules de dés (saisie utilisateur, sans `eval`).
- `app/Services/ImageService.php` — miniatures (Intervention Image 4, driver Imagick).
- Tests : PHPUnit 13 (`php artisan test`, `phpunit.xml`). E2E Playwright (`pnpm test:e2e`), pas Cypress.
