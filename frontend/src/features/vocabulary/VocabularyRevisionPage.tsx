import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { ArrowLeft, Volume2, Eye, CheckCircle2 } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, DueVocabularyItem, VocabularyStats } from '@/types/api';

interface DuePayload {
  due: DueVocabularyItem[];
  stats: VocabularyStats;
}

export function VocabularyRevisionPage() {
  const [index, setIndex] = useState(0);
  const [revealed, setRevealed] = useState(false);
  const [userSentence, setUserSentence] = useState('');
  const queryClient = useQueryClient();
  const addToast = useUiStore((s) => s.addToast);

  const { data, isLoading } = useQuery({
    queryKey: ['vocabulary-due'],
    queryFn: async () => {
      const res = await apiRequest<ApiResponse<DuePayload>>('/vocabulary/due');
      return res.data;
    },
  });

  const reviewMutation = useMutation({
    mutationFn: ({ vocabId, quality }: { vocabId: number; quality: number }) =>
      apiRequest(`/vocabulary/${vocabId}/review`, {
        method: 'POST',
        body: JSON.stringify({
          quality_rating: quality,
          user_sentence: userSentence.trim() || undefined,
        }),
      }),
    onSuccess: () => {
      setRevealed(false);
      setUserSentence('');
      if (index + 1 >= (data?.due.length ?? 0)) {
        queryClient.invalidateQueries({ queryKey: ['vocabulary-due'] });
        queryClient.invalidateQueries({ queryKey: ['vocabulary'] });
        setIndex(0);
        addToast({ title: 'Revision round complete!', variant: 'success' });
      } else {
        setIndex((i) => i + 1);
      }
    },
  });

  if (isLoading) {
    return <div className="h-64 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />;
  }

  const dueList = data?.due ?? [];
  const current = dueList[index];

  if (!current) {
    return (
      <div className="mx-auto max-w-xl rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900">
        <CheckCircle2 className="mx-auto h-10 w-10 text-teal-600" />
        <h1 className="mt-3 text-xl font-bold">All Caught Up!</h1>
        <p className="mt-1 text-sm text-zinc-600 dark:text-slate-400">
          No vocabulary cards are due for revision right now.
        </p>
        <Link
          to="/vocabulary"
          className="mt-5 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"
        >
          <ArrowLeft className="h-4 w-4" />
          <span>Back to Vocabulary</span>
        </Link>
      </div>
    );
  }

  const vocab = current.vocabulary;

  return (
    <div className="mx-auto max-w-xl space-y-6">
      <div className="flex items-center justify-between">
        <Link
          to="/vocabulary"
          className="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-600 hover:text-zinc-900 dark:text-slate-400"
        >
          <ArrowLeft className="h-4 w-4" />
          <span>Vocabulary</span>
        </Link>
        <span className="font-mono-num text-xs font-semibold text-zinc-500">
          Card {index + 1} of {dueList.length}
        </span>
      </div>

      <div className="rounded-3xl border border-zinc-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 sm:p-8">
        <div className="flex items-center justify-between">
          <span className="rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium dark:bg-slate-800">
            {vocab.part_of_speech}
          </span>
          <button
            type="button"
            onClick={() => {
              if ('speechSynthesis' in window) {
                window.speechSynthesis.speak(new SpeechSynthesisUtterance(vocab.word));
              }
            }}
            aria-label="Pronounce word"
            className="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-slate-800"
          >
            <Volume2 className="h-5 w-5" />
          </button>
        </div>

        <div className="my-8 text-center">
          <h1 className="text-3xl font-bold tracking-tight">{vocab.word}</h1>
          {vocab.pronunciation_ipa && (
            <p className="font-mono-num mt-1 text-sm text-zinc-500">{vocab.pronunciation_ipa}</p>
          )}
        </div>

        {!revealed ? (
          <button
            type="button"
            onClick={() => setRevealed(true)}
            className="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 py-3 text-sm font-semibold text-white hover:bg-teal-800"
          >
            <Eye className="h-4 w-4" />
            <span>Show Meaning & Example</span>
          </button>
        ) : (
          <div className="space-y-4 border-t border-zinc-100 pt-5 dark:border-slate-800">
            <p className="text-base font-semibold text-teal-700 dark:text-teal-400">
              {vocab.hindi_meaning}
            </p>
            <p className="text-sm text-zinc-800 dark:text-slate-200">&ldquo;{vocab.example_sentence}&rdquo;</p>
            <p className="text-xs text-zinc-500 dark:text-slate-400">{vocab.hindi_translation}</p>

            <div>
              <label htmlFor="user-sentence" className="block text-xs font-medium text-zinc-600 dark:text-slate-400">
                Optional: Practice your own sentence
              </label>
              <input
                id="user-sentence"
                type="text"
                value={userSentence}
                onChange={(e) => setUserSentence(e.target.value)}
                placeholder={`Write a sentence using "${vocab.word}"...`}
                className="mt-1.5 w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
              />
            </div>

            <div className="grid grid-cols-4 gap-2 pt-2">
              {[
                { label: 'Forgot', q: 1, cls: 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300' },
                { label: 'Hard', q: 3, cls: 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' },
                { label: 'Good', q: 4, cls: 'bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300' },
                { label: 'Easy', q: 5, cls: 'bg-teal-50 text-teal-700 dark:bg-teal-950/50 dark:text-teal-300' },
              ].map((btn) => (
                <button
                  key={btn.label}
                  type="button"
                  disabled={reviewMutation.isPending}
                  onClick={() => reviewMutation.mutate({ vocabId: vocab.id, quality: btn.q })}
                  className={`rounded-xl py-2.5 text-xs font-semibold ${btn.cls}`}
                >
                  {btn.label}
                </button>
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
