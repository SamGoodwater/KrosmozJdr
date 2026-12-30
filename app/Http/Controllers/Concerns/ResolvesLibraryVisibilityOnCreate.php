<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * À la création : un MJ pose une fiche privée ; un admin choisit Public ou Grimoire.
 */
trait ResolvesLibraryVisibilityOnCreate
{
    protected function resolveIsPublicOnCreate(Request $request): bool
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return true;
        }

        if ($user->isAdmin()) {
            if ($request->exists('is_public')) {
                return $request->boolean('is_public');
            }

            return true;
        }

        return false;
    }
}
