@extends('layouts.app')

@section('title', 'F07 — Réserves')

@section('content')
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('f07.index') }}">F07 Réceptions</a></li>
        <li class="breadcrumb-item active">Reporting — Réserves</li>
    </ol></nav>

    <h2 class="mb-3">Réserves ouvertes et levées <small class="text-muted">— CDC §États n°2</small></h2>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-danger"><div class="card-body"><h6 class="text-danger">Réserves ouvertes</h6><div class="display-6">{{ $counts['open'] }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-success"><div class="card-body"><h6 class="text-success">Réserves levées</h6><div class="display-6">{{ $counts['lifted'] }}</div></div></div></div>
    </div>

    <div class="btn-group mb-3">
        <a href="?status=open" class="btn btn-sm {{ $status==='open'?'btn-primary':'btn-outline-primary' }}">Ouvertes</a>
        <a href="?status=lifted" class="btn btn-sm {{ $status==='lifted'?'btn-primary':'btn-outline-primary' }}">Levées</a>
        <a href="?status=all" class="btn btn-sm {{ $status==='all'?'btn-primary':'btn-outline-primary' }}">Toutes</a>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-striped">
            <thead class="table-dark"><tr>
                <th>Créée le</th><th>Châssis</th><th>Sévérité</th><th>Description</th><th>Statut</th><th>Levée le</th>
            </tr></thead>
            <tbody>
            @foreach($reserves as $r)
                <tr>
                    <td>{{ $r->created_at->format('d/m/Y') }}</td>
                    <td><code>{{ $r->delivery?->chassis_number }}</code></td>
                    <td>
                        <span class="badge bg-{{ $r->severity === 'blocker' ? 'danger' : ($r->severity === 'major' ? 'warning text-dark' : 'secondary') }}">
                            {{ ucfirst($r->severity) }}
                        </span>
                    </td>
                    <td>{{ Str::limit($r->description, 120) }}</td>
                    <td>
                        @if($r->status === 'open')<span class="badge bg-danger">Ouverte</span>
                        @else<span class="badge bg-success">Levée</span>@endif
                    </td>
                    <td>{{ $r->lifted_at ? \Carbon\Carbon::parse($r->lifted_at)->format('d/m/Y') : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $reserves->links() }}
</div>
@endsection
