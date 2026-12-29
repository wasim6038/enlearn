import { useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { CheckCircle2, AlertCircle, Send, ArrowRight } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import type {
  ApiResponse,
  SentenceExercise,
  SentenceExerciseType,
  SentenceSubmitResult,
} from '@/types/api';

const TYPE_LABELS: Record<SentenceExerciseType, string> = {
  hi_to_en: 'Hindi to English',
  arrange_words: 'Arrange Words',
  fix_grammar: 'Fix Grammar',
  fill_blank: 'Fill Blank',
  use_vocab: 'Use Vocabulary',
  upgrade_professional: 'Upgrade to Pro',
};

export function SentencePracticePage() {
  const [selectedType, setSelectedType] = useState<string>('');
  const [index, setIndex] = useState(0);
  const [answer, setAnswer] = useState('');
  const [result, setResult] = useState<SentenceSubmitResult | null>(null);

  const { data: exercises = [], isLoading } = useQuery({
    queryKey: ['sentence-exercises', selectedType],
    queryFn: async () => {
      const qs = selectedType ? `?type=${selectedType}` : '';
      const res = await apiRequest<ApiResponse<SentenceExercise[]>>(`/sentences/exercises${qs}`);
      return res.data;
    },
  });

  const submitMutation = useMutation({
    mutationFn: ({ id, user_answer }: { id: number; user_answer: string }) =>
      apiRequest<ApiResponse<SentenceSubmitResult>>(`/sentences/exercises/${id}/submit`, {
        method: 'POST',
        body: JSON.stringify({ user_answer }),
      }),
    onSuccess: (res) => setResult(res.data),
  });

  const current = exercises[index];

  const handleNext = () => {
    setResult(null);
    setAnswer('');
    setIndex((i) => (i + 1) % Math.max(1, exercises.length));
  };

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Sentence Formation</h1>
        <p className="text-sm text-zinc-600 dark:text-slate-400">
          Build grammatically accurate, natural office and everyday sentences.
        </p>
      </div>

      {/* Type filter */}
      <div className="flex gap-2 overflow-x-auto pb-1">
        <button
          type="button"
          onClick={() => { setSelectedType(''); setIndex(0); setResult(null); setAnswer(''); }}
          className={`shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold ${
            selectedType === ''
              ? 'bg-teal-700 text-white'
              : 'border border-zinc-200 bg-white dark:border-slate-800 dark:bg-slate-900'
          }`}
        >
          All Types
        </button>
        {(Object.keys(TYPE_LABELS) as SentenceExerciseType[]).map((t) => (
          <button
            key={t}
            type="button"
            onClick={() => { setSelectedType(t); setIndex(0); setResult(null); setAnswer(''); }}
            className={`shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold ${
              selectedType === t
                ? 'bg-teal-700 text-white'
                : 'border border-zinc-200 bg-white dark:border-slate-800 dark:bg-slate-900'
            }`}
          >
            {TYPE_LABELS[t]}
          </button>
        ))}
      </div>

      {isLoading ? (
        <div className="h-64 animate-pulse rounded-2xl bg-zinc-200 dark:bg-slate-800" />
      ) : !current ? (
        <div className="rounded-2xl border border-zinc-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900">
          <p className="text-sm text-zinc-600 dark:text-slate-400">No exercises available for this filter.</p>
        </div>
      ) : (
        <div className="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
          <div className="flex items-center justify-between">
            <span className="rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800 dark:bg-teal-950/70 dark:text-teal-300">
              {TYPE_LABELS[current.exercise_type]}
            </span>
            <span className="font-mono-num text-xs text-zinc-500">
              {index + 1} / {exercises.length}
            </span>
          </div>

          <p className="mt-4 text-base font-semibold">{current.prompt_text}</p>

          {current.original_sentence && (
            <div className="mt-3 rounded-xl bg-zinc-50 p-3.5 text-sm text-zinc-800 dark:bg-slate-800/70 dark:text-slate-200">
              {current.original_sentence}
            </div>
          )}

          {current.word_bank && current.word_bank.length > 0 && (
            <div className="mt-4 flex flex-wrap gap-2">
              {current.word_bank.map((word, idx) => (
                <button
                  key={`${word}-${idx}`}
                  type="button"
                  onClick={() =>
                    setAnswer((prev) => (prev ? `${prev} ${word}` : word))
                  }
                  className="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs font-medium hover:bg-zinc-100 dark:border-slate-700 dark:bg-slate-800"
                >
                  {word}
                </button>
              ))}
            </div>
          )}

          <form
            onSubmit={(e) => {
              e.preventDefault();
              if (!answer.trim()) return;
              submitMutation.mutate({ id: current.id, user_answer: answer });
            }}
            className="mt-5 space-y-3"
          >
            <textarea
              rows={3}
              value={answer}
              onChange={(e) => setAnswer(e.target.value)}
              placeholder="Type your English sentence here..."
              className="w-full rounded-xl border border-zinc-300 bg-white p-3 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
            />
            <div className="flex justify-end gap-2">
              {result && (
                <button
                  type="button"
                  onClick={handleNext}
                  className="inline-flex items-center gap-1.5 rounded-xl border border-zinc-300 px-4 py-2 text-sm font-semibold dark:border-slate-700"
                >
                  <span>Next Exercise</span>
                  <ArrowRight className="h-4 w-4" />
                </button>
              )}
              <button
                type="submit"
                disabled={submitMutation.isPending || !answer.trim()}
                className="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-5 py-2 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-50"
              >
                <Send className="h-4 w-4" />
                <span>Check Answer</span>
              </button>
            </div>
          </form>

          {result && (
            <div
              className={`mt-5 space-y-3 rounded-xl border p-4 ${
                result.is_correct
                  ? 'border-teal-200 bg-teal-50/70 dark:border-teal-900/60 dark:bg-teal-950/30'
                  : 'border-amber-200 bg-amber-50/70 dark:border-amber-900/60 dark:bg-amber-950/30'
              }`}
            >
              <div className="flex items-center gap-2 font-semibold">
                {result.is_correct ? (
                  <CheckCircle2 className="h-5 w-5 text-teal-700 dark:text-teal-400" />
                ) : (
                  <AlertCircle className="h-5 w-5 text-amber-700 dark:text-amber-400" />
                )}
                <span>{result.is_correct ? 'Great sentence!' : 'Review the suggested form:'}</span>
              </div>
              <p className="text-sm font-semibold text-zinc-900 dark:text-slate-100">
                Correct: {result.correct_sentence}
              </p>
              <p className="text-xs text-zinc-700 dark:text-slate-300">
                <strong>Hindi:</strong> {result.hindi_explanation}
              </p>
              <p className="text-xs text-zinc-700 dark:text-slate-300">
                <strong>Grammar:</strong> {result.grammar_explanation}
              </p>
              {result.alternative_expressions.length > 0 && (
                <div className="text-xs text-zinc-600 dark:text-slate-400">
                  <strong>Natural alternatives:</strong>
                  <ul className="mt-1 list-disc pl-4">
                    {result.alternative_expressions.map((alt) => (
                      <li key={alt}>{alt}</li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          )}
        </div>
      )}
    </div>
  );
}
