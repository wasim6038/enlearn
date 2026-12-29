import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from 'react-router-dom';
import { Calendar, Clock, Play, CheckCircle2, Bell } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAudioStore } from '@/stores/audioStore';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, EpisodeDetailsPayload, LearningSessionItem } from '@/types/api';

export function LearningCalendarPage() {
  const [rescheduleId, setRescheduleId] = useState<number | null>(null);
  const [newTime, setNewTime] = useState('09:30');
  const queryClient = useQueryClient();
  const navigate = useNavigate();
  const loadEpisode = useAudioStore((s) => s.loadEpisode);
  const addToast = useUiStore((s) => s.addToast);

  const { data: sessions = [], isLoading } = useQuery({
    queryKey: ['sessions-today'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<LearningSessionItem[]>>('/sessions/today');
      return res.data;
    },
  });

  const rescheduleMutation = useMutation({
    mutationFn: ({ id, start_time }: { id: number; start_time: string }) =>
      apiRequest(`/sessions/${id}/reschedule`, {
        method: 'POST',
        body: JSON.stringify({ start_time }),
      }),
    onSuccess: () => {
      setRescheduleId(null);
      queryClient.invalidateQueries({ queryKey: ['sessions-today'] });
      addToast({ title: 'Session rescheduled', variant: 'success' });
    },
  });

  const completeMutation = useMutation({
    mutationFn: (id: number) => apiRequest(`/sessions/${id}/complete`, { method: 'POST' }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['sessions-today'] });
      addToast({ title: 'Session marked completed', variant: 'success' });
    },
  });

  const startSession = async (episodeId?: number) => {
    if (!episodeId) {
      navigate('/listening');
      return;
    }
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
    <div className="mx-auto max-w-3xl space-y-6">
      <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Daily Schedule</h1>
          <p className="text-sm text-zinc-600 dark:text-slate-400">
            Automatic morning (9:30 AM IST) & evening (6:40 PM IST) commute sessions.
          </p>
        </div>

        <Link
          to="/settings/notifications"
          className="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2 text-sm font-semibold hover:bg-zinc-50 dark:border-slate-700 dark:bg-slate-900"
        >
          <Bell className="h-4 w-4 text-teal-700 dark:text-teal-400" />
          <span>Reminders</span>
        </Link>
      </div>

      {isLoading ? (
        <div className="space-y-4">
          <div className="h-36 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
          <div className="h-36 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
        </div>
      ) : (
        <div className="space-y-4">
          {sessions.map((session) => (
            <div
              key={session.id}
              className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
              <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                  <div className="flex items-center gap-2">
                    <span className="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold capitalize text-teal-800 dark:bg-teal-950/70 dark:text-teal-300">
                      <Calendar className="h-3 w-3" />
                      {session.slot_type}
                    </span>
                    <span className="font-mono-num inline-flex items-center gap-1 text-xs text-zinc-500">
                      <Clock className="h-3 w-3" />
                      {new Date(session.scheduled_at).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit',
                      })}
                    </span>
                    <span className="rounded-md bg-zinc-100 px-2 py-0.5 text-[11px] font-medium capitalize text-zinc-600 dark:bg-slate-800 dark:text-slate-300">
                      {session.status}
                    </span>
                  </div>

                  <h2 className="mt-2 text-lg font-bold">{session.title}</h2>
                  {session.assigned_episode && (
                    <p className="mt-1 text-xs text-zinc-600 dark:text-slate-400">
                      Assigned: {session.assigned_playlist?.title} — {session.assigned_episode.title}
                    </p>
                  )}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  {session.status !== 'completed' && (
                    <>
                      <button
                        type="button"
                        onClick={() => {
                          setRescheduleId(rescheduleId === session.id ? null : session.id);
                        }}
                        className="rounded-xl border border-zinc-200 px-3 py-2 text-xs font-semibold hover:bg-zinc-50 dark:border-slate-700"
                      >
                        Reschedule
                      </button>
                      <button
                        type="button"
                        onClick={() => completeMutation.mutate(session.id)}
                        className="inline-flex items-center gap-1 rounded-xl border border-zinc-200 px-3 py-2 text-xs font-semibold hover:bg-zinc-50 dark:border-slate-700"
                      >
                        <CheckCircle2 className="h-3.5 w-3.5 text-teal-600" />
                        <span>Done</span>
                      </button>
                      <button
                        type="button"
                        onClick={() => startSession(session.assigned_episode?.id)}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800"
                      >
                        <Play className="h-3.5 w-3.5 fill-current" />
                        <span>Start</span>
                      </button>
                    </>
                  )}
                </div>
              </div>

              {rescheduleId === session.id && (
                <div className="mt-4 flex items-center gap-2 border-t border-zinc-100 pt-4 dark:border-slate-800">
                  <input
                    type="time"
                    value={newTime}
                    onChange={(e) => setNewTime(e.target.value)}
                    className="rounded-xl border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
                  />
                  <button
                    type="button"
                    onClick={() =>
                      rescheduleMutation.mutate({ id: session.id, start_time: newTime })
                    }
                    className="rounded-xl bg-teal-700 px-4 py-1.5 text-xs font-semibold text-white hover:bg-teal-800"
                  >
                    Save Time
                  </button>
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
