<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Récapitulatif {{ $mois }}/{{ $annee }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h2 { text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 4px 6px; }
        th { background: #eee; }
        .right { text-align: right; }
        tfoot td { font-weight: bold; }
    </style>
</head>
<body>
    <h2>Récapitulatif des consommations — {{ \Carbon\Carbon::createFromDate($annee, $mois, 1)->translatedFormat('F Y') }}</h2>

    <table>
        <thead>
            <tr>
                <th>Client</th>
                <th>Code Client</th>
                <th>Site</th>
                <th>Catégorie</th>
                <th class="right">Ancien Index</th>
                <th class="right">Nouvel Index</th>
                <th class="right">Consommation (m3)</th>
                <th class="right">Montant HT</th>
                <th class="right">TOTAL TTC</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($factures as $facture)
            <tr>
                <td>{{ $facture->client->nom_complet }}</td>
                <td>{{ $facture->client->code_client }}</td>
                <td>{{ $facture->site->nom }}</td>
                <td>{{ $facture->categorie }}</td>
                <td class="right">{{ number_format((float) $facture->ancien_index, 3, ',', ' ') }}</td>
                <td class="right">{{ number_format((float) $facture->nouvel_index, 3, ',', ' ') }}</td>
                <td class="right">{{ number_format((float) $facture->consommation, 3, ',', ' ') }}</td>
                <td class="right">{{ number_format((float) $facture->consommation_ht, 0, ',', ' ') }}</td>
                <td class="right">{{ number_format((float) $facture->total_ttc, 0, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="right">TOTAUX</td>
                <td class="right">{{ number_format($factures->sum('consommation'), 3, ',', ' ') }}</td>
                <td class="right">{{ number_format($factures->sum('consommation_ht'), 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($factures->sum('total_ttc'), 0, ',', ' ') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
