<?php

namespace App\Exports;

use App\Models\Facture;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FacturesExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    public function __construct(protected array $filters = []) {}

    public function query()
    {
        return Facture::query()->with(['client', 'site'])
            ->when($this->filters['site_id'] ?? null, fn ($q, $v) => $q->where('site_id', $v))
            ->when($this->filters['mois'] ?? null, fn ($q, $v) => $q->where('mois', $v))
            ->when($this->filters['annee'] ?? null, fn ($q, $v) => $q->where('annee', $v))
            ->when($this->filters['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            ->orderByDesc('annee')->orderByDesc('mois');
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function headings(): array
    {
        return [
            'N° Facture', 'Client', 'Code Client', 'Site', 'Mois', 'Année', 'Catégorie',
            'Ancien Index', 'Nouvel Index', 'Consommation (m3)', 'Prix Unitaire',
            'Consommation HT', 'Redevance Renouvellement', 'Redevance Assainissement',
            'Redevance Branchement Social', 'Taxe Communale', 'Compte Commun',
            'Location Compteur', 'Sur-consommation', 'TOTAL TTC', 'Montant Payé', 'Reste à payer',
        ];
    }

    public function map($facture): array
    {
        return [
            $facture->numero_facture,
            $facture->client->nom_complet ?? '',
            $facture->client->code_client ?? '',
            $facture->site->nom ?? '',
            $facture->mois,
            $facture->annee,
            $facture->categorie,
            (float) $facture->ancien_index,
            (float) $facture->nouvel_index,
            (float) $facture->consommation,
            (float) $facture->prix_unitaire,
            (float) $facture->consommation_ht,
            (float) $facture->redevance_renouvellement,
            (float) $facture->redevance_assainissement,
            (float) $facture->redevance_branchement_social,
            (float) $facture->taxe_communale,
            (float) $facture->compte_commun,
            (float) $facture->location_compteur,
            (float) $facture->sur_consommation_montant,
            (float) $facture->total_ttc,
            (float) $facture->montant_paye,
            $facture->reste_a_payer,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return ['1' => ['font' => ['bold' => true]]];
    }
}
