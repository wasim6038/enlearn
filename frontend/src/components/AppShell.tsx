import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard,
  Headphones,
  BookOpen,
  PenTool,
  CheckSquare,
  Calendar,
  BarChart3,
  Mic,
  Settings,
  LogOut,
  Sun,
  Moon,
  Download,
  Flame,
  WifiOff,
} from 'lucide-react';
import { useAuthStore } from '@/stores/authStore';
import { useUiStore } from '@/stores/uiStore';
import { usePwaInstall } from '@/hooks/usePwaInstall';
import { useOfflineSync } from '@/hooks/useOfflineSync';
import { AudioEngine } from '@/components/AudioEngine';
import { MiniPlayerBar } from '@/components/MiniPlayerBar';
import { apiRequest } from '@/lib/api';

const NAV_ITEMS = [
  { to: '/', label: 'Today', icon: LayoutDashboard },
  { to: '/listening', label: 'Listen', icon: Headphones },
  { to: '/vocabulary', label: 'Vocab', icon: BookOpen },
  { to: '/sentences', label: 'Sentences', icon: PenTool },
  { to: '/tasks', label: 'Tasks', icon: CheckSquare },
  { to: '/calendar', label: 'Schedule', icon: Calendar },
  { to: '/speaking', label: 'Speak', icon: Mic },
  { to: '/analytics', label: 'Progress', icon: BarChart3 },
  { to: '/settings', label: 'Settings', icon: Settings },
];

export function AppShell() {
  const user = useAuthStore((s) => s.user);
  const clearAuth = useAuthStore((s) => s.clearAuth);
  const theme = useUiStore((s) => s.theme);
  const setTheme = useUiStore((s) => s.setTheme);
  const addToast = useUiStore((s) => s.addToast);
  const { canInstall, promptInstall } = usePwaInstall();
  const { isOnline } = useOfflineSync();
  const navigate = useNavigate();

  const handleLogout = async () => {
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // Clear local session even if network is offline
    } finally {
      clearAuth();
      addToast({ title: 'Signed out', variant: 'info' });
      navigate('/login');
    }
  };

  const toggleTheme = () => {
    const next = theme === 'dark' ? 'light' : 'dark';
    setTheme(next);
  };

  return (
    <div className="min-h-screen bg-[#faf9f6] text-zinc-900 dark:bg-slate-950 dark:text-slate-100">
      <div className="mx-auto flex min-h-screen max-w-7xl">
        {/* Desktop Sidebar */}
        <aside className="hidden w-64 shrink-0 flex-col justify-between border-r border-zinc-200 bg-white/80 px-4 py-6 dark:border-slate-800 dark:bg-slate-900/60 md:flex">
          <div>
            <div className="flex items-center gap-2.5 px-3">
              <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-700 text-white">
                <Flame className="h-5 w-5" />
              </div>
              <div>
                <p className="text-sm font-bold tracking-tight">My English Journey</p>
                <p className="text-xs text-zinc-500 dark:text-slate-400">Daily Fluency System</p>
              </div>
            </div>

            <nav className="mt-8 space-y-1" aria-label="Main navigation">
              {NAV_ITEMS.map(({ to, label, icon: Icon }) => (
                <NavLink
                  key={to}
                  to={to}
                  end={to === '/'}
                  className={({ isActive }) =>
                    `flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors ${
                      isActive
                        ? 'bg-teal-50 text-teal-800 dark:bg-teal-950/60 dark:text-teal-300'
                        : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                    }`
                  }
                >
                  <Icon className="h-4 w-4" />
                  <span>{label}</span>
                </NavLink>
              ))}
            </nav>
          </div>

          <div className="space-y-2 border-t border-zinc-200 pt-4 dark:border-slate-800">
            {canInstall && (
              <button
                type="button"
                onClick={promptInstall}
                className="flex w-full items-center gap-2.5 rounded-xl bg-teal-700 px-3 py-2 text-sm font-medium text-white hover:bg-teal-800"
              >
                <Download className="h-4 w-4" />
                <span>Install App</span>
              </button>
            )}

            <button
              type="button"
              onClick={toggleTheme}
              className="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 dark:text-slate-300 dark:hover:bg-slate-800"
            >
              {theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
              <span>{theme === 'dark' ? 'Light Mode' : 'Dark Mode'}</span>
            </button>

            <div className="flex items-center justify-between px-3 py-2">
              <div className="min-w-0">
                <p className="truncate text-sm font-semibold">{user?.name ?? 'Learner'}</p>
                <p className="truncate text-xs text-zinc-500 dark:text-slate-400">{user?.email}</p>
              </div>
              <button
                type="button"
                onClick={handleLogout}
                aria-label="Sign out"
                className="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-slate-400 dark:hover:bg-slate-800"
              >
                <LogOut className="h-4 w-4" />
              </button>
            </div>
          </div>
        </aside>

        {/* Main Content */}
        <div className="flex min-w-0 flex-1 flex-col pb-20 md:pb-0">
          {/* Mobile Header */}
          <header className="flex items-center justify-between border-b border-zinc-200 bg-white/90 px-4 py-3 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90 md:hidden">
            <div className="flex items-center gap-2">
              <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-700 text-white">
                <Flame className="h-4 w-4" />
              </div>
              <span className="text-sm font-bold">My English Journey</span>
            </div>
            <div className="flex items-center gap-1">
              {canInstall && (
                <button
                  type="button"
                  onClick={promptInstall}
                  aria-label="Install PWA"
                  className="rounded-lg p-2 text-teal-700 hover:bg-teal-50 dark:text-teal-400 dark:hover:bg-slate-800"
                >
                  <Download className="h-4 w-4" />
                </button>
              )}
              <button
                type="button"
                onClick={toggleTheme}
                aria-label="Toggle theme"
                className="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 dark:text-slate-300 dark:hover:bg-slate-800"
              >
                {theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
              </button>
              <button
                type="button"
                onClick={handleLogout}
                aria-label="Sign out"
                className="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 dark:text-slate-300 dark:hover:bg-slate-800"
              >
                <LogOut className="h-4 w-4" />
              </button>
            </div>
          </header>

          <main className="mx-auto w-full max-w-5xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            {!isOnline && (
              <div className="mb-4 flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-medium text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                <WifiOff className="h-4 w-4 shrink-0" />
                <span>Offline mode: progress is saved locally and will sync when you reconnect.</span>
              </div>
            )}
            <Outlet />
          </main>
        </div>
      </div>

      {/* Global Audio Engine & Mini Player */}
      <AudioEngine />
      <MiniPlayerBar />

      {/* Mobile Bottom Tab Bar */}
      <nav
        aria-label="Mobile navigation"
        className="fixed inset-x-0 bottom-0 z-40 flex items-center justify-around border-t border-zinc-200 bg-white/95 py-2 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 md:hidden"
      >
        {NAV_ITEMS.map(({ to, label, icon: Icon }) => (
          <NavLink
            key={to}
            to={to}
            end={to === '/'}
            className={({ isActive }) =>
              `flex min-w-[56px] flex-col items-center gap-0.5 rounded-lg px-2 py-1 text-[11px] font-medium ${
                isActive
                  ? 'text-teal-700 dark:text-teal-400'
                  : 'text-zinc-500 dark:text-slate-400'
              }`
            }
          >
            <Icon className="h-5 w-5" />
            <span>{label}</span>
          </NavLink>
        ))}
      </nav>
    </div>
  );
}
