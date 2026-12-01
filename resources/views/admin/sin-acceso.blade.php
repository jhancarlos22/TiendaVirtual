@extends('layouts.admin')

@section('title', 'Sin módulos asignados')

@section('contenido')
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card card-outline card-warning text-center">
                <div class="card-body py-5">
                    <i class="fas fa-user-lock fa-3x text-warning mb-3"></i>
                    <h4>Tu usuario todavía no tiene módulos asignados</h4>
                    <p class="text-muted">Pide a un administrador que te asigne un rol en <b>Usuarios › Personal y usuarios</b>.</p>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-default">Cerrar sesión</button></form>
                </div>
            </div>
        </div>
    </div>
@endsection
