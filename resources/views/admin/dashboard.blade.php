@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content_header')
    <x-admin.encabezado titulo="Dashboard" icono="fas fa-home" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-xl-3 col-sm-6 mb-3">
            <x-admin.kpi titulo="Ventas del mes" :valor="'S/ '.number_format($kpis['ventas_mes'], 2)" icono="fas fa-coins" color="success"
                :url="route('admin.pedidos.index', ['desde' => now()->startOfMonth()->toDateString()])"
                :variacion="$kpis['variacion']" :extra="is_null($kpis['variacion']) ? 'Sin ventas el mes anterior' : 'vs. mismo tramo del mes anterior'" />
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <x-admin.kpi titulo="Pedidos del mes" :valor="$kpis['pedidos_mes']" icono="fas fa-shopping-bag" color="primary"
                :url="route('admin.pedidos.index', ['desde' => now()->startOfMonth()->toDateString()])"
                :extra="'Ticket promedio S/ '.number_format($kpis['ticket_promedio'], 2)" />
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <x-admin.kpi titulo="Pedidos por atender" :valor="$kpis['por_atender']" icono="fas fa-hourglass-half" color="warning"
                :url="route('admin.pedidos.index')" :extra="$kpis['reclamos'] ? $kpis['reclamos'].' reclamo(s) abiertos' : 'Sin reclamos abiertos'" />
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <x-admin.kpi titulo="Stock bajo" :valor="$kpis['stock_bajo']" icono="fas fa-box-open" color="danger"
                :url="route('admin.productos.inventario.index', ['filtro' => 'bajo'])"
                extra="Productos activos bajo su mínimo" />
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-line"></i> Ventas de los últimos 14 días</h3></div>
                <div class="card-body"><div id="graficoVentas" style="min-height: 260px"></div></div>
            </div>
            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt"></i> Últimos pedidos</h3><div class="card-tools"><a href="{{ route('admin.pedidos.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Nuevo pedido</a></div></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <tbody>
                            @forelse ($ultimos as $p)
                                <tr>
                                    <td class="pl-3"><a href="{{ route('admin.pedidos.show', $p) }}">{{ $p->codigo }}</a></td>
                                    <td>{{ $p->cliente?->nombre }}</td>
                                    <td class="small text-muted">{{ $p->created_at->diffForHumans() }}</td>
                                    <td class="text-right">S/ {{ number_format($p->total, 2) }}</td>
                                    <td class="text-center pr-3"><span class="badge badge-{{ $p->estado->color }}">{{ $p->estado->nombre }}</span></td>
                                </tr>
                            @empty
                                <tr><td class="tv-vacio"><i class="fas fa-receipt"></i>Aún no hay pedidos. <a href="{{ route('admin.pedidos.create') }}">Registra el primero</a>.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card card-outline card-info">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-tasks"></i> Pedidos por estado</h3></div>
                <ul class="list-group list-group-flush">
                    @foreach ($porEstado as $e)
                        <a href="{{ route('admin.pedidos.index', ['estado' => $e->id]) }}" class="list-group-item list-group-item-action py-2">{{ $e->nombre }} <span class="badge badge-{{ $e->color }} float-right">{{ $e->pedidos_count }}</span></a>
                    @endforeach
                </ul>
            </div>
            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-trophy"></i> Más vendidos</h3></div>
                <ul class="list-group list-group-flush">
                    @forelse ($masVendidos as $m)
                        <li class="list-group-item py-2">{{ $m->producto?->nombre }} <span class="float-right text-muted small">{{ (int) $m->unidades }} und · S/ {{ number_format($m->importe, 2) }}</span></li>
                    @empty
                        <li class="list-group-item text-muted">Sin ventas todavía.</li>
                    @endforelse
                </ul>
            </div>
            <div class="card card-outline card-danger">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-exclamation-triangle"></i> Stock bajo</h3></div>
                <ul class="list-group list-group-flush">
                    @forelse ($stockBajo as $p)
                        <a href="{{ route('admin.productos.show', $p) }}" class="list-group-item list-group-item-action py-2">{{ $p->nombre }} <span class="badge badge-{{ $p->stock <= 0 ? 'danger' : 'warning' }} float-right">{{ $p->stock }}</span></a>
                    @empty
                        <li class="list-group-item text-muted">Todo el stock está en orden.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
    if (window.ApexCharts) {
        // El gráfico toma el color principal de la tienda y se adapta al modo oscuro
        const css = getComputedStyle(document.documentElement);
        const color = css.getPropertyValue('--tv-primary').trim() || '#4f46e5';
        const oscuro = () => document.body.classList.contains('dark-mode');
        const grafico = new ApexCharts(document.querySelector('#graficoVentas'), {
            chart: { type: 'area', height: 260, toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' },
            theme: { mode: oscuro() ? 'dark' : 'light' },
            series: [{ name: 'Ventas', data: @json($grafico['ventas']) }],
            xaxis: { categories: @json($grafico['dias']), axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { labels: { formatter: v => 'S/ ' + Math.round(v) } },
            grid: { borderColor: 'rgba(148,163,184,.2)', strokeDashArray: 4 },
            tooltip: { y: { formatter: v => 'S/ ' + v.toFixed(2) } },
            fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: 0 } },
            dataLabels: { enabled: false }, stroke: { curve: 'smooth', width: 3 }, colors: [color],
        });
        grafico.render();
        $(document).on('tv:tema', (e, activo) => grafico.updateOptions({ theme: { mode: activo ? 'dark' : 'light' } }));
    }
</script>
@endpush
