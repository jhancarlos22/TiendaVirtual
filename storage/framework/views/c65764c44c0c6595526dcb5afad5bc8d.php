
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['nombre', 'def', 'valor' => null, 'opciones' => [], 'prefijo' => '']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['nombre', 'def', 'valor' => null, 'opciones' => [], 'prefijo' => '']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    [$tipo, $etiqueta] = $def;
    $extra = $def[3] ?? [];
    $reglas = is_string($def[2] ?? null) ? $def[2] : '';
    $requerido = str_contains($reglas, 'required') && ! str_contains($reglas, 'required_if');
    $id = $prefijo.$nombre;
?>
<div class="form-group">
    <?php if($tipo === 'checkbox'): ?>
        <input type="hidden" name="<?php echo e($nombre); ?>" value="0">
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" value="1" <?php if((bool) $valor): echo 'checked'; endif; ?>>
            <label class="custom-control-label font-weight-normal" for="<?php echo e($id); ?>"><?php echo e($etiqueta); ?></label>
        </div>
    <?php else: ?>
        <label for="<?php echo e($id); ?>"><?php echo e($etiqueta); ?> <?php if($requerido): ?><span class="text-danger">*</span><?php endif; ?></label>
        <?php switch($tipo):
            case ('select'): ?>
                <select id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" class="form-control">
                    <?php $__currentLoopData = $extra['opciones']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $texto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($k); ?>" <?php if((string) $valor === (string) $k): echo 'selected'; endif; ?>><?php echo e($texto); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php break; ?>
            <?php case ('modelo'): ?>
                <select id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" class="form-control">
                    <?php if(! $requerido): ?><option value=""><?php echo e($extra['vacio'] ?? '— Seleccionar —'); ?></option><?php endif; ?>
                    <?php $__currentLoopData = $opciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $texto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($k); ?>" <?php if((string) $valor === (string) $k): echo 'selected'; endif; ?>><?php echo e($texto); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php break; ?>
            <?php case ('textarea'): ?>
                <textarea id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" rows="<?php echo e($extra['filas'] ?? 3); ?>" class="form-control"><?php echo e($valor); ?></textarea>
                <?php break; ?>
            <?php case ('color'): ?>
                <input type="color" id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" value="<?php echo e($valor ?: '#007bff'); ?>" class="form-control" style="max-width: 90px; height: 38px;">
                <?php break; ?>
            <?php case ('imagen'): ?>
                <?php if($valor): ?>
                    <div class="mb-2"><img src="<?php echo e(\App\Support\Archivos::url($valor)); ?>" alt="" style="max-height: 80px; max-width: 220px;" class="img-thumbnail"></div>
                <?php endif; ?>
                <div class="custom-file">
                    <input type="file" id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" accept="image/*" class="custom-file-input">
                    <label class="custom-file-label" for="<?php echo e($id); ?>"><?php echo e($valor ? 'Cambiar imagen' : 'Elegir imagen'); ?></label>
                </div>
                <?php break; ?>
            <?php case ('secreto'): ?>
                <input type="password" id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" value="" autocomplete="new-password" class="form-control" placeholder="<?php echo e($valor ? '•••••••• (guardada)' : ''); ?>">
                <?php break; ?>
            <?php case ('solo_lectura'): ?>
                <input type="text" id="<?php echo e($id); ?>" value="<?php echo e($valor ?? 0); ?>" class="form-control" readonly>
                <?php break; ?>
            <?php default: ?>
                <?php
                    $html = match ($tipo) { 'decimal' => 'number', 'datetime' => 'datetime-local', default => $tipo };
                    if ($tipo === 'datetime' && $valor) { $valor = \Illuminate\Support\Carbon::parse($valor)->format('Y-m-d\TH:i'); }
                    if ($tipo === 'date' && $valor) { $valor = \Illuminate\Support\Carbon::parse($valor)->format('Y-m-d'); }
                ?>
                <input type="<?php echo e($html); ?>" id="<?php echo e($id); ?>" name="<?php echo e($nombre); ?>" value="<?php echo e($valor); ?>" class="form-control"
                    <?php if($tipo === 'decimal'): ?> step="0.01" <?php endif; ?>
                    <?php if(in_array($tipo, ['number', 'decimal'])): ?> min="0" <?php endif; ?>
                    <?php if(! empty($extra['mayusculas'])): ?> style="text-transform: uppercase" <?php endif; ?>
                    <?php if(isset($extra['placeholder'])): ?> placeholder="<?php echo e($extra['placeholder']); ?>" <?php endif; ?>
                    <?php if($requerido): ?> required <?php endif; ?>>
        <?php endswitch; ?>
    <?php endif; ?>
    <?php if(isset($extra['ayuda'])): ?><small class="form-text text-muted"><?php echo e($extra['ayuda']); ?></small><?php endif; ?>
</div>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/components/admin/campo.blade.php ENDPATH**/ ?>