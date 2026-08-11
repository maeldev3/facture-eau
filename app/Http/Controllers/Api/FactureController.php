<?php

namespace App\Http\Controllers\Api;

use App\Exports\FacturesExport;
use App\Exports\FacturesImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFactureRequest;
use App\Http\Resources\FactureResource;
use App\Imports\FacturesImport;
use App\Mail\FactureMail;
use App\Models\Client;
use App\Models\ConfigTaxe;
use App\Models\Facture;
use App\Models\Releve;
use App\Services\FactureService;
use App\Support\RecapitulatifCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use ZipArchive;

class FactureController extends Controller
{
    public function __construct(protected FactureService $factureService) {}

    /** GET /api/factures */
    public function index(Request $request)
    {
        $factures = Facture::with(['client', 'site'])
            ->when($request->site_id, fn ($q) => $q->where('site_id', $request->site_id))
            ->when($request->client_id, fn ($q) => $q->where('client_id', $request->client_id))
            ->when($request->mois, fn ($q) => $q->where('mois', $request->mois))
            ->when($request->annee, fn ($q) => $q->where('annee', $request->annee))
            ->when($request->statut, fn ($q) => $q->where('statut', $request->statut))
            ->orderByDesc('annee')->orderByDesc('mois')
            ->paginate($request->integer('per_page', 20));

        return FactureResource::collection($factures);
    }

    /**
     * POST /api/factures/generer  { releve_id }
     * Génère une facture à partir d'un relevé existant (recommandé).
     */
    public function genererDepuisReleve(Request $request)
    {
        $request->validate(['releve_id' => ['required', 'exists:releves,id']]);
        $releve = Releve::with('client.site')->findOrFail($request->releve_id);

        $facture = $this->factureService->genererDepuisReleve($releve, $request->user());
        RecapitulatifCache::forget($facture->mois, $facture->annee, $facture->site_id);

        return new FactureResource($facture->load(['client', 'site']));
    }

    /**
     * POST /api/factures  { client_id, mois, annee, ancien_index, nouvel_index }
     * Génération manuelle (sans relevé préalable).
     */
    public function store(StoreFactureRequest $request)
    {
        $client = Client::with('site')->findOrFail($request->client_id);
        $donnees = $this->factureService->calculer($client, (float) $request->ancien_index, (float) $request->nouvel_index);

        $donnees['numero_facture'] = $this->factureService->genererNumero();
        $donnees['client_id'] = $client->id;
        $donnees['site_id'] = $client->site_id;
        $donnees['mois'] = $request->mois;
        $donnees['annee'] = $request->annee;
        $donnees['date_facture'] = now()->toDateString();
        $donnees['date_echeance'] = now()->addDays(20)->toDateString();
        $donnees['statut'] = 'non_payee';
        $donnees['agent_id'] = $request->user()?->id;

        $facture = Facture::updateOrCreate(
            ['client_id' => $client->id, 'mois' => $request->mois, 'annee' => $request->annee],
            $donnees
        );

        RecapitulatifCache::forget($facture->mois, $facture->annee, $facture->site_id);

        return new FactureResource($facture->load(['client', 'site']));
    }

    /**
     * POST /api/factures/generer-lot  { site_id?, mois, annee }
     * Génère en lot les factures de tous les relevés du mois/année (et site) qui n'ont pas encore de facture.
     *
     * Optimisations par rapport à une simple boucle "map" :
     *  - une seule requête pour charger tous les relevés (with client.site) : pas de N+1 ;
     *  - la ConfigTaxe de chaque site est résolue UNE FOIS par site (via cache ConfigTaxe::pour,
     *    donc au pire 1 requête par site distinct, pas 1 par relevé) ;
     *  - le numéro de facture est réservé UNE SEULE FOIS pour tout le lot (prochaineSequence),
     *    puis incrémenté en mémoire -> on évite N requêtes COUNT(*) sur la table factures ;
     *  - toute l'opération est encapsulée dans UNE transaction : soit tout est écrit, soit rien
     *    (au lieu d'une transaction par facture), ce qui réduit fortement le nombre d'aller-retours
     *    avec la base et le risque d'incohérence en cas d'erreur au milieu du lot.
     */
    public function genererEnLot(Request $request)
    {
        $request->validate([
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'site_id' => ['nullable', 'exists:sites,id'],
        ]);

        $releves = Releve::with('client.site')
            ->whereDoesntHave('facture')
            ->where('mois', $request->mois)
            ->where('annee', $request->annee)
            ->when($request->site_id, fn ($q) => $q->where('site_id', $request->site_id))
            ->get();

        if ($releves->isEmpty()) {
            return response()->json(['message' => '0 facture(s) générée(s).', 'factures' => []]);
        }

        $agent = $request->user();
        $sequence = $this->factureService->prochaineSequence((int) $request->annee);

        $factures = DB::transaction(function () use ($releves, $agent, &$sequence, $request) {
            $configsParSite = [];

            return $releves->map(function (Releve $releve) use (&$configsParSite, &$sequence, $agent) {
                // Une seule résolution de ConfigTaxe par site (mise en cache par ConfigTaxe::pour
                // en plus, donc ce tableau évite même le hit de cache répété dans la boucle).
                $configsParSite[$releve->site_id] ??= ConfigTaxe::pour($releve->site_id);

                $numero = $this->factureService->genererNumero($sequence);
                $sequence++;

                return $this->factureService->genererDepuisReleve(
                    $releve,
                    $agent,
                    $configsParSite[$releve->site_id],
                    $numero
                );
            });
        });

        // Une seule invalidation par (mois, annee, site) touché, pas une par facture.
        $releves->pluck('site_id')->unique()->each(
            fn ($siteId) => RecapitulatifCache::forget($request->mois, $request->annee, $siteId)
        );
        RecapitulatifCache::forget($request->mois, $request->annee, null);

        return response()->json([
            'message' => $factures->count().' facture(s) générée(s).',
            'factures' => FactureResource::collection($factures),
        ]);
    }

