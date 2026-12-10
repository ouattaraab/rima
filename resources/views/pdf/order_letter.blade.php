<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>{{ $order->order_number }} — Lettre de commande v{{ $versionNumber }}</title>
    <style>
        @page { margin: 2cm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11pt; color: #1f2937; }
        .header { display: table; width: 100%; margin-bottom: 1cm; }
        .header .left { display: table-cell; vertical-align: top; }
        .header .right { display: table-cell; vertical-align: top; text-align: right; }
        .title { text-align: center; font-size: 16pt; font-weight: bold; margin: 1cm 0; letter-spacing: 1px; }
        table.lines { width: 100%; border-collapse: collapse; margin: 0.5cm 0; }
        table.lines th, table.lines td { border: 1px solid #94a3b8; padding: 6px 8px; font-size: 10pt; }
        table.lines th { background: #e2e8f0; text-align: left; }
        .totals { width: 40%; margin-left: 60%; border-collapse: collapse; margin-top: 0.5cm; }
        .totals td { padding: 4px 8px; font-size: 10pt; }
        .totals tr.grand td { border-top: 1px solid #475569; font-weight: bold; }
        .sig { display: table; width: 100%; margin-top: 2cm; }
        .sig .col { display: table-cell; width: 50%; font-size: 10pt; }
        .sig .box { margin-top: 2cm; border-top: 1px solid #94a3b8; padding-top: 4px; }
        .right { text-align: right; }
        .meta { font-size: 9pt; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <div class="left">
            <div style="font-weight:bold; font-size:14pt;">SODECI</div>
            <div class="meta">Direction Logistique Approvisionnement</div>
        </div>
        <div class="right">
            <div>Abidjan, le {{ $issuedAt }}</div>
            <div style="font-weight:bold;">Référence : {{ $order->order_number }}</div>
            <div class="meta">Version {{ $versionNumber }}</div>
        </div>
    </div>

    <div class="title">LETTRE DE COMMANDE</div>

    <p><strong>À :</strong> Concessionnaire {{ $order->dealer_id }}</p>

    <p><strong>Objet :</strong> Commande de véhicules — programme {{ now()->format('Y') }}</p>

    <p>Par la présente, nous confirmons notre commande portant sur les véhicules suivants :</p>

    <table class="lines">
        <thead>
            <tr>
                <th>N°</th>
                <th>Code modèle</th>
                <th class="right">Qté</th>
                <th class="right">PU HT (FCFA)</th>
                <th class="right">Total HT (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->lines as $i => $line)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $line->model_code }}</td>
                <td class="right">{{ $line->quantity }}</td>
                <td class="right">{{ number_format((float) $line->retained_price, 0, ',', ' ') }}</td>
                <td class="right">{{ number_format((float) $line->retained_price * (int) $line->quantity, 0, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @php $ht = (float) $order->total_amount_ht; $ttc = (float) $order->total_amount_ttc; @endphp
    <table class="totals">
        <tr><td>Total HT</td><td class="right">{{ number_format($ht, 0, ',', ' ') }} FCFA</td></tr>
        <tr><td>TVA {{ $tvaPercent }}%</td><td class="right">{{ number_format($ttc - $ht, 0, ',', ' ') }} FCFA</td></tr>
        <tr class="grand"><td>Total TTC</td><td class="right">{{ number_format($ttc, 0, ',', ' ') }} FCFA</td></tr>
    </table>

    @if ($order->delivery_terms)
        <p style="margin-top:1cm"><strong>Cadence de livraison :</strong> {{ $order->delivery_terms }}</p>
    @endif
    @if ($order->expected_delivery_date)
        <p><strong>Date de livraison souhaitée :</strong> {{ $order->expected_delivery_date->format('d/m/Y') }}</p>
    @endif
    <p><strong>Modalités de paiement :</strong> {{ $order->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}</p>

    <div class="sig">
        <div class="col">
            <strong>Pour SODECI,</strong>
            <div class="box">Nom et signature</div>
        </div>
        <div class="col">
            <strong>Date et visa :</strong>
            <div class="box">Visa du responsable</div>
        </div>
    </div>

    <p class="meta" style="margin-top:1cm; text-align:center">
        Lettre générée par PRIMA le {{ $issuedAt }} — template provisoire ({{ $hypothese }}).
    </p>
</body>
</html>
