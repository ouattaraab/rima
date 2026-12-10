<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - PRIMA</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full antialiased text-slate-900" style="background: #F5F7FA;">

    {{-- ============================================
         Desktop (lg+) : boite centree max-w-[960px]
         Mobile/tablet : plein ecran, hero en haut, form en bas
         ============================================ --}}
    <div class="min-h-full lg:flex lg:items-center lg:justify-center lg:p-6">

        <div class="w-full lg:max-w-[960px] bg-white lg:rounded-md grid lg:grid-cols-[1fr_380px] overflow-hidden min-h-screen lg:min-h-0">

            {{-- ============================================
                 HERO : affiche aussi sur mobile (compact en haut)
                 ============================================ --}}
            <aside class="flex flex-col items-center justify-center relative overflow-hidden px-6 py-10 lg:px-10 lg:py-12 lg:min-h-[540px]"
                   style="background: linear-gradient(160deg, #F0FDF4 0%, #ECFDF5 55%, #D1FAE5 100%);">

                {{-- Accent vertical discret a gauche (desktop uniquement) --}}
                <div class="hidden lg:block absolute left-0 top-0 bottom-0 w-1" style="background: #2DB56B;"></div>

                {{-- Halo tres leger decoratif --}}
                <div class="absolute -bottom-20 -right-20 w-80 h-80 rounded-full opacity-25 blur-3xl" style="background: #2DB56B;"></div>

                {{-- Contenu central : Logo + accroche --}}
                <div class="relative text-center">
                    <img src="{{ asset('logo_sodeci.png') }}" alt="SODECI"
                         class="w-auto mx-auto h-20 lg:h-[140px]"
                         style="max-width: 320px; object-fit: contain;">

                    <div class="mt-5 lg:mt-10 max-w-sm">
                        <p class="font-heading font-bold text-slate-900 leading-tight tracking-tight text-[18px] lg:text-[26px]">
                            Le référentiel officiel<br>du parc automobile SODECI
                        </p>
                    </div>
                </div>
            </aside>

            {{-- ============================================
                 COLONNE DROITE : formulaire
                 ============================================ --}}
            <main class="flex items-center justify-center p-6 sm:p-10 bg-white">
                <div class="w-full max-w-[380px]">

                    @if($errors->any())
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity.duration.500ms class="mb-6">
                            <x-alert type="danger" title="Connexion impossible" dismissible>
                                @foreach($errors->all() as $error)
                                    <p class="leading-tight">{{ $error }}</p>
                                @endforeach
                            </x-alert>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate
                        x-data="{ errors: {}, submit(e) {
                            this.errors = {};
                            const u = this.$refs.username.value.trim();
                            const p = this.$refs.password.value.trim();
                            if (!u) this.errors.username = 'Veuillez entrer votre identifiant.';
                            if (!p) this.errors.password = 'Veuillez entrer votre mot de passe.';
                            if (Object.keys(this.errors).length) { e.preventDefault(); return; }
                        } }"
                        @submit="submit($event)">
                        @csrf

                        <x-form-field label="Identifiant" for="username">
                            <input type="text" name="username" id="username" x-ref="username" value="{{ old('username') }}" autocomplete="username" autofocus
                                :class="errors.username && '!border-rose-500'"
                                @input="delete errors.username"
                                placeholder="ex. : admin.sodeci">
                            <p x-show="errors.username" x-text="errors.username" x-cloak class="text-[12px] text-rose-700 mt-1"></p>
                        </x-form-field>

                        <x-form-field label="Mot de passe" for="password">
                            <input type="password" name="password" id="password" x-ref="password" autocomplete="current-password"
                                :class="errors.password && '!border-rose-500'"
                                @input="delete errors.password"
                                placeholder="••••••••••">
                            <p x-show="errors.password" x-text="errors.password" x-cloak class="text-[12px] text-rose-700 mt-1"></p>
                        </x-form-field>

                        <label for="remember" class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="remember" id="remember"
                                class="w-4 h-4 accent-[#2DB56B]">
                            <span class="text-body-sm text-slate-600">Rester connecté</span>
                        </label>

                        <x-btn type="submit" size="lg" class="w-full">Se connecter</x-btn>
                    </form>
                </div>
            </main>
        </div>

    </div>

</body>
</html>
