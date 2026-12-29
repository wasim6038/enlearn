<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Vocabulary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContentImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_vocab_and_librivox_commands(): void
    {
        Http::fake([
            'https://api.dictionaryapi.dev/api/v2/entries/en/collaborate' => Http::response([
                [
                    'word' => 'collaborate',
                    'phonetic' => '/kəˈlæb.ə.reɪt/',
                    'phonetics' => [
                        ['text' => '/kəˈlæb.ə.reɪt/', 'audio' => 'https://api.dictionaryapi.dev/media/pronunciations/en/collaborate-us.mp3'],
                    ],
                    'meanings' => [
                        [
                            'partOfSpeech' => 'verb',
                            'definitions' => [
                                [
                                    'definition' => 'Work jointly on an activity or project.',
                                    'example' => 'Our teams collaborate closely on every release.',
                                ],
                            ],
                            'synonyms' => ['cooperate', 'team up'],
                            'antonyms' => ['compete'],
                        ],
                    ],
                ],
            ], 200),
            'https://api.mymemory.translated.net/*' => Http::response([
                'responseData' => [
                    'translatedText' => 'सहयोग करना',
                ],
            ], 200),
            'https://librivox.org/api/feed/audiobooks/*' => Http::response([
                'books' => [
                    [
                        'title' => "Aesop's Fables Sample",
                        'description' => '<p>Classic short fables.</p>',
                        'sections' => [
                            [
                                'title' => 'The Fox and the Grapes',
                                'listen_url' => 'https://archive.org/download/aesop_sample/fox.mp3',
                                'playtime' => '02:15',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('enlearn:import-vocab collaborate')
            ->assertExitCode(0);

        $vocab = Vocabulary::where('word', 'Collaborate')->first();
        $this->assertNotNull($vocab);
        $this->assertSame('सहयोग करना', $vocab->hindi_meaning);
        $this->assertNotNull($vocab->pronunciation_audio_url);

        $this->artisan('enlearn:import-librivox --title=Aesop --limit=1')
            ->assertExitCode(0);

        $playlist = Playlist::where('title', "Aesop's Fables Sample")->first();
        $this->assertNotNull($playlist);
        $this->assertSame(1, $playlist->episodes()->count());
        $this->assertSame(135, $playlist->episodes()->first()->duration_seconds);
    }
}
