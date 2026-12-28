<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('Sign in')])
    </head>
    <body class="text-ink-900 antialiased dark:text-white">
        {{-- Page: grey background with a faint dot grid --}}
        <div class="flex min-h-screen flex-col items-center bg-ink-100 bg-[radial-gradient(var(--color-ink-200)_1px,transparent_1px)] bg-size-[22px_22px] px-4 dark:bg-ink-950 dark:bg-[radial-gradient(var(--color-ink-800)_1px,transparent_1px)]">

            {{-- The card sits in the middle of the screen --}}
            <div class="flex w-full flex-1 items-center justify-center py-8">
                {{-- See-through square card: the dot grid shows through it --}}
                <main class="flex aspect-square w-full max-w-sm flex-col justify-center rounded-2xl border border-white/70 bg-white/60 p-6 text-center shadow-lg shadow-ink-900/10 backdrop-blur sm:p-10 dark:border-ink-700/60 dark:bg-ink-900/60">
                    <img src="/images/signaturecare-logo.png" alt="SignatureCare Emergency Center" class="mx-auto w-56 dark:hidden" />
                    <img src="/images/signaturecare-logo-white.png" alt="SignatureCare Emergency Center" class="mx-auto hidden w-56 dark:block" />

                    <h1 class="mt-8 text-3xl font-extrabold tracking-tight">{{ __('Site Visits') }}</h1>
                    <p class="mt-2 text-sm text-ink-500 dark:text-ink-300">{{ __('Sign in with your approved Google account.') }}</p>

                    @error('google')
                        <flux:callout variant="danger" icon="lock-closed" class="mt-6 text-center" :heading="$message" />
                    @enderror

                    <a
                        href="{{ route('auth.google.redirect') }}"
                        data-test="google-login-button"
                        class="mt-8 flex h-12 w-full items-center justify-center gap-3 rounded-lg border border-ink-200 bg-white text-sm font-semibold tracking-wide text-ink-800 uppercase hover:border-ink-400 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 dark:border-ink-700 dark:bg-ink-800 dark:text-white dark:hover:border-ink-500 dark:hover:bg-ink-700"
                    >
                        <svg class="size-5" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z" />
                            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
                            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z" />
                            <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
                        </svg>

                        {{ __('Sign in with Google') }}
                    </a>
                </main>
            </div>

            {{-- Pinned to the bottom of the page --}}
            <footer class="flex w-full items-center justify-between pb-4 text-xs text-ink-500 dark:text-ink-400">
                <span>&copy; {{ date('Y') }} SignatureCare Emergency Center</span>

                <flux:button
                    x-data
                    x-on:click="$flux.dark = ! $flux.dark"
                    variant="subtle"
                    size="sm"
                    square
                    :aria-label="__('Switch between light and dark mode')"
                >
                    <flux:icon.moon variant="mini" class="dark:hidden" />
                    <flux:icon.sun variant="mini" class="hidden dark:block" />
                </flux:button>
            </footer>
        </div>

        @fluxScripts
    </body>
</html>
