@extends('tienda.layout')

@section('titulo', 'Finalizar compra')

@php
    $entrega = old('entrega', $recojo ? ($tarifas->isEmpty() ? 'recojo' : 'envio') : 'envio');
    $terminos = \App\Support\Ajustes::get('tienda-online.terminos');
@endphp

@section('contenido')
    <div class="container tp-pagina">
        <h1 class="tp-h1 mb-1">Finalizar compra</h1>
        <p class="text-muted mb-4">
            @if ($cliente)
                Comprando como <b>{{ $cliente->nombre }}</b>.
            @else
                ¿Ya tienes cuenta? <a href="{{ route('tienda.ingresar') }}">Ingresa</a> para completar tus datos más rápido.
            @endif
        </p>

        @if ($errors->any())
            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Revisa los datos marcados.</div>
        @endif

        <form method="POST" action="{{ route('tienda.checkout.store') }}" id="formCheckout" novalidate>
            @csrf
            <div class="row">
                <div class="col-lg-7">
                    {{-- 1. Datos --}}
                    <section class="card tp-paso">
                        <div class="card-body">
                            <h2 class="tp-paso-titulo"><span>1</span> Tus datos</h2>
                            @unless ($cliente)
                                <div class="form-group">
                                    <label for="nombre">Nombre completo o razón social</label>
                                    <input id="nombre" name="nombre" value="{{ old('nombre') }}" class="form-control @error('nombre') is-invalid @enderror" autocomplete="name" required>
                                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-5">
                                        <label for="tipo_documento">Documento</label>
                                        <select id="tipo_documento" name="tipo_documento" class="custom-select">
                                            @foreach (\App\Models\Cliente::TIPOS_DOCUMENTO as $k => $t)<option value="{{ $k }}" @selected(old('tipo_documento', 'DNI') === $k)>{{ $k === 'CE' ? 'C. extranjería' : $t }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-7">
                                        <label for="numero_documento">Número</label>
                                        <input id="numero_documento" name="numero_documento" value="{{ old('numero_documento') }}" inputmode="numeric" class="form-control @error('numero_documento') is-invalid @enderror" required>
                                        @error('numero_documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            @endunless
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="email">Correo</label>
                                    <input id="email" type="email" name="email" value="{{ old('email', $cliente?->email) }}" class="form-control @error('email') is-invalid @enderror" autocomplete="email" @readonly($cliente) required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="telefono">Celular</label>
                                    <input id="telefono" type="tel" name="telefono" value="{{ old('telefono', $cliente?->telefono) }}" class="form-control @error('telefono') is-invalid @enderror" autocomplete="tel" required>
                                    @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 2. Entrega --}}
                    <section class="card tp-paso">
                        <div class="card-body">
                            <h2 class="tp-paso-titulo"><span>2</span> Entrega</h2>
                            <div class="tp-opciones-entrega">
                                @if ($tarifas->isNotEmpty())
                                    <label class="tp-radio-card"><input type="radio" name="entrega" value="envio" @checked($entrega === 'envio')><span><i class="fas fa-truck"></i><b>Envío a domicilio</b><small>Elige tu zona</small></span></label>
                                @endif
                                @if ($recojo)
                                    <label class="tp-radio-card"><input type="radio" name="entrega" value="recojo" @checked($entrega === 'recojo')><span><i class="fas fa-store"></i><b>Recojo en tienda</b><small>Gratis{{ \App\Support\Ajustes::get('tienda.direccion') ? ' · '.\App\Support\Ajustes::get('tienda.direccion') : '' }}</small></span></label>
                                @endif
                            </div>
                            @error('entrega')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                            @if ($tarifas->isNotEmpty())
                                <div data-envio class="mt-3" @if ($entrega !== 'envio') hidden @endif>
                                    <div class="form-group">
                                        <label for="tarifa_envio_id">Zona de envío</label>
                                        <select id="tarifa_envio_id" name="tarifa_envio_id" class="custom-select @error('tarifa_envio_id') is-invalid @enderror">
                                            <option value="">— Elige tu zona —</option>
                                            @foreach ($tarifas as $t)
                                                <option value="{{ $t->id }}" data-distritos="{{ $t->zona->distritos }}" @selected(old('tarifa_envio_id') == $t->id)>
                                                    {{ $t->zona->nombre }} · {{ $t->nombre }} — S/ {{ number_format($t->precio, 2) }}@if ($t->gratis_desde) (gratis desde S/ {{ number_format($t->gratis_desde, 0) }})@endif · {{ $t->dias_min }}-{{ $t->dias_max }} días
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('tarifa_envio_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <small class="form-text text-muted" data-distritos-texto></small>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-md-8">
                                            <label for="direccion_envio">Dirección</label>
                                            <input id="direccion_envio" name="direccion_envio" value="{{ old('direccion_envio', $cliente?->direccion) }}" class="form-control @error('direccion_envio') is-invalid @enderror" autocomplete="street-address" placeholder="Av./Calle, número, dpto.">
                                            @error('direccion_envio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label for="distrito">Distrito</label>
                                            <input id="distrito" name="distrito" value="{{ old('distrito', $cliente?->distrito) }}" class="form-control">
                                        </div>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label for="referencia">Referencia <span class="text-muted font-weight-normal">(opcional)</span></label>
                                        <input id="referencia" name="referencia" value="{{ old('referencia') }}" class="form-control" placeholder="Frente al parque, puerta verde…">
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>

                    {{-- 3. Pago --}}
                    <section class="card tp-paso">
                        <div class="card-body">
                            <h2 class="tp-paso-titulo"><span>3</span> Pago</h2>
                            @forelse ($metodos as $m)
                                <label class="tp-radio-fila">
                                    <input type="radio" name="metodo_pago_id" value="{{ $m->id }}" @checked(old('metodo_pago_id', $loop->first ? $m->id : null) == $m->id)>
                                    <span>
                                        <b>{{ $m->nombre }}</b>
                                        @if ($m->instrucciones)<small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($m->instrucciones, 140) }}</small>@endif
                                    </span>
                                    <i class="{{ ['efectivo' => 'fas fa-money-bill-wave', 'tarjeta' => 'far fa-credit-card', 'billetera' => 'fas fa-mobile-alt', 'transferencia' => 'fas fa-university', 'contra_entrega' => 'fas fa-hand-holding-usd'][$m->tipo] ?? 'fas fa-wallet' }}"></i>
                                </label>
                            @empty
                                <p class="text-muted mb-0">Coordinaremos el pago contigo.</p>
                            @endforelse
                            @error('metodo_pago_id')<div class="text-danger small">{{ $message }}</div>@enderror
                            <p class="small text-muted mt-2 mb-0"><i class="fas fa-info-circle"></i> Al confirmar te mostraremos cómo completar el pago. Tu pedido queda registrado y te avisaremos por correo.</p>

                            <div class="form-group mt-3 mb-0">
                                <label for="notas">Notas para la tienda <span class="text-muted font-weight-normal">(opcional)</span></label>
                                <textarea id="notas" name="notas" rows="2" class="form-control">{{ old('notas') }}</textarea>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- Resumen --}}
                <div class="col-lg-5">
                    <div class="card tp-resumen tp-pegajoso">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Tu pedido</h2>
                            <ul class="tp-mini-lineas">
                                @foreach ($resumen['lineas'] as $l)
                                    <li>
                                        <span class="tp-mini-img">@if ($l['producto']->imagen_url)<img src="{{ $l['producto']->imagen_url }}" alt="">@else<i class="fas fa-image"></i>@endif<b>{{ $l['cantidad'] }}</b></span>
                                        <span class="flex-grow-1">{{ $l['producto']->nombre }}@if ($l['variante'])<small class="d-block text-muted">{{ $l['variante']->nombre }}</small>@endif</span>
                                        <span>S/ {{ number_format($l['subtotal'], 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <dl class="tp-totales">
                                <dt>Subtotal</dt><dd data-t="subtotal">S/ {{ number_format($resumen['subtotal'], 2) }}</dd>
                                <dt class="text-success" data-fila-desc @if ($resumen['descuento'] <= 0) hidden @endif>Descuento @if ($resumen['cupon'])({{ $resumen['cupon']->codigo }})@endif</dt>
                                <dd class="text-success" data-t="descuento" @if ($resumen['descuento'] <= 0) hidden @endif>- S/ {{ number_format($resumen['descuento'], 2) }}</dd>
                                <dt>Envío</dt><dd data-t="envio">{{ $entrega === 'recojo' ? 'Gratis' : '—' }}</dd>
                                <dt class="tp-total">Total</dt><dd class="tp-total" data-t="total">S/ {{ number_format($resumen['total'], 2) }}</dd>
                            </dl>
                            @if ($minimo > 0 && $resumen['subtotal'] < $minimo)
                                <div class="alert alert-warning small">La compra mínima es S/ {{ number_format($minimo, 2) }}. Te faltan S/ {{ number_format($minimo - $resumen['subtotal'], 2) }}.</div>
                            @endif
                            @if ($terminos)
                                <div class="custom-control custom-checkbox mb-3">
                                    <input type="checkbox" class="custom-control-input @error('acepto') is-invalid @enderror" id="acepto" name="acepto" value="1" @checked(old('acepto'))>
                                    <label class="custom-control-label small" for="acepto">Acepto los <a href="{{ route('tienda.terminos') }}" target="_blank">términos y condiciones</a></label>
                                    @error('acepto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                            <button class="btn btn-primary btn-lg btn-block" data-confirmar-compra @disabled($minimo > 0 && $resumen['subtotal'] < $minimo)>
                                <i class="fas fa-lock mr-1"></i> Confirmar pedido
                            </button>
                            <a href="{{ route('tienda.carrito') }}" class="btn btn-link btn-block btn-sm">Volver al carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('js')
<script>
    (function () {
        const $f = $('#formCheckout');
        const soles = n => 'S/ ' + Number(n).toFixed(2);

        function totales() {
            const envio = $f.find('[name=entrega]:checked').val() === 'envio';
            const tarifa = envio ? $f.find('[name=tarifa_envio_id]').val() : '';
            $.post(@json(route('tienda.checkout.cotizar')), { _token: $('meta[name=csrf-token]').attr('content'), tarifa_envio_id: tarifa })
                .done(r => {
                    $f.find('[data-t=subtotal]').text(soles(r.subtotal));
                    $f.find('[data-t=descuento]').text('- ' + soles(r.descuento));
                    $f.find('[data-t=envio]').text(!envio ? 'Gratis' : (tarifa ? (r.envio > 0 ? soles(r.envio) : 'Gratis') : '—'));
                    $f.find('[data-t=total]').text(soles(r.total));
                });
        }

        $f.on('change', '[name=entrega]', function () {
            $f.find('[data-envio]').prop('hidden', this.value !== 'envio');
            totales();
        });
        $f.on('change', '[name=tarifa_envio_id]', function () {
            const d = $(this).find(':selected').data('distritos');
            $f.find('[data-distritos-texto]').text(d ? 'Distritos: ' + d : '');
            totales();
        });
        if ($f.find('[name=tarifa_envio_id]').val()) $f.find('[name=tarifa_envio_id]').trigger('change');

        // Evita dos pedidos por doble clic
        $f.on('submit', function () { $f.find('[data-confirmar-compra]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Registrando…'); });
    })();
</script>
@endpush
