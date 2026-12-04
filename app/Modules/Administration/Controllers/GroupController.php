<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Group;
use App\Modules\Administration\Requests\StoreGroupRequest;
use App\Modules\Administration\Requests\UpdateGroupRequest;
use App\Modules\Administration\Requests\SyncGroupPermissionsRequest;
use App\Modules\Administration\Services\GroupService;
use Illuminate\Http\JsonResponse;

class GroupController extends Controller
{
    public function __construct(private GroupService $groups) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Group::class);

        return response()->json($this->groups->paginate());
    }

    public function store(StoreGroupRequest $request): JsonResponse
    {
        $this->authorize('create', Group::class);

        return response()->json([
            'data' => $this->groups->create($request->validated()),
        ], 201);
    }

    public function update(UpdateGroupRequest $request, int $group): JsonResponse
    {
        $target = Group::query()->findOrFail($group);

        $this->authorize('update', $target);

        return response()->json([
            'data' => $this->groups->update($group, $request->validated()),
        ]);
    }

    public function destroy(int $group): JsonResponse
    {
        $target = Group::query()->findOrFail($group);

        $this->authorize('delete', $target);

        $this->groups->delete($group);

        return response()->json([
            'message' => 'Groupe supprimé avec succès.',
        ]);
    }

    public function syncPermissions(
        SyncGroupPermissionsRequest $request,
        int $group
    ): JsonResponse {
        $target = Group::query()->findOrFail($group);

        $this->authorize('assignPermissions', $target);

        return response()->json([
            'data' => $this->groups->syncPermissions(
                $group,
                $request->validated('permission_ids')
            ),
        ]);
    }
}