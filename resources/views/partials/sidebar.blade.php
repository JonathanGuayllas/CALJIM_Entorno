@php
    $palabrasMb = explode(' ', trim($usuario->nombre_completo));
    $inicialesMb = strtoupper(substr($palabrasMb[0] ?? 'U', 0, 1) . substr($palabrasMb[1] ?? '', 0, 1));
@endphp
<div class="dash-mobile-bar">
    <button type="button" class="dash-mobile-btn" id="dashMobileOpen" aria-expanded="false" aria-controls="dashSidebar" aria-label="Abrir menú">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="dash-mobile-brand">
        <strong>CALJIM</strong>
        <span>{{ $usuario->rol === 'cliente' ? 'Portal de clientes' : 'Portal de operaciones' }}</span>
    </div>
    <div class="dash-avatar">{{ $inicialesMb }}</div>
</div>
<div class="dash-mobile-backdrop" id="dashMobileBackdrop" hidden></div>

<aside class="dash-sidebar dash-sidebar-v2" id="dashSidebar" data-node-id="77:1232">
    <div class="dash-brand-v2">
        <button type="button" class="dash-mobile-close" id="dashMobileClose" aria-label="Cerrar menú">×</button>
        <a href="{{ route('inicio') }}" class="dash-brand-title-v2" title="Ir a la página pública">CALJIM</a>
        <div class="dash-brand-sub-v2">{{ $usuario->rol === 'cliente' ? 'Portal de clientes' : 'Portal de operaciones' }}</div>
    </div>

    <nav class="dash-nav dash-nav-v2">
        @if($usuario->rol === 'admin')
            <div class="dash-nav-group-label">Operación</div>
            <a href="{{ route('resumen.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('resumen.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.2"/><rect x="14" y="3" width="7" height="7" rx="1.2"/><rect x="14" y="14" width="7" height="7" rx="1.2"/><rect x="3" y="14" width="7" height="7" rx="1.2"/></svg>
                <span>Resumen</span>
            </a>
            <a href="{{ route('pedidos.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('pedidos.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                <span>Pedidos</span>
            </a>
            <a href="{{ route('inventario.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                <span>Inventario</span>
            </a>
            <a href="{{ route('seguimiento.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>Rastreo GPS</span>
            </a>
            <a href="{{ route('flota.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('flota.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                <span>Flota y equipos</span>
            </a>

            <div class="dash-nav-group-label" style="margin-top:16px;">Administración</div>
            <a href="{{ route('facturas.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('facturas.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                <span>Facturación</span>
            </a>
            <a href="{{ route('jornadas.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('jornadas.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Jornadas y nómina</span>
            </a>
            <a href="{{ route('usuarios.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('usuarios.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Personal y clientes</span>
            </a>
            <a href="{{ route('mensajes.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('mensajes.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Mensajería</span>
            </a>
            <a href="{{ route('perfil.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('perfil.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                <span>Mis datos</span>
            </a>
        @elseif($usuario->rol === 'operario')
            <div class="dash-nav-group-label">Operación</div>
            <a href="{{ route('inventario.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                <span>Inventario</span>
            </a>
            <a href="{{ route('pedidos.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('pedidos.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                <span>Despachos</span>
            </a>
            <a href="{{ route('seguimiento.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>Ruta GPS</span>
            </a>
            <a href="{{ route('flota.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('flota.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                <span>Flota y equipos</span>
            </a>

            <div class="dash-nav-group-label" style="margin-top:16px;">Mi cuenta</div>
            <a href="{{ route('jornadas.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('jornadas.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Mi jornada</span>
            </a>
            <a href="{{ route('mensajes.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('mensajes.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Mensajería</span>
            </a>
            <a href="{{ route('perfil.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('perfil.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                <span>Mis datos</span>
            </a>
        @else
            <div class="dash-nav-group-label">Pedidos</div>
            <a href="{{ route('pedidos.create') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('pedidos.create') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                <span>Nuevo pedido</span>
            </a>
            <a href="{{ route('pedidos.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('pedidos.index') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                <span>Mis pedidos</span>
            </a>
            <a href="{{ route('seguimiento.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>Seguimiento</span>
            </a>
            <a href="{{ route('inventario.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                <span>Inventario</span>
            </a>

            <div class="dash-nav-group-label" style="margin-top:16px;">Mi cuenta</div>
            <a href="{{ route('facturas.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('facturas.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                <span>Mis facturas</span>
            </a>
            <a href="{{ route('mensajes.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('mensajes.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Mensajería</span>
            </a>
            <a href="{{ route('perfil.index') }}" class="dash-nav-item dash-nav-item-v2 {{ request()->routeIs('perfil.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                <span>Mis datos</span>
            </a>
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
        <form action="{{ route('logout') }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="dash-home-btn" style="border:none; cursor:pointer;" title="Cerrar sesión">↗</button>
        </form>
    </div>
</aside>

<script>
    (function () {
        const sidebar = document.getElementById('dashSidebar');
        const openBtn = document.getElementById('dashMobileOpen');
        const closeBtn = document.getElementById('dashMobileClose');
        const backdrop = document.getElementById('dashMobileBackdrop');
        if (!sidebar || !openBtn) return;

        function abrir() {
            sidebar.classList.add('is-open');
            backdrop.hidden = false;
            openBtn.setAttribute('aria-expanded', 'true');
            if (closeBtn) closeBtn.focus();
        }
        function cerrar() {
            if (!sidebar.classList.contains('is-open')) return;
            sidebar.classList.remove('is-open');
            backdrop.hidden = true;
            openBtn.setAttribute('aria-expanded', 'false');
            openBtn.focus();
        }

        openBtn.addEventListener('click', abrir);
        if (closeBtn) closeBtn.addEventListener('click', cerrar);
        backdrop.addEventListener('click', cerrar);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrar(); });
        window.matchMedia('(min-width: 901px)').addEventListener('change', (e) => { if (e.matches) cerrar(); });
    })();
</script>
