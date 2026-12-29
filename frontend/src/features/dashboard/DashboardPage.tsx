import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import {
  Play,
  Flame,
  BookOpen,
  Headphones,
  Mic,
  CheckCircle2,
  Circle,
  Clock,
  RefreshCw,
} from 'lucide-react';
import {
  ResponsiveContainer,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
} from 'recharts';
import { apiRequest } from '@/lib/api';
import { getCachedDashboard, saveCachedDashboard } from '@/lib/offlineDb';
import { DashboardSkeleton } from '@/components/DashboardSkeleton';
import type { ApiResponse, DashboardData } from '@/types/api';

export function DashboardPage() {
  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => {
      try {
        const res = await apiRequest<ApiResponse<DashboardData>>('/dashboard');
        await saveCachedDashboard(res.data);
        return res.data;
      } catch (err) {
        const cached = await getCachedDashboard();
        if (cached) return cached;
        throw err;
      }
    },
  });

  if (isLoading) {
    return <DashboardSkeleton />;
  }

  if (isError || !data) {
    return (
      <div className="rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900">
        <h2 className="text-lg font-semibold">Unable to load your daily plan</h2>
        <p className="mt-1 text-sm text-zinc-600 dark:text-slate-400">
          Check your API connection and try again.
        </p>
        <button
          type="button"
          onClick={() => refetch()}
          className="mt-4 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
        >
          <RefreshCw className="h-4 w-4" />
          <span>Retry</span>
        </button>
      </div>
    );
  }

  return (
    <motion.div
      initial={{ opacity: 0, y: 8 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.2 }}
      className="space-y-6"
    >
      {/* Hero Progress & Start Learning Card */}
      <section className="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div className="flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
          <div className="space-y-2">
            <div className="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800 dark:bg-teal-950/70 dark:text-teal-300">
              <Clock className="h-3.5 w-3.5" />
              <span>
                Next: {data.upcoming_session.title} · {data.upcoming_session.scheduled_time} IST
              </span>
            </div>
            <h1 className="text-2xl font-bold tracking-tight">Today&apos;s English Plan</h1>
            <p className="text-sm text-zinc-600 dark:text-slate-400">
              Goal: {data.daily_goal.listening_minutes}m listening · {data.daily_goal.vocab_target} words ·{' '}
              {data.daily_goal.speaking_minutes}m speaking
            </p>
          </div>

          <Link
            to="/listening"
            className="inline-flex shrink-0 items-center justify-center gap-2.5 rounded-xl bg-teal-700 px-6 py-3.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-teal-800"
          >
            <Play className="h-4 w-4 fill-current" />
            <span>Start Learning</span>
          </Link>
        </div>

        <div className="mt-6">
          <div className="flex items-center justify-between text-xs font-medium">
            <span className="text-zinc-600 dark:text-slate-400">
              Daily Progress ({data.today_progress.completed_tasks} of {data.today_progress.total_tasks} tasks)
            </span>
            <span className="font-mono-num font-semibold text-teal-700 dark:text-teal-400">
              {data.today_progress.percentage}%
            </span>
          </div>
          <div className="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-slate-800">
            <div
              className="h-full rounded-full bg-teal-700 transition-all duration-300 dark:bg-teal-500"
              style={{ width: `${data.today_progress.percentage}%` }}
            />
          </div>
        </div>
      </section>

      {/* Key Metrics */}
      <section className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard
          label="Learning Streak"
          value={`${data.stats.current_streak}d`}
          sub={`Best: ${data.stats.longest_streak}d`}
          icon={<Flame className="h-4 w-4 text-amber-600" />}
        />
        <StatCard
          label="Vocabulary Learned"
          value={`${data.stats.total_vocabulary_learned}`}
          sub={`Target: ${data.daily_goal.vocab_target}/day`}
          icon={<BookOpen className="h-4 w-4 text-teal-700 dark:text-teal-400" />}
        />
        <StatCard
          label="Listening Time"
          value={`${data.stats.total_listening_minutes}m`}
          sub={`Goal: ${data.daily_goal.listening_minutes}m/day`}
          icon={<Headphones className="h-4 w-4 text-sky-600" />}
        />
        <StatCard
          label="Speaking Practice"
          value={`${data.stats.speaking_practice_minutes}m`}
          sub={`Goal: ${data.daily_goal.speaking_minutes}m/day`}
          icon={<Mic className="h-4 w-4 text-indigo-600" />}
        />
      </section>

      {/* Weekly Chart + Today's Tasks */}
      <section className="grid gap-6 lg:grid-cols-3">
        <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-base font-semibold">Weekly Consistency</h2>
            <span className="text-xs text-zinc-500 dark:text-slate-400">Last 7 days (minutes)</span>
          </div>
          <div className="h-56 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={data.weekly_chart}>
                <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#e4e4e7" />
                <XAxis dataKey="day" tick={{ fontSize: 12 }} axisLine={false} tickLine={false} />
                <YAxis tick={{ fontSize: 12 }} axisLine={false} tickLine={false} width={32} />
                <Tooltip />
                <Bar dataKey="minutes" fill="#0f766e" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
          <h2 className="text-base font-semibold">Today&apos;s Checklist</h2>
          {data.tasks.length === 0 ? (
            <p className="mt-4 text-sm text-zinc-500 dark:text-slate-400">
              No tasks scheduled for today yet.
            </p>
          ) : (
            <ul className="mt-4 space-y-3">
              {data.tasks.map((task) => (
                <li
                  key={task.id}
                  className="flex items-start gap-3 rounded-xl border border-zinc-100 p-3 dark:border-slate-800"
                >
                  {task.is_completed ? (
                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-teal-600" />
                  ) : (
                    <Circle className="mt-0.5 h-4 w-4 shrink-0 text-zinc-400" />
                  )}
                  <span
                    className={`text-sm ${
                      task.is_completed
                        ? 'text-zinc-400 line-through dark:text-slate-500'
                        : 'text-zinc-800 dark:text-slate-200'
                    }`}
                  >
                    {task.title}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>

      {/* Recent Activities */}
      <section className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 className="text-base font-semibold">Recent Activity</h2>
        {data.recent_activities.length === 0 ? (
          <p className="mt-2 text-sm text-zinc-500 dark:text-slate-400">
            Complete your first daily task or listening episode to see activity history here.
          </p>
        ) : (
          <ul className="mt-3 divide-y divide-zinc-100 dark:divide-slate-800">
            {data.recent_activities.map((activity) => (
              <li key={activity.id} className="flex items-center justify-between py-2.5 text-sm">
                <span>{activity.title}</span>
                <span className="font-mono-num text-xs text-zinc-500 dark:text-slate-400">
                  {activity.completed_at
                    ? new Date(activity.completed_at).toLocaleDateString()
                    : ''}
                </span>
              </li>
            ))}
          </ul>
        )}
      </section>
    </motion.div>
  );
}

function StatCard({
  label,
  value,
  sub,
  icon,
}: {
  label: string;
  value: string;
  sub: string;
  icon: React.ReactNode;
}) {
  return (
    <div className="rounded-xl border border-zinc-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <div className="flex items-center justify-between">
        <span className="text-xs font-medium text-zinc-500 dark:text-slate-400">{label}</span>
        {icon}
      </div>
      <p className="font-mono-num mt-2 text-2xl font-bold">{value}</p>
      <p className="mt-0.5 text-xs text-zinc-500 dark:text-slate-400">{sub}</p>
    </div>
  );
}
