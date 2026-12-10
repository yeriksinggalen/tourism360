@if (session('learning_status'))
    <p role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-100">
        {{ session('learning_status') }}
    </p>
@endif

@if ($errors->any())
    <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-950 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-100">
        <p class="font-semibold">Periksa isian berikut.</p>
        <ul class="mt-2 list-disc space-y-1 ps-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
