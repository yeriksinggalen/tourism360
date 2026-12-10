<section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">Solusi mahasiswa</h2>
        @include('learning.partials.status', ['status' => $submission->status])
    </div>
    <div>
        <h3 class="text-sm font-semibold">Masalah dan analisis</h3>
        <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-zinc-700 dark:text-zinc-200">{{ $submission->problem ?? '—' }}</p>
    </div>
    @if ($requirements !== [])
        <div>
            <h3 class="text-sm font-semibold">Kebutuhan solusi</h3>
            <ul class="mt-2 list-disc space-y-1 break-words ps-5 text-sm text-zinc-700 dark:text-zinc-200">
                @foreach ($requirements as $requirement)
                    @if (is_string($requirement))
                        <li>{{ $requirement }}</li>
                    @endif
                @endforeach
            </ul>
        </div>
    @endif
    @if (is_string($submission->prototype_url) && preg_match('~^https?://~i', $submission->prototype_url))
        <a href="{{ $submission->prototype_url }}" rel="noreferrer noopener" class="inline-flex text-sm font-semibold text-emerald-700 underline underline-offset-4 dark:text-emerald-300">Lihat prototipe</a>
    @endif
    @if ($roadmap->isNotEmpty())
        <div>
            <h3 class="text-sm font-semibold">Peta jalan</h3>
            <ol class="mt-2 list-decimal space-y-2 break-words ps-5 text-sm text-zinc-700 dark:text-zinc-200">
                @foreach ($roadmap as $item)
                    <li>
                        {{ $item->action }}
                        @if ($item->target_date)
                            <span class="ms-1 text-xs text-zinc-500 dark:text-zinc-400">{{ \Illuminate\Support\Facades\Date::parse($item->target_date)->locale('id')->translatedFormat('j M Y') }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</section>
