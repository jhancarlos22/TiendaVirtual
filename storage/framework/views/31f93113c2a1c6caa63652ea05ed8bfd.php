<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('admin.partials.alertas', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->yieldContent('contenido'); ?>

    
    <form id="formEliminar" method="POST" class="d-none"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?></form>

    
    <div class="modal fade" id="modalConfirmar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center pt-4">
                    <div class="tv-kpi-icono mx-auto mb-3" style="background: rgba(220,38,38,.12); color: var(--tv-danger); width: 52px;"><i class="fas fa-trash-alt"></i></div>
                    <h5 class="mb-1" data-titulo>¿Eliminar?</h5>
                    <p class="text-muted small mb-0" data-mensaje>Esta acción no se puede deshacer.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center pb-4">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" data-aceptar>Sí, eliminar</button>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('css'); ?>
    <?php echo $__env->make('partials.tema', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
    <script src="<?php echo e(asset('js/tienda.js')); ?>?v=<?php echo e(@filemtime(public_path('js/tienda.js'))); ?>"></script>
    <?php if($errors->any() && old('_modal')): ?>
        
        <script>$(function () { $('#<?php echo e(old('_modal')); ?>').modal('show'); });</script>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('adminlte::page', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/layouts/admin.blade.php ENDPATH**/ ?>