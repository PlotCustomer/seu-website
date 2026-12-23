<?php

namespace App\Http\Controllers;

use App\Models\Delegation;
use App\Models\User;
use App\Support\AuditService;
use App\Support\AuthorityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DelegationController extends Controller
{
    public function __construct(
        private AuthorityService $authority,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->authority->canManageDelegations($request->user()), 403);

        $user = $request->user();
        $query = Delegation::with(['delegator', 'delegatee', 'role'])->latest();

        if (! $this->authority->hasRole($user, 'Vice Chancellor')) {
            $query->where(function ($builder) use ($user) {
                $builder->where('delegator_id', $user->id)
                    ->orWhere('delegatee_id', $user->id);
            });
        }

        return view('delegations.index', [
            'delegations' => $query->get(),
            'users' => User::with('roles')->orderBy('name')->get(),
            'myRoles' => $user->roles()->get(),
            'effectiveAuthorities' => $this->authority->authorities($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->authority->canManageDelegations($request->user()), 403);

        $validated = $request->validate([
            'delegatee_id' => ['required', 'exists:users,id'],
            'role_id' => ['required', 'exists:roles,id'],
            'scope_type' => ['required', Rule::in(['institution', 'faculty', 'department'])],
            'scope_value' => ['nullable', 'string', 'max:160'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $delegator = $request->user();

        if ((int) $validated['delegatee_id'] === $delegator->id) {
            return back()->withErrors(['delegatee_id' => 'You cannot delegate authority to yourself.'])->withInput();
        }

        $assignedRole = $delegator->roles()->where('roles.id', $validated['role_id'])->first();
        if (! $assignedRole) {
            return back()->withErrors(['role_id' => 'You can only delegate a role you directly hold.'])->withInput();
        }

        if (! $this->requestedScopeWithinAuthority($validated, $assignedRole->pivot->scope_type, $assignedRole->pivot->scope_value)) {
            return back()->withErrors(['scope_type' => 'The requested scope is broader than your own authority.'])->withInput();
        }

        if ($validated['scope_type'] !== 'institution' && blank($validated['scope_value'] ?? null)) {
            return back()->withErrors(['scope_value' => 'Please provide the faculty or department this delegation covers.'])->withInput();
        }

        $delegation = Delegation::create([
            'delegator_id' => $delegator->id,
            'delegatee_id' => $validated['delegatee_id'],
            'role_id' => $validated['role_id'],
            'scope_type' => $validated['scope_type'],
            'scope_value' => $validated['scope_type'] === 'institution' ? null : $validated['scope_value'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'active' => true,
            'reason' => $validated['reason'] ?? null,
        ]);

        $this->audit->log('delegation.created', $delegation, [
            'delegatee' => $delegation->delegatee->name,
            'role' => $delegation->role->name,
            'scope_type' => $delegation->scope_type,
            'scope_value' => $delegation->scope_value,
            'starts_at' => $delegation->starts_at->toDateString(),
            'ends_at' => $delegation->ends_at?->toDateString(),
        ]);

        return redirect()->route('delegations.index')->with('status', 'Delegated authority recorded.');
    }

    public function revoke(Request $request, Delegation $delegation): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $delegation->delegator_id === $user->id || $this->authority->hasRole($user, 'Vice Chancellor'),
            403
        );

        if (! $delegation->active) {
            return redirect()->route('delegations.index')->with('status', 'This delegation is already inactive.');
        }

        $delegation->update([
            'active' => false,
            'revoked_at' => now(),
        ]);

        $this->audit->log('delegation.revoked', $delegation, [
            'delegatee' => $delegation->delegatee->name,
            'role' => $delegation->role->name,
        ]);

        return redirect()->route('delegations.index')->with('status', 'Delegation revoked.');
    }

    private function requestedScopeWithinAuthority(array $requested, ?string $assignedType, ?string $assignedValue): bool
    {
        $assignedType = $assignedType ?: 'institution';

        if ($assignedType === 'institution') {
            return true;
        }

        if ($requested['scope_type'] === 'institution') {
            return false;
        }

        if (blank($assignedValue) || blank($requested['scope_value'] ?? null)) {
            return false;
        }

        return strcasecmp((string) $requested['scope_value'], (string) $assignedValue) === 0;
    }
}
