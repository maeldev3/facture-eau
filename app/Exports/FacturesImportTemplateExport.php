<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Modèle vierge (avec une ligne d'exemple) à télécharger et remplir pour l'import
 * de factures. Volontairement minimal : seuls index et période sont demandés,
 * tous les montants sont recalculés automatiquement (voir FacturesImport).
 */
class FacturesImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function array(): array
    {
        return [
            ['3/MDR/BP', 6, 2026, 120.500, 135.750],
        ];
    }

    public function headings(): array
    {
        return [
            'Code Client', 'Mois', 'Année', 'Ancien Index', 'Nouvel Index',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return ['1' => ['font' => ['bold' => true]]];
    }
}
