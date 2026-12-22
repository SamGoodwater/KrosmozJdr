<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ressource légère pour les données utilisateur partagées avec Inertia
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int $role
 * @property string|null $avatar
 * @property bool $notifications_enabled
 * @property array<int, string> $notification_channels
 */
class UserLightResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_name' => $user->role_name,
            'is_admin' => $user->isAdmin(),
            'is_super_admin' => $user->isInteractiveSuperAdmin(),
            'is_game_master' => $user->isGameMaster(),
            'avatar' => $user->avatarPath(),
            'play_log_color' => $user->play_log_color,
            'notifications_enabled' => $user->notifications_enabled,
            'notification_channels' => $user->notification_channels,
            'oauth_providers' => $this->whenLoaded(
                'oauthAccounts',
                fn () => $user->oauthAccounts->pluck('provider')->values()->all(),
                []
            ),
            'oauth_accounts' => $this->whenLoaded(
                'oauthAccounts',
                fn () => $user->oauthAccounts->map(fn ($a) => [
                    'provider' => $a->provider,
                    'provider_name' => $a->provider_name,
                    'avatar_url' => $a->avatar_url,
                ])->values()->all(),
                []
            ),
            'has_password' => $user->hasPassword(),
        ];
    }
}
