<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\UserSetupService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'learner@enlearn.local'],
            [
                'name' => 'Personal Learner',
                'password' => 'password123',
            ]
        );

        app(UserSetupService::class)->initializeUser($user);
        $this->call([
            PlaylistSeeder::class,
            VocabularySeeder::class,
            SentenceExerciseSeeder::class,
        ]);
    }
}
