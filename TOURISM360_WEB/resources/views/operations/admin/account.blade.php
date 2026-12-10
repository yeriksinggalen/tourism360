@extends('operations.layout')

@section('title', $account->name)
@section('description', $account->email)

@section('back')
    <flux:link :href="route('operations.admin.index')" class="text-sm">Kembali ke daftar akun</flux:link>
@endsection

@section('workspace')
    <div class="grid items-start gap-5 xl:grid-cols-2">
        <section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Peran dan status</h2>
            @if (auth()->id() === $account->id)
                <p class="text-sm leading-6 text-zinc-600 dark:text-zinc-300">Administrator lain dapat mengubah akses akun Anda.</p>
            @else
                <form method="POST" action="{{ route('operations.admin.users.update', $account) }}" class="space-y-5">
                    @csrf
                    @method('PATCH')
                    <flux:select name="role" label="Peran" required>
                        <option value="">Pilih peran</option>
                        @foreach (\App\Enums\RoleName::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $account->roleName()?->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select name="status" label="Status akun" required>
                        @foreach (\App\Http\Controllers\Operations\AdminController::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $account->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:button variant="primary" type="submit">Simpan akses</flux:button>
                </form>
            @endif
        </section>

        <section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Penugasan destinasi</h2>
            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($assignments as $assignment)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0">
                        <div>
                            <p class="text-sm font-semibold">{{ $assignment->destination_name }}</p>
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $assignment->type === 'business' ? 'Pelaku usaha' : 'Pengelola destinasi' }} · {{ $assignment->name }}</p>
                        </div>
                        <form method="POST" action="{{ route('operations.admin.users.revoke', [$account, $assignment->id]) }}">
                            @csrf
                            @method('DELETE')
                            <flux:button type="submit" size="sm" variant="ghost" :aria-label="'Cabut penugasan '.$assignment->destination_name">Cabut</flux:button>
                        </form>
                    </li>
                @empty
                    <li class="text-sm text-zinc-600 dark:text-zinc-300">Akun ini belum memiliki penugasan.</li>
                @endforelse
            </ul>

            @if ($assignmentType !== null)
                @if ($destinations->isNotEmpty())
                    <form method="POST" action="{{ route('operations.admin.users.assign', $account) }}" class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        @csrf
                        <flux:select name="destination_id" label="Destinasi untuk ditugaskan" required>
                            <option value="">Pilih destinasi</option>
                            @foreach ($destinations as $destination)
                                <option value="{{ $destination->id }}" @selected((string) old('destination_id') === (string) $destination->id)>{{ $destination->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input name="assignment_name" label="Nama organisasi atau penanggung jawab" :value="old('assignment_name', $account->name)" maxlength="255" required />
                        <flux:button variant="primary" type="submit">Tambah penugasan</flux:button>
                    </form>
                @else
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">Semua destinasi yang tersedia sudah ditugaskan ke akun ini.</p>
                @endif
            @endif
        </section>
    </div>
@endsection
