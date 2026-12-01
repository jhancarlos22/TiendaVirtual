<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['titulo', 'icono' => null, 'migas' => []]));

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

foreach (array_filter((['titulo', 'icono' => null, 'migas' => []]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div class="d-flex flex-wrap justify-content-between align-items-center">
    <h1 class="m-0 text-dark">
        <?php if($icono): ?><i class="<?php echo e($icono); ?> mr-1 text-primary"></i><?php endif; ?>
        <?php echo e($titulo); ?>

    </h1>
    <ol class="breadcrumb float-sm-right m-0 bg-transparent p-0">
        <li class="breadcrumb-item"><a href="<?php echo e(route('dashboard')); ?>"><i class="fas fa-home"></i> Inicio</a></li>
        <?php $__currentLoopData = $migas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $texto => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="breadcrumb-item <?php echo e($url ? '' : 'active'); ?>"><?php if($url): ?><a href="<?php echo e($url); ?>"><?php echo e($texto); ?></a><?php else: ?><?php echo e($texto); ?><?php endif; ?></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ol>
</div>
<?php if(trim($slot)): ?>
    <div class="mt-2"><?php echo e($slot); ?></div>
<?php endif; ?>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/components/admin/encabezado.blade.php ENDPATH**/ ?>