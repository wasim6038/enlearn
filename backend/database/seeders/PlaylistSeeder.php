<?php

namespace Database\Seeders;

use App\Models\Playlist;
use App\Models\PlaylistEpisode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PlaylistSeeder extends Seeder
{
    public function run(): void
    {
        $sampleAudioUrl = '/samples/sample-lesson.wav';

        $catalog = [
            [
                'category' => 'Daily English Conversation',
                'title' => 'Everyday Morning & Evening Conversations',
                'difficulty' => 'beginner',
                'description' => 'Short, natural dialogues for greetings, small talk, and daily errands.',
                'episodes' => [
                    [
                        'title' => '[Sample] Starting a Morning Standup Smoothly',
                        'description' => 'Practice polite greetings and quick status updates.',
                        'transcript' => "Good morning, everyone. Yesterday I finished the API validation, and today I am working on the dashboard integration. No blockers from my side.",
                        'hindi_explanation' => "सुबह की मीटिंग की शुरुआत विनम्र अभिवादन से करें और सीधे अपने काम का छोटा अपडेट दें। 'No blockers' का मतलब है कोई रुकावट नहीं है।",
                    ],
                    [
                        'title' => '[Sample] Ordering & Small Talk at a Cafe',
                        'description' => 'Natural phrasing when speaking with strangers or colleagues.',
                        'transcript' => "Hi, could I get a medium black coffee, please? Also, how has your week been going so far?",
                        'hindi_explanation' => "'Could I get...' ऑर्डर करने का विनम्र और नेचुरल तरीका है। 'How has your week been going?' हल्की बातचीत शुरू करने के लिए अच्छा है।",
                    ],
                ],
            ],
            [
                'category' => 'English for Office',
                'title' => 'Workplace Updates & Team Syncs',
                'difficulty' => 'intermediate',
                'description' => 'Clear, confident phrases for standups, deadlines, and asking for help.',
                'episodes' => [
                    [
                        'title' => '[Sample] Asking for Clarification Politely',
                        'description' => 'How to ask a teammate to repeat or clarify requirements.',
                        'transcript' => "Just to make sure I understood correctly, are we prioritizing the mobile layout before the export feature?",
                        'hindi_explanation' => "'Just to make sure I understood correctly' बोलने से आप बिना झिझक के कन्फर्म कर सकते हैं कि आपने सही समझा है या नहीं।",
                    ],
                    [
                        'title' => '[Sample] Communicating a Schedule Delay',
                        'description' => 'Professional way to flag delays early with a solution.',
                        'transcript' => "I wanted to give you a quick heads-up: the testing took longer than expected, so I will share the final build by 4 PM.",
                        'hindi_explanation' => "'Give a heads-up' का मतलब है पहले से सूचित कर देना। देरी बताते समय हमेशा नया समय भी बताएं।",
                    ],
                ],
            ],
            [
                'category' => 'Professional Communication',
                'title' => 'Structured Thinking in Meetings',
                'difficulty' => 'intermediate',
                'description' => 'Organize thoughts into clear points under pressure.',
                'episodes' => [
                    [
                        'title' => '[Sample] Structuring Opinions in Three Points',
                        'description' => 'Use signposting words so listeners follow your argument.',
                        'transcript' => "I see two main advantages here. First, it reduces manual work. Second, it keeps our reporting consistent across teams.",
                        'hindi_explanation' => "'First' और 'Second' जैसे शब्दों का इस्तेमाल करने से आपकी बात साफ़ और असरदार लगती है।",
                    ],
                    [
                        'title' => '[Sample] Disagreeing Respectfully',
                        'description' => 'Express an alternative view without sounding confrontational.',
                        'transcript' => "I see your point about speed, though I am concerned that skipping validation might create issues later.",
                        'hindi_explanation' => "असहमति जताते समय पहले सामने वाले की बात समझें ('I see your point') और फिर अपनी चिंता रखें।",
                    ],
                ],
            ],
            [
                'category' => 'Vocabulary Listening',
                'title' => 'High-Utility Office Vocabulary in Context',
                'difficulty' => 'intermediate',
                'description' => 'Learn practical verbs and phrases through spoken context.',
                'episodes' => [
                    [
                        'title' => '[Sample] Streamline, Align & Follow Up',
                        'description' => 'Three everyday workplace verbs used in real sentences.',
                        'transcript' => "Let us align on the timeline today so we can streamline the handoff and follow up with the client tomorrow.",
                        'hindi_explanation' => "'Align' (सहमत होना), 'Streamline' (प्रक्रिया आसान बनाना), और 'Follow up' (दोबारा संपर्क करना) ऑफिस में बहुत काम आते हैं।",
                    ],
                    [
                        'title' => '[Sample] Bottleneck, Bandwidth & Ownership',
                        'description' => 'Common corporate expressions explained simply.',
                        'transcript' => "I do not have the bandwidth to take on another module this week, but I can take ownership of the review.",
                        'hindi_explanation' => "'Bandwidth' का मतलब समय या क्षमता है, और 'Take ownership' का मतलब जिम्मेदारी लेना है।",
                    ],
                ],
            ],
            [
                'category' => 'English Stories',
                'title' => 'Short Narratives for Natural Rhythm',
                'difficulty' => 'beginner',
                'description' => 'Listen to short stories to absorb sentence flow and past-tense narration.',
                'episodes' => [
                    [
                        'title' => '[Sample] The Missed Train & Unexpected Help',
                        'description' => 'Past-tense storytelling with everyday expressions.',
                        'transcript' => "Rohan reached the station two minutes late, but a kind stranger pointed him toward an express bus that arrived even earlier.",
                        'hindi_explanation' => "कहानी सुनने से past tense (reached, pointed, arrived) को नेचुरल तरीके से बोलने की आदत बनती है।",
                    ],
                    [
                        'title' => '[Sample] Five Minutes Before the Presentation',
                        'description' => 'Overcoming nervousness with a simple checklist.',
                        'transcript' => "Instead of memorizing every word, Meera wrote three key ideas on a sticky note and spoke from experience.",
                        'hindi_explanation' => "हर शब्द रटने के बजाय मुख्य बिंदुओं पर ध्यान देने से बोलने में आत्मविश्वास बढ़ता है।",
                    ],
                ],
            ],
            [
                'category' => 'Pronunciation Practice',
                'title' => 'Clarity, Stress & Consonant Endings',
                'difficulty' => 'beginner',
                'description' => 'Practice clear word endings and natural sentence stress.',
                'episodes' => [
                    [
                        'title' => '[Sample] Clear V vs W and Final Consonants',
                        'description' => 'Focus on crisp pronunciation in common office words.',
                        'transcript' => "We reviewed the workflow very carefully before we sent the weekly report.",
                        'hindi_explanation' => "V बोलते समय ऊपर के दांत निचले होंठ को हल्का छुएं, और W बोलते समय होंठ गोल करें।",
                    ],
                    [
                        'title' => '[Sample] Word Stress in Multi-Syllable Words',
                        'description' => 'Improve rhythm on words like develop, project, and schedule.',
                        'transcript' => "We will develop a realistic schedule for the project by Friday afternoon.",
                        'hindi_explanation' => "अंग्रेज़ी में हर बड़े शब्द के एक हिस्से पर थोड़ा ज़्यादा ज़ोर (stress) होता है, जैसे de-VEL-op।",
                    ],
                ],
            ],
            [
                'category' => 'Interview Preparation',
                'title' => 'Confident Interview Answers',
                'difficulty' => 'intermediate',
                'description' => 'Structure self-introductions, project explanations, and problem-solving stories.',
                'episodes' => [
                    [
                        'title' => '[Sample] Answering Tell Me About Yourself',
                        'description' => 'Present-Past-Future framework for crisp introductions.',
                        'transcript' => "Currently I build web applications using React and Laravel. Previously I improved page load times by 30 percent, and now I am looking to lead larger product features.",
                        'hindi_explanation' => "परिचय देते समय पहले वर्तमान काम, फिर पिछली उपलब्धि और फिर भविष्य का लक्ष्य बताएं।",
                    ],
                    [
                        'title' => '[Sample] Explaining a Technical Challenge',
                        'description' => 'Using the STAR method clearly.',
                        'transcript' => "When our database queries slowed down, I added composite indexes and cached dashboard aggregates, cutting response time in half.",
                        'hindi_explanation' => "समस्या (Situation), आपका कदम (Action), और नतीजा (Result) छोटे वाक्यों में बताएं।",
                    ],
                ],
            ],
            [
                'category' => 'Business English',
                'title' => 'Client Calls & Stakeholder Updates',
                'difficulty' => 'advanced',
                'description' => 'Polished phrasing for proposals, trade-offs, and executive summaries.',
                'episodes' => [
                    [
                        'title' => '[Sample] Framing Trade-Offs Clearly',
                        'description' => 'Present options objectively to decision makers.',
                        'transcript' => "Option A launches faster with core features, while Option B includes full analytics but requires two additional weeks.",
                        'hindi_explanation' => "दो विकल्पों की तुलना करते समय दोनों के फायदे और समय की स्पष्ट जानकारी दें।",
                    ],
                    [
                        'title' => '[Sample] Closing a Client Call with Action Items',
                        'description' => 'Summarize next steps so everyone leaves aligned.',
                        'transcript' => "To recap, I will share the updated proposal by Wednesday, and your team will confirm the scope by Friday.",
                        'hindi_explanation' => "'To recap' से मीटिंग के अंत में सभी अगले कदम दोहराना एक प्रोफेशनल आदत है।",
                    ],
                ],
            ],
            [
                'category' => 'Real-Life Conversations',
                'title' => 'Travel, Banking & Doctor Visits',
                'difficulty' => 'beginner',
                'description' => 'Practical spoken English for everyday situations outside work.',
                'episodes' => [
                    [
                        'title' => '[Sample] Explaining an Issue at Customer Support',
                        'description' => 'Stay calm and state details clearly.',
                        'transcript' => "Hello, my card was charged twice for the same order. Here is the transaction reference number.",
                        'hindi_explanation' => "समस्या को छोटे और सीधे वाक्य में बताएं, और संदर्भ संख्या (reference number) साथ रखें।",
                    ],
                    [
                        'title' => '[Sample] Rescheduling an Appointment',
                        'description' => 'Polite phrasing for changing dates or times.',
                        'transcript' => "Would it be possible to move my Thursday appointment to Friday morning instead?",
                        'hindi_explanation' => "'Would it be possible to...' समय बदलने के लिए बहुत विनम्र और सही वाक्य है।",
                    ],
                ],
            ],
            [
                'category' => 'Listening Comprehension',
                'title' => 'Active Listening & Detail Recall',
                'difficulty' => 'intermediate',
                'description' => 'Train your ear to catch numbers, dates, and main ideas on the first listen.',
                'episodes' => [
                    [
                        'title' => '[Sample] Catching Key Details in an Announcement',
                        'description' => 'Focus on who, when, and what action is needed.',
                        'transcript' => "Attention team: the deployment window has moved from 7 PM to 8:30 PM tonight. Please merge approved pull requests before 6 PM.",
                        'hindi_explanation' => "सुनते समय समय (8:30 PM) और ज़रूरी काम (merge before 6 PM) पर ध्यान केंद्रित करें।",
                    ],
                    [
                        'title' => '[Sample] Summarizing a Short Briefing',
                        'description' => 'Practice recalling the core message in one sentence.',
                        'transcript' => "Customer feedback shows users love the offline mode, though they want faster search results on older phones.",
                        'hindi_explanation' => "पूरा पैराग्राफ सुनने के बाद मुख्य बात एक वाक्य में दोहराने की कोशिश करें।",
                    ],
                ],
            ],
        ];

        foreach ($catalog as $index => $item) {
            $slug = Str::slug($item['title']);
            $playlist = Playlist::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'description' => $item['description'],
                    'difficulty_level' => $item['difficulty'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );

            foreach ($item['episodes'] as $epIndex => $ep) {
                PlaylistEpisode::updateOrCreate(
                    [
                        'playlist_id' => $playlist->id,
                        'sequence_number' => $epIndex + 1,
                    ],
                    [
                        'title' => $ep['title'],
                        'description' => $ep['description'],
                        'audio_url' => $sampleAudioUrl,
                        'duration_seconds' => 15,
                        'transcript' => $ep['transcript'],
                        'hindi_explanation' => $ep['hindi_explanation'],
                        'difficulty_level' => $item['difficulty'],
                        'is_offline_allowed' => true,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
