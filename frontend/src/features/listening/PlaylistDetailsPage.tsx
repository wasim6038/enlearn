import { useQuery } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Lock, Play, RotateCw } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAudioStore } from '@/stores/audioStore';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, Episode, EpisodeDetailsPayload, PlaylistDetailsPayload } from '@/types/api';

export function PlaylistDetailsPage() {
  const { slug } = useParams<{ slug: string }>();
  const navigate = useNavigate();
  const loadEpisode = useAudioStore((s) => s.loadEpisode);
  const addToast = useUiStore((s) => s.addToast);

  const { data, isLoading } = useQuery({
    queryKey: ['playlist', slug],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<PlaylistDetailsPayload>>(`/playlists/${slug}`);
      return res.data;
    },
    enabled: Boolean(slug),
  });

  const handlePlayEpisode = async (ep: Episode) => {
    if (ep.is_locked) {
      addToast({
        title: 'Complete the previous episode first',
        description: 'Sequential progression keeps your learning structured.',
        variant: 'info',
      });
      return;
    }

    const res = await apiRequest<ApiResponse<EpisodeDetailsPayload>>(`/episodes/${ep.id}`);
    loadEpisode({
      episode: res.data.episode,
      previousEpisodeId: res.data.previous_episode_id,
      nextEpisodeId: res.data.next_episode_id,
      resumeSeconds: res.data.progress?.last_position_seconds ?? 0,
      autoPlay: true,
    });
    navigate('/commute-player');
  };

  if (isLoading || !data) {
    return <div className="h-64 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />;
  }

  return (
    <div className="space-y-6">
      <Link
        to="/listening"
        className="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-600 hover:text-zinc-900 dark:text-slate-400 dark:hover:text-slate-100"
      >
        <ArrowLeft className="h-4 w-4" />
        <span>All Playlists</span>
      </Link>

      <div className="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <span className="rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800 dark:bg-teal-950/70 dark:text-teal-300">
          {data.playlist.category}
        </span>
        <h1 className="mt-3 text-2xl font-bold">{data.playlist.title}</h1>
        {data.playlist.description && (
          <p className="mt-1 text-sm text-zinc-600 dark:text-slate-400">{data.playlist.description}</p>
        )}
      </div>

      <div className="space-y-3">
        {data.episodes.map((ep) => {
          const isCompleted = ep.progress?.is_completed ?? false;
          return (
            <div
              key={ep.id}
              className={`flex items-center justify-between gap-4 rounded-2xl border p-4 transition-colors ${
                ep.is_locked
                  ? 'border-zinc-200/70 bg-zinc-50/70 opacity-70 dark:border-slate-800/70 dark:bg-slate-900/40'
                  : 'border-zinc-200 bg-white dark:border-slate-800 dark:bg-slate-900'
              }`}
            >
              <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                  <span className="font-mono-num text-xs font-semibold text-zinc-500">
                    #{ep.sequence_number}
                  </span>
                  {isCompleted && <CheckCircle2 className="h-4 w-4 text-teal-600" />}
                  {ep.is_locked && <Lock className="h-4 w-4 text-zinc-400" />}
                </div>
                <h2 className="mt-1 truncate text-base font-semibold">{ep.title}</h2>
                {ep.description && (
                  <p className="mt-0.5 text-xs text-zinc-600 dark:text-slate-400">
                    {ep.description}
                  </p>
                )}
              </div>

              <button
                type="button"
                onClick={() => handlePlayEpisode(ep)}
                disabled={ep.is_locked}
                className={`inline-flex shrink-0 items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold ${
                  ep.is_locked
                    ? 'cursor-not-allowed bg-zinc-200 text-zinc-500 dark:bg-slate-800 dark:text-slate-500'
                    : 'bg-teal-700 text-white hover:bg-teal-800'
                }`}
              >
                {isCompleted ? (
                  <>
                    <RotateCw className="h-3.5 w-3.5" />
                    <span>Repeat</span>
                  </>
                ) : (
                  <>
                    <Play className="h-3.5 w-3.5 fill-current" />
                    <span>{ep.progress?.last_position_seconds ? 'Resume' : 'Play'}</span>
                  </>
                )}
              </button>
            </div>
          );
        })}
      </div>
    </div>
  );
}
