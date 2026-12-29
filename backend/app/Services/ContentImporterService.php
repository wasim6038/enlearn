<?php

namespace App\Services;

use App\Models\Playlist;
use App\Models\PlaylistEpisode;
use App\Models\Vocabulary;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ContentImporterService
{
    public function importVocabularyWords(
        array $words,
        string $category = 'Office & Productivity',
        string $difficulty = 'intermediate'
    ): array {
        $imported = 0;
        $failed = [];

        foreach ($words as $rawWord) {
            $word = trim(strtolower($rawWord));
            if ($word === '') {
                continue;
            }

            $response = Http::timeout(10)
                ->acceptJson()
                ->get('https://api.dictionaryapi.dev/api/v2/entries/en/'.urlencode($word));

            if (! $response->successful()) {
                $failed[] = $word;
                continue;
            }

            $entries = $response->json();
            $entry = is_array($entries) ? ($entries[0] ?? null) : null;
            if (! $entry) {
                $failed[] = $word;
                continue;
            }

            $ipa = $entry['phonetic'] ?? null;
            $audioUrl = null;
            foreach ($entry['phonetics'] ?? [] as $phonetic) {
                if (! $ipa && ! empty($phonetic['text'])) {
                    $ipa = $phonetic['text'];
                }
                if (! empty($phonetic['audio'])) {
                    $audioUrl = $phonetic['audio'];
                    break;
                }
            }

            $meaning = $entry['meanings'][0] ?? null;
            $partOfSpeech = $meaning['partOfSpeech'] ?? 'noun';
            $definitionObj = $meaning['definitions'][0] ?? [];
            $definition = $definitionObj['definition'] ?? "Common English word: {$word}.";
            $example = $definitionObj['example'] ?? "Please use '{$word}' clearly in your sentence.";

            $synonyms = array_slice($meaning['synonyms'] ?? $definitionObj['synonyms'] ?? [], 0, 5);
            $antonyms = array_slice($meaning['antonyms'] ?? $definitionObj['antonyms'] ?? [], 0, 5);

            $hindiMeaning = $this->translateToHindi($word) ?? $definition;
            $hindiTranslation = $this->translateToHindi($example) ?? $example;

            Vocabulary::updateOrCreate(
                [
                    'word' => Str::title($word),
                    'part_of_speech' => $partOfSpeech,
                ],
                [
                    'hindi_meaning' => $hindiMeaning,
                    'pronunciation_ipa' => $ipa,
                    'pronunciation_audio_url' => $audioUrl,
                    'example_sentence' => $example,
                    'hindi_translation' => $hindiTranslation,
                    'synonyms' => $synonyms,
                    'antonyms' => $antonyms,
                    'office_usage' => $definition,
                    'category' => $category,
                    'difficulty_level' => $difficulty,
                    'is_active' => true,
                ]
            );

            $imported++;
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
        ];
    }

    public function importLibriVoxAudiobook(
        string $titleQuery = 'Aesop',
        int $episodeLimit = 10,
        string $category = 'English Stories'
    ): array {
        $response = Http::timeout(15)
            ->acceptJson()
            ->get('https://librivox.org/api/feed/audiobooks/', [
                'format' => 'json',
                'title' => '^'.$titleQuery,
                'extended' => 1,
            ]);

        if (! $response->successful()) {
            return ['playlist' => null, 'episodes_imported' => 0];
        }

        $books = $response->json('books') ?? [];
        $book = $books[0] ?? null;
        if (! $book) {
            return ['playlist' => null, 'episodes_imported' => 0];
        }

        $title = $book['title'] ?? 'LibriVox English Stories';
        $playlist = Playlist::updateOrCreate(
            ['slug' => Str::slug($title)],
            [
                'title' => $title,
                'category' => $category,
                'description' => strip_tags((string) ($book['description'] ?? 'Public-domain LibriVox audiobook.')),
                'difficulty_level' => 'intermediate',
                'is_active' => true,
                'sort_order' => 20,
            ]
        );

        $sections = array_slice($book['sections'] ?? [], 0, $episodeLimit);
        $count = 0;

        foreach ($sections as $idx => $section) {
            $mp3Url = $section['listen_url'] ?? null;
            if (! $mp3Url) {
                continue;
            }

            PlaylistEpisode::updateOrCreate(
                [
                    'playlist_id' => $playlist->id,
                    'sequence_number' => $idx + 1,
                ],
                [
                    'title' => $section['title'] ?? 'Chapter '.($idx + 1),
                    'description' => "Public-domain recording from LibriVox ({$title}).",
                    'audio_url' => $mp3Url,
                    'duration_seconds' => $this->parseDuration((string) ($section['playtime'] ?? '0')),
                    'transcript' => null,
                    'hindi_explanation' => 'यह LibriVox की पब्लिक-डोमेन ऑडियोबुक रिकॉर्डिंग है। सुनते समय मुख्य वाक्यों पर ध्यान दें।',
                    'difficulty_level' => 'intermediate',
                    'is_offline_allowed' => true,
                    'is_active' => true,
                ]
            );
            $count++;
        }

        return [
            'playlist' => $playlist->title,
            'episodes_imported' => $count,
        ];
    }

    private function translateToHindi(string $text): ?string
    {
        try {
            $res = Http::timeout(8)->get('https://api.mymemory.translated.net/get', [
                'q' => $text,
                'langpair' => 'en|hi',
            ]);

            if (! $res->successful()) {
                return null;
            }

            $translated = $res->json('responseData.translatedText');

            return is_string($translated) && $translated !== '' ? $translated : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseDuration(string $playtime): int
    {
        if (ctype_digit($playtime)) {
            return (int) $playtime;
        }

        $parts = array_reverse(explode(':', $playtime));
        $seconds = 0;
        foreach ($parts as $i => $val) {
            $seconds += ((int) $val) * (60 ** $i);
        }

        return $seconds;
    }
}
