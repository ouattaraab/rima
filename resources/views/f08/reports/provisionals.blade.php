@extends('layouts.app')

@section('title', 'F08 — Immatriculations provisoires')

@section('content')
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('f08.index') }}">F08 Immatriculations</a></li>
        <li class="breadcrumb-item active">Reporting — Provisoires avec expiration</li>
    </ol></nav>

    <h2 class="mb-3">Immatriculations provisoires <small class="text-muted">— CDC §États n°1</small></h2>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="h3 mb-0 text-success">{{ $counts['active'] }}</div>
                    <div class="text-muted small">Provisoires actives</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="h3 mb-0 text-warning">{{ $counts['expiring_30'] }}</div>
                    <div class="text-muted small">Expirent dans ≤ 30 j</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="h3 mb-0 text-danger">{{ $counts['expired'] }}</div>
                    <div class="text-muted small">Expirées</div>
                </div>
            </div>
        </div>
    </div>

    <form class="row g-2 mb-4" method="get">
        <div class="col-md-2"><label class="form-label small">Du</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Au</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-md-2 d-flex align-items-end gap-2">
            <button class="btn btn-primary btn-sm">Filtrer</button>
            <a href="{{ route('f08.reports.provisionals.export', compact('from','to')) }}" class="btn btn-outline-secondary btn-sm">Export CSV</a>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>N° provisoire</th>
                        <th>Châssis</th>
                        <th>Émission</th>
                        <th>Fin validité</th>
                        <th>Jours restants</th>
                        <th>Doc</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $r)
                        @php
                            $days = $r->validity_end ? \Carbon\Carbon::now()->diffInDays($r->validity_end, false) : null;
                            $cls = $days === null ? '' : ($days < 0 ? 'text-danger fw-bold' : ($days <= 14 ? 'text-warning fw-bold' : 'text-success'));
                        @endphp
                        <tr>
                            <td><a href="{{ route('f08.show', $r) }}">{{ $r->number }}</a></td>
                            <td>{{ $r->vehicle?->chassis_number ?: '—' }}</td>
                            <td>{{ optional($r->issue_date)->format('d/m/Y') }}</td>
                            <td>{{ optional($r->validity_end)->format('d/m/Y') ?: '—' }}</td>
                            <td class="{{ $cls }}">{{ $days !== null ? (int) $days . ' j' : '—' }}</td>
                            <td>{{ $r->document_path ? '✓' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucune immatriculation provisoire sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $registrations->links() }}</div>
</div>
@endsection
