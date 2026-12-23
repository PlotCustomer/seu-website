<?php

namespace App\Http\Controllers;

use App\Models\Delegation;
use App\Models\Role;
use App\Models\User;
use App\Support\AuthorityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request, AuthorityService $authority): View
    {
        $users = User::with('roles')->orderBy('name')->get();

        return view('team.index', [
            'users' => $users,
            'roles' => Role::withCount('users')->orderBy('id')->get(),
            'roleDefinitions' => config('cms.roles'),
            'activeDelegations' => Delegation::with(['delegator', 'delegatee', 'role'])
                ->where('active', true)
                ->whereNull('revoked_at')
                ->latest()
                ->get(),
            'canManageTeam' => $authority->canManageTeam($request->user()),
        ]);
    }
}
