import { useCallback, useEffect, useRef } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';
import { queueOfflineMutation } from '@/lib/offlineDb';
import { useAudioStore } from '@/stores/audioStore';
import type { ApiResponse, EpisodeDetailsPayload } from '@/types/api';

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api/v1';
const BACKEND_ORIGIN = API_BASE.replace(/\/api\/v1\/?$/, '');

export function resolveAudioUrl(url: string): string {
  if (url.startsWith('http://') || url.startsWith('https://')) return url;
  return `${BACKEND_ORIGIN}${url.startsWith('/') ? '' : '/'}${url}`;
}

export function AudioEngine() {
  const audioRef = useRef<HTMLAudioElement | null>(null);
  const lastSavedTimeRef = useRef<number>(0);
  const queryClient = useQueryClient();

  const currentEpisode = useAudioStore((s) => s.currentEpisode);
  const previousEpisodeId = useAudioStore((s) => s.previousEpisodeId);
  const nextEpisodeId = useAudioStore((s) => s.nextEpisodeId);
  const isPlaying = useAudioStore((s) => s.isPlaying);
  const playbackRate = useAudioStore((s) => s.playbackRate);
  const seekRequestSeconds = useAudioStore((s) => s.seekRequestSeconds);
  const setIsPlaying = useAudioStore((s) => s.setIsPlaying);
  const setTime = useAudioStore((s) => s.setTime);
  const clearSeekRequest = useAudioStore((s) => s.clearSeekRequest);
  const loadEpisode = useAudioStore((s) => s.loadEpisode);
  const seekBy = useAudioStore((s) => s.seekBy);

  const persistProgress = async (
    episodeId: number,
    positionSeconds: number,
    isCompleted = false,
    startedNewPlay = false
  ) => {
    const delta = Math.max(0, Math.round(positionSeconds - lastSavedTimeRef.current));
    lastSavedTimeRef.current = positionSeconds;
    try {
      await apiRequest(`/episodes/${episodeId}/progress`, {
        method: 'POST',
        body: JSON.stringify({
          last_position_seconds: Math.round(positionSeconds),
          delta_seconds: delta,
          is_completed: isCompleted,
          started_new_play: startedNewPlay,
          client_updated_at: new Date().toISOString(),
        }),
      });
      if (isCompleted) {
        queryClient.invalidateQueries({ queryKey: ['playlists'] });
        queryClient.invalidateQueries({ queryKey: ['playlist'] });
        queryClient.invalidateQueries({ queryKey: ['dashboard'] });
        queryClient.invalidateQueries({ queryKey: ['listening-history'] });
      }
    } catch {
      await queueOfflineMutation('listening_progress', {
        episode_id: episodeId,
        last_position_seconds: Math.round(positionSeconds),
        delta_seconds: delta,
        is_completed: isCompleted,
        started_new_play: startedNewPlay,
        client_updated_at: new Date().toISOString(),
      });
    }
  };

  const switchToEpisode = useCallback(async (episodeId: number | null) => {
    if (!episodeId) return;
    try {
      const res = await apiRequest<ApiResponse<EpisodeDetailsPayload>>(`/episodes/${episodeId}`);
      loadEpisode({
        episode: res.data.episode,
        previousEpisodeId: res.data.previous_episode_id,
        nextEpisodeId: res.data.next_episode_id,
        resumeSeconds: res.data.progress?.last_position_seconds ?? 0,
        autoPlay: true,
      });
    } catch {
      // Ignore navigation error
    }
  }, [loadEpisode]);

  // Sync play/pause state
  useEffect(() => {
    const el = audioRef.current;
    if (!el || !currentEpisode) return;
    if (isPlaying) {
      el.play().catch(() => setIsPlaying(false));
    } else {
      el.pause();
    }
  }, [isPlaying, currentEpisode, setIsPlaying]);

  // Sync playbackRate
  useEffect(() => {
    if (audioRef.current) {
      audioRef.current.playbackRate = playbackRate;
    }
  }, [playbackRate]);

  // Handle explicit seek requests without inflating listened delta
  useEffect(() => {
    const el = audioRef.current;
    if (!el || seekRequestSeconds === null) return;
    el.currentTime = seekRequestSeconds;
    lastSavedTimeRef.current = seekRequestSeconds;
    clearSeekRequest();
  }, [seekRequestSeconds, clearSeekRequest]);

  // Media Session API integration
  useEffect(() => {
    if (!currentEpisode || !('mediaSession' in navigator)) return;

    navigator.mediaSession.metadata = new MediaMetadata({
      title: currentEpisode.title,
      artist: currentEpisode.playlist?.category ?? 'My English Journey',
      album: currentEpisode.playlist?.title ?? 'Commute Audio',
    });

    navigator.mediaSession.setActionHandler('play', () => setIsPlaying(true));
    navigator.mediaSession.setActionHandler('pause', () => setIsPlaying(false));
    navigator.mediaSession.setActionHandler('seekbackward', () => seekBy(-10));
    navigator.mediaSession.setActionHandler('seekforward', () => seekBy(10));
    navigator.mediaSession.setActionHandler('previoustrack', () => switchToEpisode(previousEpisodeId));
    navigator.mediaSession.setActionHandler('nexttrack', () => switchToEpisode(nextEpisodeId));
  }, [currentEpisode, previousEpisodeId, nextEpisodeId, setIsPlaying, seekBy, switchToEpisode]);

  // Periodic 5-second progress save
  useEffect(() => {
    if (!currentEpisode || !isPlaying) return;
    const interval = setInterval(() => {
      const el = audioRef.current;
      if (el && !el.paused) {
        persistProgress(currentEpisode.id, el.currentTime, false, false);
      }
    }, 5000);
    return () => clearInterval(interval);
  }, [currentEpisode, isPlaying]);

  if (!currentEpisode) return null;

  return (
    <audio
      ref={audioRef}
      src={resolveAudioUrl(currentEpisode.audio_url)}
      preload="metadata"
      onLoadedMetadata={(e) => {
        const el = e.currentTarget;
        lastSavedTimeRef.current = seekRequestSeconds ?? 0;
        if (seekRequestSeconds !== null) {
          el.currentTime = seekRequestSeconds;
          clearSeekRequest();
        }
        setTime(el.currentTime, el.duration);
        if (isPlaying) {
          el.play().catch(() => setIsPlaying(false));
        }
      }}
      onTimeUpdate={(e) => setTime(e.currentTarget.currentTime, e.currentTarget.duration)}
      onPause={(e) => {
        if (currentEpisode && !e.currentTarget.ended) {
          persistProgress(currentEpisode.id, e.currentTarget.currentTime, false, false);
        }
      }}
      onEnded={(e) => {
        setIsPlaying(false);
        persistProgress(currentEpisode.id, e.currentTarget.duration || currentEpisode.duration_seconds, true, false);
      }}
    />
  );
}
