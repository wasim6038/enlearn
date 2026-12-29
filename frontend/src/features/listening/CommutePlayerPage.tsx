import { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Play,
  Pause,
  RotateCcw,
  RotateCw,
  SkipBack,
  SkipForward,
  FileText,
  ArrowLeft,
  CheckCircle2,
} from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAudioStore } from '@/stores/audioStore';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, EpisodeDetailsPayload } from '@/types/api';

const SPEEDS = [0.75, 1, 1.25, 1.5];

function formatTime(sec: number): string {
  const s = Math.max(0, Math.floor(sec));
  const mins = Math.floor(s / 60);
  const rem = s % 60;
  return `${String(mins).padStart(2, '0')}:${String(rem).padStart(2, '0')}`;
}

export function CommutePlayerPage() {
  const [showTranscript, setShowTranscript] = useState(true);
  const currentEpisode = useAudioStore((s) => s.currentEpisode);
  const previousEpisodeId = useAudioStore((s) => s.previousEpisodeId);
  const nextEpisodeId = useAudioStore((s) => s.nextEpisodeId);
  const isPlaying = useAudioStore((s) => s.isPlaying);
  const currentTime = useAudioStore((s) => s.currentTime);
  const duration = useAudioStore((s) => s.duration);
  const playbackRate = useAudioStore((s) => s.playbackRate);
  const togglePlay = useAudioStore((s) => s.togglePlay);
  const seekBy = useAudioStore((s) => s.seekBy);
  const requestSeek = useAudioStore((s) => s.requestSeek);
  const setPlaybackRate = useAudioStore((s) => s.setPlaybackRate);
  const loadEpisode = useAudioStore((s) => s.loadEpisode);
  const addToast = useUiStore((s) => s.addToast);

  const switchEpisode = async (id: number | null) => {
    if (!id) return;
    const res = await apiRequest<ApiResponse<EpisodeDetailsPayload>>(`/episodes/${id}`);
    loadEpisode({
      episode: res.data.episode,
      previousEpisodeId: res.data.previous_episode_id,
      nextEpisodeId: res.data.next_episode_id,
      resumeSeconds: res.data.progress?.last_position_seconds ?? 0,
      autoPlay: true,
    });
  };

  const handleMarkCompleted = async () => {
    if (!currentEpisode) return;
    await apiRequest(`/episodes/${currentEpisode.id}/progress`, {
      method: 'POST',
      body: JSON.stringify({
        last_position_seconds: Math.round(duration || currentEpisode.duration_seconds),
        delta_seconds: Math.max(1, Math.round(currentTime)),
        is_completed: true,
      }),
    });
    addToast({ title: 'Episode marked completed', variant: 'success' });
    if (nextEpisodeId) {
      await switchEpisode(nextEpisodeId);
    }
  };

  if (!currentEpisode) {
    return (
      <div className="rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900">
        <h1 className="text-xl font-bold">Commute Player</h1>
        <p className="mt-2 text-sm text-zinc-600 dark:text-slate-400">
          Select an episode from Smart Listening to start your commute session.
        </p>
        <Link
          to="/listening"
          className="mt-5 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"
        >
          Browse Playlists
        </Link>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <div className="flex items-center justify-between">
        <Link
          to={currentEpisode.playlist ? `/listening/${currentEpisode.playlist.slug}` : '/listening'}
          className="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-600 hover:text-zinc-900 dark:text-slate-400 dark:hover:text-slate-100"
        >
          <ArrowLeft className="h-4 w-4" />
          <span>Back to Playlist</span>
        </Link>

        <button
          type="button"
          onClick={handleMarkCompleted}
          className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold hover:bg-zinc-50 dark:border-slate-700 dark:bg-slate-900"
        >
          <CheckCircle2 className="h-4 w-4 text-teal-600" />
          <span>Mark Complete</span>
        </button>
      </div>

      {/* Large Distraction-Free Player Card */}
      <div className="rounded-3xl border border-zinc-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 sm:p-8">
        <div className="text-center">
          <span className="inline-block rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800 dark:bg-teal-950/70 dark:text-teal-300">
            {currentEpisode.playlist?.category ?? 'Commute Audio'}
          </span>
          <h1 className="mt-3 text-xl font-bold sm:text-2xl">{currentEpisode.title}</h1>
          {currentEpisode.description && (
            <p className="mt-1 text-sm text-zinc-600 dark:text-slate-400">
              {currentEpisode.description}
            </p>
          )}
        </div>

        {/* Seek Bar */}
        <div className="mt-8 space-y-2">
          <input
            type="range"
            min={0}
            max={Math.max(1, duration || currentEpisode.duration_seconds)}
            value={Math.min(currentTime, duration || currentEpisode.duration_seconds)}
            onChange={(e) => requestSeek(Number(e.target.value))}
            aria-label="Audio seek position"
            className="h-2.5 w-full cursor-pointer accent-teal-700"
          />
          <div className="font-mono-num flex justify-between text-xs text-zinc-500 dark:text-slate-400">
            <span>{formatTime(currentTime)}</span>
            <span>{formatTime(duration || currentEpisode.duration_seconds)}</span>
          </div>
        </div>

        {/* Large Commute Controls */}
        <div className="mt-8 flex items-center justify-center gap-4 sm:gap-6">
          <button
            type="button"
            disabled={!previousEpisodeId}
            onClick={() => switchEpisode(previousEpisodeId)}
            aria-label="Previous episode"
            className="flex h-12 w-12 items-center justify-center rounded-full border border-zinc-200 text-zinc-700 hover:bg-zinc-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          >
            <SkipBack className="h-5 w-5" />
          </button>

          <button
            type="button"
            onClick={() => seekBy(-10)}
            aria-label="Rewind 10 seconds"
            className="flex h-14 w-14 flex-col items-center justify-center rounded-full border border-zinc-200 text-zinc-700 hover:bg-zinc-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          >
            <RotateCcw className="h-5 w-5" />
            <span className="font-mono-num text-[10px] font-bold">10s</span>
          </button>

          <button
            type="button"
            onClick={togglePlay}
            aria-label={isPlaying ? 'Pause' : 'Play'}
            className="flex h-20 w-20 items-center justify-center rounded-full bg-teal-700 text-white shadow-md hover:bg-teal-800 active:scale-95"
          >
            {isPlaying ? <Pause className="h-9 w-9" /> : <Play className="h-9 w-9 fill-current" />}
          </button>

          <button
            type="button"
            onClick={() => seekBy(10)}
            aria-label="Forward 10 seconds"
            className="flex h-14 w-14 flex-col items-center justify-center rounded-full border border-zinc-200 text-zinc-700 hover:bg-zinc-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          >
            <RotateCw className="h-5 w-5" />
            <span className="font-mono-num text-[10px] font-bold">10s</span>
          </button>

          <button
            type="button"
            disabled={!nextEpisodeId}
            onClick={() => switchEpisode(nextEpisodeId)}
            aria-label="Next episode"
            className="flex h-12 w-12 items-center justify-center rounded-full border border-zinc-200 text-zinc-700 hover:bg-zinc-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          >
            <SkipForward className="h-5 w-5" />
          </button>
        </div>

        {/* Speed & Transcript Toggle */}
        <div className="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-5 dark:border-slate-800">
          <div className="flex items-center gap-1.5">
            {SPEEDS.map((rate) => (
              <button
                key={rate}
                type="button"
                onClick={() => setPlaybackRate(rate)}
                className={`font-mono-num rounded-lg px-2.5 py-1 text-xs font-semibold ${
                  playbackRate === rate
                    ? 'bg-teal-700 text-white'
                    : 'bg-zinc-100 text-zinc-700 dark:bg-slate-800 dark:text-slate-300'
                }`}
              >
                {rate}x
              </button>
            ))}
          </div>

          <button
            type="button"
            onClick={() => setShowTranscript((v) => !v)}
            className="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-semibold dark:border-slate-700"
          >
            <FileText className="h-3.5 w-3.5" />
            <span>{showTranscript ? 'Hide Transcript' : 'Show Transcript'}</span>
          </button>
        </div>
      </div>

      {showTranscript && (
        <div className="space-y-4 rounded-2xl border border-zinc-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
          <div>
            <h2 className="text-xs font-bold uppercase tracking-wider text-zinc-500">Transcript</h2>
            <p className="mt-2 text-base leading-relaxed text-zinc-900 dark:text-slate-100">
              {currentEpisode.transcript}
            </p>
          </div>
          {currentEpisode.hindi_explanation && (
            <div className="border-t border-zinc-100 pt-4 dark:border-slate-800">
              <h2 className="text-xs font-bold uppercase tracking-wider text-teal-700 dark:text-teal-400">
                Hindi Explanation
              </h2>
              <p className="mt-2 text-sm leading-relaxed text-zinc-700 dark:text-slate-300">
                {currentEpisode.hindi_explanation}
              </p>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
