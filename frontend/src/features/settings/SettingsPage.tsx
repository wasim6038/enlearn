import { useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Loader2, Save } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, UserSettings } from '@/types/api';

export function SettingsPage() {
  const queryClient = useQueryClient();
  const setTheme = useUiStore((s) => s.setTheme);
  const addToast = useUiStore((s) => s.addToast);

  const { data: settings, isLoading } = useQuery({
    queryKey: ['settings'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<UserSettings>>('/settings');
      return res.data;
    },
  });

  const form = useForm<UserSettings>();

  useEffect(() => {
    if (settings) {
      form.reset(settings);
    }
  }, [settings, form]);

  const mutation = useMutation({
    mutationFn: (payload: Partial<UserSettings>) =>
      apiRequest<ApiResponse<UserSettings>>('/settings', {
        method: 'PUT',
        body: JSON.stringify(payload),
      }),
    onSuccess: (res) => {
      queryClient.setQueryData(['settings'], res.data);
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      setTheme(res.data.theme);
      addToast({ title: 'Settings saved', variant: 'success' });
    },
    onError: () => {
      addToast({ title: 'Failed to save settings', variant: 'error' });
    },
  });

  if (isLoading) {
    return (
      <div className="space-y-4 animate-pulse">
        <div className="h-10 w-48 rounded-lg bg-zinc-200 dark:bg-slate-800" />
        <div className="h-72 rounded-2xl bg-zinc-200 dark:bg-slate-800" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Learning Settings</h1>
        <p className="text-sm text-zinc-600 dark:text-slate-400">
          Configure your commute schedule, daily goals, and display preferences.
        </p>
      </div>

      <form
        onSubmit={form.handleSubmit((values) => mutation.mutate(values))}
        className="space-y-6 rounded-2xl border border-zinc-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900"
      >
        <div className="grid gap-5 sm:grid-cols-2">
          <div>
            <label htmlFor="morning-time" className="block text-sm font-medium">
              Morning Session (IST)
            </label>
            <input
              id="morning-time"
              type="time"
              {...form.register('morning_session_time')}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label htmlFor="evening-time" className="block text-sm font-medium">
              Evening Session (IST)
            </label>
            <input
              id="evening-time"
              type="time"
              {...form.register('evening_session_time')}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label htmlFor="vocab-target" className="block text-sm font-medium">
              Daily Vocabulary Target (words)
            </label>
            <input
              id="vocab-target"
              type="number"
              min={1}
              max={100}
              {...form.register('daily_vocab_target', { valueAsNumber: true })}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label htmlFor="listening-mins" className="block text-sm font-medium">
              Daily Listening Goal (minutes)
            </label>
            <input
              id="listening-mins"
              type="number"
              min={5}
              max={180}
              {...form.register('daily_listening_minutes', { valueAsNumber: true })}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label htmlFor="speaking-mins" className="block text-sm font-medium">
              Daily Speaking Goal (minutes)
            </label>
            <input
              id="speaking-mins"
              type="number"
              min={1}
              max={120}
              {...form.register('daily_speaking_minutes', { valueAsNumber: true })}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label htmlFor="difficulty" className="block text-sm font-medium">
              Difficulty Level
            </label>
            <select
              id="difficulty"
              {...form.register('difficulty_level')}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="beginner">Beginner</option>
              <option value="intermediate">Intermediate</option>
              <option value="advanced">Advanced</option>
            </select>
          </div>

          <div>
            <label htmlFor="theme" className="block text-sm font-medium">
              Theme
            </label>
            <select
              id="theme"
              {...form.register('theme')}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="system">System</option>
              <option value="light">Light</option>
              <option value="dark">Dark</option>
            </select>
          </div>

          <div>
            <label htmlFor="lang-mode" className="block text-sm font-medium">
              Explanations Language
            </label>
            <select
              id="lang-mode"
              {...form.register('explanation_language')}
              className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="hi_en">Hindi + English</option>
              <option value="en">English Only</option>
            </select>
          </div>
        </div>

        <label className="flex items-center gap-3 text-sm font-medium">
          <input
            type="checkbox"
            {...form.register('notifications_enabled')}
            className="h-4 w-4 rounded border-zinc-300 text-teal-700 focus:ring-teal-600"
          />
          <span>Enable commute session reminders</span>
        </label>

        <div className="flex justify-end">
          <button
            type="submit"
            disabled={mutation.isPending}
            className="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60"
          >
            {mutation.isPending ? (
              <Loader2 className="h-4 w-4 animate-spin" />
            ) : (
              <Save className="h-4 w-4" />
            )}
            <span>Save Changes</span>
          </button>
        </div>
      </form>
    </div>
  );
}
