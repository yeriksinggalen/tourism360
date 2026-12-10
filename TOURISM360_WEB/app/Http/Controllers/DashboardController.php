<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardOverview;
use App\Support\Workspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardOverview $overview): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $role = $user->roleName();
        abort_if($role === null, 403);

        return view('dashboard', [
            'user' => $user,
            'role' => $role,
            'overview' => Workspace::overview($role),
            ...$overview->build($user, $role),
            'links' => Workspace::links($role),
        ]);
    }
}
