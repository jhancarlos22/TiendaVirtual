{{-- Formulario de personal + cuenta (nuevo y editar). Requiere $p (Personal) y $usarOld. --}}
@php
    $v = fn ($campo, $def = null) => $usarOld ? old($campo, $def) : ($p->$campo ?? $def);
    $rolesActuales = $usarOld ? (array) old('roles', []) : ($p->usuario?->roles->pluck('name')->all() ?? []);
    $id = $p->id ?? 'n';
@endphp
<h6 class="text-primary"><i class="fas fa-user-lock"></i> Cuenta de acceso</h6>
<div class="form-row">
    <div class="form-group col-md-6"><label>Correo (usuario) <span class="text-danger">*</span></label><input type="email" name="email" value="{{ $usarOld ? old('email') : $p->usuario?->email }}" class="form-control" required></div>
    <div class="form-group col-md-6">
        <label>Roles <span class="text-danger">*</span></label>
        <div>
            @foreach ($roles as $rol)
                <div class="custom-control custom-checkbox custom-control-inline">
                    <input type="checkbox" class="custom-control-input" id="rol{{ $id }}{{ $loop->index }}" name="roles[]" value="{{ $rol }}" @checked(in_array($rol, $rolesActuales))>
                    <label class="custom-control-label" for="rol{{ $id }}{{ $loop->index }}">{{ $rol }}</label>
                </div>
            @endforeach
        </div>
    </div>
    <div class="form-group col-md-6"><label>Contraseña @unless ($p->exists)<span class="text-danger">*</span>@endunless</label><input type="password" name="password" class="form-control" autocomplete="new-password" @unless ($p->exists) required @endunless placeholder="{{ $p->exists ? 'Vacío = no cambiar' : 'Mínimo 8 caracteres' }}"></div>
    <div class="form-group col-md-6"><label>Repetir contraseña</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
</div>

<h6 class="text-primary mt-2"><i class="fas fa-id-card"></i> Datos personales</h6>
<div class="form-row">
    <div class="form-group col-md-6"><label>Nombres <span class="text-danger">*</span></label><input name="nombres" value="{{ $v('nombres') }}" class="form-control" required></div>
    <div class="form-group col-md-6"><label>Apellidos <span class="text-danger">*</span></label><input name="apellidos" value="{{ $v('apellidos') }}" class="form-control" required></div>
    <div class="form-group col-md-4"><label>Tipo de documento</label>
        <select name="tipo_documento" class="form-control">@foreach (\App\Http\Controllers\Admin\Usuarios\UsuarioController::TIPOS_DOCUMENTO as $k => $t)<option value="{{ $k }}" @selected($v('tipo_documento', 'DNI') === $k)>{{ $t }}</option>@endforeach</select></div>
    <div class="form-group col-md-4"><label>N.° de documento <span class="text-danger">*</span></label><input name="numero_documento" value="{{ $v('numero_documento') }}" class="form-control" required></div>
    <div class="form-group col-md-4"><label>Fecha de nacimiento</label><input type="date" name="fecha_nacimiento" value="{{ $v('fecha_nacimiento') instanceof \Carbon\Carbon ? $v('fecha_nacimiento')->format('Y-m-d') : $v('fecha_nacimiento') }}" class="form-control"></div>
    <div class="form-group col-md-4"><label>Género</label>
        <select name="genero" class="form-control"><option value="">—</option>@foreach (['Masculino', 'Femenino', 'Otro'] as $g)<option @selected($v('genero') === $g)>{{ $g }}</option>@endforeach</select></div>
    <div class="form-group col-md-4"><label>Estado civil</label>
        <select name="estado_civil" class="form-control"><option value="">—</option>@foreach (['Soltero(a)', 'Casado(a)', 'Conviviente', 'Divorciado(a)', 'Viudo(a)'] as $e)<option @selected($v('estado_civil') === $e)>{{ $e }}</option>@endforeach</select></div>
    <div class="form-group col-md-4"><label>Nacionalidad</label><input name="nacionalidad" value="{{ $v('nacionalidad', 'Peruana') }}" class="form-control"></div>
    <div class="form-group col-md-6"><label>Profesión</label><input name="profesion" value="{{ $v('profesion') }}" class="form-control"></div>
    <div class="form-group col-md-6"><label>Ocupación / cargo</label><input name="ocupacion" value="{{ $v('ocupacion') }}" class="form-control"></div>
</div>

<h6 class="text-primary mt-2"><i class="fas fa-map-marker-alt"></i> Contacto y dirección</h6>
<div class="form-row">
    <div class="form-group col-md-6"><label>Teléfono</label><input name="telefono" value="{{ $v('telefono') }}" class="form-control"></div>
    <div class="form-group col-md-6"><label>Teléfono secundario</label><input name="telefono_secundario" value="{{ $v('telefono_secundario') }}" class="form-control"></div>
    <div class="form-group col-md-8"><label>Dirección</label><input name="direccion" value="{{ $v('direccion') }}" class="form-control"></div>
    <div class="form-group col-md-4"><label>Referencia</label><input name="referencia_direccion" value="{{ $v('referencia_direccion') }}" class="form-control"></div>
    <div class="form-group col-md-3"><label>País</label><input name="pais" value="{{ $v('pais', 'Perú') }}" class="form-control"></div>
    <div class="form-group col-md-3"><label>Departamento</label><input name="departamento" value="{{ $v('departamento') }}" class="form-control"></div>
    <div class="form-group col-md-3"><label>Provincia</label><input name="provincia" value="{{ $v('provincia') }}" class="form-control"></div>
    <div class="form-group col-md-3"><label>Distrito</label><input name="distrito" value="{{ $v('distrito') }}" class="form-control"></div>
    <div class="form-group col-md-4"><label>Código postal</label><input name="codigo_postal" value="{{ $v('codigo_postal') }}" class="form-control"></div>
    <div class="form-group col-md-8"><label>Foto</label>
        <div class="custom-file"><input type="file" name="foto" accept="image/*" class="custom-file-input" id="foto{{ $id }}"><label class="custom-file-label" for="foto{{ $id }}">{{ $p->foto ? 'Cambiar foto' : 'Elegir foto' }}</label></div></div>
    <div class="form-group col-12"><label>Descripción / notas</label><textarea name="descripcion" rows="2" class="form-control">{{ $v('descripcion') }}</textarea></div>
</div>
