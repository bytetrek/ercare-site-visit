<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('Sign in')])
    </head>
    <body class="min-h-screen bg-ink-50 text-ink-900 antialiased dark:bg-ink-950 dark:text-white">
        <main class="flex min-h-screen items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm">
                {{-- The teal top edge is the only accent on the page --}}
                <div class="rounded-lg border border-t-2 border-ink-200 border-t-brand-600 bg-white p-6 sm:p-8 dark:border-ink-800 dark:border-t-brand-500 dark:bg-ink-900">
                    <img src="/images/signaturecare-logo.png" alt="SignatureCare Emergency Center" class="w-44 dark:hidden" />
                    <img src="/images/signaturecare-logo-white.png" alt="SignatureCare Emergency Center" class="hidden w-44 dark:block" />

                    <h1 class="mt-8 text-2xl font-extrabold tracking-tight">{{ __('Site Visit Portal') }}</h1>
                    <p class="mt-1.5 text-sm text-ink-500 dark:text-ink-300">{{ __('Sign in with your approved Google account.') }}</p>

                    @error('google')
                        <flux:callout variant="danger" icon="lock-closed" class="mt-6" :heading="$message" />
                    @enderror

                    <flux:button :href="route('auth.google.redirect')" class="mt-6 w-full" data-test="google-login-button">
                        <svg class="size-5" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z" />
                            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
                            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z" />
                            <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
                        </svg>

                        {{ __('Sign in with Google') }}
                    </flux:button>
                </div>
            </div>
        </main>

        @fluxScripts
    </body>
</html>
