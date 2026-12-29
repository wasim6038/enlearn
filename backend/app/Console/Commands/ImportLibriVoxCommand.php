<?php

namespace App\Console\Commands;

use App\Services\ContentImporterService;
use Illuminate\Console\Command;

class ImportLibriVoxCommand extends Command
{
    protected $signature = 'enlearn:import-librivox
                            {--title=Aesop : Audiobook title prefix to search}
                            {--limit=5 : Maximum chapters to import}
                            {--category=English Stories : Playlist category}';

    protected $description = 'Import public-domain English audiobook chapters from LibriVox';

    public function handle(ContentImporterService $importer): int
    {
        $title = (string) $this->option('title');
        $limit = (int) $this->option('limit');
        $category = (string) $this->option('category');

        $this->info("Searching LibriVox for '{$title}'...");
        $result = $importer->importLibriVoxAudiobook($title, $limit, $category);

        if (! $result['playlist']) {
            $this->warn('No matching audiobook or chapters found.');

            return self::FAILURE;
        }

        $this->info("Imported {$result['episodes_imported']} episode(s) into '{$result['playlist']}'.");

        return self::SUCCESS;
    }
}
