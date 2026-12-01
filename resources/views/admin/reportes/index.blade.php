@extends('layouts.admin')

@section('title', 'Reportes')

@php
    $soles = fn ($n) => 'S/ '.number_format((float) $n, 2);
    $q = ['desde' => $r->desde()->toDateString(), 'hasta' => $r->hasta()->toDateString()];
    $excel = fn ($reporte) => route('admin.reportes.exportar', ['reporte' => $reporte] + $q);
    $margen = fn ($m) => is_null($m) ? '<span class="text-muted">—</span>'
        : '<span class="badge badge-'.($m >= 30 ? 'success' : ($m >= 10 ? 'warning' : 'danger')).'">'.number_format($m, 1).'%</span>';
    $dias = $r->desde()->diffInDays($r->hasta()->copy()->startOfDay()) + 1;
@endphp

@section('content_header')
    <x-admin.encabezado titulo="Reportes de ventas y utilidad" icono="fas fa-chart-pie" :migas="['Reportes' => null]" />
@endsection

@section('contenido')
    {{-- Periodo --}}
    <div class="card">
        <div class="card-body py-3">
            <form method="GET" class="form-row align-items-center">
                <div class="col-auto mb-1">
                    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Periodos rápidos">
                        @foreach ($atajos as $texto => [$d, $h])
                            <a href="{{ route('admin.reportes.index', ['desde' => $d, 'hasta' => $h]) }}"
                               class="btn {{ $q['desde'] === $d && $q['hasta'] === $h ? 'btn-primary' : 'btn-default' }}">{{ $texto }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="col-auto mb-1 ml-md-auto"><input type="date" name="desde" value="{{ $q['desde'] }}" class="form-control form-control-sm" aria-label="Desde"></div>
                <div class="col-auto mb-1 text-muted">a</div>
                <div class="col-auto mb-1"><input type="date" name="hasta" value="{{ $q['hasta'] }}" class="form-control form-control-sm" aria-label="Hasta"></div>
                <div class="col-auto mb-1"><button class="btn btn-sm btn-primary"><i class="fas fa-sync-alt"></i> Ver</button></div>
            </form>
            <small class="text-muted">
                Del {{ $r->desde()->format('d/m/Y') }} al {{ $r->hasta()->format('d/m/Y') }} ({{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}).
                Se comparan con los {{ $dias }} días anteriores. No incluye pedidos cancelados{{ $resumen['cancelados'] ? ' ('.$resumen['cancelados'].' por '.$soles($resumen['monto_cancelado']).')' : '' }}.
            </small>
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="row">
        <div class="col-xl-3 col-sm-6 mb-3"><x-admin.kpi titulo="Ventas" :valor="$soles($resumen['ventas'])" icono="fas fa-coins" color="success" :variacion="$variacion('ventas')" :extra="'antes: '.$soles($anterior['ventas'])" /></div>
        <div class="col-xl-3 col-sm-6 mb-3"><x-admin.kpi titulo="Utilidad bruta" :valor="$soles($resumen['utilidad'])" icono="fas fa-hand-holding-usd" color="primary" :variacion="$variacion('utilidad')" :extra="'Margen '.(is_null($resumen['margen']) ? '—' : $resumen['margen'].'%')" /></div>
        <div class="col-xl-3 col-sm-6 mb-3"><x-admin.kpi titulo="Pedidos" :valor="$resumen['pedidos']" icono="fas fa-shopping-bag" color="info" :variacion="$variacion('pedidos')" :extra="'Ticket promedio '.$soles($resumen['ticket'])" /></div>
        <div class="col-xl-3 col-sm-6 mb-3"><x-admin.kpi titulo="Unidades vendidas" :valor="$resumen['unidades']" icono="fas fa-box" color="warning" :variacion="$variacion('unidades')" :extra="$resumen['clientes'].' '.($resumen['clientes'] === 1 ? 'cliente' : 'clientes')" /></div>
    </div>

    <div class="row">
        {{-- Gráfico --}}
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-chart-area"></i> Ventas y utilidad {{ $serie['por_mes'] ? 'por mes' : 'por día' }}</h3>
                    <div class="card-tools"><a href="{{ $excel('resumen') }}" class="btn btn-sm btn-default"><i class="fas fa-file-excel text-success"></i> Excel</a></div>
                </div>
                <div class="card-body"><div id="graficoSerie" style="min-height: 300px"></div></div>
            </div>
        </div>

        {{-- Cómo se forma la utilidad --}}
        <div class="col-lg-4">
            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-calculator"></i> Cómo se calcula</h3></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td>Venta de productos</td><td class="text-right">{{ $soles($resumen['productos']) }}</td></tr>
                        <tr><td>− Descuentos y cupones</td><td class="text-right text-danger">{{ $soles($resumen['descuentos']) }}</td></tr>
                        <tr><td>− Costo de lo vendido</td><td class="text-right text-danger">{{ $soles($resumen['costo']) }}</td></tr>
                        <tr class="font-weight-bold"><td>= Utilidad bruta</td><td class="text-right">{{ $soles($resumen['utilidad']) }}</td></tr>
                        <tr class="text-muted"><td>Envíos cobrados (aparte)</td><td class="text-right">{{ $soles($resumen['envios']) }}</td></tr>
                    </table>
                    <p class="small text-muted mt-3 mb-0"><i class="fas fa-info-circle"></i> El costo es el <b>precio de compra</b> del producto al momento de la venta. Si un producto no tiene precio de compra, su utilidad sale igual a la venta: complétalo en Productos.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Productos --}}
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-trophy"></i> Productos más vendidos</h3>
            <div class="card-tools"><a href="{{ $excel('productos') }}" class="btn btn-sm btn-default"><i class="fas fa-file-excel text-success"></i> Todos en Excel</a></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th class="pl-3">Producto</th><th>Categoría</th><th class="text-right">Unidades</th><th class="text-right">Ventas</th><th class="text-right">Costo</th><th class="text-right">Utilidad</th><th class="text-center pr-3">Margen</th></tr></thead>
                <tbody>
                    @forelse ($productos as $p)
                        <tr>
                            <td class="pl-3">
                                @if ($p->producto_id)<a href="{{ route('admin.productos.show', $p->producto_id) }}">{{ $p->nombre }}</a>@else{{ $p->nombre }} <span class="badge badge-secondary">eliminado</span>@endif
                                @if ($p->sku)<div class="small text-muted">{{ $p->sku }}</div>@endif
                            </td>
                            <td>{{ $p->categoria ?? '—' }}</td>
                            <td class="text-right">{{ $p->unidades }}</td>
                            <td class="text-right">{{ $soles($p->ventas) }}</td>
                            <td class="text-right text-muted">{{ $soles($p->costo) }}</td>
                            <td class="text-right font-weight-bold">{{ $soles($p->utilidad) }}</td>
                            <td class="text-center pr-3">{!! $margen($p->margen) !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="tv-vacio"><i class="fas fa-chart-bar"></i>No hay ventas en este periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        {{-- Categorías --}}
        <div class="col-lg-6">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-tags"></i> Por categoría</h3>
                    <div class="card-tools"><a href="{{ $excel('categorias') }}" class="btn btn-sm btn-default"><i class="fas fa-file-excel text-success"></i> Excel</a></div>
                </div>
                <div class="card-body">
                    @if ($categorias->isEmpty())
                        <p class="text-muted mb-0">Sin ventas en este periodo.</p>
                    @else
                        <div id="graficoCategorias"></div>
                        <table class="table table-sm mb-0 mt-2">
                            <thead><tr><th>Categoría</th><th class="text-right">Ventas</th><th class="text-right">Utilidad</th><th class="text-center">Margen</th></tr></thead>
                            @foreach ($categorias as $c)
                                <tr><td>{{ $c->nombre }}</td><td class="text-right">{{ $soles($c->ventas) }}</td><td class="text-right">{{ $soles($c->utilidad) }}</td><td class="text-center">{!! $margen($c->margen) !!}</td></tr>
                            @endforeach
                        </table>
                    @endif
                </div>
            </div>
        </div>

        {{-- Vendedores, plataformas y métodos --}}
        <div class="col-lg-6">
            @foreach ([['vendedores', 'Por vendedor', 'fas fa-user-tie', $vendedores], ['plataformas', 'Por canal de venta', 'fas fa-store', $plataformas], ['metodos', 'Por método de pago', 'fas fa-wallet', $metodos]] as [$clave, $titulo, $icono, $lista])
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="{{ $icono }}"></i> {{ $titulo }}</h3>
                        <div class="card-tools"><a href="{{ $excel($clave) }}" class="btn btn-sm btn-default" title="Excel"><i class="fas fa-file-excel text-success"></i></a></div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            @forelse ($lista as $x)
                                @php($pct = $resumen['ventas'] > 0 ? $x->ventas / $resumen['ventas'] * 100 : 0)
                                <tr>
                                    <td class="pl-3 text-nowrap">{{ $x->nombre }}</td>
                                    <td style="width: 35%"><div class="progress progress-xs mt-2" title="{{ number_format($pct, 1) }}%"><div class="progress-bar bg-primary" style="width: {{ $pct }}%"></div></div></td>
                                    <td class="text-right small text-muted text-nowrap">{{ $x->pedidos }} ped.</td>
                                    <td class="text-right pr-3 text-nowrap">{{ $soles($x->ventas) }}</td>
                                </tr>
                            @empty
                                <tr><td class="pl-3 text-muted">Sin ventas en este periodo.</td></tr>
                            @endforelse
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="row">
        {{-- Clientes --}}
        <div class="col-lg-6">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-crown"></i> Mejores clientes</h3>
                    <div class="card-tools"><a href="{{ $excel('clientes') }}" class="btn btn-sm btn-default"><i class="fas fa-file-excel text-success"></i> Excel</a></div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th class="pl-3">Cliente</th><th class="text-center">Pedidos</th><th class="text-right pr-3">Total</th></tr></thead>
                        @forelse ($clientes as $c)
                            <tr>
                                <td class="pl-3"><a href="{{ route('admin.clientes.show', $c->id) }}">{{ $c->nombre }}</a><div class="small text-muted">{{ trim($c->tipo_documento.' '.$c->numero_documento) }}</div></td>
                                <td class="text-center">{{ $c->pedidos }}</td>
                                <td class="text-right pr-3">{{ $soles($c->ventas) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="pl-3 text-muted">Sin ventas en este periodo.</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>
        </div>

        {{-- Sin ventas --}}
        <div class="col-lg-6">
            <div class="card card-outline card-danger">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-snowflake"></i> Productos sin ventas <span class="badge badge-danger ml-1">{{ $totalSinVentas }}</span></h3>
                    <div class="card-tools"><a href="{{ $excel('sin-ventas') }}" class="btn btn-sm btn-default"><i class="fas fa-file-excel text-success"></i> Excel</a></div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th class="pl-3">Producto</th><th class="text-center">Stock</th><th class="text-right pr-3" title="Stock × precio de compra">Dinero parado</th></tr></thead>
                        @forelse ($sinVentas as $p)
                            <tr>
                                <td class="pl-3"><a href="{{ route('admin.productos.show', $p) }}">{{ $p->nombre }}</a><div class="small text-muted">{{ $p->categoria?->nombre }}</div></td>
                                <td class="text-center">{{ $p->stock }}</td>
                                <td class="text-right pr-3">{{ $soles($p->inmovilizado) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="pl-3 text-success"><i class="fas fa-check"></i> Todos los productos activos se vendieron en este periodo.</td></tr>
                        @endforelse
                    </table>
                    @if ($totalSinVentas > $sinVentas->count())
                        <div class="small text-muted px-3 py-2">Y {{ $totalSinVentas - $sinVentas->count() }} más. Descarga la lista completa en Excel.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
    (function () {
        if (!window.ApexCharts) return;
        const color = getComputedStyle(document.documentElement).getPropertyValue('--tv-primary').trim() || '#4f46e5';
        const oscuro = () => document.body.classList.contains('dark-mode');
        const soles = v => 'S/ ' + Number(v).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const serie = @json($serie['filas']);
        const graficos = [];

        graficos.push(new ApexCharts(document.querySelector('#graficoSerie'), {
            chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' },
            theme: { mode: oscuro() ? 'dark' : 'light' },
            series: [
                { name: 'Ventas', data: serie.map(f => f.ventas) },
                { name: 'Utilidad', data: serie.map(f => f.utilidad) },
            ],
            colors: [color, '#16a34a'],
            xaxis: { categories: serie.map(f => f.etiqueta), axisBorder: { show: false }, axisTicks: { show: false }, labels: { hideOverlappingLabels: true } },
            yaxis: { labels: { formatter: v => 'S/ ' + Math.round(v) } },
            tooltip: { y: { formatter: soles } },
            grid: { borderColor: 'rgba(148,163,184,.2)', strokeDashArray: 4 },
            fill: { type: 'gradient', gradient: { opacityFrom: .3, opacityTo: 0 } },
            stroke: { curve: 'smooth', width: [3, 2], dashArray: [0, 4] },
            dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'right' },
        }));

        const cats = @json($categorias->take(8)->values());
        if (cats.length && document.querySelector('#graficoCategorias')) {
            graficos.push(new ApexCharts(document.querySelector('#graficoCategorias'), {
                chart: { type: 'bar', height: Math.max(140, cats.length * 42), toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent', stacked: true },
                theme: { mode: oscuro() ? 'dark' : 'light' },
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
                series: [
                    { name: 'Costo', data: cats.map(c => Math.max(0, c.costo)) },
                    { name: 'Utilidad', data: cats.map(c => c.utilidad) },
                ],
                colors: ['#cbd5e1', color],
                xaxis: { categories: cats.map(c => c.nombre), labels: { formatter: v => 'S/ ' + Math.round(v) } },
                tooltip: { y: { formatter: soles } },
                grid: { borderColor: 'rgba(148,163,184,.2)' },
                dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'right' },
            }));
        }

        graficos.forEach(g => g.render());
        $(document).on('tv:tema', (e, activo) => graficos.forEach(g => g.updateOptions({ theme: { mode: activo ? 'dark' : 'light' } })));
    })();
</script>
@endpush
