<?php

namespace App\Console\Commands;

use App\Services\ContentImporterService;
use Illuminate\Console\Command;

class ImportVocabularyCommand extends Command
{
    protected $signature = 'enlearn:import-vocab
                            {words?* : Space-separated English words to import}
                            {--category=Office & Productivity : Vocabulary category}
                            {--difficulty=intermediate : beginner|intermediate|advanced}';

    protected $description = 'Import vocabulary words with IPA, pronunciation audio, examples, and Hindi meanings using free APIs';

    private const DEFAULT_WORDS = [
        'collaborate',
        'deadline',
        'agenda',
        'feedback',
        'deliverable',
        'implement',
        'resolve',
        'strategy',
        'proposal',
        'efficiency',
        'perspective',
        'negotiate',
        'summarize',
        'confirm',
        'appreciate',
    ];

    public function handle(ContentImporterService $importer): int
    {
        $words = $this->argument('words');
        if (empty($words)) {
            $words = self::DEFAULT_WORDS;
        }

        $this->info('Importing '.count($words).' word(s) from dictionaryapi.dev...');

        $result = $importer->importVocabularyWords(
            $words,
            (string) $this->option('category'),
            (string) $this->option('difficulty')
        );

        $this->info("Imported/updated: {$result['imported']} word(s).");
        if (! empty($result['failed'])) {
            $this->warn('Skipped/failed: '.implode(', ', $result['failed']));
        }

        return self::SUCCESS;
    }
}
