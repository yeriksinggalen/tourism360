<?php

namespace App\Http\Controllers\Operations;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use App\Services\Operations\Audit;
use App\Services\Operations\DestinationProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public const STATUSES = [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'suspended' => 'Ditangguhkan',
    ];

    public function index(Request $request): View
    {
        if ($request->query('tab') === 'audit') {
            $logs = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
                ->select('audit_logs.*', 'users.name as actor_name')
                ->orderByDesc('audit_logs.id')->paginate(20);

            return view('operations.admin.index', ['tab' => 'audit', 'logs' => $logs->withQueryString()]);
        }

        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 100) : '';
        $rawRole = $request->query('role');
        $role = is_string($rawRole) ? RoleName::tryFrom($rawRole) : null;
        $status = $request->query('status');
        $status = is_string($status) && array_key_exists($status, self::STATUSES) ? $status : null;
        $users = User::query()->with('role');

        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $users->where(fn ($query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }
        if ($role !== null) {
            $users->whereRelation('role', 'name', $role->value);
        }
        if ($status !== null) {
            $users->where('status', $status);
        }

        return view('operations.admin.index', [
            'tab' => 'accounts',
            'users' => $users->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'filters' => compact('search', 'role', 'status'),
            'activeUsers' => User::query()->where('status', 'active')->count(),
            'managedDestinations' => Destination::query()->count(),
            'roleCount' => Role::query()->count(),
        ]);
    }

    public function edit(User $user): View
    {
        $type = $this->assignmentType($user);

        return view('operations.admin.account', [
            'account' => $user,
            'assignmentType' => $type,
            'assignments' => DB::table('stakeholders')->where('user_id', $user->id)
                ->whereIn('type', ['business', 'destination_manager'])
                ->join('destinations', 'destinations.id', '=', 'stakeholders.destination_id')
                ->orderBy('destinations.name')->get(['stakeholders.id', 'stakeholders.type', 'stakeholders.name', 'destinations.name as destination_name']),
            'destinations' => $type === null ? collect() : Destination::query()->orderBy('name')
                ->whereNotIn('id', DB::table('stakeholders')->where('user_id', $user->id)->where('type', $type)->select('destination_id'))
                ->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actorId = (int) $request->user()->id;
        abort_if($actorId === $user->id, 403, 'Pengaturan peran dan status akun sendiri dikelola administrator lain.');

        $data = $request->validate([
            'role' => ['required', Rule::enum(RoleName::class)],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ]);

        DB::transaction(function () use ($actorId, $user, $data): void {
            $record = $this->lockAccountForMutation($actorId, $user);
            $role = Role::query()->where('name', $data['role'])->firstOrFail();
            $record->role()->associate($role);
            $record->status = $data['status'];
            $changed = $record->isDirty(['role_id', 'status']);
            $record->save();

            if ($changed) {
                Audit::record($actorId, 'account_access_updated', 'users', $record->id);
            }
        }, attempts: 3);

        return to_route('operations.admin.users.edit', $user)->with('operations_status', 'Akses akun diperbarui.');
    }

    public function assign(Request $request, User $user): RedirectResponse
    {
        $actorId = (int) $request->user()->id;
        $data = $request->validate([
            'destination_id' => ['required', 'integer', 'min:1', Rule::exists('destinations', 'id')],
            'assignment_name' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($actorId, $user, $data): void {
            $record = $this->lockAccountForMutation($actorId, $user);
            $type = $this->assignmentType($record);
            abort_if($type === null, 422, 'Penugasan berlaku untuk pengelola destinasi dan pelaku usaha.');

            $scope = DB::table('stakeholders')->where('user_id', $record->id)
                ->where('destination_id', $data['destination_id'])->where('type', $type);
            if ($scope->exists()) {
                return;
            }

            $assignmentId = (int) DB::table('stakeholders')->insertGetId([
                'user_id' => $record->id,
                'destination_id' => $data['destination_id'],
                'type' => $type,
                'name' => $data['assignment_name'],
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
            Audit::record($actorId, 'assignment_created', 'stakeholders', $assignmentId);
        }, attempts: 3);

        return to_route('operations.admin.users.edit', $user)->with('operations_status', 'Penugasan disimpan.');
    }

    public function revoke(Request $request, User $user, int $assignment): RedirectResponse
    {
        $actorId = (int) $request->user()->id;

        DB::transaction(function () use ($actorId, $user, $assignment): void {
            $record = $this->lockAccountForMutation($actorId, $user);
            $scope = DB::table('stakeholders')->where('id', $assignment)->where('user_id', $record->id)
                ->whereIn('type', ['business', 'destination_manager']);
            abort_if((clone $scope)->lockForUpdate()->first(['id']) === null, 404);

            if (DB::table('products')->where('stakeholder_id', $assignment)->exists()) {
                throw ValidationException::withMessages(['assignment' => 'Penugasan ini terhubung dengan layanan. Untuk menutup akses, ubah status akun.']);
            }

            $scope->delete();
            Audit::record($actorId, 'assignment_revoked', 'stakeholders', $assignment);
        }, attempts: 3);

        return to_route('operations.admin.users.edit', $user)->with('operations_status', 'Penugasan dicabut.');
    }

    public function createDestination(): View
    {
        return view('operations.admin.destination');
    }

    public function storeDestination(Request $request): RedirectResponse
    {
        $actorId = (int) $request->user()->id;
        $data = DestinationProfile::validated($request) + $request->validate([
            'slug' => ['required', 'string', 'max:150', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique('destinations', 'slug')],
        ]);

        try {
            DB::transaction(function () use ($actorId, $data): void {
                $this->lockActiveAdmin($actorId);
                $destination = new Destination;
                $destination->forceFill($data)->save();
                Audit::record($actorId, 'destination_created', 'destinations', $destination->id);
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Alamat halaman ini sudah digunakan.']);
        }

        return to_route('operations.admin.index')->with('operations_status', 'Destinasi dibuat. Pengelola dapat ditugaskan dari daftar akun.');
    }

    private function lockActiveAdmin(int $actorId): void
    {
        // Serializing privileged changes prevents mutual demotion by concurrent admins.
        $role = Role::query()->where('name', RoleName::SuperAdmin->value)->lockForUpdate()->firstOrFail();
        $actor = User::query()->whereKey($actorId)->where('role_id', $role->id)->where('status', 'active')
            ->lockForUpdate()->first(['id']);
        abort_if($actor === null, 403);
    }

    private function lockAccountForMutation(int $actorId, User $user): User
    {
        $this->lockActiveAdmin($actorId);

        return User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
    }

    private function assignmentType(User $user): ?string
    {
        return match ($user->roleName()) {
            RoleName::BusinessOwner => 'business',
            RoleName::DestinationManager => 'destination_manager',
            default => null,
        };
    }
}
