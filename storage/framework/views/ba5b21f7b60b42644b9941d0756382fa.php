
<?php $v = fn ($campo) => $usarOld ? old($campo) : $cliente->$campo; ?>
<div class="form-row">
    <div class="form-group col-md-4">
        <label>Tipo de documento</label>
        <select name="tipo_documento" class="form-control">
            <?php $__currentLoopData = \App\Models\Cliente::TIPOS_DOCUMENTO; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(($v('tipo_documento') ?? 'DNI') === $k): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div class="form-group col-md-8"><label>N.° de documento</label><input name="numero_documento" value="<?php echo e($v('numero_documento')); ?>" class="form-control" placeholder="DNI: 8 dígitos · RUC: 11 dígitos"></div>
</div>
<div class="form-group"><label>Nombre completo o razón social <span class="text-danger">*</span></label><input name="nombre" value="<?php echo e($v('nombre')); ?>" class="form-control" required></div>
<div class="form-row">
    <div class="form-group col-md-6"><label>Correo</label><input type="email" name="email" value="<?php echo e($v('email')); ?>" class="form-control"></div>
    <div class="form-group col-md-6"><label>Teléfono / celular</label><input name="telefono" value="<?php echo e($v('telefono')); ?>" class="form-control"></div>
</div>
<div class="form-group"><label>Dirección</label><input name="direccion" value="<?php echo e($v('direccion')); ?>" class="form-control"></div>
<div class="form-row">
    <div class="form-group col-md-4"><label>Departamento</label><input name="departamento" value="<?php echo e($v('departamento')); ?>" class="form-control"></div>
    <div class="form-group col-md-4"><label>Provincia</label><input name="provincia" value="<?php echo e($v('provincia')); ?>" class="form-control"></div>
    <div class="form-group col-md-4"><label>Distrito</label><input name="distrito" value="<?php echo e($v('distrito')); ?>" class="form-control"></div>
</div>
<div class="form-group"><label>Notas</label><textarea name="notas" rows="2" class="form-control"><?php echo e($v('notas')); ?></textarea></div>
<input type="hidden" name="activo" value="0">
<div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="act<?php echo e($cliente->id ?? 'n'); ?>" name="activo" value="1" <?php if($v('activo') ?? true): echo 'checked'; endif; ?>><label class="custom-control-label" for="act<?php echo e($cliente->id ?? 'n'); ?>">Activo</label></div>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/clientes/_form.blade.php ENDPATH**/ ?>