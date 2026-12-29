import { Link, useLocation } from 'react-router-dom';
import { Play, Pause, RotateCcw, RotateCw, Maximize2 } from 'lucide-react';
import { useAudioStore } from '@/stores/audioStore';

export function MiniPlayerBar() {
  const { pathname } = useLocation();
  const currentEpisode = useAudioStore((s) => s.currentEpisode);
  const isPlaying = useAudioStore((s) => s.isPlaying);
  const currentTime = useAudioStore((s) => s.currentTime);
  const duration = useAudioStore((s) => s.duration);
  const togglePlay = useAudioStore((s) => s.togglePlay);
  const seekBy = useAudioStore((s) => s.seekBy);

  if (!currentEpisode || pathname === '/commute-player') {
    return null;
  }

  const pct = duration > 0 ? Math.min(100, Math.round((currentTime / duration) * 100)) : 0;

  return (
    <div className="fixed inset-x-0 bottom-14 z-30 border-t border-zinc-200 bg-white/95 px-4 py-2.5 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 md:bottom-0 md:left-64">
      <div className="mx-auto flex max-w-5xl items-center justify-between gap-3">
        <Link to="/commute-player" className="min-w-0 flex-1">
          <p className="truncate text-sm font-semibold text-zinc-900 dark:text-slate-100">
            {currentEpisode.title}
          </p>
          <p className="truncate text-xs text-zinc-500 dark:text-slate-400">
            {currentEpisode.playlist?.category ?? 'Audio Lesson'} · {pct}%
          </p>
        </Link>

        <div className="flex items-center gap-1.5">
          <button
            type="button"
            onClick={() => seekBy(-10)}
            aria-label="Rewind 10 seconds"
            className="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 dark:text-slate-300 dark:hover:bg-slate-800"
          >
            <RotateCcw className="h-4 w-4" />
          </button>
          <button
            type="button"
            onClick={togglePlay}
            aria-label={isPlaying ? 'Pause' : 'Play'}
            className="flex h-9 w-9 items-center justify-center rounded-full bg-teal-700 text-white hover:bg-teal-800"
          >
            {isPlaying ? <Pause className="h-4 w-4" /> : <Play className="h-4 w-4 fill-current" />}
          </button>
          <button
            type="button"
            onClick={() => seekBy(10)}
            aria-label="Forward 10 seconds"
            className="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 dark:text-slate-300 dark:hover:bg-slate-800"
          >
            <RotateCw className="h-4 w-4" />
          </button>
          <Link
            to="/commute-player"
            aria-label="Open Commute Player"
            className="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 dark:text-slate-400 dark:hover:bg-slate-800"
          >
            <Maximize2 className="h-4 w-4" />
          </Link>
        </div>
      </div>
    </div>
  );
}
