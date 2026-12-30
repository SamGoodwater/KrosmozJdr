<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Entity\EntityLibraryAccessService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page « Mon grimoire » : fiches privées accessibles, onglets par type.
 */
class UserLibraryController extends Controller
{
    public function index(Request $request, EntityLibraryAccessService $library): Response
    {
        $user = $request->user();

        return Inertia::render('Pages/user-library/Index', [
            'counts' => $library->libraryCountsFor($user),
            'isAdmin' => $user?->isAdmin() === true,
        ]);
    }
}
