<aside class="dash-sidebar" data-node-id="77:1232">
    <div class="dash-brand-row">
        <div class="dash-logo-box">
            <img src="{{ asset('img/logo-caljim-header.png') }}" alt="CALJIM">
        </div>
        <div class="dash-portal-label">
            Portal de<br>operaciones
        </div>
    </div>

    <div class="dash-menu-heading">Menú principal</div>

    <nav class="dash-nav">
        @if($usuario->rol === 'admin')
            <span class="dash-nav-item disabled">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Resumen</span>
                <span class="dash-nav-soon">Pronto</span>
            </span>
            <a href="{{ route('pedidos.index') }}" class="dash-nav-item {{ request()->routeIs('pedidos.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Pedidos</span>
            </a>
            <a href="{{ route('inventario.index') }}" class="dash-nav-item {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Inventario</span>
            </a>
            <a href="{{ route('seguimiento.index') }}" class="dash-nav-item {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Rastreo GPS</span>
            </a>
            <a href="{{ route('flota.index') }}" class="dash-nav-item {{ request()->routeIs('flota.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Flota y equipos</span>
            </a>
            <span class="dash-nav-item disabled">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Personal y clientes</span>
                <span class="dash-nav-soon">Pronto</span>
            </span>
            <a href="{{ route('jornadas.index') }}" class="dash-nav-item {{ request()->routeIs('jornadas.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Jornadas y reportes</span>
            </a>
        @elseif($usuario->rol === 'operario')
            <a href="{{ route('inventario.index') }}" class="dash-nav-item {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Inventario</span>
            </a>
            <a href="{{ route('pedidos.index') }}" class="dash-nav-item {{ request()->routeIs('pedidos.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Despachos</span>
            </a>
            <a href="{{ route('seguimiento.index') }}" class="dash-nav-item {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Ruta GPS</span>
            </a>
            <a href="{{ route('jornadas.index') }}" class="dash-nav-item {{ request()->routeIs('jornadas.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Mi jornada</span>
            </a>
            <a href="{{ route('flota.index') }}" class="dash-nav-item {{ request()->routeIs('flota.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Flota y equipos</span>
            </a>
            <span class="dash-nav-item disabled">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Mis datos</span>
                <span class="dash-nav-soon">Pronto</span>
            </span>
        @else
            <a href="{{ route('inventario.index') }}" class="dash-nav-item {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Inventario</span>
            </a>
            <a href="{{ route('pedidos.index') }}" class="dash-nav-item {{ request()->routeIs('pedidos.index') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Mis pedidos</span>
            </a>
            <a href="{{ route('pedidos.create') }}" class="dash-nav-item {{ request()->routeIs('pedidos.create') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Nuevo pedido</span>
            </a>
            <a href="{{ route('seguimiento.index') }}" class="dash-nav-item {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Seguimiento</span>
            </a>
            <span class="dash-nav-item disabled">
                <img src="{{ asset('img/icon-menu-mark.svg') }}" width="20" height="20" alt="">
                <span>Mis datos</span>
                <span class="dash-nav-soon">Pronto</span>
            </span>
        @endif
    </nav>

    <div class="dash-sidebar-footer">
        @php
            $palabras = explode(' ', trim($usuario->nombre_completo));
            $iniciales = strtoupper(substr($palabras[0] ?? 'U', 0, 1) . substr($palabras[1] ?? '', 0, 1));
        @endphp
        <div class="dash-avatar">{{ $iniciales }}</div>
        <div class="dash-user-info">
            <div class="dash-user-name">{{ $usuario->nombre_completo }}</div>
            <div class="dash-user-role">
                {{ $usuario->rol === 'admin' ? 'Administrador' : ($usuario->rol === 'operario' ? 'Operario / Conductor' : 'Cliente') }}
            </div>
        </div>
        <a href="{{ route('inicio') }}" class="dash-home-btn" title="Ir a la página pública">↗</a>
    </div>
</aside>
