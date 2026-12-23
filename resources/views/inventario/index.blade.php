<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Inventario de Materiales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="77:861">
        @include('partials.sidebar')

        <div class="dash-main inv-page-v2">
            <main class="dash-content inv-content-v2">
                @php
                    $totalM3 = $materiales->sum(fn ($m) => (float) $m->stock_m3);
                @endphp

                <div class="inv-header-v2">
                    <div>
                        <h1 class="inv-h1-v2">Inventario</h1>
                        <p class="inv-sub-v2">
                            {{ $materiales->count() }} {{ $materiales->count() === 1 ? 'material' : 'materiales' }},
                            {{ rtrim(rtrim(number_format($totalM3, 2, ',', '.'), '0'), ',') }} m³ en stock en Paquisha
                        </p>
                    </div>

                    <div class="inv-header-actions-v2">
                        <form action="{{ route('inventario.index') }}" method="GET" class="inv-search-form-v2">
                            <input
                                type="text"
                                name="buscar"
                                value="{{ $buscar }}"
                                class="inv-search-input-v2"
                                placeholder="Buscar por código o material"
                            >
                            @if($buscar !== '')
                                <a href="{{ route('inventario.index') }}" class="btn-inv-clear-v2">×</a>
                            @endif
                        </form>

                        @if($esAdmin)
                            <button type="button" class="btn-inv-add-v2" onclick="abrirModalCrear()">
                                + Agregar material
                            </button>
                        @endif
                    </div>
                </div>

                @if(session('exito'))
                    <div class="dash-alert-ok">{{ session('exito') }}</div>
                @endif

                @if($errors->any())
                    <div class="auth-alert-error" style="margin-top:0;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="inv-layout-grid">
                    <!-- IZQUIERDA: GRID DE TARJETAS DE MATERIALES -->
                    <section class="inv-cards-grid">
                        @forelse($materiales as $mat)
                            @php
                                $stockNum = (float) $mat->stock_m3;
                                $stockFmt = rtrim(rtrim(number_format($stockNum, 2, ',', '.'), '0'), ',');
                                if ($stockFmt === '') { $stockFmt = '0'; }
                                $precioFmt = number_format((float) $mat->precio_m3, 2, ',', '.');
                                $cortoDesc = $mat->descripcion ?: 'Material pétreo seleccionado para obra';
                            @endphp
                            <article class="inv-mat-card">
                                <div class="inv-mat-photo">
                                    @if(!empty($mat->imagen_url))
                                        <img src="{{ asset($mat->imagen_url) }}" alt="{{ $mat->nombre }}">
                                    @else
                                        <span>Foto de {{ mb_strtolower($mat->nombre) }}</span>
                                    @endif
                                </div>

                                <div class="inv-mat-body">
                                    <div class="inv-mat-meta">
                                        <span class="inv-mat-code">{{ $mat->codigo }}</span>
                                        @if(!$mat->disponible || $stockNum <= 0)
                                            <span class="inv-mat-status out">● Agotado</span>
                                        @elseif($stockNum <= (float) $mat->stock_minimo_m3)
                                            <span class="inv-mat-status low">● Stock bajo</span>
                                        @else
                                            <span class="inv-mat-status ok">● Disponible</span>
                                        @endif
                                    </div>

                                    <div class="inv-mat-title">{{ $mat->nombre }}</div>
                                    <div class="inv-mat-desc">{{ $cortoDesc }}</div>

                                    <div class="inv-mat-numbers">
                                        <div class="inv-mat-stock">{{ $stockFmt }} <span>m³</span></div>
                                        <div class="inv-mat-price">${{ $precioFmt }} / m³</div>
                                    </div>

                                    <div class="inv-mat-actions">
                                        @if($esAdmin)
                                            <button
                                                type="button"
                                                class="btn-inv-card-edit"
                                                onclick='abrirModalEditar(@json($mat))'
                                            >
                                                Editar
                                            </button>

                                            <form action="{{ route('inventario.destroy', $mat) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar {{ $mat->nombre }} del inventario?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-inv-trash" title="Eliminar material" aria-label="Eliminar {{ $mat->nombre }}">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                </button>
                                            </form>
                                        @else
                                            <button
                                                type="button"
                                                class="btn-inv-card-edit"
                                                onclick="seleccionarEnCalculadora('{{ $mat->id }}')"
                                            >
                                                Cotizar volumen
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="inv-empty-v2">
                                No se encontraron materiales con ese criterio de búsqueda.
                            </div>
                        @endforelse
                    </section>

                    <!-- DERECHA: PANEL OSCURO COTIZAR VOLUMEN (RF-02) -->
                    <aside class="inv-quote-card" id="calculadora">
                        <h2 class="inv-quote-title">Cotizar volumen</h2>

                        <div class="inv-quote-field">
                            <label for="calc_material" class="inv-quote-label">Material</label>
                            <select id="calc_material" class="inv-quote-input" onchange="calcularPresupuesto()">
                                @foreach($materiales as $mat)
                                    <option
                                        value="{{ $mat->id }}"
                                        data-precio="{{ $mat->precio_m3 }}"
                                        data-stock="{{ $mat->stock_m3 }}"
                                    >
                                        {{ $mat->nombre }} (${{ number_format((float) $mat->precio_m3, 2, ',', '.') }}/m³)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="inv-quote-field">
                            <label for="calc_volumen" class="inv-quote-label">Volumen (m³)</label>
                            <input
                                type="number"
                                id="calc_volumen"
                                class="inv-quote-input"
                                value="10"
                                min="0.5"
                                step="0.5"
                                oninput="calcularPresupuesto()"
                            >
                        </div>

                        <div class="inv-quote-divider"></div>

                        <div class="inv-quote-row">
                            <span>Subtotal</span>
                            <strong id="resSubtotal">$0,00</strong>
                        </div>
                        <div class="inv-quote-row">
                            <span>IVA (15 %)</span>
                            <strong id="resIva">$0,00</strong>
                        </div>

                        <div class="inv-quote-total-wrap">
                            <div class="inv-quote-total-label">Total estimado</div>
                            <div class="inv-quote-total" id="resTotal">$0,00</div>
                        </div>

                        @if($usuario->rol === 'cliente')
                            <a href="{{ route('pedidos.create') }}" class="btn-quote-lime">Crear pedido</a>
                        @else
                            <a href="{{ route('pedidos.index') }}" class="btn-quote-lime">
                                {{ $esAdmin ? 'Crear pedido' : 'Ver despachos' }}
                            </a>
                        @endif
                    </aside>
                </div>
            </main>
        </div>
    </div>

    @if($esAdmin)
        <!-- MODAL AGREGAR / EDITAR MATERIAL -->
        <div id="matModalBackdrop" class="auth-modal-backdrop hidden">
            <div class="mat-modal-card" data-node-id="169:4487">
                <div class="auth-header">
                    <div>
                        <h2 class="mat-modal-title" id="matModalTitle">Agregar material</h2>
                        <p class="mat-modal-sub">Actualiza stock y precio de referencia en la base de datos.</p>
                    </div>
                    <button type="button" class="auth-close-btn" onclick="cerrarModalMaterial()" title="Cerrar">×</button>
                </div>

                <form id="matForm" action="{{ route('inventario.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="_method" id="matFormMethod" value="POST">

                    <div class="mat-form-grid">
                        <div class="auth-field">
                            <label for="mat_codigo" class="auth-label">Código</label>
                            <input type="text" id="mat_codigo" name="codigo" class="mat-input" placeholder="Ej. MAT-07" required>
                        </div>

                        <div class="auth-field">
                            <label for="mat_nombre" class="auth-label">Nombre</label>
                            <input type="text" id="mat_nombre" name="nombre" class="mat-input" placeholder="Ej. Arena fina" required>
                        </div>

                        <div class="auth-field">
                            <label for="mat_stock" class="auth-label">Existencia (m³)</label>
                            <input type="number" id="mat_stock" name="stock_m3" class="mat-input" value="0" min="0" step="0.01" required>
                        </div>

                        <div class="auth-field">
                            <label for="mat_precio" class="auth-label">Precio referencial ($ / m³)</label>
                            <input type="number" id="mat_precio" name="precio_m3" class="mat-input" value="0" min="0.01" step="0.01" required>
                        </div>

                        <div class="auth-field">
                            <label for="mat_minimo" class="auth-label">Stock mínimo alerta (m³)</label>
                            <input type="number" id="mat_minimo" name="stock_minimo_m3" class="mat-input" value="10" min="0" step="0.01">
                        </div>

                        <div class="auth-field">
                            <label for="mat_desc" class="auth-label">Descripción (opcional)</label>
                            <input type="text" id="mat_desc" name="descripcion" class="mat-input" placeholder="Uso recomendado del material">
                        </div>
                    </div>

                    <label class="mat-check-row">
                        <input type="checkbox" id="mat_disponible" name="disponible" value="1" checked>
                        <span>Material disponible para pedidos</span>
                    </label>

                    <button type="submit" class="auth-submit-btn" style="height:48px; margin-top:16px;">
                        Guardar material
                    </button>
                </form>
            </div>
        </div>
    @endif

    <script>
        function formatearUSD(valor) {
            return '$' + valor.toFixed(2).replace('.', ',');
        }

        function calcularPresupuesto() {
            const select = document.getElementById('calc_material');
            const volInput = document.getElementById('calc_volumen');
            if (!select || select.options.length === 0) return;

            const opcion = select.options[select.selectedIndex];
            const precio = parseFloat(opcion.getAttribute('data-precio')) || 0;
            const volumen = Math.max(0, parseFloat(volInput.value) || 0);

            const subtotal = precio * volumen;
            const iva = subtotal * 0.15;
            const total = subtotal + iva;

            document.getElementById('resSubtotal').textContent = formatearUSD(subtotal);
            document.getElementById('resIva').textContent = formatearUSD(iva);
            document.getElementById('resTotal').textContent = formatearUSD(total);
        }

        function seleccionarEnCalculadora(id) {
            const select = document.getElementById('calc_material');
            if (!select) return;
            select.value = id;
            calcularPresupuesto();
            document.getElementById('calculadora').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function abrirModalCrear() {
            document.getElementById('matModalTitle').textContent = 'Agregar material';
            document.getElementById('matForm').action = "{{ route('inventario.store') }}";
            document.getElementById('matFormMethod').value = 'POST';
            document.getElementById('mat_codigo').value = '';
            document.getElementById('mat_nombre').value = '';
            document.getElementById('mat_stock').value = '0';
            document.getElementById('mat_precio').value = '0';
            document.getElementById('mat_minimo').value = '10';
            document.getElementById('mat_desc').value = '';
            document.getElementById('mat_disponible').checked = true;
            document.getElementById('matModalBackdrop').classList.remove('hidden');
        }

        function abrirModalEditar(mat) {
            document.getElementById('matModalTitle').textContent = 'Editar material';
            document.getElementById('matForm').action = "{{ url('/inventario') }}/" + mat.id;
            document.getElementById('matFormMethod').value = 'PUT';
            document.getElementById('mat_codigo').value = mat.codigo;
            document.getElementById('mat_nombre').value = mat.nombre;
            document.getElementById('mat_stock').value = mat.stock_m3;
            document.getElementById('mat_precio').value = mat.precio_m3;
            document.getElementById('mat_minimo').value = mat.stock_minimo_m3;
            document.getElementById('mat_desc').value = mat.descripcion || '';
            document.getElementById('mat_disponible').checked = Boolean(mat.disponible);
            document.getElementById('matModalBackdrop').classList.remove('hidden');
        }

        function cerrarModalMaterial() {
            document.getElementById('matModalBackdrop').classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', calcularPresupuesto);
    </script>
</body>
</html>
