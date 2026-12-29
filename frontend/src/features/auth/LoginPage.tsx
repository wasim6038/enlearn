import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { useNavigate } from 'react-router-dom';
import { motion } from 'framer-motion';
import { Flame, ArrowRight, Loader2 } from 'lucide-react';
import { apiRequest, ApiClientError } from '@/lib/api';
import { useAuthStore } from '@/stores/authStore';
import { useUiStore } from '@/stores/uiStore';
import type { ApiResponse, AuthPayload } from '@/types/api';

const loginSchema = z.object({
  email: z.string().email('Enter a valid email address'),
  password: z.string().min(1, 'Password is required'),
});

const registerSchema = z
  .object({
    name: z.string().min(2, 'Name must be at least 2 characters'),
    email: z.string().email('Enter a valid email address'),
    password: z.string().min(8, 'Password must be at least 8 characters'),
    password_confirmation: z.string(),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Passwords do not match',
    path: ['password_confirmation'],
  });

const forgotSchema = z.object({
  email: z.string().email('Enter a valid email address'),
});

type Mode = 'login' | 'register' | 'forgot';

export function LoginPage() {
  const [mode, setMode] = useState<Mode>('login');
  const [submitting, setSubmitting] = useState(false);
  const [serverError, setServerError] = useState<string | null>(null);
  const setAuth = useAuthStore((s) => s.setAuth);
  const setTheme = useUiStore((s) => s.setTheme);
  const addToast = useUiStore((s) => s.addToast);
  const navigate = useNavigate();

  const loginForm = useForm<z.infer<typeof loginSchema>>({
    resolver: zodResolver(loginSchema),
  });

  const registerForm = useForm<z.infer<typeof registerSchema>>({
    resolver: zodResolver(registerSchema),
  });

  const forgotForm = useForm<z.infer<typeof forgotSchema>>({
    resolver: zodResolver(forgotSchema),
  });

  const handleLogin = async (values: z.infer<typeof loginSchema>) => {
    setSubmitting(true);
    setServerError(null);
    try {
      const res = await apiRequest<ApiResponse<AuthPayload>>('/auth/login', {
        method: 'POST',
        body: JSON.stringify(values),
      });
      setAuth(res.data.token, res.data.user);
      if (res.data.user.settings?.theme) {
        setTheme(res.data.user.settings.theme);
      }
      addToast({ title: 'Welcome back', variant: 'success' });
      navigate('/', { replace: true });
    } catch (err) {
      setServerError(err instanceof ApiClientError ? err.message : 'Unable to sign in.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleRegister = async (values: z.infer<typeof registerSchema>) => {
    setSubmitting(true);
    setServerError(null);
    try {
      const res = await apiRequest<ApiResponse<AuthPayload>>('/auth/register', {
        method: 'POST',
        body: JSON.stringify(values),
      });
      setAuth(res.data.token, res.data.user);
      addToast({ title: 'Account created', description: 'Your daily plan is ready.', variant: 'success' });
      navigate('/', { replace: true });
    } catch (err) {
      setServerError(err instanceof ApiClientError ? err.message : 'Unable to register.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleForgot = async (values: z.infer<typeof forgotSchema>) => {
    setSubmitting(true);
    setServerError(null);
    try {
      const res = await apiRequest<ApiResponse<null>>('/auth/forgot-password', {
        method: 'POST',
        body: JSON.stringify(values),
      });
      addToast({ title: 'Reset link requested', description: res.message, variant: 'info' });
      setMode('login');
    } catch (err) {
      setServerError(err instanceof ApiClientError ? err.message : 'Request failed.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="flex min-h-screen items-center justify-center bg-[#faf9f6] px-4 py-12 dark:bg-slate-950">
      <motion.div
        initial={{ opacity: 0, y: 12 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.2 }}
        className="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8"
      >
        <div className="flex items-center gap-3">
          <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-700 text-white">
            <Flame className="h-5 w-5" />
          </div>
          <div>
            <h1 className="text-lg font-bold text-zinc-900 dark:text-slate-100">
              My English Journey
            </h1>
            <p className="text-xs text-zinc-500 dark:text-slate-400">
              Structured daily listening, vocabulary & speaking
            </p>
          </div>
        </div>

        <div className="mt-6 flex rounded-xl bg-zinc-100 p-1 dark:bg-slate-800">
          <button
            type="button"
            onClick={() => { setMode('login'); setServerError(null); }}
            className={`flex-1 rounded-lg py-2 text-sm font-medium transition-colors ${
              mode === 'login'
                ? 'bg-white text-zinc-900 shadow-xs dark:bg-slate-900 dark:text-slate-100'
                : 'text-zinc-600 dark:text-slate-400'
            }`}
          >
            Sign In
          </button>
          <button
            type="button"
            onClick={() => { setMode('register'); setServerError(null); }}
            className={`flex-1 rounded-lg py-2 text-sm font-medium transition-colors ${
              mode === 'register'
                ? 'bg-white text-zinc-900 shadow-xs dark:bg-slate-900 dark:text-slate-100'
                : 'text-zinc-600 dark:text-slate-400'
            }`}
          >
            Create Account
          </button>
        </div>

        {serverError && (
          <div
            role="alert"
            className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
          >
            {serverError}
          </div>
        )}

        {mode === 'login' && (
          <form onSubmit={loginForm.handleSubmit(handleLogin)} className="mt-5 space-y-4">
            <div>
              <label htmlFor="login-email" className="block text-sm font-medium">
                Email
              </label>
              <input
                id="login-email"
                type="email"
                autoComplete="email"
                {...loginForm.register('email')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {loginForm.formState.errors.email && (
                <p className="mt-1 text-xs text-rose-600">{loginForm.formState.errors.email.message}</p>
              )}
            </div>

            <div>
              <div className="flex items-center justify-between">
                <label htmlFor="login-password" className="block text-sm font-medium">
                  Password
                </label>
                <button
                  type="button"
                  onClick={() => { setMode('forgot'); setServerError(null); }}
                  className="text-xs font-medium text-teal-700 hover:underline dark:text-teal-400"
                >
                  Forgot password?
                </button>
              </div>
              <input
                id="login-password"
                type="password"
                autoComplete="current-password"
                {...loginForm.register('password')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {loginForm.formState.errors.password && (
                <p className="mt-1 text-xs text-rose-600">{loginForm.formState.errors.password.message}</p>
              )}
            </div>

            <button
              type="submit"
              disabled={submitting}
              className="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60"
            >
              {submitting ? <Loader2 className="h-4 w-4 animate-spin" /> : <ArrowRight className="h-4 w-4" />}
              <span>Sign In</span>
            </button>
          </form>
        )}

        {mode === 'register' && (
          <form onSubmit={registerForm.handleSubmit(handleRegister)} className="mt-5 space-y-4">
            <div>
              <label htmlFor="reg-name" className="block text-sm font-medium">
                Full Name
              </label>
              <input
                id="reg-name"
                type="text"
                autoComplete="name"
                {...registerForm.register('name')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {registerForm.formState.errors.name && (
                <p className="mt-1 text-xs text-rose-600">{registerForm.formState.errors.name.message}</p>
              )}
            </div>

            <div>
              <label htmlFor="reg-email" className="block text-sm font-medium">
                Email
              </label>
              <input
                id="reg-email"
                type="email"
                autoComplete="email"
                {...registerForm.register('email')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {registerForm.formState.errors.email && (
                <p className="mt-1 text-xs text-rose-600">{registerForm.formState.errors.email.message}</p>
              )}
            </div>

            <div>
              <label htmlFor="reg-password" className="block text-sm font-medium">
                Password
              </label>
              <input
                id="reg-password"
                type="password"
                autoComplete="new-password"
                {...registerForm.register('password')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {registerForm.formState.errors.password && (
                <p className="mt-1 text-xs text-rose-600">{registerForm.formState.errors.password.message}</p>
              )}
            </div>

            <div>
              <label htmlFor="reg-confirm" className="block text-sm font-medium">
                Confirm Password
              </label>
              <input
                id="reg-confirm"
                type="password"
                autoComplete="new-password"
                {...registerForm.register('password_confirmation')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {registerForm.formState.errors.password_confirmation && (
                <p className="mt-1 text-xs text-rose-600">
                  {registerForm.formState.errors.password_confirmation.message}
                </p>
              )}
            </div>

            <button
              type="submit"
              disabled={submitting}
              className="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60"
            >
              {submitting ? <Loader2 className="h-4 w-4 animate-spin" /> : <ArrowRight className="h-4 w-4" />}
              <span>Create Account</span>
            </button>
          </form>
        )}

        {mode === 'forgot' && (
          <form onSubmit={forgotForm.handleSubmit(handleForgot)} className="mt-5 space-y-4">
            <p className="text-sm text-zinc-600 dark:text-slate-400">
              Enter your email address and we will send a password reset link.
            </p>
            <div>
              <label htmlFor="forgot-email" className="block text-sm font-medium">
                Email
              </label>
              <input
                id="forgot-email"
                type="email"
                {...forgotForm.register('email')}
                className="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
              />
              {forgotForm.formState.errors.email && (
                <p className="mt-1 text-xs text-rose-600">{forgotForm.formState.errors.email.message}</p>
              )}
            </div>

            <div className="flex gap-2">
              <button
                type="button"
                onClick={() => setMode('login')}
                className="flex-1 rounded-xl border border-zinc-300 px-4 py-2.5 text-sm font-medium dark:border-slate-700"
              >
                Back
              </button>
              <button
                type="submit"
                disabled={submitting}
                className="flex flex-1 items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60"
              >
                {submitting && <Loader2 className="h-4 w-4 animate-spin" />}
                <span>Send Link</span>
              </button>
            </div>
          </form>
        )}
      </motion.div>
    </div>
  );
}
