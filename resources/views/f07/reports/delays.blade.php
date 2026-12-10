@extends('layouts.app')

@section('title', 'F07 — Délais commande→livraison')

@section('content')
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('f07.index') }}">F07 Réceptions</a></li>
        <li class="breadcrumb-item active">Reporting — Délais commande / livraison</li>
    </ol></nav>

    <h2 class="mb-3">Délais commande → livraison <small class="text-muted">— CDC §États n°3</small></h2>

    <form class="row g-2 mb-4" method="get">
        <div class="col-md-2"><label class="form-label small">Du</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Au</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary btn-sm">Filtrer</button></div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><div class="text-muted small">Délai moyen global</div><div class="display-6">{{ $globalAvg ? round($globalAvg) : 0 }} j</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><div class="text-muted small">Minimum</div><div class="display-6">{{ $globalMin ? round($globalMin) : 0 }} j</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><div class="text-muted small">Maximum</div><div class="display-6">{{ $globalMax ? round($globalMax) : 0 }} j</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><div class="text-muted small">Commandes analysées</div><div class="display-6">{{ $rows->count() }}</div></div></div></div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-striped">
            <thead class="table-dark"><tr>
                <th>Commande</th><th>Envoyée le</th><th>1<sup>re</sup> livraison</th><th>Dernière livraison</th><th>Nb livraisons</th><th>Délai moyen</th>
            </tr></thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    <td><code>{{ $r->order_number }}</code></td>
                    <td>{{ $r->sent_date ? \Carbon\Carbon::parse($r->sent_date)->format('d/m/Y') : '—' }}</td>
                    <td>{{ \Carbon\Carbon::parse($r->first_delivery)->format('d/m/Y') }}</td>
                    <td>{{ \Carbon\Carbon::parse($r->last_delivery)->format('d/m/Y') }}</td>
                    <td>{{ $r->deliveries_count }}</td>
                    <td><strong>{{ round($r->avg_days) }} jours</strong></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
