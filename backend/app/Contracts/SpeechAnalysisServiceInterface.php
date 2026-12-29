<?php

namespace App\Contracts;

use App\Models\SpeakingAssessment;
use App\Models\SpeakingRecord;

interface SpeechAnalysisServiceInterface
{
    public function isConfigured(): bool;

    public function analyze(SpeakingRecord $record): ?SpeakingAssessment;
}
