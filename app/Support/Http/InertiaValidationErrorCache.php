<?php

declare(strict_types=1);

namespace App\Support\Http;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Copie courte des erreurs de validation Inertia.
 *
 * Une requête concurrente peut réécrire la session en base et faire
 * disparaître le flash. Le cache, indexé par session, garde le message
 * le temps de la visite suivante.
 *
 * @example InertiaValidationErrorCache::remember(ValidationException::withMessages(['name' => 'Ce nom est déjà utilisé.']), $request)
 */
final class InertiaValidationErrorCache
{
    public const TTL_SECONDS = 60;

    public static function remember(ValidationException $exception, Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $flat = [];
        foreach ($exception->errors() as $key => $messages) {
            $flat[$key] = is_array($messages) ? (string) ($messages[0] ?? '') : (string) $messages;
        }

        Cache::put(self::key($request, self::originPath($request)), $flat, self::TTL_SECONDS);
    }

    /**
     * @return array<string, string>
     */
    public static function get(Request $request): array
    {
        if (! $request->hasSession()) {
            return [];
        }

        $cached = Cache::get(self::key($request, '/'.$request->path()));

        return is_array($cached) ? $cached : [];
    }

    public static function forgetAfterSuccessfulWrite(Request $request, Response $response): void
    {
        // Les POST d’aperçu (stats, etc.) ne doivent pas effacer le cache d’une sauvegarde refusée.
        if ($request->isMethodSafe() || ! $request->hasSession() || ! $request->header('X-Inertia')) {
            return;
        }

        if ($request->session()->has('errors')) {
            return;
        }

        if ($response->isRedirection() || $response->isSuccessful()) {
            Cache::forget(self::key($request, '/'.$request->path()));
            Cache::forget(self::key($request, self::originPath($request)));
        }
    }

    private static function key(Request $request, ?string $path = null): string
    {
        $suffix = $path !== null && $path !== '' ? '.'.sha1($path) : '';

        return 'inertia.validation.'.$request->session()->getId().$suffix;
    }

    /**
     * Page d’où part la sauvegarde (Referer), pour ne pas coller l’erreur sur une autre visite.
     */
    private static function originPath(Request $request): string
    {
        $referer = $request->headers->get('referer');
        if (is_string($referer) && $referer !== '') {
            $path = parse_url($referer, PHP_URL_PATH);
            if (is_string($path) && $path !== '') {
                return $path;
            }
        }

        return '/'.$request->path();
    }
}
