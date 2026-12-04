<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Requests\StoreUserRequest;
use App\Modules\Administration\Requests\UpdateUserRequest;
use App\Modules\Administration\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', config('auth.providers.users.model'));
        return response()->json($this->users->paginate(
            $request->only(['search', 'is_active']),
            min((int) $request->query('per_page', 20), 100)
        ));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', config('auth.providers.users.model'));
        return response()->json(['data' => $this->users->create($request->validated())], 201);
    }

    public function update(UpdateUserRequest $request, int $user): JsonResponse
    {
        $model = config('auth.providers.users.model');
        $target = $model::query()->findOrFail($user);
        $this->authorize('update', $target);

        return response()->json(['data' => $this->users->update($user, $request->validated())]);
    }

    public function destroy(int $user): JsonResponse
    {
        $model = config('auth.providers.users.model');
        $target = $model::query()->findOrFail($user);
        $this->authorize('delete', $target);

        $this->users->delete($user);
        return response()->json(['message' => 'Utilisateur supprimé.']);
    }
}
