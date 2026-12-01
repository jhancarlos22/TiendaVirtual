{{-- Campos del cliente (modal de nuevo / editar) --}}
@php $v = fn ($campo) => $usarOld ? old($campo) : $cliente->$campo; @endphp
<div class="form-row">
    <div class="form-group col-md-4">
        <label>Tipo de documento</label>
        <select name="tipo_documento" class="form-control">
            @foreach (\App\Models\Cliente::TIPOS_DOCUMENTO as $k => $t)<option value="{{ $k }}" @selected(($v('tipo_documento') ?? 'DNI') === $k)>{{ $t }}</option>@endforeach
        </select>
    </div>
    <div class="form-group col-md-8"><label>N.° de documento</label><input name="numero_documento" value="{{ $v('numero_documento') }}" class="form-control" placeholder="DNI: 8 dígitos · RUC: 11 dígitos"></div>
</div>
<div class="form-group"><label>Nombre completo o razón social <span class="text-danger">*</span></label><input name="nombre" value="{{ $v('nombre') }}" class="form-control" required></div>
<div class="form-row">
    <div class="form-group col-md-6"><label>Correo</label><input type="email" name="email" value="{{ $v('email') }}" class="form-control"></div>
    <div class="form-group col-md-6"><label>Teléfono / celular</label><input name="telefono" value="{{ $v('telefono') }}" class="form-control"></div>
</div>
<div class="form-group"><label>Dirección</label><input name="direccion" value="{{ $v('direccion') }}" class="form-control"></div>
<div class="form-row">
    <div class="form-group col-md-4"><label>Departamento</label><input name="departamento" value="{{ $v('departamento') }}" class="form-control"></div>
    <div class="form-group col-md-4"><label>Provincia</label><input name="provincia" value="{{ $v('provincia') }}" class="form-control"></div>
    <div class="form-group col-md-4"><label>Distrito</label><input name="distrito" value="{{ $v('distrito') }}" class="form-control"></div>
</div>
<div class="form-group"><label>Notas</label><textarea name="notas" rows="2" class="form-control">{{ $v('notas') }}</textarea></div>
<input type="hidden" name="activo" value="0">
<div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="act{{ $cliente->id ?? 'n' }}" name="activo" value="1" @checked($v('activo') ?? true)><label class="custom-control-label" for="act{{ $cliente->id ?? 'n' }}">Activo</label></div>
