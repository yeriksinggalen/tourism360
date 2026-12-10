<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f8f7f2] antialiased dark:bg-zinc-900">
        <main class="flex min-h-svh flex-col items-center justify-center p-5 sm:p-10">
            <div class="flex w-full max-w-md flex-col gap-7 rounded-3xl border border-black/10 bg-white p-6 sm:p-9 dark:border-white/10 dark:bg-zinc-950">
                <a href="{{ route('home') }}" class="mx-auto flex items-center gap-2.5 text-base font-semibold text-zinc-900 dark:text-white">
                    <span class="flex size-9 items-center justify-center rounded-full bg-[#174737] text-[#f4cf86]">
                        <x-app-logo-icon class="size-8" />
                    </span>
                    {{ config('app.name') }}
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
