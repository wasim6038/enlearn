export type ThemePreference = 'light' | 'dark' | 'system';
export type DifficultyLevel = 'beginner' | 'intermediate' | 'advanced';
export type ExplanationLanguage = 'hi_en' | 'en';

export interface UserSettings {
  timezone: string;
  morning_session_time: string;
  evening_session_time: string;
  morning_reminder_offset_min: number;
  evening_reminder_offset_min: number;
  daily_vocab_target: number;
  daily_listening_minutes: number;
  daily_speaking_minutes: number;
  difficulty_level: DifficultyLevel;
  preferred_topics: string[];
  theme: ThemePreference;
  explanation_language: ExplanationLanguage;
  notifications_enabled: boolean;
}

export interface User {
  id: number;
  name: string;
  email: string;
  settings?: UserSettings;
  created_at?: string;
}

export interface AuthPayload {
  user: User;
  token: string;
}

export interface LearningTask {
  id: number;
  task_type: 'listening' | 'vocabulary' | 'sentence' | 'speaking' | 'revision';
  title: string;
  target_count: number;
  is_completed: boolean;
}

export interface DashboardData {
  today_progress: {
    percentage: number;
    completed_tasks: number;
    total_tasks: number;
  };
  daily_goal: {
    listening_minutes: number;
    vocab_target: number;
    speaking_minutes: number;
  };
  stats: {
    current_streak: number;
    longest_streak: number;
    total_vocabulary_learned: number;
    total_listening_minutes: number;
    speaking_practice_minutes: number;
  };
  tasks: LearningTask[];
  upcoming_session: {
    slot: 'morning' | 'evening';
    title: string;
    category: string;
    scheduled_time: string;
    starts_at_iso: string;
    status: 'upcoming' | 'scheduled';
  };
  recent_activities: Array<{
    id: number;
    title: string;
    type: string;
    completed_at: string | null;
  }>;
  weekly_chart: Array<{
    day: string;
    date: string;
    completed: number;
    total: number;
    minutes: number;
  }>;
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  total: number;
}

export interface ApiResponse<T> {
  data: T;
  meta?: PaginationMeta;
  message?: string;
}

export interface Playlist {
  id: number;
  title: string;
  slug: string;
  category: string;
  description: string | null;
  difficulty_level: DifficultyLevel;
  episodes_count: number;
  completed_episodes_count: number;
  next_episode_id: number | null;
}

export interface EpisodeProgress {
  last_position_seconds: number;
  completion_percentage: number;
  is_completed: boolean;
  play_count: number;
}

export interface Episode {
  id: number;
  playlist_id: number;
  sequence_number: number;
  title: string;
  description: string | null;
  audio_url: string;
  duration_seconds: number;
  transcript: string | null;
  hindi_explanation: string | null;
  difficulty_level: DifficultyLevel;
  is_offline_allowed: boolean;
  is_locked?: boolean;
  progress?: EpisodeProgress | null;
  playlist?: {
    id: number;
    title: string;
    slug: string;
    category: string;
  };
}

export interface PlaylistDetailsPayload {
  playlist: Playlist;
  next_episode_id: number | null;
  episodes: Episode[];
}

export interface EpisodeDetailsPayload {
  episode: Episode;
  previous_episode_id: number | null;
  next_episode_id: number | null;
  progress: EpisodeProgress | null;
}

export interface ListeningHistoryItem {
  id: number;
  episode_id: number;
  episode_title: string | null;
  playlist_title: string | null;
  playlist_slug: string | null;
  category: string | null;
  completion_percentage: number;
  is_completed: boolean;
  listened_seconds_total: number;
  updated_at: string | null;
}

export interface VocabularyItem {
  id: number;
  word: string;
  hindi_meaning: string;
  pronunciation_ipa: string | null;
  pronunciation_audio_url: string | null;
  part_of_speech: string;
  example_sentence: string;
  hindi_translation: string;
  synonyms: string[] | null;
  antonyms: string[] | null;
  office_usage: string | null;
  category: string;
  difficulty_level: DifficultyLevel;
  user_state?: {
    status: 'new' | 'learning' | 'learned' | 'mastered';
    is_favorite: boolean;
    lapses: number;
    next_review_at: string | null;
  };
}

export interface VocabularyStats {
  learned: number;
  remembered: number;
  forgotten: number;
  due: number;
}

export interface DueVocabularyItem {
  user_vocabulary_id: number;
  status: string;
  is_favorite: boolean;
  lapses: number;
  repetitions: number;
  interval_days: number;
  vocabulary: VocabularyItem;
}

export type SentenceExerciseType =
  | 'hi_to_en'
  | 'arrange_words'
  | 'fix_grammar'
  | 'fill_blank'
  | 'use_vocab'
  | 'upgrade_professional';

export interface SentenceExercise {
  id: number;
  exercise_type: SentenceExerciseType;
  difficulty_level: DifficultyLevel;
  prompt_text: string;
  original_sentence: string | null;
  word_bank: string[] | null;
  correct_sentence: string;
  hindi_explanation: string;
  grammar_explanation: string;
  alternative_expressions: string[] | null;
}

export interface SentenceSubmitResult {
  attempt_id: number;
  is_correct: boolean;
  correct_sentence: string;
  hindi_explanation: string;
  grammar_explanation: string;
  alternative_expressions: string[];
}

export interface LearningSessionItem {
  id: number;
  session_date: string;
  slot_type: 'morning' | 'evening' | 'custom';
  title: string;
  status: 'pending' | 'in_progress' | 'completed' | 'missed' | 'rescheduled';
  scheduled_at: string;
  completed_at: string | null;
  assigned_playlist?: {
    id: number;
    title: string;
    slug: string;
    category: string;
  } | null;
  assigned_episode?: {
    id: number;
    playlist_id: number;
    sequence_number: number;
    title: string;
    duration_seconds: number;
  } | null;
}

export interface NotificationLogItem {
  id: number;
  type: string;
  title: string;
  body: string;
  status: 'queued' | 'sent' | 'failed';
  error_message: string | null;
  sent_at: string | null;
  created_at: string;
}

export interface SpeakingTopic {
  slug: string;
  title: string;
  prompt: string;
  suggested_vocabulary: string[];
  example_sentences: string[];
}

export interface SpeakingRecordItem {
  id: number;
  topic_slug: string;
  topic_title: string;
  duration_seconds: number;
  transcript_text: string | null;
  recorded_at: string;
}

export interface AnalyticsPayload {
  summary: {
    total_listening_hours: number;
    total_vocabulary_learned: number;
    vocabulary_retention_pct: number;
    speaking_practice_minutes: number;
    completed_exercises: number;
    task_completion_pct: number;
    current_streak: number;
  };
  series: Array<{
    label: string;
    date: string;
    completed_tasks: number;
    total_tasks: number;
  }>;
  evaluations: Array<{
    id: number;
    period_type: 'weekly' | 'monthly';
    period_start: string;
    confidence_rating: number;
    fluency_rating: number;
    biggest_win: string | null;
    focus_next_period: string | null;
  }>;
}
