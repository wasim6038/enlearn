import { useEffect, useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Mic, Square, Upload, Trash2, Play, Sparkles } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { PaginationControls } from '@/components/PaginationControls';
import { useAuthStore } from '@/stores/authStore';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, SpeakingRecordItem, SpeakingTopic } from '@/types/api';

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api/v1';

interface TopicsPayload {
  topics: SpeakingTopic[];
  ai_analysis_configured: boolean;
}

export function SpeakingPracticePage() {
  const [selectedSlug, setSelectedSlug] = useState('self-introduction');
  const [recordsPage, setRecordsPage] = useState(1);
  const [isRecording, setIsRecording] = useState(false);
  const [elapsedSeconds, setElapsedSeconds] = useState(0);
  const [recordedBlob, setRecordedBlob] = useState<Blob | null>(null);
  const [previewUrl, setPreviewUrl] = useState<string | null>(null);
  const [playingRecordUrl, setPlayingRecordUrl] = useState<string | null>(null);

  const mediaRecorderRef = useRef<MediaRecorder | null>(null);
  const chunksRef = useRef<BlobPart[]>([]);
  const timerRef = useRef<number | null>(null);

  const token = useAuthStore((s) => s.token);
  const addToast = useUiStore((s) => s.addToast);
  const queryClient = useQueryClient();

  const topicsQuery = useQuery({
    queryKey: ['speaking-topics'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<TopicsPayload>>('/speaking/topics');
      return res.data;
    },
  });

  const recordsQuery = useQuery({
    queryKey: ['speaking-records', recordsPage],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<SpeakingRecordItem[]>>(
        `/speaking/records?page=${recordsPage}`
      );
      return res;
    },
  });

  const uploadMutation = useMutation({
    mutationFn: async () => {
      if (!recordedBlob || !activeTopic) throw new Error('No recording');
      const form = new FormData();
      form.append('topic_slug', activeTopic.slug);
      form.append('topic_title', activeTopic.title);
      form.append('duration_seconds', String(Math.max(1, elapsedSeconds)));
      form.append('audio', recordedBlob, `speaking-${Date.now()}.webm`);

      return apiRequest<ApiResponse<SpeakingRecordItem>>('/speaking/records', {
        method: 'POST',
        body: form,
      });
    },
    onSuccess: () => {
      setRecordedBlob(null);
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      setPreviewUrl(null);
      setElapsedSeconds(0);
      queryClient.invalidateQueries({ queryKey: ['speaking-records'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      addToast({ title: 'Speaking practice saved', variant: 'success' });
    },
    onError: () => {
      addToast({ title: 'Could not upload recording', variant: 'error' });
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => apiRequest(`/speaking/records/${id}`, { method: 'DELETE' }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['speaking-records'] });
      addToast({ title: 'Recording deleted', variant: 'info' });
    },
  });

  const analyzeMutation = useMutation({
    mutationFn: (id: number) =>
      apiRequest<ApiResponse<{ configured: boolean }>>(`/speaking/records/${id}/analyze`, {
        method: 'POST',
      }),
    onSuccess: (res) => {
      addToast({
        title: res.data.configured ? 'Analysis requested' : 'AI Analysis Not Configured',
        description: res.message,
        variant: 'info',
      });
    },
  });

  useEffect(() => {
    return () => {
      if (timerRef.current) window.clearInterval(timerRef.current);
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      if (playingRecordUrl) URL.revokeObjectURL(playingRecordUrl);
    };
  }, [previewUrl, playingRecordUrl]);

  const topics = topicsQuery.data?.topics ?? [];
  const activeTopic = topics.find((t) => t.slug === selectedSlug) ?? topics[0];

  const startRecording = async () => {
    if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
      addToast({ title: 'Audio recording is not supported in this browser', variant: 'error' });
      return;
    }

    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      const recorder = new MediaRecorder(stream);
      chunksRef.current = [];

      recorder.ondataavailable = (e) => {
        if (e.data.size > 0) chunksRef.current.push(e.data);
      };

      recorder.onstop = () => {
        const blob = new Blob(chunksRef.current, { type: recorder.mimeType || 'audio/webm' });
        setRecordedBlob(blob);
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        setPreviewUrl(URL.createObjectURL(blob));
        stream.getTracks().forEach((t) => t.stop());
      };

      mediaRecorderRef.current = recorder;
      recorder.start();
      setRecordedBlob(null);
      setElapsedSeconds(0);
      setIsRecording(true);
      timerRef.current = window.setInterval(() => {
        setElapsedSeconds((s) => s + 1);
      }, 1000);
    } catch {
      addToast({ title: 'Microphone permission denied', variant: 'error' });
    }
  };

  const stopRecording = () => {
    mediaRecorderRef.current?.stop();
    setIsRecording(false);
    if (timerRef.current) {
      window.clearInterval(timerRef.current);
      timerRef.current = null;
    }
  };

  const playSavedRecord = async (recordId: number) => {
    try {
      const response = await fetch(`${API_BASE}/speaking/records/${recordId}/audio`, {
        headers: { Authorization: `Bearer ${token}` },
      });
      if (!response.ok) {
        addToast({ title: 'Could not load recording', variant: 'error' });
        return;
      }
      const blob = await response.blob();
      if (playingRecordUrl) URL.revokeObjectURL(playingRecordUrl);
      const url = URL.createObjectURL(blob);
      setPlayingRecordUrl(url);
    } catch {
      addToast({ title: 'Network error while loading recording', variant: 'error' });
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Speaking Practice</h1>
        <p className="text-sm text-zinc-600 dark:text-slate-400">
          Speak aloud on structured daily topics, listen back, and build fluency.
        </p>
      </div>

      {/* Topic Selector */}
      <div className="flex gap-2 overflow-x-auto pb-1">
        {topics.map((t) => (
          <button
            key={t.slug}
            type="button"
            onClick={() => setSelectedSlug(t.slug)}
            className={`shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold ${
              activeTopic?.slug === t.slug
                ? 'bg-teal-700 text-white'
                : 'border border-zinc-200 bg-white dark:border-slate-800 dark:bg-slate-900'
            }`}
          >
            {t.title}
          </button>
        ))}
      </div>

      {activeTopic && (
        <div className="grid gap-6 lg:grid-cols-2">
          {/* Prompt & Vocabulary */}
          <div className="space-y-4 rounded-2xl border border-zinc-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 className="text-lg font-bold">{activeTopic.title}</h2>
            <p className="text-sm text-zinc-700 dark:text-slate-300">{activeTopic.prompt}</p>

            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-zinc-500">
                Suggested Vocabulary
              </p>
              <div className="mt-2 flex flex-wrap gap-1.5">
                {activeTopic.suggested_vocabulary.map((word) => (
                  <span
                    key={word}
                    className="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-medium text-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                  >
                    {word}
                  </span>
                ))}
              </div>
            </div>

            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-zinc-500">
                Example Sentences
              </p>
              <ul className="mt-2 space-y-1.5 text-sm text-zinc-700 dark:text-slate-300">
                {activeTopic.example_sentences.map((ex) => (
                  <li key={ex}>&ldquo;{ex}&rdquo;</li>
                ))}
              </ul>
            </div>
          </div>

          {/* Recorder Card */}
          <div className="flex flex-col items-center justify-center rounded-2xl border border-zinc-200 bg-white p-6 text-center dark:border-slate-800 dark:bg-slate-900">
            <p className="font-mono-num text-3xl font-bold">
              {String(Math.floor(elapsedSeconds / 60)).padStart(2, '0')}:
              {String(elapsedSeconds % 60).padStart(2, '0')}
            </p>
            <p className="mt-1 text-xs text-zinc-500">
              {isRecording ? 'Recording in progress...' : 'Tap the microphone to start speaking'}
            </p>

            <div className="mt-6">
              {!isRecording ? (
                <button
                  type="button"
                  onClick={startRecording}
                  aria-label="Start recording"
                  className="flex h-20 w-20 items-center justify-center rounded-full bg-teal-700 text-white shadow-md hover:bg-teal-800"
                >
                  <Mic className="h-8 w-8" />
                </button>
              ) : (
                <button
                  type="button"
                  onClick={stopRecording}
                  aria-label="Stop recording"
                  className="flex h-20 w-20 items-center justify-center rounded-full bg-rose-600 text-white shadow-md hover:bg-rose-700"
                >
                  <Square className="h-7 w-7 fill-current" />
                </button>
              )}
            </div>

            {previewUrl && (
              <div className="mt-6 w-full space-y-3 border-t border-zinc-100 pt-4 dark:border-slate-800">
                <audio controls src={previewUrl} className="w-full" />
                <button
                  type="button"
                  disabled={uploadMutation.isPending}
                  onClick={() => uploadMutation.mutate()}
                  className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60"
                >
                  <Upload className="h-4 w-4" />
                  <span>{uploadMutation.isPending ? 'Saving...' : 'Save Practice'}</span>
                </button>
              </div>
            )}
          </div>
        </div>
      )}

      {/* Practice History */}
      <div className="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 className="text-base font-semibold">Practice History</h2>
        {playingRecordUrl && (
          <div className="my-3">
            <audio controls autoPlay src={playingRecordUrl} className="w-full" />
          </div>
        )}
        {(recordsQuery.data?.data ?? []).length === 0 ? (
          <p className="mt-2 text-sm text-zinc-500">No recordings saved yet.</p>
        ) : (
          <>
            <ul className="mt-3 divide-y divide-zinc-100 dark:divide-slate-800">
              {(recordsQuery.data?.data ?? []).map((rec) => (
              <li key={rec.id} className="flex items-center justify-between gap-4 py-3">
                <div>
                  <p className="text-sm font-semibold">{rec.topic_title}</p>
                  <p className="font-mono-num text-xs text-zinc-500">
                    {rec.duration_seconds}s · {new Date(rec.recorded_at).toLocaleString()}
                  </p>
                </div>
                <div className="flex items-center gap-1.5">
                  <button
                    type="button"
                    onClick={() => playSavedRecord(rec.id)}
                    aria-label="Play recording"
                    className="rounded-lg p-2 text-teal-700 hover:bg-teal-50 dark:text-teal-400 dark:hover:bg-slate-800"
                  >
                    <Play className="h-4 w-4 fill-current" />
                  </button>
                  <button
                    type="button"
                    onClick={() => analyzeMutation.mutate(rec.id)}
                    aria-label="Analyze recording"
                    className="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-slate-800"
                  >
                    <Sparkles className="h-4 w-4" />
                  </button>
                  <button
                    type="button"
                    onClick={() => deleteMutation.mutate(rec.id)}
                    aria-label="Delete recording"
                    className="rounded-lg p-2 text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800"
                  >
                    <Trash2 className="h-4 w-4" />
                  </button>
                </div>
              </li>
            ))}
            </ul>
            <PaginationControls meta={recordsQuery.data?.meta} onPageChange={setRecordsPage} />
          </>
        )}
      </div>
    </div>
  );
}
