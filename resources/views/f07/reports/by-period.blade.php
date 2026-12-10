@extends('layouts.app')

@section('title', 'F07 — Véhicules réceptionnés')

@section('content')
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('f07.index') }}">F07 Réceptions</a></li>
        <li class="breadcrumb-item active">Reporting — par période</li>
    </ol></nav>

    <h2 class="mb-3">Véhicules réceptionnés <small class="text-muted">— CDC §États n°1</small></h2>

    <form class="row g-2 mb-4" method="get">
        <div class="col-md-2"><label class="form-label small">Du</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Au</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Commande</label><input type="text" name="order_id" value="{{ $orderId }}" placeholder="UUID commande" class="form-control form-control-sm"></div>
        <div class="col-md-2 d-flex align-items-end gap-2">
            <button class="btn btn-primary btn-sm">Filtrer</button>
            <a href="{{ route('f07.reports.by-period.export', compact('from','to')) }}" class="btn btn-outline-secondary btn-sm">Export CSV</a>
        </div>
    </form>

    <div class="alert alert-info"><strong>{{ $total }}</strong> véhicule(s) réceptionné(s) sur la période.</div>

    <div class="table-responsive">
        <table class="table table-sm table-striped">
            <thead class="table-dark"><tr>
                <th>Date</th><th>Châssis</th><th>Immatriculation</th><th>Modèle</th><th>Commande</th><th>BL</th><th>Statut</th>
            </tr></thead>
            <tbody>
            @foreach($deliveries as $d)
                <tr>
                    <td>{{ optional($d->delivery_date)->format('d/m/Y') }}</td>
                    <td><code>{{ $d->chassis_number }}</code></td>
                    <td>{{ $d->final_plate ?: $d->provisional_plate ?: '—' }}</td>
                    <td>{{ $d->programLine?->budgeted_model_label }}</td>
                    <td>{{ $d->programLine?->order?->order_number }}</td>
                    <td>{{ $d->delivery_bl_number }}</td>
                    <td><span class="badge bg-success">{{ $d->vehicle?->status ?? 'Disponible' }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $deliveries->links() }}
</div>
@endsection
