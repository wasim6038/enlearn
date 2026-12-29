import { openDB } from 'idb';
import type { DashboardData } from '@/types/api';

const DB_NAME = 'enlearn-offline-db';
const DB_VERSION = 2;

export interface OfflineMutation {
  id?: number;
  type: 'listening_progress' | 'task_complete' | 'vocab_review';
  payload: Record<string, unknown>;
  createdAt: number;
}

function getDb() {
  return openDB(DB_NAME, DB_VERSION, {
    upgrade(db) {
      if (!db.objectStoreNames.contains('cache')) {
        db.createObjectStore('cache');
      }
      if (!db.objectStoreNames.contains('outbox')) {
        db.createObjectStore('outbox', { keyPath: 'id', autoIncrement: true });
      }
    },
  });
}

export async function saveCachedDashboard(data: DashboardData): Promise<void> {
  try {
    const db = await getDb();
    await db.put('cache', { data, cachedAt: Date.now() }, 'dashboard');
  } catch {
    // Ignore IndexedDB quota or private-mode errors
  }
}

export async function getCachedDashboard(): Promise<DashboardData | null> {
  try {
    const db = await getDb();
    const entry = await db.get('cache', 'dashboard');
    return entry?.data ?? null;
  } catch {
    return null;
  }
}

export async function queueOfflineMutation(
  type: OfflineMutation['type'],
  payload: Record<string, unknown>
): Promise<void> {
  try {
    const db = await getDb();
    await db.add('outbox', { type, payload, createdAt: Date.now() });
  } catch {
    // Ignore IndexedDB errors
  }
}

export async function getOfflineOutbox(): Promise<OfflineMutation[]> {
  try {
    const db = await getDb();
    return await db.getAll('outbox');
  } catch {
    return [];
  }
}

export async function clearOfflineOutbox(ids: number[]): Promise<void> {
  try {
    const db = await getDb();
    const tx = db.transaction('outbox', 'readwrite');
    await Promise.all(ids.map((id) => tx.store.delete(id)));
    await tx.done;
  } catch {
    // Ignore IndexedDB errors
  }
}
