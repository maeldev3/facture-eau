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

/**
 * Tableau récapitulatif de toutes les consommations - sans la colonne STATUT
 * (cf. RETOUR SUR LE RECAPITULATIF : "Enlever la colonne STATUT").
 */
class RecapitulatifExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    public function __construct(protected int $mois, protected int $annee, protected ?int $siteId = null) {}

    public function query()
    {
        return Facture::query()->with(['client', 'site'])
            ->where('mois', $this->mois)
            ->where('annee', $this->annee)
            ->when($this->siteId, fn ($q, $v) => $q->where('site_id', $v))
            ->orderBy('site_id')->orderBy('client_id');
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function headings(): array
    {
        return [
            'Client', 'Réf Client', 'Code Client', 'Site', 'Catégorie',
            'Ancien Index', 'Nouvel Index', 'Consommation (m3)',
            'Montant HT', 'TOTAL TTC', 'Montant Payé',
        ];
    }

    public function map($facture): array
    {
        return [
            $facture->client->nom_complet ?? '',
            $facture->client->ref_client ?? '',
            $facture->client->code_client ?? '',
            $facture->site->nom ?? '',
            $facture->categorie,
            (float) $facture->ancien_index,
            (float) $facture->nouvel_index,
            (float) $facture->consommation,
            (float) $facture->consommation_ht,
            (float) $facture->total_ttc,
            (float) $facture->montant_paye,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return ['1' => ['font' => ['bold' => true]]];
    }
}
