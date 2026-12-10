@extends('layouts.app')

@section('title', 'F08 — Immatriculations définitives')

@section('content')
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('f08.index') }}">F08 Immatriculations</a></li>
        <li class="breadcrumb-item active">Reporting — Définitives</li>
    </ol></nav>

    <h2 class="mb-3">Immatriculations définitives <small class="text-muted">— CDC §États n°2</small></h2>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="h3 mb-0 text-warning">{{ $counts['pending'] }}</div>
                    <div class="text-muted small">En attente DBCG</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="h3 mb-0 text-success">{{ $counts['verified'] }}</div>
                    <div class="text-muted small">Vérifiées DBCG</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="h3 mb-0 text-danger">{{ $counts['rejected'] }}</div>
                    <div class="text-muted small">Rejetées DBCG</div>
                </div>
            </div>
        </div>
    </div>

    <form class="row g-2 mb-4" method="get">
        <div class="col-md-2"><label class="form-label small">Du</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Au</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-md-3">
            <label class="form-label small">Statut workflow</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">— Tous —</option>
                <option value="pending_dbcg"      @selected($status === 'pending_dbcg')>En attente DBCG</option>
                <option value="verified"          @selected($status === 'verified')>Vérifiées</option>
                <option value="rejected_by_dbcg"  @selected($status === 'rejected_by_dbcg')>Rejetées</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary btn-sm">Filtrer</button></div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>N° définitif</th>
                        <th>Châssis</th>
                        <th>Émission</th>
                        <th>Pose plaques</th>
                        <th>Statut</th>
                        <th>Vérifié par</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $r)
                        @php
                            $badge = match($r->workflow_status) {
                                'verified' => 'bg-success',
                                'rejected_by_dbcg' => 'bg-danger',
                                'pending_dbcg' => 'bg-warning text-dark',
                                default => 'bg-secondary',
                            };
                            $label = match($r->workflow_status) {
                                'verified' => 'Vérifiée',
                                'rejected_by_dbcg' => 'Rejetée',
                                'pending_dbcg' => 'En attente DBCG',
                                default => $r->workflow_status ?: '—',
                            };
                        @endphp
                        <tr>
                            <td><a href="{{ route('f08.show', $r) }}">{{ $r->number }}</a></td>
                            <td>{{ $r->vehicle?->chassis_number ?: '—' }}</td>
                            <td>{{ optional($r->issue_date)->format('d/m/Y') }}</td>
                            <td>{{ optional($r->posted_date)->format('d/m/Y') ?: '—' }}</td>
                            <td><span class="badge {{ $badge }}">{{ $label }}</span></td>
                            <td>{{ $r->verifier?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucune immatriculation définitive sur la période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $registrations->links() }}</div>
</div>
@endsection
