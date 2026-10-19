<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitationMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::in(array_keys(config('roles.roles')))],
            'statut' => ['nullable', Rule::in(['active', 'pending', 'expired', 'deactivated'])],
        ]);

        $users = User::with('inviter')
            ->withCount(['createdReservations', 'receivedPayments'])
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->orderByRaw('deactivated_at is not null')
            ->orderBy('name')
            ->get();

        if ($status = $filters['statut'] ?? null) {
            $users = $users->filter(fn (User $user) => $user->accountStatus() === $status)->values();
        }

        $all = User::all();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'stats' => [
                'managers' => $all->filter(fn ($u) => $u->isManager() && $u->accountStatus() === 'active')->count(),
                'staff' => $all->filter(fn ($u) => $u->isStaff() && $u->accountStatus() === 'active')->count(),
                'pending' => $all->filter(fn ($u) => in_array($u->accountStatus(), ['pending', 'expired'], true))->count(),
                'deactivated' => $all->filter(fn ($u) => $u->isDeactivated())->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.users.create', ['user' => new User(['role' => User::ROLE_STAFF])]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(config('roles.roles')))],
        ], [
            'email.unique' => 'Un compte existe déjà avec cet email.',
        ]);

        $user = User::create([
            ...$validated,
            'password' => Hash::make(Str::random(40)),
            'invited_by' => $request->user()->id,
            'invitation_token' => Str::random(48),
            'invitation_expires_at' => now()->addDays(User::INVITATION_DAYS),
        ]);

        return $this->afterInvitation($user, 'Invitation créée pour '.$user->name.'.');
    }

    public function edit(User $user)
    {
        $user->loadCount(['createdReservations', 'receivedPayments'])->load('inviter');

        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(config('roles.roles')))],
        ]);

        if ($validated['role'] !== $user->role) {
            if ($user->is($request->user())) {
                return back()->withInput()->with('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            }

            if ($user->isManager() && $this->isLastActiveManager($user)) {
                return back()->withInput()->with('error', 'Impossible de rétrograder le dernier gérant actif.');
            }
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')->with('status', 'Utilisateur mis à jour.');
    }

    public function resendInvitation(User $user)
    {
        if (! $user->isPendingInvitation()) {
            return back()->with('error', 'Ce compte est déjà actif.');
        }

        $user->update([
            'invitation_token' => Str::random(48),
            'invitation_expires_at' => now()->addDays(User::INVITATION_DAYS),
        ]);

        return $this->afterInvitation($user, 'Nouvelle invitation générée pour '.$user->name.' (l\'ancien lien ne fonctionne plus).');
    }

    public function deactivate(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($user->isManager() && $this->isLastActiveManager($user)) {
            return back()->with('error', 'Impossible de désactiver le dernier gérant actif.');
        }

        $user->update(['deactivated_at' => now()]);

        return back()->with('status', $user->name.' ne peut plus se connecter. Son historique est conservé.');
    }

    public function reactivate(User $user)
    {
        $user->update(['deactivated_at' => null]);

        return back()->with('status', $user->name.' peut de nouveau se connecter.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($user->isManager() && $this->isLastActiveManager($user)) {
            return back()->with('error', 'Impossible de supprimer le dernier gérant actif.');
        }

        if ($user->hasActivity()) {
            return back()->with('error', $user->name.' a saisi des réservations ou des encaissements : désactivez le compte pour conserver la traçabilité.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Utilisateur supprimé.');
    }

    /**
     * Email the invitation when possible, and always show the link so the manager
     * can also send it by WhatsApp (mail may not be configured yet).
     */
    private function afterInvitation(User $user, string $message)
    {
        $url = route('invitations.accept', $user->invitation_token);

        try {
            Mail::to($user->email)->send(new UserInvitationMail($user));
            $mailed = true;
        } catch (\Throwable $e) {
            Log::warning('Invitation email failed', ['user' => $user->id, 'error' => $e->getMessage()]);
            $mailed = false;
        }

        return redirect()->route('admin.users.index')
            ->with('status', $message)
            ->with('invitation', [
                'name' => $user->name,
                'url' => $url,
                'mailed' => $mailed,
                'expires' => $user->invitation_expires_at->format('d/m/Y'),
            ]);
    }

    private function isLastActiveManager(User $user): bool
    {
        return User::activeManagers()->whereKeyNot($user->id)->doesntExist();
    }
}
