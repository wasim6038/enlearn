import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, Send, AlertTriangle, CheckCircle2 } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, NotificationLogItem } from '@/types/api';

function urlBase64ToUint8Array(base64String: string): Uint8Array {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);
  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

export function NotificationSettingsPage() {
  const [busy, setBusy] = useState(false);
  const queryClient = useQueryClient();
  const addToast = useUiStore((s) => s.addToast);

  const keyQuery = useQuery({
    queryKey: ['vapid-key'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<{ public_key: string; is_subscribed: boolean }>>(
        '/notifications/vapid-public-key'
      );
      return res.data;
    },
  });

  const logsQuery = useQuery({
    queryKey: ['notification-logs'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<NotificationLogItem[]>>('/notifications/logs');
      return res.data;
    },
  });

  const testMutation = useMutation({
    mutationFn: () => apiRequest<ApiResponse<{ queued_count: number }>>('/notifications/test', { method: 'POST' }),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['notification-logs'] });
      addToast({ title: res.message ?? 'Test notification sent', variant: 'info' });
    },
  });

  const handleEnablePush = async () => {
    if (!('Notification' in window) || !('serviceWorker' in navigator)) {
      addToast({ title: 'Push notifications are not supported in this browser', variant: 'error' });
      return;
    }

    setBusy(true);
    try {
      const permission = await Notification.requestPermission();
      if (permission !== 'granted') {
        addToast({ title: 'Notification permission denied', variant: 'error' });
        return;
      }

      const publicKey = keyQuery.data?.public_key;
      if (!publicKey) {
        addToast({
          title: 'VAPID public key missing on server',
          description: 'Set VAPID_PUBLIC_KEY and VAPID_PRIVATE_KEY in backend/.env.',
          variant: 'error',
        });
        return;
      }

      const reg = await navigator.serviceWorker.ready;
      const subscription = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(publicKey) as unknown as BufferSource,
      });

      await apiRequest('/notifications/subscribe', {
        method: 'POST',
        body: JSON.stringify(subscription.toJSON()),
      });

      queryClient.invalidateQueries({ queryKey: ['vapid-key'] });
      addToast({ title: 'Device subscribed to push reminders', variant: 'success' });
    } catch {
      addToast({ title: 'Could not subscribe to push notifications', variant: 'error' });
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Push Notifications</h1>
        <p className="text-sm text-zinc-600 dark:text-slate-400">
          Morning (9:25 / 9:30 AM IST) & Evening (6:35 / 6:40 PM IST) commute reminders.
        </p>
      </div>

      <div className="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-xs text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
        <div className="flex items-start gap-2.5">
          <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
          <p>
            <strong>PWA Notification Note:</strong> Web Push delivery and exact timing depend on
            browser, OS battery optimization (e.g., Android Doze), and network availability. On
            iOS, install the app to your Home Screen first.
          </p>
        </div>
      </div>

      <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <div className="flex items-center gap-3">
          {keyQuery.data?.is_subscribed ? (
            <CheckCircle2 className="h-6 w-6 text-teal-600" />
          ) : (
            <Bell className="h-6 w-6 text-zinc-400" />
          )}
          <div>
            <p className="text-sm font-semibold">
              {keyQuery.data?.is_subscribed ? 'Push Reminders Active' : 'Push Reminders Not Enabled'}
            </p>
            <p className="text-xs text-zinc-500">
              Permission: {typeof Notification !== 'undefined' ? Notification.permission : 'unsupported'}
            </p>
          </div>
        </div>

        <div className="flex gap-2">
          <button
            type="button"
            disabled={busy}
            onClick={handleEnablePush}
            className="rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800 disabled:opacity-50"
          >
            Enable on This Device
          </button>
          <button
            type="button"
            disabled={testMutation.isPending}
            onClick={() => testMutation.mutate()}
            className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 px-4 py-2 text-xs font-semibold hover:bg-zinc-50 dark:border-slate-700"
          >
            <Send className="h-3.5 w-3.5" />
            <span>Send Test</span>
          </button>
        </div>
      </div>

      <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 className="text-base font-semibold">Notification History</h2>
        {(logsQuery.data ?? []).length === 0 ? (
          <p className="mt-2 text-sm text-zinc-500">No notification logs yet.</p>
        ) : (
          <ul className="mt-3 divide-y divide-zinc-100 dark:divide-slate-800">
            {(logsQuery.data ?? []).map((log) => (
              <li key={log.id} className="flex items-center justify-between gap-4 py-2.5 text-sm">
                <div className="min-w-0">
                  <p className="truncate font-medium">{log.title}</p>
                  <p className="truncate text-xs text-zinc-500">{log.body}</p>
                </div>
                <span className="shrink-0 rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-semibold capitalize dark:bg-slate-800">
                  {log.status}
                </span>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
}
