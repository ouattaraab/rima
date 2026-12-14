{{-- État de saisie des données financières d'un véhicule : saisies (coche verte) ou attendues (anneau ambre). --}}
@props(['complet' => false, 'source'])

@php $texte = 'Données ' . $source . ($complet ? ' saisies' : ' à saisir'); @endphp

<span {{ $attributes->merge(['class' => 'inline-flex align-middle']) }} role="img" aria-label="{{ $texte }}" title="{{ $texte }}">
    @if($complet)
        <svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
            <circle cx="11" cy="11" r="10" fill="#009845" />
            <path d="M6.6 11.4l3 3 5.8-6.2" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    @else
        <svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
            <circle cx="11" cy="11" r="10" fill="#FEF3E2" />
            <circle cx="11" cy="11" r="7.25" fill="none" stroke="#D97706" stroke-width="1.6" stroke-dasharray="2.6 2.1" />
            <circle cx="11" cy="11" r="2" fill="#D97706" />
        </svg>
    @endif
</span>
