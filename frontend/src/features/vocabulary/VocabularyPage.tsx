import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Search, Volume2, Star, RotateCw, BookOpen } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { PaginationControls } from '@/components/PaginationControls';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, VocabularyItem, VocabularyStats } from '@/types/api';

interface VocabListPayload {
  words: VocabularyItem[];
  categories: string[];
  stats: VocabularyStats;
}

function speakWord(text: string) {
  if ('speechSynthesis' in window) {
    window.speechSynthesis.cancel();
    const utter = new SpeechSynthesisUtterance(text);
    utter.lang = 'en-US';
    utter.rate = 0.92;
    window.speechSynthesis.speak(utter);
  }
}

export function VocabularyPage() {
  const [search, setSearch] = useState('');
  const [category, setCategory] = useState('');
  const [page, setPage] = useState(1);
  const queryClient = useQueryClient();
  const addToast = useUiStore((s) => s.addToast);

  const { data, isLoading } = useQuery({
    queryKey: ['vocabulary', search, category, page],
    queryFn: async () => {
      const params = new URLSearchParams();
      if (search) params.set('search', search);
      if (category) params.set('category', category);
      params.set('page', String(page));
      const res = await apiRequest<ApiResponse<VocabListPayload>>(`/vocabulary?${params.toString()}`);
      return res;
    },
  });

  const favoriteMutation = useMutation({
    mutationFn: (id: number) =>
      apiRequest(`/vocabulary/${id}/favorite`, { method: 'POST' }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['vocabulary'] });
    },
  });

  const quickMarkMutation = useMutation({
    mutationFn: ({ id, quality }: { id: number; quality: number }) =>
      apiRequest(`/vocabulary/${id}/review`, {
        method: 'POST',
        body: JSON.stringify({ quality_rating: quality }),
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['vocabulary'] });
      queryClient.invalidateQueries({ queryKey: ['vocabulary-due'] });
      addToast({ title: 'Word progress updated', variant: 'success' });
    },
  });

  const stats = data?.data.stats;
  const words = data?.data.words ?? [];
  const categories = data?.data.categories ?? [];

  return (
    <div className="space-y-6">
      <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Vocabulary Builder</h1>
          <p className="text-sm text-zinc-600 dark:text-slate-400">
            Office & everyday words with Hindi meanings, usage, and spaced repetition.
          </p>
        </div>

        <Link
          to="/vocabulary/revision"
          className="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"
        >
          <RotateCw className="h-4 w-4" />
          <span>Start Revision ({stats?.due ?? 0} due)</span>
        </Link>
      </div>

      {stats && (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <MiniStat label="Learned" value={stats.learned} />
          <MiniStat label="Remembered" value={stats.remembered} />
          <MiniStat label="Forgotten" value={stats.forgotten} />
          <MiniStat label="Due Now" value={stats.due} />
        </div>
      )}

      {/* Search & Category Filter */}
      <div className="flex flex-col gap-3 sm:flex-row">
        <div className="relative flex-1">
          <Search className="absolute top-3 left-3.5 h-4 w-4 text-zinc-400" />
          <input
            type="search"
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
            placeholder="Search English word or Hindi meaning..."
            className="w-full rounded-xl border border-zinc-200 bg-white py-2.5 pr-4 pl-10 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
          />
        </div>
        <select
          value={category}
          onChange={(e) => {
            setCategory(e.target.value);
            setPage(1);
          }}
          aria-label="Filter by category"
          className="rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm dark:border-slate-800 dark:bg-slate-900"
        >
          <option value="">All Categories</option>
          {categories.map((cat) => (
            <option key={cat} value={cat}>
              {cat}
            </option>
          ))}
        </select>
      </div>

      {isLoading ? (
        <div className="grid gap-4 sm:grid-cols-2">
          {[1, 2, 3, 4].map((i) => (
            <div key={i} className="h-48 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
          ))}
        </div>
      ) : words.length === 0 ? (
        <div className="rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900">
          <BookOpen className="mx-auto h-8 w-8 text-zinc-400" />
          <p className="mt-2 text-sm text-zinc-600 dark:text-slate-400">
            No matching vocabulary words found.
          </p>
        </div>
      ) : (
        <>
          <div className="grid gap-4 sm:grid-cols-2">
            {words.map((item) => {
            const isFav = item.user_state?.is_favorite ?? false;
            const status = item.user_state?.status ?? 'new';
            return (
              <article
                key={item.id}
                className="flex flex-col justify-between rounded-2xl border border-zinc-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
              >
                <div>
                  <div className="flex items-start justify-between gap-2">
                    <div>
                      <div className="flex items-center gap-2">
                        <h2 className="text-lg font-bold">{item.word}</h2>
                        <span className="rounded-md bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-slate-800 dark:text-slate-300">
                          {item.part_of_speech}
                        </span>
                      </div>
                      {item.pronunciation_ipa && (
                        <p className="font-mono-num text-xs text-zinc-500">{item.pronunciation_ipa}</p>
                      )}
                    </div>

                    <div className="flex items-center gap-1">
                      <button
                        type="button"
                        onClick={() => speakWord(item.word)}
                        aria-label={`Pronounce ${item.word}`}
                        className="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-slate-800"
                      >
                        <Volume2 className="h-4 w-4" />
                      </button>
                      <button
                        type="button"
                        onClick={() => favoriteMutation.mutate(item.id)}
                        aria-label="Toggle favorite"
                        className="rounded-lg p-2 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-slate-800"
                      >
                        <Star
                          className={`h-4 w-4 ${isFav ? 'fill-amber-400 text-amber-500' : ''}`}
                        />
                      </button>
                    </div>
                  </div>

                  <p className="mt-2 text-sm font-medium text-teal-700 dark:text-teal-400">
                    {item.hindi_meaning}
                  </p>
                  <p className="mt-2 text-sm text-zinc-800 dark:text-slate-200">
                    &ldquo;{item.example_sentence}&rdquo;
                  </p>
                  <p className="mt-1 text-xs text-zinc-500 dark:text-slate-400">
                    {item.hindi_translation}
                  </p>
                  {item.office_usage && (
                    <p className="mt-2 rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-600 dark:bg-slate-800/70 dark:text-slate-300">
                      <strong>Office tip:</strong> {item.office_usage}
                    </p>
                  )}
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-slate-800">
                  <span className="text-xs capitalize text-zinc-500">Status: {status}</span>
                  <div className="flex gap-1.5">
                    <button
                      type="button"
                      onClick={() => quickMarkMutation.mutate({ id: item.id, quality: 2 })}
                      className="rounded-lg border border-zinc-200 px-2.5 py-1 text-xs font-medium hover:bg-zinc-50 dark:border-slate-700"
                    >
                      Need Practice
                    </button>
                    <button
                      type="button"
                      onClick={() => quickMarkMutation.mutate({ id: item.id, quality: 5 })}
                      className="rounded-lg bg-teal-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-teal-800"
                    >
                      Learned
                    </button>
                  </div>
                </div>
              </article>
            );
          })}
          </div>
          <PaginationControls meta={data?.meta} onPageChange={setPage} />
        </>
      )}
    </div>
  );
}

function MiniStat({ label, value }: { label: string; value: number }) {
  return (
    <div className="rounded-xl border border-zinc-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
      <p className="text-xs text-zinc-500 dark:text-slate-400">{label}</p>
      <p className="font-mono-num mt-1 text-xl font-bold">{value}</p>
    </div>
  );
}