    /** GET /api/factures/{facture} */
    public function show(Facture $facture)
    {
        return new FactureResource($facture->load(['client.site', 'site', 'paiements']));
    }

    /** DELETE /api/factures/{facture} */
    public function destroy(Facture $facture)
    {
        RecapitulatifCache::forget($facture->mois, $facture->annee, $facture->site_id);
        $facture->delete();

        return response()->json(['message' => 'Facture supprimée.']);
    }

    /** POST /api/factures/bulk-delete */
    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => ['required', 'array', 'min:1']]);

        // On récupère les couples (mois, annee, site_id) distincts AVANT suppression
        // pour ne rafraîchir que les récapitulatifs réellement impactés.
        Facture::whereIn('id', $request->ids)
            ->get(['mois', 'annee', 'site_id'])
            ->unique(fn ($f) => "{$f->mois}-{$f->annee}-{$f->site_id}")
            ->each(fn ($f) => RecapitulatifCache::forget($f->mois, $f->annee, $f->site_id));

        $count = Facture::whereIn('id', $request->ids)->delete();

        return response()->json(['message' => "{$count} facture(s) supprimée(s)."]);
    }

    /** GET /api/factures/export (Excel) */
    public function export(Request $request)
    {
        return Excel::download(new FacturesExport($request->all()), 'factures_'.now()->format('Y-m-d_His').'.xlsx');
    }

    /** GET /api/factures/import/template */
    public function importTemplate()
    {
        return Excel::download(new FacturesImportTemplateExport(), 'modele_import_factures.xlsx');
    }

    /**
     * POST /api/factures/import  (multipart/form-data : champ "file")
     * Import en masse de factures depuis un fichier Excel/CSV : seuls le
     * client, la période et les index sont lus, tous les montants sont
     * recalculés via FactureService (mêmes règles que la création manuelle),
     * pour éviter d'importer des totaux incohérents avec la config de taxe
     * actuelle. Voir App\Imports\FacturesImport.
     *
     * ?dry_run=1 : rapport prévisionnel sans écriture en base.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        $import = new FacturesImport($request->user(), $this->factureService, $request->boolean('dry_run'));
        Excel::import($import, $request->file('file'));

        if (! $request->boolean('dry_run')) {
            $import->invaliderCacheRecapitulatif();
        }

        return response()->json([
            'dry_run' => $request->boolean('dry_run'),
            'crees' => $import->created,
            'mis_a_jour' => $import->updated,
            'lignes_en_erreur' => count($import->errors),
            'erreurs' => $import->errors,
            'message' => $request->boolean('dry_run')
                ? "Vérification : {$import->created} création(s) et {$import->updated} mise(s) à jour seraient effectuées."
                : "{$import->created} facture(s) créée(s), {$import->updated} mise(s) à jour, ".count($import->errors).' ligne(s) en erreur.',
        ]);
    }

    /** GET /api/factures/{facture}/pdf */
    public function pdf(Facture $facture)
    {
        $facture->load(['client.site', 'site']);
        $pdf = Pdf::loadView('pdf.facture', ['facture' => $facture]);

        return $pdf->stream("facture-{$facture->numero_facture}.pdf");
    }

    /**
     * POST /api/factures/export-pdf  { ids: [1,2,3] }
     * Exporte plusieurs factures en PDF regroupées dans un fichier ZIP.
     */
    public function exportPdfLot(Request $request)
    {
        $request->validate(['ids' => ['required', 'array', 'min:1']]);

        $tmpDir = storage_path('app/tmp_factures_'.uniqid());
        mkdir($tmpDir, 0755, true);

        // ->lazy() : traite les factures par paquets de 200 (chunk interne) au lieu
        // de charger tout le lot en mémoire d'un coup (utile si l'admin sélectionne
        // des centaines de factures). Contrairement à cursor(), lazy() supporte
        // correctement l'eager loading des relations (with()) chunk par chunk.
        Facture::with(['client.site', 'site'])
            ->whereIn('id', $request->ids)
            ->orderBy('id')
            ->lazy(200)
            ->each(function (Facture $facture) use ($tmpDir) {
                $pdf = Pdf::loadView('pdf.facture', ['facture' => $facture]);
                file_put_contents("{$tmpDir}/facture-{$facture->numero_facture}.pdf", $pdf->output());
            });

        $zipPath = storage_path('app/factures_'.now()->format('Y-m-d_His').'.zip');
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        foreach (glob("{$tmpDir}/*.pdf") as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();

        array_map('unlink', glob("{$tmpDir}/*.pdf"));
        rmdir($tmpDir);

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    /** POST /api/factures/{facture}/envoyer-email */
    public function envoyerEmail(Facture $facture)
    {
        $facture->load(['client', 'site']);

        if (! $facture->client->email) {
            return response()->json(['message' => 'Ce client n\'a pas d\'adresse email.'], 422);
        }

        // ->queue() au lieu de ->send() : la génération du PDF + l'envoi SMTP se
        // font en tâche de fond (voir FactureMail implements ShouldQueue), la
        // requête HTTP répond immédiatement sans attendre le serveur mail.
        // -> nécessite qu'un worker tourne (php artisan queue:work), voir README.
        Mail::to($facture->client->email)->queue(new FactureMail($facture));

        return response()->json(['message' => 'Facture mise en file d\'envoi vers '.$facture->client->email]);
    }
}
