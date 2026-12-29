<?php

namespace App\Services;

use App\Contracts\SpeechAnalysisServiceInterface;
use App\Models\SpeakingAssessment;
use App\Models\SpeakingRecord;

class ConfigurableSpeechAnalysisService implements SpeechAnalysisServiceInterface
{
    public function isConfigured(): bool
    {
        return config('ai.speech.enabled') === true
            && ! empty(config('ai.speech.api_key'))
            && config('ai.speech.provider') !== 'none';
    }

    public function analyze(SpeakingRecord $record): ?SpeakingAssessment
    {
        if (! $this->isConfigured()) {
            return null;
        }

        // Future provider adapter (e.g., Whisper / Gemini) runs strictly server-side using config('ai.speech.api_key')
        return SpeakingAssessment::updateOrCreate(
            ['speaking_record_id' => $record->id],
            [
                'user_id' => $record->user_id,
                'provider' => (string) config('ai.speech.provider'),
                'feedback_json' => [
                    'status' => 'queued',
                    'message' => 'Speech analysis provider is configured.',
                ],
            ]
        );
    }
}
