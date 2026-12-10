<form method="GET" action="{{ route('operations.admin.index') }}" class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(10rem,1fr)_minmax(9rem,12rem)_minmax(9rem,12rem)_auto]">
    <flux:input name="q" label="Cari akun" type="search" :value="$filters['search']" placeholder="Nama atau email" maxlength="100" />
    <flux:select name="role" label="Peran">
        <option value="">Semua peran</option>
        @foreach (\App\Enums\RoleName::cases() as $role)
            <option value="{{ $role->value }}" @selected($filters['role'] === $role)>{{ $role->label() }}</option>
        @endforeach
    </flux:select>
    <flux:select name="status" label="Status">
        <option value="">Semua status</option>
        @foreach (\App\Http\Controllers\Operations\AdminController::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
        @endforeach
    </flux:select>
    <flux:button type="submit">Terapkan filter</flux:button>
</form>

<section class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" aria-label="Daftar akun">
    @if ($users->isEmpty())
        <p class="p-8 text-sm text-zinc-600 dark:text-zinc-300">Belum ada akun yang sesuai dengan filter.</p>
    @else
        <table class="min-w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium sm:px-5">Nama dan email</th>
                    <th scope="col" class="px-4 py-3 font-medium sm:px-5">Peran</th>
                    <th scope="col" class="px-4 py-3 font-medium sm:px-5">Status</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium sm:px-5">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($users as $account)
                    <tr>
                        <th scope="row" class="px-4 py-4 text-left font-semibold sm:px-5">
                            {{ $account->name }}
                            <span class="mt-1 block text-xs font-normal text-zinc-600 dark:text-zinc-300">{{ $account->email }}</span>
                        </th>
                        <td class="px-4 py-4 sm:px-5">{{ $account->roleName()?->label() ?? 'Belum ditetapkan' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-5">
                            <flux:badge :color="$account->isActive() ? 'green' : 'amber'" size="sm">
                                {{ \App\Http\Controllers\Operations\AdminController::STATUSES[$account->status] }}
                            </flux:badge>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                            <flux:link :href="route('operations.admin.users.edit', $account)">Buka akun</flux:link>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
{{ $users->links() }}
