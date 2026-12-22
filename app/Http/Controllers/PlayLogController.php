<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PlayLog\IndexPlayLogRequest;
use App\Http\Requests\PlayLog\PlayLogAssignmentRequest;
use App\Http\Requests\PlayLog\RerollPlayLogRequest;
use App\Http\Requests\PlayLog\ShowPlayLogAssignmentRequest;
use App\Http\Requests\PlayLog\StorePlayLogRequest;
use App\Http\Requests\PlayLog\StorePlayLogSheetRollRequest;
use App\Http\Requests\PlayLog\UpdatePlayLogColorRequest;
use App\Http\Requests\PlayLog\UpdatePlayLogRequest;
use App\Models\PlayLogMessage;
use App\Models\User;
use App\Services\PlayLog\PlayLogService;
use App\Services\PlayLog\PlayLogSpeakerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Journal de table : messages et jets persistés.
 */
class PlayLogController extends Controller
{
    public function __construct(
        private readonly PlayLogService $playLog,
        private readonly PlayLogSpeakerService $speakers,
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
                $this->nullableInt($data['speaker_creature_id'] ?? null),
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

    public function updateColor(UpdatePlayLogColorRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());
        $data = $request->validated();
        try {
            $color = $this->playLog->updateColor(
                $user,
                $data['play_log_color'] ?? null,
                isset($data['scenario_id']) ? $this->nullableInt($data['scenario_id']) : null,
                isset($data['creature_id']) ? $this->nullableInt($data['creature_id']) : null,
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        return response()->json([
            'ok' => true,
            'play_log_color' => $color,
        ]);
    }

    public function showAssignment(ShowPlayLogAssignmentRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());
        $data = $request->validated();
        $scenarioId = (int) $data['scenario_id'];
        if (! $this->playLog->canAccess($user, $scenarioId)) {
            return response()->json(['message' => 'Journal inaccessible.'], 403);
        }

        return response()->json(
            $this->speakers->assignmentContext($user, $scenarioId, (int) $data['creature_id']),
        );
    }

    public function storeAssignment(PlayLogAssignmentRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());
        $data = $request->validated();

        try {
            $row = $this->speakers->assign(
                $user,
                (int) $data['scenario_id'],
                (int) $data['creature_id'],
                $this->nullableInt($data['user_id'] ?? null),
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'ok' => true,
            'assignment' => $this->speakers->assignmentContext(
                $user,
                (int) $row->scenario_id,
                (int) $row->creature_id,
            ),
        ]);
    }

    public function destroyAssignment(PlayLogAssignmentRequest $request): JsonResponse
    {
        $user = $this->requireUser($request->user());
        $data = $request->validated();

        try {
            $this->speakers->unassign(
                $user,
                (int) $data['scenario_id'],
                (int) $data['creature_id'],
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'ok' => true,
            'assignment' => $this->speakers->assignmentContext(
                $user,
                (int) $data['scenario_id'],
                (int) $data['creature_id'],
            ),
        ]);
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
