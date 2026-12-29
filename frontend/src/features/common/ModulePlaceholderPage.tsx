import { Link } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';

export function ModulePlaceholderPage({
  title,
  phase,
  description,
}: {
  title: string;
  phase: string;
  description: string;
}) {
  return (
    <div className="rounded-2xl border border-zinc-200 bg-white p-8 dark:border-slate-800 dark:bg-slate-900">
      <span className="inline-block rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-slate-800 dark:text-slate-300">
        {phase}
      </span>
      <h1 className="mt-3 text-2xl font-bold">{title}</h1>
      <p className="mt-2 max-w-xl text-sm text-zinc-600 dark:text-slate-400">{description}</p>
      <Link
        to="/"
        className="mt-6 inline-flex items-center gap-2 rounded-xl border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-slate-700 dark:hover:bg-slate-800"
      >
        <ArrowLeft className="h-4 w-4" />
        <span>Back to Today&apos;s Plan</span>
      </Link>
    </div>
  );
}
