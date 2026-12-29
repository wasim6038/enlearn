export function DashboardSkeleton() {
  return (
    <div className="space-y-6 animate-pulse" aria-busy="true" aria-label="Loading dashboard">
      <div className="h-36 rounded-2xl bg-zinc-200/80 dark:bg-slate-800/80" />
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div className="h-24 rounded-xl bg-zinc-200/80 dark:bg-slate-800/80" />
        <div className="h-24 rounded-xl bg-zinc-200/80 dark:bg-slate-800/80" />
        <div className="h-24 rounded-xl bg-zinc-200/80 dark:bg-slate-800/80" />
        <div className="h-24 rounded-xl bg-zinc-200/80 dark:bg-slate-800/80" />
      </div>
      <div className="grid gap-6 lg:grid-cols-3">
        <div className="h-64 rounded-2xl bg-zinc-200/80 dark:bg-slate-800/80 lg:col-span-2" />
        <div className="h-64 rounded-2xl bg-zinc-200/80 dark:bg-slate-800/80" />
      </div>
    </div>
  );
}
