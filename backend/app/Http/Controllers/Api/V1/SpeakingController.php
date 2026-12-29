<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\SpeechAnalysisServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\SpeakingRecord;
use App\Services\SpeakingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpeakingController extends Controller
{
    public function __construct(
        private readonly SpeakingService $speakingService,
        private readonly SpeechAnalysisServiceInterface $speechAnalysis
    ) {}

    public function topics(): JsonResponse
    {
        return response()->json([
            'data' => [
                'topics' => SpeakingService::TOPICS,
                'ai_analysis_configured' => $this->speechAnalysis->isConfigured(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $records = SpeakingRecord::with('assessment')
            ->where('user_id', $request->user()->id)
            ->latest('recorded_at')
            ->paginate(15);

        return response()->json([
            'data' => $records->items(),
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic_slug' => ['required', 'string', 'max:100'],
            'topic_title' => ['required', 'string', 'max:255'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:1800'],
            'transcript_text' => ['nullable', 'string', 'max:5000'],
            'audio' => [
                'required',
                'file',
                'max:15360',
                'mimetypes:audio/webm,audio/ogg,audio/mpeg,audio/wav,audio/x-wav,audio/mp4,audio/x-m4a,video/webm',
            ],
        ]);

        $record = $this->speakingService->storeRecording(
            $request->user(),
            $validated,
            $request->file('audio')
        );

        return response()->json([
            'data' => $record,
            'message' => 'Speaking practice saved.',
        ], 201);
    }

    public function audio(Request $request, SpeakingRecord $record): StreamedResponse
    {
        abort_unless($record->user_id === $request->user()->id, 403);
        abort_unless(Storage::disk('local')->exists($record->audio_path), 404);

        return Storage::disk('local')->response($record->audio_path);
    }

    public function analyze(Request $request, SpeakingRecord $record): JsonResponse
    {
        abort_unless($record->user_id === $request->user()->id, 403);

        if (! $this->speechAnalysis->isConfigured()) {
            return response()->json([
                'data' => [
                    'configured' => false,
                    'assessment' => null,
                ],
                'message' => 'AI speech analysis is not configured on the server. Set AI_SPEECH_ENABLED and AI_SPEECH_API_KEY in backend/.env to enable it.',
            ], 200);
        }

        $assessment = $this->speechAnalysis->analyze($record);

        return response()->json([
            'data' => [
                'configured' => true,
                'assessment' => $assessment,
            ],
        ]);
    }

    public function destroy(Request $request, SpeakingRecord $record): JsonResponse
    {
        abort_unless($record->user_id === $request->user()->id, 403);
        $this->speakingService->deleteRecording($record);

        return response()->json([
            'data' => null,
            'message' => 'Speaking recording deleted.',
        ]);
    }
}
