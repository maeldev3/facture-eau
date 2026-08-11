<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * GET /api/users (admin de site ou superadmin)
     *
     * Le scope global BelongsToOwnSite (sur le modèle User) restreint déjà
     * automatiquement un admin de site aux utilisateurs de SON site : un admin
     * ne peut plus voir/lister les comptes d'un autre site, même en forçant le
     * paramètre ?site_id= dans la requête. Seul le SuperAdmin voit tout.
     */
    public function index(Request $request)
    {
        return User::with('site')
            ->when($request->user()->isSuperAdmin() && $request->site_id, fn ($q) => $q->where('site_id', $request->site_id))
            ->when($request->role, fn ($q) => $q->where('role', $request->role))
            ->orderBy('nom')
            ->paginate($request->integer('per_page', 20));
    }

    /** POST /api/users (admin de site ou superadmin) */
    public function store(Request $request)
    {
        $acteur = $request->user();

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in($this->rolesAssignablesPar($acteur))],
            'site_id' => ['nullable', 'exists:sites,id'],
        ]);

        // Un admin de site ne peut créer des comptes QUE pour son propre site,
        // quelle que soit la valeur de site_id envoyée par le client.
        if (! $acteur->isSuperAdmin()) {
            $data['site_id'] = $acteur->site_id;
        }

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return response()->json($user, 201);
    }

    /**
     * PUT /api/users/{user} (admin de site ou superadmin)
     * Le Route Model Binding applique automatiquement le scope de site : un
     * admin qui tente de modifier un utilisateur d'un autre site reçoit une 404.
     */
    public function update(Request $request, User $user)
    {
        $acteur = $request->user();

        $data = $request->validate([
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'prenom' => ['nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['sometimes', 'required', Rule::in($this->rolesAssignablesPar($acteur))],
            'site_id' => ['nullable', 'exists:sites,id'],
            'is_active' => ['boolean'],
        ]);

        if (! $acteur->isSuperAdmin()) {
            // Un admin de site ne peut ni changer le rôle d'un utilisateur vers
            // admin/superadmin (déjà bloqué par rolesAssignablesPar), ni le faire
            // basculer vers un autre site.
            $data['site_id'] = $acteur->site_id;
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return $user;
    }

    /** DELETE /api/users/{user} (admin de site ou superadmin) */
    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    /**
     * Rôles qu'un utilisateur donné a le droit d'attribuer à un tiers.
     * SuperAdmin : tous les rôles (y compris admin/superadmin).
     * Admin de site : uniquement agent/lecteur (jamais admin, jamais superadmin) —
     * sans cela, un simple admin pourrait se créer/promouvoir un compte superadmin
     * et contourner entièrement l'isolation par site.
     */
    protected function rolesAssignablesPar(User $acteur): array
    {
        return $acteur->isSuperAdmin() ? User::ROLES : User::ROLES_ASSIGNABLES_PAR_ADMIN;
    }
}
