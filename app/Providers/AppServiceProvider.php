<?php

namespace App\Providers;

use App\Contracts\Characteristic\CharacteristicDefinitionLookup;
use App\Models\Characteristic;
use App\Models\CharacteristicCreature;
use App\Models\CharacteristicObject;
use App\Models\CharacteristicSpell;
use App\Models\DofusdbEffectMapping;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Spell;
use App\Models\User;
use App\Services\Characteristic\CharacteristicMetaByDbColumnService;
use App\Services\Characteristic\Conversion\ConversionFunctionRegistry;
use App\Services\Characteristic\Conversion\DofusConversionService;
use App\Services\Characteristic\Formula\CharacteristicFormulaService;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use App\Services\Characteristic\Limit\CharacteristicLimitService;
use App\Services\GenerativeAi\GenerationConfigLoader;
use App\Services\GenerativeAi\GenerationConfigStore;
use App\Services\GenerativeAi\Specializations\SpecializationRegistry;
use App\Services\Jdr\DiceFormulaService;
use App\Services\Jdr\DiceNotationService;
use App\Services\Media\EnsureDirectoryMediaFilesystem;
use App\Services\Project\ProjectConsoleQueueKicker;
use App\Services\Scrapping\Core\Collect\CollectService;
use App\Services\Scrapping\Core\Config\CollectAliasResolver;
use App\Services\Scrapping\Core\Config\ConfigLoader;
use App\Services\Scrapping\Core\Config\ScrappingMappingService;
use App\Services\Scrapping\Core\Conversion\SpellEffects\DofusdbEffectMappingService;
use App\Services\Scrapping\Core\Orchestrator\Orchestrator;
use App\Services\Scrapping\Http\DofusDbClient;
use App\Support\Queue\ProjectQueues;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Filesystem as MediaLibraryFilesystem;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CharacteristicGetterService::class);
        $this->app->singleton(CharacteristicDefinitionLookup::class, static fn ($app) => $app->make(CharacteristicGetterService::class));
        $this->app->singleton(CharacteristicLimitService::class);
        $this->app->singleton(CharacteristicFormulaService::class);
        $this->app->singleton(ConversionFunctionRegistry::class);
        $this->app->singleton(DofusConversionService::class);

        $this->app->singleton(ScrappingMappingService::class);
        $this->app->singleton(ConfigLoader::class, static function () {
            return new ConfigLoader(
                base_path('resources/scrapping/config'),
                app(ScrappingMappingService::class)
            );
        });
        $this->app->singleton(CollectAliasResolver::class, static fn () => CollectAliasResolver::default());
        $this->app->singleton(CollectService::class, static fn () => new CollectService(
            app(ConfigLoader::class),
            app(DofusDbClient::class),
            app(CollectAliasResolver::class)
        ));
        $this->app->singleton(DofusdbEffectMappingService::class, static function ($app) {
            return new DofusdbEffectMappingService($app->make(DofusdbEffectMapping::class));
        });
        $this->app->singleton(Orchestrator::class, static fn () => Orchestrator::default());
        $this->app->singleton(GenerationConfigStore::class, static fn () => GenerationConfigStore::default());
        $this->app->singleton(GenerationConfigLoader::class, static fn () => GenerationConfigLoader::default());
        $this->app->singleton(SpecializationRegistry::class);
        $this->app->singleton(DiceNotationService::class);
        $this->app->singleton(DiceFormulaService::class);

        // Filesystem Media Library : crée les dossiers avant écriture (scrapping, etc.)
        $this->app->singleton(MediaLibraryFilesystem::class, EnsureDirectoryMediaFilesystem::class);
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
        // Mass assignment ouvert pour les Form Requests (validated()).
        // Ne jamais passer $request->all() à create/update. User::is_system est protégé dans User::fill().
        Model::unguard();

        Route::bind('user', function (string $value): User {
            return User::withTrashed()->findOrFail($value);
        });

        // Map court pour effect_usages : le scrapping stocke 'spell'/'item'/… au lieu du FQCN.
        // morphMap (sans enforce) : ajoute les mappings sans imposer aux autres relations polymorphes (User, etc.)
        Relation::morphMap([
            'spell' => Spell::class,
            'item' => Item::class,
            'consumable' => Consumable::class,
            'resource' => \App\Models\Entity\Resource::class,
            'npc' => Npc::class,
            'monster' => Monster::class,
            'panoply' => Panoply::class,
            'capability' => Capability::class,
            'condition' => Condition::class,
        ]);

        $this->configureRateLimiting();
        $this->registerConversionFunctions();
        $this->registerCharacteristicFrontendCacheInvalidation();
        $this->registerQueueKicker();
    }

    /**
     * Démarre un worker ponctuel dès qu’un job arrive sur une file dédiée.
     */
    private function registerQueueKicker(): void
    {
        Event::listen(function (JobQueued $event): void {
            if (! is_string($event->queue) || ! ProjectQueues::isManaged($event->queue)) {
                return;
            }
            app(ProjectConsoleQueueKicker::class)->kick($event->queue);
        });
    }

    /**
     * Évite un décalage de 5 min entre BDD et share Inertia après édition caractéristiques / seeders.
     */
    private function registerCharacteristicFrontendCacheInvalidation(): void
    {
        $flush = static function (): void {
            app(CharacteristicMetaByDbColumnService::class)->forgetFrontendCache();
        };
        foreach (
            [
                Characteristic::class,
                CharacteristicSpell::class,
                CharacteristicCreature::class,
                CharacteristicObject::class,
            ] as $modelClass
        ) {
            $modelClass::saved($flush);
            $modelClass::deleted($flush);
        }
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('privacy-actions', function (Request $request) {
            $key = ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinutes(15, 10)->by($key);
        });
    }

    private function registerConversionFunctions(): void
    {
        $registry = $this->app->make(ConversionFunctionRegistry::class);
        $registry->register('identity', static function (float $value): float {
            return $value;
        }, 'Identité (inchangé)');
        $registry->register('convertToDice', static function (float $value): float {
            return $value;
        }, 'Notation dés (ndX / ndX+y)');
    }
}
