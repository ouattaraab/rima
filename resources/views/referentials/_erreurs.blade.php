{{-- Erreurs renvoyées par le serveur : la modale étant fermée après redirection, on les affiche sur la page. --}}
@if($errors->any())
    <x-alert type="danger" title="Enregistrement impossible" dismissible class="mb-4">
        @foreach($errors->all() as $erreur)
            <p>{{ $erreur }}</p>
        @endforeach
    </x-alert>
@endif
