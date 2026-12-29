import { create } from 'zustand';
import type { Episode } from '@/types/api';

interface AudioState {
  currentEpisode: Episode | null;
  previousEpisodeId: number | null;
  nextEpisodeId: number | null;
  isPlaying: boolean;
  currentTime: number;
  duration: number;
  playbackRate: number;
  seekRequestSeconds: number | null;
  loadEpisode: (payload: {
    episode: Episode;
    previousEpisodeId: number | null;
    nextEpisodeId: number | null;
    resumeSeconds?: number;
    autoPlay?: boolean;
  }) => void;
  setIsPlaying: (playing: boolean) => void;
  togglePlay: () => void;
  setTime: (currentTime: number, duration?: number) => void;
  setPlaybackRate: (rate: number) => void;
  requestSeek: (seconds: number) => void;
  clearSeekRequest: () => void;
  seekBy: (delta: number) => void;
}

export const useAudioStore = create<AudioState>((set, get) => ({
  currentEpisode: null,
  previousEpisodeId: null,
  nextEpisodeId: null,
  isPlaying: false,
  currentTime: 0,
  duration: 0,
  playbackRate: 1,
  seekRequestSeconds: null,

  loadEpisode: ({ episode, previousEpisodeId, nextEpisodeId, resumeSeconds = 0, autoPlay = true }) =>
    set({
      currentEpisode: episode,
      previousEpisodeId,
      nextEpisodeId,
      currentTime: resumeSeconds,
      duration: episode.duration_seconds || 0,
      seekRequestSeconds: resumeSeconds,
      isPlaying: autoPlay,
    }),

  setIsPlaying: (isPlaying) => set({ isPlaying }),
  togglePlay: () => set((s) => ({ isPlaying: !s.isPlaying })),
  setTime: (currentTime, duration) =>
    set((s) => ({
      currentTime,
      duration: duration !== undefined && Number.isFinite(duration) ? duration : s.duration,
    })),
  setPlaybackRate: (playbackRate) => set({ playbackRate }),
  requestSeek: (seconds) => set({ seekRequestSeconds: Math.max(0, seconds) }),
  clearSeekRequest: () => set({ seekRequestSeconds: null }),
  seekBy: (delta) => {
    const { currentTime, duration } = get();
    const target = Math.max(0, Math.min(duration || 99999, currentTime + delta));
    set({ seekRequestSeconds: target, currentTime: target });
  },
}));
