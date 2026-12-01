
<?php
    $v = fn ($campo, $def = null) => $usarOld ? old($campo, $def) : ($p->$campo ?? $def);
    $rolesActuales = $usarOld ? (array) old('roles', []) : ($p->usuario?->roles->pluck('name')->all() ?? []);
    $id = $p->id ?? 'n';
?>
<h6 class="text-primary"><i class="fas fa-user-lock"></i> Cuenta de acceso</h6>
<div class="form-row">
    <div class="form-group col-md-6"><label>Correo (usuario) <span class="text-danger">*</span></label><input type="email" name="email" value="<?php echo e($usarOld ? old('email') : $p->usuario?->email); ?>" class="form-control" required></div>
    <div class="form-group col-md-6">
        <label>Roles <span class="text-danger">*</span></label>
        <div>
            <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="custom-control custom-checkbox custom-control-inline">
                    <input type="checkbox" class="custom-control-input" id="rol<?php echo e($id); ?><?php echo e($loop->index); ?>" name="roles[]" value="<?php echo e($rol); ?>" <?php if(in_array($rol, $rolesActuales)): echo 'checked'; endif; ?>>
                    <label class="custom-control-label" for="rol<?php echo e($id); ?><?php echo e($loop->index); ?>"><?php echo e($rol); ?></label>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <div class="form-group col-md-6"><label>Contraseña <?php if (! ($p->exists)): ?><span class="text-danger">*</span><?php endif; ?></label><input type="password" name="password" class="form-control" autocomplete="new-password" <?php if (! ($p->exists)): ?> required <?php endif; ?> placeholder="<?php echo e($p->exists ? 'Vacío = no cambiar' : 'Mínimo 8 caracteres'); ?>"></div>
    <div class="form-group col-md-6"><label>Repetir contraseña</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
</div>

<h6 class="text-primary mt-2"><i class="fas fa-id-card"></i> Datos personales</h6>
<div class="form-row">
    <div class="form-group col-md-6"><label>Nombres <span class="text-danger">*</span></label><input name="nombres" value="<?php echo e($v('nombres')); ?>" class="form-control" required></div>
    <div class="form-group col-md-6"><label>Apellidos <span class="text-danger">*</span></label><input name="apellidos" value="<?php echo e($v('apellidos')); ?>" class="form-control" required></div>
    <div class="form-group col-md-4"><label>Tipo de documento</label>
        <select name="tipo_documento" class="form-control"><?php $__currentLoopData = \App\Http\Controllers\Admin\Usuarios\UsuarioController::TIPOS_DOCUMENTO; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($v('tipo_documento', 'DNI') === $k): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
    <div class="form-group col-md-4"><label>N.° de documento <span class="text-danger">*</span></label><input name="numero_documento" value="<?php echo e($v('numero_documento')); ?>" class="form-control" required></div>
    <div class="form-group col-md-4"><label>Fecha de nacimiento</label><input type="date" name="fecha_nacimiento" value="<?php echo e($v('fecha_nacimiento') instanceof \Carbon\Carbon ? $v('fecha_nacimiento')->format('Y-m-d') : $v('fecha_nacimiento')); ?>" class="form-control"></div>
    <div class="form-group col-md-4"><label>Género</label>
        <select name="genero" class="form-control"><option value="">—</option><?php $__currentLoopData = ['Masculino', 'Femenino', 'Otro']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($v('genero') === $g): echo 'selected'; endif; ?>><?php echo e($g); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
    <div class="form-group col-md-4"><label>Estado civil</label>
        <select name="estado_civil" class="form-control"><option value="">—</option><?php $__currentLoopData = ['Soltero(a)', 'Casado(a)', 'Conviviente', 'Divorciado(a)', 'Viudo(a)']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($v('estado_civil') === $e): echo 'selected'; endif; ?>><?php echo e($e); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
    <div class="form-group col-md-4"><label>Nacionalidad</label><input name="nacionalidad" value="<?php echo e($v('nacionalidad', 'Peruana')); ?>" class="form-control"></div>
    <div class="form-group col-md-6"><label>Profesión</label><input name="profesion" value="<?php echo e($v('profesion')); ?>" class="form-control"></div>
    <div class="form-group col-md-6"><label>Ocupación / cargo</label><input name="ocupacion" value="<?php echo e($v('ocupacion')); ?>" class="form-control"></div>
</div>

<h6 class="text-primary mt-2"><i class="fas fa-map-marker-alt"></i> Contacto y dirección</h6>
<div class="form-row">
    <div class="form-group col-md-6"><label>Teléfono</label><input name="telefono" value="<?php echo e($v('telefono')); ?>" class="form-control"></div>
    <div class="form-group col-md-6"><label>Teléfono secundario</label><input name="telefono_secundario" value="<?php echo e($v('telefono_secundario')); ?>" class="form-control"></div>
    <div class="form-group col-md-8"><label>Dirección</label><input name="direccion" value="<?php echo e($v('direccion')); ?>" class="form-control"></div>
    <div class="form-group col-md-4"><label>Referencia</label><input name="referencia_direccion" value="<?php echo e($v('referencia_direccion')); ?>" class="form-control"></div>
    <div class="form-group col-md-3"><label>País</label><input name="pais" value="<?php echo e($v('pais', 'Perú')); ?>" class="form-control"></div>
    <div class="form-group col-md-3"><label>Departamento</label><input name="departamento" value="<?php echo e($v('departamento')); ?>" class="form-control"></div>
    <div class="form-group col-md-3"><label>Provincia</label><input name="provincia" value="<?php echo e($v('provincia')); ?>" class="form-control"></div>
    <div class="form-group col-md-3"><label>Distrito</label><input name="distrito" value="<?php echo e($v('distrito')); ?>" class="form-control"></div>
    <div class="form-group col-md-4"><label>Código postal</label><input name="codigo_postal" value="<?php echo e($v('codigo_postal')); ?>" class="form-control"></div>
    <div class="form-group col-md-8"><label>Foto</label>
        <div class="custom-file"><input type="file" name="foto" accept="image/*" class="custom-file-input" id="foto<?php echo e($id); ?>"><label class="custom-file-label" for="foto<?php echo e($id); ?>"><?php echo e($p->foto ? 'Cambiar foto' : 'Elegir foto'); ?></label></div></div>
    <div class="form-group col-12"><label>Descripción / notas</label><textarea name="descripcion" rows="2" class="form-control"><?php echo e($v('descripcion')); ?></textarea></div>
</div>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/usuarios/_form.blade.php ENDPATH**/ ?>