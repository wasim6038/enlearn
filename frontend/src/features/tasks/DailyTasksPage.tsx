import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { CheckCircle2, Circle } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, LearningTask } from '@/types/api';

export function DailyTasksPage() {
  const queryClient = useQueryClient();
  const addToast = useUiStore((s) => s.addToast);

  const { data: tasks = [], isLoading } = useQuery({
    queryKey: ['tasks-today'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<LearningTask[]>>('/tasks/today');
      return res.data;
    },
  });

  const completeMutation = useMutation({
    mutationFn: (taskId: number) =>
      apiRequest(`/tasks/${taskId}/complete`, { method: 'POST' }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['tasks-today'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      addToast({ title: 'Task completed!', variant: 'success' });
    },
  });

  const completed = tasks.filter((t) => t.is_completed).length;
  const pct = tasks.length > 0 ? Math.round((completed / tasks.length) * 100) : 0;

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Daily Tasks</h1>
        <p className="text-sm text-zinc-600 dark:text-slate-400">
          Your daily checklist generated from your learning goals.
        </p>
      </div>

      <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <div className="flex items-center justify-between text-sm font-semibold">
          <span>Today&apos;s Completion</span>
          <span className="font-mono-num text-teal-700 dark:text-teal-400">
            {completed}/{tasks.length} ({pct}%)
          </span>
        </div>
        <div className="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-slate-800">
          <div
            className="h-full rounded-full bg-teal-700 transition-all duration-300"
            style={{ width: `${pct}%` }}
          />
        </div>
      </div>

      {isLoading ? (
        <div className="h-48 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
      ) : (
        <div className="space-y-3">
          {tasks.map((task) => (
            <div
              key={task.id}
              className="flex items-center justify-between gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
            >
              <div className="flex items-center gap-3">
                {task.is_completed ? (
                  <CheckCircle2 className="h-5 w-5 shrink-0 text-teal-600" />
                ) : (
                  <Circle className="h-5 w-5 shrink-0 text-zinc-400" />
                )}
                <div>
                  <p
                    className={`text-sm font-semibold ${
                      task.is_completed ? 'text-zinc-400 line-through dark:text-slate-500' : ''
                    }`}
                  >
                    {task.title}
                  </p>
                  <p className="text-xs capitalize text-zinc-500">{task.task_type}</p>
                </div>
              </div>

              {!task.is_completed && (
                <button
                  type="button"
                  disabled={completeMutation.isPending}
                  onClick={() => completeMutation.mutate(task.id)}
                  className="rounded-xl bg-teal-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-teal-800"
                >
                  Complete
                </button>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
