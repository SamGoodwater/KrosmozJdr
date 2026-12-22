<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PlayLog\IndexPlayLogRequest;
use App\Http\Requests\PlayLog\RerollPlayLogRequest;
use App\Http\Requests\PlayLog\StorePlayLogRequest;
use App\Http\Requests\PlayLog\StorePlayLogSheetRollRequest;
use App\Http\Requests\PlayLog\UpdatePlayLogRequest;
use App\Models\PlayLogMessage;
use App\Models\User;
use App\Services\PlayLog\PlayLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

/**
 * Journal de table : messages et jets persistés.
 */
class PlayLogController extends Controller
{
    public function __construct(
        private readonly PlayLogService $playLog,
    ) {}

    public function index(IndexPlayLogRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());
        $scenarioId = $this->nullableInt($request->validated('scenario_id'));
        $afterId = $this->nullableInt($request->validated('after_id'));

        try {
            return response()->json($this->playLog->listFor($user, $scenarioId, $afterId));
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function store(StorePlayLogRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());
        $data = $request->validated();

        try {
            $message = $this->playLog->post(
                $user,
                $this->nullableInt($data['scenario_id'] ?? null),
                (string) $data['body'],
                isset($data['mode']) ? (string) $data['mode'] : null,
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'ok' => true,
            'message' => $this->playLog->serialize($message, $user),
        ], 201);
    }

    public function storeRoll(StorePlayLogSheetRollRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());

        try {
            $message = $this->playLog->postSheetRoll($user, $request->validated());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'ok' => true,
            'message' => $this->playLog->serialize($message, $user),
        ], 201);
    }

    public function update(UpdatePlayLogRequest $request, PlayLogMessage $message): JsonResponse
    {
        $user = $this->requireUser($request->user());

        try {
            $updated = $this->playLog->updateText($user, $message, (string) $request->validated('body'));
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'ok' => true,
            'message' => $this->playLog->serialize($updated, $user),
        ]);
    }

    public function reroll(RerollPlayLogRequest $request, PlayLogMessage $message): JsonResponse
    {
        $user = $this->requireUser($request->user());

        try {
            $created = $this->playLog->reroll(
                $user,
                $message,
                $request->validated('mode'),
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'ok' => true,
            'message' => $this->playLog->serialize($created, $user),
        ], 201);
    }

    private function requireUser(mixed $user): User
    {
        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
