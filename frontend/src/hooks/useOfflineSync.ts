import { useCallback, useEffect, useState } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';
import { clearOfflineOutbox, getOfflineOutbox } from '@/lib/offlineDb';
import { useAuthStore } from '@/stores/authStore';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse } from '@/types/api';

export function useOfflineSync() {
  const [isOnline, setIsOnline] = useState(
    typeof navigator !== 'undefined' ? navigator.onLine : true
  );
  const token = useAuthStore((s) => s.token);
  const addToast = useUiStore((s) => s.addToast);
  const queryClient = useQueryClient();

  const flushOutbox = useCallback(async () => {
    if (!token || !navigator.onLine) return;
    const pending = await getOfflineOutbox();
    if (pending.length === 0) return;

    try {
      const res = await apiRequest<ApiResponse<{ applied: number; skipped: number }>>('/sync', {
        method: 'POST',
        body: JSON.stringify({
          mutations: pending.map((m) => ({ type: m.type, payload: m.payload })),
        }),
      });

      const ids = pending.map((m) => m.id).filter((id): id is number => typeof id === 'number');
      await clearOfflineOutbox(ids);

      if (res.data.applied > 0) {
        queryClient.invalidateQueries();
        addToast({
          title: `Synced ${res.data.applied} offline update(s)`,
          variant: 'success',
        });
      }
    } catch {
      // Keep items in outbox for next reconnect
    }
  }, [token, queryClient, addToast]);

  useEffect(() => {
    const onOnline = () => {
      setIsOnline(true);
      flushOutbox();
    };
    const onOffline = () => setIsOnline(false);

    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);

    if (navigator.onLine) {
      flushOutbox();
    }

    return () => {
      window.removeEventListener('online', onOnline);
      window.removeEventListener('offline', onOffline);
    };
  }, [flushOutbox]);

  return { isOnline, flushOutbox };
}
