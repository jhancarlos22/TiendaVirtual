
<?php if(session('success')): ?>
    <div class="tv-toasts">
        <div class="alert alert-success alert-dismissible fade show" role="status">
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
            <i class="icon fas fa-check-circle"></i> <?php echo e(session('success')); ?>

        </div>
    </div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
        <i class="icon fas fa-ban"></i> <?php echo e(session('error')); ?>

    </div>
<?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
        <i class="icon fas fa-exclamation-triangle"></i> Revisa los datos:
        <ul class="mb-0 mt-1"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
    </div>
<?php endif; ?>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/partials/alertas.blade.php ENDPATH**/ ?>