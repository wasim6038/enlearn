import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
} from 'recharts';
import { apiRequest } from '@/lib/api';
import { useUiStore } from '@/stores/uiStore';
import type { AnalyticsPayload, ApiResponse } from '@/types/api';

export function ProgressAnalyticsPage() {
  const [period, setPeriod] = useState<'weekly' | 'monthly'>('weekly');
  const [confidence, setConfidence] = useState(4);
  const [fluency, setFluency] = useState(3);
  const [biggestWin, setBiggestWin] = useState('');
  const [nextFocus, setNextFocus] = useState('');

  const queryClient = useQueryClient();
  const addToast = useUiStore((s) => s.addToast);

  const { data, isLoading } = useQuery({
    queryKey: ['analytics', period],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<AnalyticsPayload>>(`/analytics/${period}`);
      return res.data;
    },
  });

  const evalMutation = useMutation({
    mutationFn: () =>
      apiRequest('/analytics/evaluations', {
        method: 'POST',
        body: JSON.stringify({
          period_type: period,
          confidence_rating: confidence,
          fluency_rating: fluency,
          biggest_win: biggestWin.trim() || undefined,
          focus_next_period: nextFocus.trim() || undefined,
        }),
      }),
    onSuccess: () => {
      setBiggestWin('');
      setNextFocus('');
      queryClient.invalidateQueries({ queryKey: ['analytics'] });
      addToast({ title: 'Self-evaluation saved', variant: 'success' });
    },
  });

  return (
    <div className="space-y-6">
      <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Progress & Analytics</h1>
          <p className="text-sm text-zinc-600 dark:text-slate-400">
            Track listening hours, vocabulary retention, speaking minutes, and self-evaluations.
          </p>
        </div>

        <div className="flex rounded-xl bg-zinc-100 p-1 dark:bg-slate-800">
          {(['weekly', 'monthly'] as const).map((p) => (
            <button
              key={p}
              type="button"
              onClick={() => setPeriod(p)}
              className={`rounded-lg px-4 py-1.5 text-sm font-medium capitalize ${
                period === p
                  ? 'bg-white text-zinc-900 shadow-xs dark:bg-slate-900 dark:text-slate-100'
                  : 'text-zinc-600 dark:text-slate-400'
              }`}
            >
              {p}
            </button>
          ))}
        </div>
      </div>

      {isLoading || !data ? (
        <div className="h-72 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
      ) : (
        <>
          <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <MetricBox label="Listening" value={`${data.summary.total_listening_hours}h`} />
            <MetricBox label="Vocab Learned" value={`${data.summary.total_vocabulary_learned}`} />
            <MetricBox label="Retention" value={`${data.summary.vocabulary_retention_pct}%`} />
            <MetricBox label="Speaking" value={`${data.summary.speaking_practice_minutes}m`} />
            <MetricBox label="Exercises" value={`${data.summary.completed_exercises}`} />
            <MetricBox label="Task Rate" value={`${data.summary.task_completion_pct}%`} />
          </div>

          <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h2 className="mb-4 text-base font-semibold capitalize">{period} Task Completion</h2>
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={data.series}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#e4e4e7" />
                  <XAxis dataKey="label" tick={{ fontSize: 12 }} axisLine={false} tickLine={false} />
                  <YAxis tick={{ fontSize: 12 }} axisLine={false} tickLine={false} width={28} />
                  <Tooltip />
                  <Area
                    type="monotone"
                    dataKey="completed_tasks"
                    stroke="#0f766e"
                    fill="#0f766e"
                    fillOpacity={0.15}
                  />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          </div>

          <div className="grid gap-6 lg:grid-cols-2">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                evalMutation.mutate();
              }}
              className="space-y-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
              <h2 className="text-base font-semibold capitalize">{period} Self-Evaluation</h2>
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label htmlFor="conf-rating" className="block text-xs font-medium">
                    Confidence (1–5)
                  </label>
                  <input
                    id="conf-rating"
                    type="number"
                    min={1}
                    max={5}
                    value={confidence}
                    onChange={(e) => setConfidence(Number(e.target.value))}
                    className="mt-1 w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                  />
                </div>
                <div>
                  <label htmlFor="flu-rating" className="block text-xs font-medium">
                    Fluency (1–5)
                  </label>
                  <input
                    id="flu-rating"
                    type="number"
                    min={1}
                    max={5}
                    value={fluency}
                    onChange={(e) => setFluency(Number(e.target.value))}
                    className="mt-1 w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                  />
                </div>
              </div>
              <div>
                <label htmlFor="win" className="block text-xs font-medium">
                  Biggest Win
                </label>
                <input
                  id="win"
                  type="text"
                  value={biggestWin}
                  onChange={(e) => setBiggestWin(e.target.value)}
                  placeholder="e.g., Explained my project clearly in standup"
                  className="mt-1 w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                />
              </div>
              <div>
                <label htmlFor="next-focus" className="block text-xs font-medium">
                  Next Focus Area
                </label>
                <input
                  id="next-focus"
                  type="text"
                  value={nextFocus}
                  onChange={(e) => setNextFocus(e.target.value)}
                  placeholder="e.g., Practice polite disagreement phrases"
                  className="mt-1 w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                />
              </div>
              <button
                type="submit"
                disabled={evalMutation.isPending}
                className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
              >
                Save Evaluation
              </button>
            </form>

            <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
              <h2 className="text-base font-semibold">Past Evaluations</h2>
              {data.evaluations.length === 0 ? (
                <p className="mt-2 text-sm text-zinc-500">No self-evaluations logged yet.</p>
              ) : (
                <ul className="mt-3 space-y-3">
                  {data.evaluations.map((ev) => (
                    <li
                      key={ev.id}
                      className="rounded-xl border border-zinc-100 p-3 text-sm dark:border-slate-800"
                    >
                      <div className="flex items-center justify-between text-xs font-semibold">
                        <span className="capitalize">{ev.period_type}</span>
                        <span className="font-mono-num text-teal-700 dark:text-teal-400">
                          Confidence {ev.confidence_rating}/5 · Fluency {ev.fluency_rating}/5
                        </span>
                      </div>
                      {ev.biggest_win && <p className="mt-1 text-xs">{ev.biggest_win}</p>}
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </>
      )}
    </div>
  );
}

function MetricBox({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border border-zinc-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
      <p className="text-xs text-zinc-500 dark:text-slate-400">{label}</p>
      <p className="font-mono-num mt-1 text-xl font-bold">{value}</p>
    </div>
  );
}
