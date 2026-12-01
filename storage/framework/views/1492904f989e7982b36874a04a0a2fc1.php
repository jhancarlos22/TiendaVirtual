
<?php ($colorTienda = \App\Support\Ajustes::get('tienda.color', '#4f46e5')); ?>
<link rel="stylesheet" href="<?php echo e(asset('css/tienda.css')); ?>?v=<?php echo e(@filemtime(public_path('css/tienda.css'))); ?>">
<?php if(preg_match('/^#[0-9a-fA-F]{6}$/', (string) $colorTienda)): ?>
    <style>:root { --tv-primary: <?php echo e($colorTienda); ?>; }</style>
<?php endif; ?>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/partials/tema.blade.php ENDPATH**/ ?>