<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Requests\UpdateSettingsRequest;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Administration\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Setting::class);
        return response()->json(['data' => $this->settings->all()]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $this->authorize('update', Setting::class);
        return response()->json(['data' => $this->settings->updateMany(
            $request->validated('settings')
        )]);
    }
}
