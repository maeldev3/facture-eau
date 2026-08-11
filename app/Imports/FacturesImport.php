<?php

namespace App\Imports;

use App\Models\Client;
use App\Models\ConfigTaxe;
use App\Models\Facture;
use App\Models\User;
use App\Services\FactureService;
use App\Support\RecapitulatifCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

/**
 * Import de factures depuis un fichier Excel/CSV.
 *
 * Volontairement, le fichier ne fournit QUE les données de terrain
 * (client, mois, année, ancien index, nouvel index) : tous les montants
 * (consommation HT, redevances, taxes, total TTC...) sont RECALCULÉS par
 * FactureService::calculer(), exactement comme FactureController::store().
 * Cela évite d'importer des montants incohérents avec la configuration de
 * taxe actuelle et garde une seule source de vérité pour le calcul.
 *
 * Client identifié par `code_client` (ou `ref_client`). Upsert sur
 * (client_id, mois, annee) : si la facture existe déjà, elle est recalculée
 * et mise à jour (son numero_facture est conservé, pas régénéré).
 */
class FacturesImport implements OnEachRow, WithChunkReading, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    /** @var array<int, array{ligne:int, erreurs:array<int,string>}> */
    public array $errors = [];

    /** @var array<string, array{mois:int, annee:int, site_id:int}> couples touchés, pour invalidation ciblée du cache récapitulatif */
    public array $sitesTouches = [];

    /** @var array<int, ConfigTaxe> ConfigTaxe résolue une seule fois par site (comme FactureController::genererEnLot) */
    protected array $configsParSite = [];

    protected ?int $sequence = null;

    public function __construct(
        protected User $utilisateur,
        protected FactureService $factureService,
        protected bool $dryRun = false
    ) {}

    public function onRow(Row $row): void
    {
        $numeroLigne = $row->getIndex() + 2;
        $ligne = $row->toArray();

        if (collect($ligne)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->isEmpty()) {
            return;
        }

        $identifiant = trim((string) ($ligne['code_client'] ?? $ligne['ref_client'] ?? ''));
        // Voir RelevesImport::onRow pour l'explication du groupement obligatoire
        // de ce orWhere (sinon fuite possible du scope d'isolation par site).
        $client = $identifiant !== ''
            ? Client::with('site')->where(fn ($q) => $q->where('code_client', $identifiant)->orWhere('ref_client', $identifiant))->first()
            : null;

        $validator = Validator::make($ligne, [
            'code_client' => ['required_without:ref_client'],
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'ancien_index' => ['required', 'numeric', 'min:0'],
            'nouvel_index' => ['required', 'numeric', 'gte:ancien_index'],
        ]);

        if ($client === null) {
            $validator->errors()->add('code_client', 'Client introuvable pour ce code/référence.');
        }

        if ($validator->fails()) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => $validator->errors()->all()];

            return;
        }

        $mois = (int) $ligne['mois'];
        $annee = (int) $ligne['annee'];

        try {
            $this->configsParSite[$client->site_id] ??= ConfigTaxe::pour($client->site_id);

            $donnees = $this->factureService->calculer(
                $client,
                (float) $ligne['ancien_index'],
                (float) $ligne['nouvel_index'],
                $this->configsParSite[$client->site_id]
            );
        } catch (\InvalidArgumentException $e) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => [$e->getMessage()]];

            return;
        }

        $existante = Facture::where('client_id', $client->id)->where('mois', $mois)->where('annee', $annee)->first();

        if ($this->dryRun) {
            $existante ? $this->updated++ : $this->created++;

            return;
        }

        $donnees['client_id'] = $client->id;
        $donnees['site_id'] = $client->site_id;
        $donnees['mois'] = $mois;
        $donnees['annee'] = $annee;
        $donnees['agent_id'] = $this->utilisateur->id;

        if ($existante) {
            // Mise à jour : le numéro de facture, les dates et le montant déjà
            // payé (via Paiement, voir PaiementController) sont CONSERVÉS — on
            // ne réimporte que les index/montants recalculés, sans effacer
            // l'historique de paiement. Le statut est recalculé en cohérence
            // avec le nouveau total_ttc et le montant déjà payé.
            $donnees['numero_facture'] = $existante->numero_facture;
            $donnees['date_facture'] = $existante->date_facture;
            $donnees['date_echeance'] = $existante->date_echeance;
            $donnees['montant_paye'] = (float) $existante->montant_paye;
            $donnees['statut'] = $donnees['montant_paye'] >= (float) $donnees['total_ttc'] ? 'payee' : $existante->statut;
        } else {
            $donnees['numero_facture'] = $this->factureService->genererNumero($this->prochainNumeroSequence());
            $donnees['date_facture'] = now()->toDateString();
            $donnees['date_echeance'] = now()->addDays(20)->toDateString();
            $donnees['statut'] = 'non_payee';
        }

        try {
            DB::transaction(function () use ($client, $mois, $annee, $donnees) {
                Facture::updateOrCreate(['client_id' => $client->id, 'mois' => $mois, 'annee' => $annee], $donnees);
            });

            $cle = "{$mois}-{$annee}-{$client->site_id}";
            $this->sitesTouches[$cle] ??= ['mois' => $mois, 'annee' => $annee, 'site_id' => $client->site_id];
            $existante ? $this->updated++ : $this->created++;
        } catch (\Throwable $e) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => ['Erreur d\'enregistrement : '.$e->getMessage()]];
        }
    }

    /**
     * Réserve les numéros de séquence UNE seule fois pour tout le fichier (au
     * premier besoin), puis les incrémente en mémoire — même optimisation que
     * FactureController::genererEnLot, pour éviter un COUNT(*) par ligne.
     */
    protected function prochainNumeroSequence(): int
    {
        $this->sequence ??= $this->factureService->prochaineSequence((int) now()->format('Y'));

        return $this->sequence++;
    }

    /** Invalide le cache récapitulatif pour tous les (mois, année, site) réellement touchés par l'import. */
    public function invaliderCacheRecapitulatif(): void
    {
        foreach ($this->sitesTouches as $t) {
            RecapitulatifCache::forget($t['mois'], $t['annee'], $t['site_id']);
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }
}
