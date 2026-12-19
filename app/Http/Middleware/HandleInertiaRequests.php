<?php

namespace App\Http\Middleware;

use App\Http\Resources\UserLightResource;
use App\Models\DataSubjectRequest;
use App\Models\LoadingTip;
use App\Services\PageService;
use App\Support\EntityPermissions\EntityPermissionService;
use App\Support\Http\InertiaValidationErrorCache;
use App\Support\OAuthConfig;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly EntityPermissionService $permissionService
    ) {}

    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Enchaîne le middleware Inertia, puis oublie le cache d’erreurs après une sauvegarde réussie.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);
        InertiaValidationErrorCache::forgetAfterSuccessfulWrite($request, $response);

        return $response;
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'errors' => Inertia::always(fn () => $this->resolveSharedValidationErrors($request)),
            'ziggy_location' => fn () => $request->url(),
            'pending_erasure' => Inertia::defer(fn () => $this->resolvePendingErasure($request)),
            // Toujours renvoyé (même sur reload partiel `only`) pour garder le header auth à jour.
            'auth' => Inertia::always([
                'user' => function () use ($request) {
                    $user = $request->user();
                    if (! $user) {
                        return null;
                    }

                    $user->loadMissing('oauthAccounts');

                    return (new UserLightResource($user))->toArray($request);
                },
                'isLogged' => $request->user() !== null,
                'password_recently_confirmed' => function () use ($request) {
                    if (! $request->user()) {
                        return false;
                    }
                    $session = $request->session();
                    if (! $session->has('auth.password_confirmed_at')) {
                        return false;
                    }
                    $lastActivity = $session->get(
                        'auth.password_last_activity_at',
                        $session->get('auth.password_confirmed_at', 0)
                    );
                    $timeout = (int) config('auth.password_inactivity_timeout', 3600);

                    return (time() - $lastActivity) <= $timeout;
                },
                'notifications_unread_count' => Inertia::defer(
                    fn () => $this->resolveNotificationsUnreadCount($request),
                    'sidebar'
                ),
            ]),
            'flash' => Inertia::always([
                'success' => fn () => session('success'),
                'error' => fn () => session('error'),
                'warning' => fn () => session('warning'),
                'info' => fn () => session('info'),
                'status' => fn () => session('status'),
            ]),
            // Entier : le menu Aside ne refetch que si cette révision change (pas à chaque URL).
            'menu_revision' => Inertia::always(fn () => PageService::menuRevision()),
        ];
    }

    /**
     * Props mémorisées côté client après la première visite (routes, permissions, OAuth).
     *
     * @return array<string, callable>
     */
    public function shareOnce(Request $request): array
    {
        return [
            'permissions' => fn () => $this->permissionService->forUser($request->user()),
            // Ziggy : routes dans resources/js/ziggy.js (bundle Vite). Pas de 2e copie Inertia.
            'oauth_enabled_providers' => fn () => OAuthConfig::enabledProviders(),
            'loadingTips' => fn () => LoadingTip::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['body', 'url', 'featured', 'duration_seconds'])
                ->map(fn (LoadingTip $tip) => [
                    'body' => $tip->body,
                    'url' => $tip->url,
                    'featured' => (bool) $tip->featured,
                    'duration_seconds' => (int) $tip->duration_seconds,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Erreurs de session, sinon la copie cache si une requête concurrente a écrasé le flash.
     */
    private function resolveSharedValidationErrors(Request $request): object
    {
        $errors = $this->resolveValidationErrors($request);
        if ((array) $errors !== []) {
            return $errors;
        }

        $cached = InertiaValidationErrorCache::get($request);

        return $cached === [] ? $errors : (object) $cached;
    }

    /**
     * @return array{expires_at: string}|null
     */
    private function resolvePendingErasure(Request $request): ?array
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $dsr = DataSubjectRequest::query()
            ->where('user_id', $user->id)
            ->where('type', DataSubjectRequest::TYPE_ERASURE)
            ->where('status', DataSubjectRequest::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $dsr) {
            return null;
        }

        return [
            'expires_at' => $dsr->expires_at->toIso8601String(),
        ];
    }

    private function resolveNotificationsUnreadCount(Request $request): int
    {
        if (! $request->user()) {
            return 0;
        }

        return $request->user()->unreadNotifications()->whereNull('archived_at')->count();
    }
}
