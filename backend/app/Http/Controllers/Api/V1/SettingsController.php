<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSettingsRequest;
use App\Http\Resources\UserSettingResource;
use App\Services\UserSetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private readonly UserSetupService $userSetupService) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->userSetupService->initializeUser($user);

        return response()->json([
            'data' => new UserSettingResource($user->settings()->firstOrFail()),
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->userSetupService->initializeUser($user);

        $validated = $request->validated();
        if (isset($validated['morning_session_time'])) {
            $validated['morning_session_time'] .= ':00';
        }
        if (isset($validated['evening_session_time'])) {
            $validated['evening_session_time'] .= ':00';
        }

        $settings = $user->settings()->firstOrFail();
        $settings->update($validated);

        return response()->json([
            'data' => new UserSettingResource($settings->fresh()),
            'message' => 'Settings updated successfully.',
        ]);
    }
}
