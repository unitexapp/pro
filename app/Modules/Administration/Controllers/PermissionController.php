<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Permission;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Permission::class);

        return response()->json(
            Permission::query()
                ->where('guard_name', config('administration.guard', 'web'))
                ->orderBy('name')
                ->paginate(100)
        );
    }
}
