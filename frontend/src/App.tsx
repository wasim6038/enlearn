import { lazy, Suspense } from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AppShell } from '@/components/AppShell';
import { ProtectedRoute } from '@/components/ProtectedRoute';
import { ThemeSync } from '@/components/ThemeSync';
import { ToastContainer } from '@/components/ToastContainer';
import { DashboardSkeleton } from '@/components/DashboardSkeleton';

const LoginPage = lazy(() =>
  import('@/features/auth/LoginPage').then((m) => ({ default: m.LoginPage }))
);
const DashboardPage = lazy(() =>
  import('@/features/dashboard/DashboardPage').then((m) => ({ default: m.DashboardPage }))
);
const ListeningLibraryPage = lazy(() =>
  import('@/features/listening/ListeningLibraryPage').then((m) => ({
    default: m.ListeningLibraryPage,
  }))
);
const PlaylistDetailsPage = lazy(() =>
  import('@/features/listening/PlaylistDetailsPage').then((m) => ({
    default: m.PlaylistDetailsPage,
  }))
);
const CommutePlayerPage = lazy(() =>
  import('@/features/listening/CommutePlayerPage').then((m) => ({
    default: m.CommutePlayerPage,
  }))
);
const VocabularyPage = lazy(() =>
  import('@/features/vocabulary/VocabularyPage').then((m) => ({ default: m.VocabularyPage }))
);
const VocabularyRevisionPage = lazy(() =>
  import('@/features/vocabulary/VocabularyRevisionPage').then((m) => ({
    default: m.VocabularyRevisionPage,
  }))
);
const SentencePracticePage = lazy(() =>
  import('@/features/sentences/SentencePracticePage').then((m) => ({
    default: m.SentencePracticePage,
  }))
);
const DailyTasksPage = lazy(() =>
  import('@/features/tasks/DailyTasksPage').then((m) => ({ default: m.DailyTasksPage }))
);
const LearningCalendarPage = lazy(() =>
  import('@/features/schedule/LearningCalendarPage').then((m) => ({
    default: m.LearningCalendarPage,
  }))
);
const SpeakingPracticePage = lazy(() =>
  import('@/features/speaking/SpeakingPracticePage').then((m) => ({
    default: m.SpeakingPracticePage,
  }))
);
const ProgressAnalyticsPage = lazy(() =>
  import('@/features/analytics/ProgressAnalyticsPage').then((m) => ({
    default: m.ProgressAnalyticsPage,
  }))
);
const SettingsPage = lazy(() =>
  import('@/features/settings/SettingsPage').then((m) => ({ default: m.SettingsPage }))
);
const NotificationSettingsPage = lazy(() =>
  import('@/features/settings/NotificationSettingsPage').then((m) => ({
    default: m.NotificationSettingsPage,
  }))
);

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 60_000,
      retry: 1,
    },
  },
});

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ThemeSync />
      <BrowserRouter>
        <Suspense
          fallback={
            <div className="mx-auto max-w-5xl p-6">
              <DashboardSkeleton />
            </div>
          }
        >
          <Routes>
            <Route path="/login" element={<LoginPage />} />
            <Route element={<ProtectedRoute />}>
              <Route element={<AppShell />}>
                <Route path="/" element={<DashboardPage />} />
                <Route path="/listening" element={<ListeningLibraryPage />} />
                <Route path="/listening/:slug" element={<PlaylistDetailsPage />} />
                <Route path="/commute-player" element={<CommutePlayerPage />} />
                <Route path="/vocabulary" element={<VocabularyPage />} />
                <Route path="/vocabulary/revision" element={<VocabularyRevisionPage />} />
                <Route path="/sentences" element={<SentencePracticePage />} />
                <Route path="/tasks" element={<DailyTasksPage />} />
                <Route path="/calendar" element={<LearningCalendarPage />} />
                <Route path="/speaking" element={<SpeakingPracticePage />} />
                <Route path="/analytics" element={<ProgressAnalyticsPage />} />
                <Route path="/settings" element={<SettingsPage />} />
                <Route path="/settings/notifications" element={<NotificationSettingsPage />} />
              </Route>
            </Route>
            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>
        </Suspense>
      </BrowserRouter>
      <ToastContainer />
    </QueryClientProvider>
  );
}

export default App;
