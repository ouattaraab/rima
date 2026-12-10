<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - PRIMA</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }

        /* Sidebar item base */
        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 5px;
            font-size: 13px;
            color: #475569;
            font-weight: 500;
            transition: all 0.15s;
            border-left: 3px solid transparent;
            position: relative;
        }
        .nav-item:hover {
            background: #F8FAFC;
            color: #0F172A;
        }
        .nav-item.active {
            background: #ECFDF5;
            color: #2DB56B;
            border-left-color: #2DB56B;
            font-weight: 600;
        }
        .nav-item svg { flex-shrink: 0; width: 18px; height: 18px; }

        /* Sub-item (nested under collapsible group) */
        .nav-subitem {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 12px 7px 40px;
            font-size: 12.5px;
            color: #64748B;
            font-weight: 500;
            transition: all 0.15s;
            border-left: 3px solid transparent;
        }
        .nav-subitem:hover {
            background: #F8FAFC;
            color: #0F172A;
        }
        .nav-subitem.active {
            background: #ECFDF5;
            color: #2DB56B;
            border-left-color: #2DB56B;
            font-weight: 600;
        }

        /* Section label */
        .section-label {
            font-size: 10px;
            font-weight: 600;
            color: #94A3B8;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 0 12px;
            margin: 20px 0 8px 0;
        }

        /* Collapsible group button */
        .nav-group {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            font-size: 13px;
            color: #475569;
            font-weight: 500;
            width: 100%;
            text-align: left;
            transition: all 0.15s;
            border-left: 3px solid transparent;
            cursor: pointer;
        }
        .nav-group:hover { background: #F8FAFC; color: #0F172A; }
        .nav-group svg.chevron {
            margin-left: auto;
            width: 14px;
            height: 14px;
            transition: transform 0.2s;
        }
        .nav-group.open svg.chevron { transform: rotate(90deg); }

        /* Scrollbar ultra-fin dans la sidebar */
        .sidebar-scroll::-webkit-scrollbar { width: 3px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #E2E8F0; border-radius: 2px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: #CBD5E1; }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: #E2E8F0 transparent; }
    </style>
    @stack('styles')
</head>
<body class="h-full antialiased" style="background: #FFFFFF;" x-data="{ sidebarOpen: false }">
    <div class="flex h-full">

        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-black/20 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false" x-cloak></div>

        {{-- ============================================
             SIDEBAR - blanche, 240px
             ============================================ --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-50 w-[292px] bg-white border-r border-slate-200 transition-transform duration-200 lg:translate-x-0 lg:static lg:z-auto flex flex-col">

            {{-- Logo header (fond teinte vert tres pale) --}}
            <div class="h-16 flex items-center gap-3 px-5 shrink-0 border-b border-slate-100"
                 style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 100%);">
                <img src="{{ asset('logo_sodeci.png') }}" alt="SODECI" class="h-9 w-auto" style="object-fit: contain;">
                <div class="pl-3 border-l border-emerald-200/70">
                    <span class="font-heading font-bold text-[15px] text-slate-900 tracking-tight">PRIMA</span>
                    <p class="text-[9px] text-emerald-700/80 font-medium tracking-widest uppercase -mt-0.5">Parc Véhicules</p>
                </div>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 px-0 py-3 overflow-y-auto sidebar-scroll">

                {{-- Tableau de bord (no label) --}}
                @can('dashboard.view')
                <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <x-icon name="dashboard-square-01" />
                    Tableau de bord
                </a>
                @endcan

                {{-- ============================================
                     INCORPORATION
                     ============================================ --}}
                @if(auth()->user()->can('dashboard.view') || auth()->user()->can('program.view') || auth()->user()->can('renewal.view') || auth()->user()->can('out_of_budget.view') || auth()->user()->can('sourcing.view') || auth()->user()->can('order.view') || auth()->user()->can('financing.view') || auth()->user()->can('delivery.view') || auth()->user()->can('registration.view') || auth()->user()->can('photos.manage'))
                <p class="section-label">Incorporation</p>

                @can('dashboard.view')
                <a href="{{ route('incorporation.dashboard') }}" class="nav-item {{ request()->routeIs('incorporation.dashboard') ? 'active' : '' }}">
                    <x-icon name="dashboard-square-01" />
                    Vue d'ensemble
                </a>
                @endcan

                {{-- Programme & besoins (collapsible) --}}
                @if(auth()->user()->can('program.view') || auth()->user()->can('renewal.view') || auth()->user()->can('out_of_budget.view'))
                @php $openPB = request()->routeIs('f01.*') || request()->routeIs('f02.*') || request()->routeIs('f03.*'); @endphp
                <div x-data="{ open: {{ $openPB ? 'true' : 'false' }} }">
                    <button @click="open = !open" :class="open ? 'open' : ''" class="nav-group">
                        <x-icon name="check-list" />
                        Programme & besoins
                        <x-icon name="arrow-right-01" class="chevron !w-[14px] !h-[14px]" />
                    </button>
                    <div x-show="open" x-transition x-cloak>
                        @can('program.view')
                        <a href="{{ route('f01.index') }}" class="nav-subitem {{ request()->routeIs('f01.*') ? 'active' : '' }}">Programme budgétaire</a>
                        @endcan
                        @can('renewal.view')
                        <a href="{{ route('f02.index') }}" class="nav-subitem {{ request()->routeIs('f02.*') ? 'active' : '' }}">Renouvellements</a>
                        @endcan
                        @can('out_of_budget.view')
                        <a href="{{ route('f03.index') }}" class="nav-subitem {{ request()->routeIs('f03.*') ? 'active' : '' }}">Besoins hors budget</a>
                        @endcan
                    </div>
                </div>
                @endif

                {{-- Acquisition (collapsible) --}}
                @if(auth()->user()->can('sourcing.view') || auth()->user()->can('order.view') || auth()->user()->can('financing.view'))
                @php $openAcq = request()->routeIs('f04.*') || request()->routeIs('f05.*') || request()->routeIs('f06.*'); @endphp
                <div x-data="{ open: {{ $openAcq ? 'true' : 'false' }} }">
                    <button @click="open = !open" :class="open ? 'open' : ''" class="nav-group">
                        <x-icon name="wallet-01" />
                        Acquisition
                        <x-icon name="arrow-right-01" class="chevron !w-[14px] !h-[14px]" />
                    </button>
                    <div x-show="open" x-transition x-cloak>
                        @can('sourcing.view')
                        <a href="{{ route('f04.index') }}" class="nav-subitem {{ request()->routeIs('f04.*') ? 'active' : '' }}">Sourcing véhicules</a>
                        @endcan
                        @can('order.view')
                        <a href="{{ route('f05.index') }}" class="nav-subitem {{ request()->routeIs('f05.*') ? 'active' : '' }}">Lettres de commande</a>
                        @endcan
                        @can('financing.view')
                        <a href="{{ route('f06.index') }}" class="nav-subitem {{ request()->routeIs('f06.*') ? 'active' : '' }}">Financement</a>
                        @endcan
                    </div>
                </div>
                @endif

                {{-- Mise en parc (collapsible) --}}
                @if(auth()->user()->can('delivery.view') || auth()->user()->can('registration.view') || auth()->user()->can('photos.manage'))
                @php $openMep = request()->routeIs('f07.*') || request()->routeIs('f08.*'); @endphp
                <div x-data="{ open: {{ $openMep ? 'true' : 'false' }} }">
                    <button @click="open = !open" :class="open ? 'open' : ''" class="nav-group">
                        <x-icon name="checkmark-circle-02" />
                        Mise en parc
                        <x-icon name="arrow-right-01" class="chevron !w-[14px] !h-[14px]" />
                    </button>
                    <div x-show="open" x-transition x-cloak>
                        @can('delivery.view')
                        <a href="{{ route('f07.index') }}" class="nav-subitem {{ request()->routeIs('f07.*') ? 'active' : '' }}">Réception conformité</a>
                        @endcan
                        @can('registration.view')
                        <a href="{{ route('f08.index') }}" class="nav-subitem {{ request()->routeIs('f08.*') ? 'active' : '' }}">Immatriculations</a>
                        @endcan
                        @can('photos.manage')
                        <a href="{{ route('vehicles.index') }}" class="nav-subitem">Dossier photographique</a>
                        @endcan
                    </div>
                </div>
                @endif
                @endif

                {{-- ============================================
                     EXPLOITATION (socle quotidien)
                     ============================================ --}}
                @if(auth()->user()->can('vehicle.view') || auth()->user()->can('carburant.view') || auth()->user()->can('maintenance.view') || auth()->user()->can('conformite.view'))
                <p class="section-label">Exploitation</p>

                @can('vehicle.view')
                <a href="{{ route('vehicles.index') }}" class="nav-item {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                    <x-icon name="truck" />
                    Parc véhicules
                </a>
                @endcan

                @can('carburant.view')
                <a href="{{ route('fuel.index') }}" class="nav-item {{ request()->routeIs('fuel.*') ? 'active' : '' }}">
                    <x-icon name="droplet" />
                    Carburant
                </a>
                @endcan

                @can('maintenance.view')
                <a href="{{ route('maintenance.index') }}" class="nav-item {{ request()->routeIs('maintenance.*') ? 'active' : '' }}">
                    <x-icon name="wrench-01" />
                    Maintenance
                </a>
                @endcan

                @can('conformite.view')
                <a href="{{ route('compliance.dashboard') }}" class="nav-item {{ request()->routeIs('compliance.*') ? 'active' : '' }}">
                    <x-icon name="shield-user" />
                    Conformité
                </a>
                @endcan
                @endif

                {{-- ============================================
                     ANALYSE (rapports)
                     ============================================ --}}
                @can('report.view')
                <p class="section-label">Analyse</p>

                <a href="{{ route('reports.regional') }}" class="nav-item {{ request()->routeIs('reports.regional') ? 'active' : '' }}">
                    <x-icon name="chart-line-data-01" />
                    Avancement structures
                </a>
                <a href="{{ route('reports.compliance') }}" class="nav-item {{ request()->routeIs('reports.compliance*') ? 'active' : '' }}">
                    <x-icon name="pie-chart" />
                    Conformité réglementaire
                </a>
                <a href="{{ route('reports.financial-tracking') }}" class="nav-item {{ request()->routeIs('reports.financial-tracking') ? 'active' : '' }}">
                    <x-icon name="money-03" />
                    Suivi DFC / DBCG
                </a>
                <a href="{{ route('reports.agents') }}" class="nav-item {{ request()->routeIs('reports.agents') ? 'active' : '' }}">
                    <x-icon name="user-group" />
                    Stats agents
                </a>
                @endcan

                {{-- ============================================
                     REFERENTIELS (unifie)
                     ============================================ --}}
                @if(auth()->user()->can('grid.view') || auth()->user()->can('referential.view') || auth()->user()->can('referentiel.view'))
                <p class="section-label">Référentiels</p>

                @can('grid.view')
                <a href="{{ route('f41.index') }}" class="nav-item {{ request()->routeIs('f41.*') ? 'active' : '' }}">
                    <x-icon name="target-02" />
                    Grille des modèles
                </a>
                @endcan

                @can('referential.view')
                <a href="{{ route('f42.index') }}" class="nav-item {{ request()->routeIs('f42.*') ? 'active' : '' }}">
                    <x-icon name="database-sync" />
                    Référentiels versionnés
                </a>
                @endcan

                @can('referentiel.view')
                <a href="{{ route('referentials.index') }}" class="nav-item {{ request()->routeIs('referentials.*') ? 'active' : '' }}">
                    <x-icon name="database" />
                    Données de référence
                </a>
                @endcan
                @endif

                {{-- ============================================
                     ADMINISTRATION
                     ============================================ --}}
                @if(auth()->user()->can('admin.users.view') || auth()->user()->can('admin.audit.view'))
                <p class="section-label">Administration</p>

                @can('admin.users.view')
                <a href="{{ route('users.index') }}" class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <x-icon name="user-group" />
                    Utilisateurs
                </a>
                <a href="{{ route('roles.index') }}" class="nav-item {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                    <x-icon name="shield-user" />
                    Rôles & Permissions
                </a>
                @endcan

                @can('admin.audit.view')
                <a href="{{ route('audit.index') }}" class="nav-item {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                    <x-icon name="file-01" />
                    Journal d'audit
                </a>
                @endcan
                @endif

            </nav>

            {{-- User footer (avec dropup) --}}
            <div class="border-t border-slate-100 shrink-0 relative" x-data="{ open: false }">
                <button @click="open = !open" class="w-full flex items-center gap-2.5 px-4 py-3 hover:bg-slate-50 transition">
                    <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0" style="background: linear-gradient(135deg, #2DB56B, #009845);">
                        <span class="text-white text-[11px] font-bold">{{ auth()->user()->initials }}</span>
                    </div>
                    <div class="flex-1 min-w-0 text-left">
                        <p class="text-[12.5px] font-semibold text-slate-900 truncate">{{ auth()->user()->full_name }}</p>
                        <p class="text-[10.5px] text-slate-500 truncate">{{ auth()->user()->role_label }}</p>
                    </div>
                    <x-icon name="arrow-up-01" class="w-4 h-4 text-slate-400 transition-transform shrink-0" ::class="open ? 'rotate-180' : ''" />
                </button>

                {{-- Dropup menu --}}
                <div x-show="open" @click.away="open = false"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-cloak
                     class="absolute left-3 right-3 bottom-[76px] bg-white z-50 origin-bottom-left"
                     style="box-shadow: 0 -16px 40px -8px rgba(15, 23, 42, 0.14), 0 -4px 12px -4px rgba(15, 23, 42, 0.06);">

                    <div class="px-4 py-3 border-b border-slate-100" style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 100%);">
                        <p class="text-[11.5px] font-semibold text-slate-900 truncate leading-tight">{{ auth()->user()->full_name }}</p>
                        <p class="text-[10px] text-slate-500 truncate mt-0.5">{{ auth()->user()->email }}</p>
                    </div>

                    <div class="py-1.5">
                        <a href="#" class="flex items-center gap-3 px-4 py-2 text-[12px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                            <x-icon name="user" class="w-4 h-4 text-slate-400" />
                            Mon profil
                        </a>
                        <a href="#" class="flex items-center gap-3 px-4 py-2 text-[12px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                            <x-icon name="lock-password" class="w-4 h-4 text-slate-400" />
                            Changer mot de passe
                        </a>
                        <a href="#" class="flex items-center gap-3 px-4 py-2 text-[12px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                            <x-icon name="settings-02" class="w-4 h-4 text-slate-400" />
                            Préférences
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="w-full flex items-center gap-3 px-4 py-2 text-[12px] text-rose-600 hover:bg-rose-50/60 font-medium transition">
                                <x-icon name="logout-02" class="w-4 h-4" />
                                Déconnexion
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- ============================================
             MAIN AREA
             ============================================ --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- Header blanc 60px --}}
            <header class="h-[60px] bg-white border-b border-slate-200 flex items-center justify-between px-6 lg:px-8 shrink-0">

                {{-- Left : hamburger + breadcrumb --}}
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" class="lg:hidden text-slate-500 hover:text-slate-900 p-1 -ml-1">
                        <x-icon name="menu-01" size="lg" />
                    </button>

                    @hasSection('breadcrumb')
                        <nav class="flex items-center gap-2 text-[13px] truncate">
                            @yield('breadcrumb')
                        </nav>
                    @else
                        <h1 class="text-[14px] font-semibold text-slate-900 truncate">@yield('header', 'Dashboard')</h1>
                    @endif
                </div>

                {{-- Right : role chip + bell + avatar --}}
                <div class="flex items-center gap-2">

                    {{-- Role chip (pill, no border, no dot) --}}
                    <span class="hidden sm:inline-flex items-center px-3 py-1 bg-emerald-50 rounded-full">
                        <span class="text-[10.5px] font-semibold text-emerald-700 uppercase tracking-wider">{{ auth()->user()->role_label }}</span>
                    </span>

                    {{-- ============================================
                         NOTIFICATIONS - dropdown
                         ============================================ --}}
                    @php
                        $unreadNotificationsCount = \App\Domain\Notification\Models\Notification::forUser(auth()->id())->unread()->count();
                        $recentNotifications = \App\Domain\Notification\Models\Notification::forUser(auth()->id())
                            ->orderBy('created_at', 'desc')
                            ->limit(6)
                            ->get();
                    @endphp
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="relative text-slate-500 hover:text-slate-900 transition p-2 hover:bg-slate-50 rounded-full">
                            <x-icon name="notification-01" class="w-[19px] h-[19px]" />
                            @if($unreadNotificationsCount > 0)
                                <span class="absolute top-0.5 right-0.5 flex items-center justify-center min-w-[17px] h-[17px] px-1 text-white text-[9.5px] font-bold rounded-full border-2 border-white" style="background: #DC2626;">{{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}</span>
                            @endif
                        </button>

                        <div x-show="open" @click.away="open = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-cloak
                             class="absolute right-0 mt-2 w-[380px] bg-white z-50 origin-top-right"
                             style="box-shadow: 0 20px 50px -8px rgba(15, 23, 42, 0.18), 0 8px 20px -6px rgba(15, 23, 42, 0.08);">

                            {{-- Header gradient --}}
                            <div class="px-5 py-4 flex items-center justify-between" style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 60%, #D1FAE5 100%);">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center bg-white" style="color: #2DB56B;">
                                        <x-icon name="notification-01" class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <h3 class="text-[13px] font-heading font-bold text-slate-900 leading-tight">Notifications</h3>
                                        @if($unreadNotificationsCount > 0)
                                        <p class="text-[10.5px] text-emerald-700 font-medium">{{ $unreadNotificationsCount }} non lue{{ $unreadNotificationsCount > 1 ? 's' : '' }}</p>
                                        @else
                                        <p class="text-[10.5px] text-slate-500 font-medium">Tout est à jour</p>
                                        @endif
                                    </div>
                                </div>
                                @if($unreadNotificationsCount > 0)
                                <form method="POST" action="{{ route('notifications.readAll') }}" data-no-loading>@csrf
                                    <button type="submit" class="text-[10.5px] font-semibold text-emerald-700 hover:text-emerald-900 uppercase tracking-wider transition">Tout lire</button>
                                </form>
                                @endif
                            </div>

                            {{-- Liste --}}
                            <div class="max-h-[420px] overflow-y-auto divide-y divide-slate-50">
                                @forelse($recentNotifications as $notif)
                                <a href="{{ route('notifications.index') }}" class="flex items-start gap-3 px-5 py-3.5 hover:bg-slate-50 transition group {{ !$notif->read_at ? 'bg-emerald-50/40' : '' }}">
                                    {{-- Icone type --}}
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 {{ !$notif->read_at ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                                        <x-icon name="message-notification-01" class="w-4 h-4" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-[12.5px] font-semibold text-slate-900 leading-tight group-hover:text-emerald-700 transition">{{ $notif->title ?? 'Notification' }}</p>
                                            @if(!$notif->read_at)
                                            <span class="w-2 h-2 rounded-full mt-1 shrink-0" style="background: #2DB56B;"></span>
                                            @endif
                                        </div>
                                        <p class="text-[11.5px] text-slate-500 mt-1 leading-snug line-clamp-2">{{ $notif->message ?? '' }}</p>
                                        <p class="text-[10px] text-slate-400 mt-1.5 font-medium uppercase tracking-wider">{{ $notif->created_at?->diffForHumans() }}</p>
                                    </div>
                                </a>
                                @empty
                                <div class="px-5 py-12 text-center">
                                    <div class="w-14 h-14 rounded-full bg-slate-50 flex items-center justify-center mx-auto mb-3 text-slate-300">
                                        <x-icon name="checkmark-circle-02" class="w-6 h-6" />
                                    </div>
                                    <p class="text-[12.5px] font-semibold text-slate-700">Aucune notification</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Vous êtes à jour.</p>
                                </div>
                                @endforelse
                            </div>

                            {{-- Footer --}}
                            @if($recentNotifications->count() > 0)
                            <a href="{{ route('notifications.index') }}" class="flex items-center justify-center gap-2 px-5 py-3 text-[12px] font-semibold text-emerald-700 hover:bg-emerald-50 border-t border-slate-100 transition-colors uppercase tracking-wider">
                                Voir tout l'historique
                                <x-icon name="arrow-right-01" class="w-3.5 h-3.5" />
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- ============================================
                         PROFIL (header) - dropdown
                         ============================================ --}}
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center gap-2 hover:bg-slate-50 pl-1 pr-2 py-1 transition rounded-full">
                            <div class="w-9 h-9 rounded-full flex items-center justify-center" style="background: linear-gradient(135deg, #2DB56B, #009845);">
                                <span class="text-white text-[11px] font-bold">{{ auth()->user()->initials }}</span>
                            </div>
                            <x-icon name="arrow-down-01" class="w-3.5 h-3.5 text-slate-400 transition-transform" ::class="open ? 'rotate-180' : ''" />
                        </button>

                        <div x-show="open" @click.away="open = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-cloak
                             class="absolute right-0 mt-2 w-[280px] bg-white z-50 origin-top-right"
                             style="box-shadow: 0 20px 50px -8px rgba(15, 23, 42, 0.18), 0 8px 20px -6px rgba(15, 23, 42, 0.08);">

                            {{-- Header gradient avec identite --}}
                            <div class="px-5 py-4 flex items-center gap-3" style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 60%, #D1FAE5 100%);">
                                <div class="w-12 h-12 rounded-full flex items-center justify-center shadow-md shrink-0" style="background: linear-gradient(135deg, #2DB56B, #009845);">
                                    <span class="text-white text-[14px] font-bold">{{ auth()->user()->initials }}</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[13px] font-heading font-bold text-slate-900 truncate leading-tight">{{ auth()->user()->full_name }}</p>
                                    <p class="text-[10.5px] text-slate-500 truncate mt-0.5">{{ auth()->user()->email }}</p>
                                    <span class="inline-block mt-1.5 px-2 py-0.5 bg-white rounded-full text-[9px] font-semibold text-emerald-700 uppercase tracking-wider">{{ auth()->user()->role_label }}</span>
                                </div>
                            </div>

                            {{-- Menu items --}}
                            <div class="py-2">
                                <a href="#" class="flex items-center gap-3 px-5 py-2.5 text-[12.5px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                    <x-icon name="user" class="w-4 h-4 text-slate-400" />
                                    Mon profil
                                </a>
                                <a href="#" class="flex items-center gap-3 px-5 py-2.5 text-[12.5px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                    <x-icon name="lock-password" class="w-4 h-4 text-slate-400" />
                                    Changer mot de passe
                                </a>
                                <a href="#" class="flex items-center gap-3 px-5 py-2.5 text-[12.5px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                    <x-icon name="settings-02" class="w-4 h-4 text-slate-400" />
                                    Préférences
                                </a>
                                <div class="border-t border-slate-100 my-1.5"></div>
                                <form method="POST" action="{{ route('logout') }}">@csrf
                                    <button type="submit" class="w-full flex items-center gap-3 px-5 py-2.5 text-[12.5px] text-rose-600 hover:bg-rose-50/60 font-medium transition">
                                        <x-icon name="logout-02" class="w-4 h-4" />
                                        Déconnexion
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Toast --}}
            @if(session('success') || session('error'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 5000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-x-full"
                 x-transition:enter-end="opacity-100 translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-x-0"
                 x-transition:leave-end="opacity-0 translate-x-full"
                 class="fixed bottom-5 right-5 z-[100] w-[380px] max-w-[calc(100%-2.5rem)]"
                 style="box-shadow: 0 10px 40px rgba(15, 23, 42, 0.15), 0 4px 10px rgba(15, 23, 42, 0.08);"
                 x-cloak>
                @if(session('success'))
                <div class="flex items-start gap-3 px-4 py-3 bg-white border-l-4" style="border-left-color: #2DB56B;">
                    <span class="shrink-0 mt-0.5" style="color: #2DB56B;">
                        <x-icon name="checkmark-circle-02" class="w-5 h-5" />
                    </span>
                    <p class="text-[13px] text-slate-700 flex-1 leading-relaxed">{{ session('success') }}</p>
                    <button @click="show = false" class="text-slate-400 hover:text-slate-600 shrink-0 cursor-pointer">
                        <x-icon name="cancel-01" class="w-4 h-4" />
                    </button>
                </div>
                @endif
                @if(session('error'))
                <div class="flex items-start gap-3 px-4 py-3 bg-white border-l-4" style="border-left-color: #dc2626;">
                    <span class="shrink-0 mt-0.5" style="color: #dc2626;">
                        <x-icon name="alert-circle" class="w-5 h-5" />
                    </span>
                    <p class="text-[13px] text-slate-700 flex-1 leading-relaxed">{{ session('error') }}</p>
                    <button @click="show = false" class="text-slate-400 hover:text-slate-600 shrink-0 cursor-pointer">
                        <x-icon name="cancel-01" class="w-4 h-4" />
                    </button>
                </div>
                @endif
            </div>
            @endif

            {{-- Content --}}
            <main class="flex-1 px-6 lg:px-8 py-6 overflow-y-auto">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Loading overlay --}}
    <div id="loadingOverlay" class="fixed inset-0 z-[100] flex items-center justify-center bg-white/80 backdrop-blur-sm" style="display:none;">
        <div class="flex flex-col items-center gap-4 bg-white shadow-xl px-8 py-6">
            <svg class="w-8 h-8 animate-spin text-[#2DB56B]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="text-[13px] font-medium text-slate-900">Traitement en cours...</p>
        </div>
    </div>

    <script>
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.tagName !== 'FORM') return;
            if (form.closest('[data-no-loading]')) return;
            if (form.action && form.action.includes('/logout')) return;
            if (form.method && form.method.toUpperCase() === 'GET') return;
            setTimeout(function() {
                if (!e.defaultPrevented) {
                    var overlay = document.getElementById('loadingOverlay');
                    if (overlay) overlay.style.display = 'flex';
                }
            }, 0);
        });
    </script>
    <x-confirm-dialog />
    @stack('scripts')
</body>
</html>
