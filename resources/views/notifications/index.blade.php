@extends('layouts.app')

@section('title', 'Notifications')
@section('header', 'Notifications')

@section('content')
<x-page-header title="Notifications" description="Historique de vos notifications.">
    <x-slot name="actions">
        @if($notifications->total() > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <x-btn type="submit" variant="secondary" icon="checkmark-circle-02">Tout marquer comme lu</x-btn>
            </form>
        @endif
    </x-slot>
</x-page-header>

@if($notifications->isEmpty())
    <x-empty-state title="Aucune notification" description="Vous n'avez aucune notification pour le moment." icon="notification-01" />
@else
    <x-card padding="sm">
        <ul class="space-y-2">
            @foreach($notifications as $notification)
                @php
                    [$icone, $couleur] = match($notification->type) {
                        'vehicle_synchronized' => ['refresh', 'bg-amber-50 text-amber-700'],
                        'vehicle_validated' => ['checkmark-circle-02', 'bg-emerald-50 text-emerald-700'],
                        'vehicle_rejected' => ['cancel-circle', 'bg-rose-50 text-rose-700'],
                        default => ['notification-01', 'bg-slate-100 text-slate-500'],
                    };
                @endphp
                <li class="flex items-start gap-3 rounded-md px-3 py-3 {{ $notification->isRead() ? '' : 'bg-white' }}">
                    <span class="w-8 h-8 shrink-0 rounded-md flex items-center justify-center {{ $couleur }}"><x-icon :name="$icone" size="md" /></span>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-[13px] font-semibold text-slate-900">{{ $notification->title }}</p>
                            @if(!$notification->isRead())
                                <x-badge tone="brand" size="sm">Non lue</x-badge>
                            @endif
                        </div>
                        <p class="text-[13px] text-slate-600 mt-0.5">{{ $notification->message }}</p>
                        <div class="flex items-center gap-3 mt-1">
                            <span class="text-[11px] text-slate-500">{{ $notification->created_at->diffForHumans() }}</span>
                            @if($notification->data && isset($notification->data['vehicle_id']))
                                <a href="{{ route('vehicles.show', $notification->data['vehicle_id']) }}" class="text-[11px] text-slate-600 hover:text-slate-900 underline">Voir le véhicule</a>
                            @endif
                        </div>
                    </div>
                    @if(!$notification->isRead())
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}" data-no-loading class="shrink-0">
                            @csrf
                            <x-btn type="submit" size="sm" variant="outline" icon="tick-02">Lu</x-btn>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        @if($notifications->hasPages())
            <x-slot name="footer">{{ $notifications->withQueryString()->links() }}</x-slot>
        @endif
    </x-card>
@endif
@endsection
