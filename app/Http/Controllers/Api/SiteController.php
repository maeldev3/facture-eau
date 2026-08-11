<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSiteRequest;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SiteController extends Controller
{
    /**
     * GET /api/sites
     * Le scope global du modèle Site (IsOwnSiteRecord) restreint déjà un
     * utilisateur non-SuperAdmin à SON propre site : la table renvoyée ne
     * contient jamais que 0 ou 1 site pour ces rôles-là.
     *
     * Sécurité du cache : la réponse "page 1 sans filtre" n'est mise en cache
     * QUE pour un SuperAdmin (liste identique pour tous les SuperAdmin, donc
     * partageable). Pour tout autre rôle, la liste dépend de l'utilisateur
     * (son site), donc on NE PEUT PAS réutiliser un cache partagé sans
     * risquer de servir le site d'un autre utilisateur : on calcule à la
     * volée (la requête est de toute façon triviale : 0 ou 1 ligne).
     */
    public function index(Request $request)
    {
        $isSuperAdmin = $request->user()?->isSuperAdmin();

        if ($isSuperAdmin && ! $request->search && $request->integer('page', 1) === 1) {
            $perPage = $request->integer('per_page', 20);

            return Cache::remember("sites:index:superadmin:{$perPage}", 600, function () use ($perPage) {
                $sites = Site::withCount('clients')->orderBy('nom')->paginate($perPage);

                return SiteResource::collection($sites)->response()->getData(true);
            });
        }

        $sites = Site::withCount('clients')
            ->when($request->search, fn ($q) => $q->where('nom', 'like', "%{$request->search}%"))
            ->orderBy('nom')
            ->paginate($request->integer('per_page', 20));

        return SiteResource::collection($sites);
    }

    /** POST /api/sites (SuperAdmin uniquement, cf. routes/api.php) */
    public function store(StoreSiteRequest $request)
    {
        $site = Site::create($request->validated());
        $this->flushCache();

        return new SiteResource($site);
    }

    /**
     * GET /api/sites/{site}
     * Route Model Binding scopé : un utilisateur non-SuperAdmin qui cible un
     * autre site que le sien reçoit une 404.
     */
    public function show(Site $site)
    {
        return new SiteResource($site->loadCount('clients'));
    }

    /**
     * PUT/PATCH /api/sites/{site}
     * Accessible à un admin de site UNIQUEMENT pour son propre site (404 sinon
     * via le scope), et à tout SuperAdmin pour n'importe quel site.
     */
    public function update(StoreSiteRequest $request, Site $site)
    {
        $site->update($request->validated());
        $this->flushCache();

        return new SiteResource($site);
    }

    /** DELETE /api/sites/{site} (SuperAdmin uniquement, cf. routes/api.php) */
    public function destroy(Site $site)
    {
        $site->delete();
        $this->flushCache();

        return response()->json(['message' => 'Site supprimé.']);
    }

    protected function flushCache(): void
    {
        foreach ([10, 15, 20, 25, 50, 100] as $perPage) {
            Cache::forget("sites:index:superadmin:{$perPage}");
        }
    }
}
