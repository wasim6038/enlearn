<?php

namespace Database\Seeders;

use App\Models\SentenceExercise;
use Illuminate\Database\Seeder;

class SentenceExerciseSeeder extends Seeder
{
    public function run(): void
    {
        $exercises = [
            [
                'exercise_type' => 'hi_to_en',
                'difficulty_level' => 'beginner',
                'prompt_text' => 'Translate to natural English: "मैं आज शाम 5 बजे तक यह रिपोर्ट भेज दूंगा।"',
                'original_sentence' => 'मैं आज शाम 5 बजे तक यह रिपोर्ट भेज दूंगा।',
                'word_bank' => null,
                'correct_sentence' => 'I will share this report by 5 PM today.',
                'hindi_explanation' => 'भविष्य के समय (5 बजे तक) के लिए "by 5 PM" का उपयोग करें, "till 5 PM" नहीं।',
                'grammar_explanation' => 'Use "by + time" to express a deadline. "Share" or "send" both work naturally in office English.',
                'alternative_expressions' => [
                    'I will send over this report by 5 PM today.',
                    'You will have this report in your inbox by 5 PM.',
                ],
            ],
            [
                'exercise_type' => 'arrange_words',
                'difficulty_level' => 'beginner',
                'prompt_text' => 'Arrange the words into a polite meeting question:',
                'original_sentence' => null,
                'word_bank' => ['clarify', 'you', 'Could', 'timeline', 'the', 'project', '?'],
                'correct_sentence' => 'Could you clarify the project timeline?',
                'hindi_explanation' => 'विनम्र अनुरोध के लिए वाक्य की शुरुआत "Could you..." से करें।',
                'grammar_explanation' => 'Modal verb "Could" + subject "you" + base verb "clarify" + object.',
                'alternative_expressions' => [
                    'Could you please confirm the project timeline?',
                ],
            ],
            [
                'exercise_type' => 'fix_grammar',
                'difficulty_level' => 'intermediate',
                'prompt_text' => 'Fix the grammatical mistake in this sentence:',
                'original_sentence' => 'Yesterday I did not went to the office because I was sick.',
                'word_bank' => null,
                'correct_sentence' => 'Yesterday I did not go to the office because I was sick.',
                'hindi_explanation' => '"did not" के साथ हमेशा क्रिया का पहला रूप (go) आता है, "went" नहीं।',
                'grammar_explanation' => 'In negative past simple sentences, "did not" is followed by the base verb ("go"), not the past form ("went").',
                'alternative_expressions' => [
                    'I took a sick leave yesterday because I was unwell.',
                ],
            ],
            [
                'exercise_type' => 'fill_blank',
                'difficulty_level' => 'intermediate',
                'prompt_text' => 'Complete the sentence with the right preposition: "We need to align ___ the launch date before Friday."',
                'original_sentence' => 'We need to align ___ the launch date before Friday.',
                'word_bank' => ['on', 'at', 'for', 'into'],
                'correct_sentence' => 'We need to align on the launch date before Friday.',
                'hindi_explanation' => 'किसी विषय पर सहमत होने के लिए "align on" का प्रयोग किया जाता है।',
                'grammar_explanation' => 'The phrasal verb "align on [a topic/decision]" means to reach mutual agreement.',
                'alternative_expressions' => [
                    'We need to agree on the launch date before Friday.',
                ],
            ],
            [
                'exercise_type' => 'use_vocab',
                'difficulty_level' => 'intermediate',
                'prompt_text' => 'Write a workplace sentence using the word "streamline":',
                'original_sentence' => 'Target word: streamline',
                'word_bank' => null,
                'correct_sentence' => 'We can streamline our onboarding checklist to save time.',
                'hindi_explanation' => '"Streamline" का मतलब किसी काम करने के तरीके को सरल और तेज़ बनाना है।',
                'grammar_explanation' => 'Use "streamline + [process/workflow/checklist]" as a transitive verb.',
                'alternative_expressions' => [
                    'Automating invoices will streamline our monthly billing.',
                ],
            ],
            [
                'exercise_type' => 'upgrade_professional',
                'difficulty_level' => 'intermediate',
                'prompt_text' => 'Upgrade this basic sentence to professional office English:',
                'original_sentence' => 'I am busy right now, I cannot do this extra work.',
                'word_bank' => null,
                'correct_sentence' => 'I am currently at full capacity and do not have the bandwidth for additional tasks this week.',
                'hindi_explanation' => 'सीधे "I am busy" कहने के बजाय "at full capacity" या "bandwidth" कहना ज़्यादा प्रोफेशनल लगता है।',
                'grammar_explanation' => 'Replacing blunt refusals with capacity-focused phrasing maintains goodwill while setting clear boundaries.',
                'alternative_expressions' => [
                    'My plate is full this week; could we revisit this next Monday?',
                ],
            ],
        ];

        foreach ($exercises as $item) {
            SentenceExercise::updateOrCreate(
                [
                    'exercise_type' => $item['exercise_type'],
                    'correct_sentence' => $item['correct_sentence'],
                ],
                $item
            );
        }
    }
}
