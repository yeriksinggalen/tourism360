<x-layouts::app :title="html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES, 'UTF-8')">
    @php
        $workspaceIcon = match (true) {
            request()->routeIs('operations.business.*') => 'building-storefront',
            request()->routeIs('operations.destinations.*', 'capacity.*') => 'map-pin',
            default => 'shield-check',
        };
    @endphp
    <div class="mx-auto w-full max-w-7xl space-y-6 sm:space-y-8">
        <x-workspace-hero
            :title="__(html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES, 'UTF-8'))"
            :description="__(trim($__env->yieldContent('description')))"
            :eyebrow="__('Operations workspace')"
            :icon="$workspaceIcon"
        >
            @hasSection('back')
                <x-slot:back>@yield('back')</x-slot:back>
            @endif
            @hasSection('actions')
                <x-slot:actions>@yield('actions')</x-slot:actions>
            @endif
        </x-workspace-hero>

        @session('operations_status')
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
                {{ $value }}
            </p>
        @endsession
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-100">
                <p class="font-semibold">Periksa kembali formulir.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('workspace')
    </div>
</x-layouts::app>
