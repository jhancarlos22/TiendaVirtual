@extends('tienda.layout')

@section('titulo', 'Términos y condiciones')

@section('contenido')
    <div class="container tp-pagina">
        <div class="tp-caja-centro tp-caja-ancha">
            <h1 class="tp-h1 mb-4">Términos y condiciones</h1>
            <div class="card"><div class="card-body tp-texto">
                {!! $texto ? nl2br(e($texto)) : '<p class="text-muted mb-0">Aún no hay términos publicados.</p>' !!}
            </div></div>
        </div>
    </div>
@endsection
