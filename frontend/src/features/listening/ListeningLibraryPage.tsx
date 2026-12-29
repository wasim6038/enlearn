import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Link, useNavigate } from 'react-router-dom';
import { Headphones, Play, ChevronRight, History } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { PaginationControls } from '@/components/PaginationControls';
import { useAudioStore } from '@/stores/audioStore';
import type {
  ApiResponse,
  EpisodeDetailsPayload,
  ListeningHistoryItem,
  Playlist,
} from '@/types/api';

interface PlaylistsPayload {
  categories: string[];
  playlists: Playlist[];
}

export function ListeningLibraryPage() {
  const [selectedCategory, setSelectedCategory] = useState<string>('');
  const [tab, setTab] = useState<'playlists' | 'history'>('playlists');
  const [historyPage, setHistoryPage] = useState(1);
  const loadEpisode = useAudioStore((s) => s.loadEpisode);
  const navigate = useNavigate();

  const playlistsQuery = useQuery({
    queryKey: ['playlists', selectedCategory],
    queryFn: async () => {
      const qs = selectedCategory ? `?category=${encodeURIComponent(selectedCategory)}` : '';
      const res = await apiRequest<ApiResponse<PlaylistsPayload>>(`/playlists${qs}`);
      return res.data;
    },
  });

  const historyQuery = useQuery({
    queryKey: ['listening-history', historyPage],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<ListeningHistoryItem[]>>(
        `/listening/history?page=${historyPage}`
      );
      return res;
    },
    enabled: tab === 'history',
  });

  const handlePlayNext = async (episodeId: number | null) => {
    if (!episodeId) return;
    const res = await apiRequest<ApiResponse<EpisodeDetailsPayload>>(`/episodes/${episodeId}`);
    loadEpisode({
      episode: res.data.episode,
      previousEpisodeId: res.data.previous_episode_id,
      nextEpisodeId: res.data.next_episode_id,
      resumeSeconds: res.data.progress?.last_position_seconds ?? 0,
      autoPlay: true,
    });
    navigate('/commute-player');
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Smart Listening</h1>
          <p className="text-sm text-zinc-600 dark:text-slate-400">
            Sequential audio playlists built for your daily commute.
          </p>
        </div>

        <div className="flex rounded-xl bg-zinc-100 p-1 dark:bg-slate-800">
          <button
            type="button"
            onClick={() => setTab('playlists')}
            className={`flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-medium ${
              tab === 'playlists'
                ? 'bg-white text-zinc-900 shadow-xs dark:bg-slate-900 dark:text-slate-100'
                : 'text-zinc-600 dark:text-slate-400'
            }`}
          >
            <Headphones className="h-4 w-4" />
            <span>Playlists</span>
          </button>
          <button
            type="button"
            onClick={() => setTab('history')}
            className={`flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-medium ${
              tab === 'history'
                ? 'bg-white text-zinc-900 shadow-xs dark:bg-slate-900 dark:text-slate-100'
                : 'text-zinc-600 dark:text-slate-400'
            }`}
          >
            <History className="h-4 w-4" />
            <span>History</span>
          </button>
        </div>
      </div>

      {tab === 'playlists' && (
        <>
          <div className="flex gap-2 overflow-x-auto pb-2">
            <button
              type="button"
              onClick={() => setSelectedCategory('')}
              className={`shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors ${
                selectedCategory === ''
                  ? 'bg-teal-700 text-white'
                  : 'border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300'
              }`}
            >
              All Categories
            </button>
            {(playlistsQuery.data?.categories ?? []).map((cat) => (
              <button
                key={cat}
                type="button"
                onClick={() => setSelectedCategory(cat)}
                className={`shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors ${
                  selectedCategory === cat
                    ? 'bg-teal-700 text-white'
                    : 'border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300'
                }`}
              >
                {cat}
              </button>
            ))}
          </div>

          {playlistsQuery.isLoading ? (
            <div className="grid gap-4 sm:grid-cols-2">
              {[1, 2, 3, 4].map((i) => (
                <div key={i} className="h-40 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
              ))}
            </div>
          ) : (
            <div className="grid gap-4 sm:grid-cols-2">
              {(playlistsQuery.data?.playlists ?? []).map((pl) => (
                <div
                  key={pl.id}
                  className="flex flex-col justify-between rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                  <div>
                    <div className="flex items-center justify-between gap-2">
                      <span className="rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800 dark:bg-teal-950/70 dark:text-teal-300">
                        {pl.category}
                      </span>
                      <span className="text-xs capitalize text-zinc-500 dark:text-slate-400">
                        {pl.difficulty_level}
                      </span>
                    </div>
                    <h2 className="mt-3 text-base font-bold">{pl.title}</h2>
                    {pl.description && (
                      <p className="mt-1 text-xs text-zinc-600 dark:text-slate-400">
                        {pl.description}
                      </p>
                    )}
                  </div>

                  <div className="mt-5 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-slate-800">
                    <span className="font-mono-num text-xs text-zinc-500 dark:text-slate-400">
                      {pl.completed_episodes_count}/{pl.episodes_count} completed
                    </span>
                    <div className="flex items-center gap-2">
                      <Link
                        to={`/listening/${pl.slug}`}
                        className="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:text-slate-300 dark:hover:bg-slate-800"
                      >
                        <span>Episodes</span>
                        <ChevronRight className="h-3.5 w-3.5" />
                      </Link>
                      {pl.next_episode_id && (
                        <button
                          type="button"
                          onClick={() => handlePlayNext(pl.next_episode_id)}
                          className="inline-flex items-center gap-1.5 rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800"
                        >
                          <Play className="h-3.5 w-3.5 fill-current" />
                          <span>Listen</span>
                        </button>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </>
      )}

      {tab === 'history' && (
        <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
          {historyQuery.isLoading ? (
            <div className="h-32 animate-pulse rounded-xl bg-zinc-200 dark:bg-slate-800" />
          ) : (historyQuery.data?.data ?? []).length === 0 ? (
            <p className="text-sm text-zinc-500 dark:text-slate-400">
              No listening history yet. Start any playlist episode to track progress.
            </p>
          ) : (
            <>
              <ul className="divide-y divide-zinc-100 dark:divide-slate-800">
                {(historyQuery.data?.data ?? []).map((item) => (
                  <li key={item.id} className="flex items-center justify-between gap-4 py-3">
                    <div className="min-w-0">
                      <p className="truncate text-sm font-semibold">{item.episode_title}</p>
                      <p className="truncate text-xs text-zinc-500 dark:text-slate-400">
                        {item.playlist_title} · {item.category}
                      </p>
                    </div>
                    <div className="shrink-0 text-right">
                      <span className="font-mono-num text-xs font-semibold text-teal-700 dark:text-teal-400">
                        {item.is_completed ? 'Completed' : `${item.completion_percentage}%`}
                      </span>
                    </div>
                  </li>
                ))}
              </ul>
              <PaginationControls meta={historyQuery.data?.meta} onPageChange={setHistoryPage} />
            </>
          )}
        </div>
      )}
    </div>
  );
}
