<?php $__env->startSection('titulo', 'Ingresar'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="container tp-pagina">
        <div class="tp-caja-centro">
            <div class="text-center mb-4">
                <h1 class="tp-h1">Ingresa a tu cuenta</h1>
                <p class="text-muted">Mira tus pedidos y compra más rápido.</p>
            </div>
            <form method="POST" action="<?php echo e(route('tienda.login')); ?>" class="card"><div class="card-body">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="email">Correo</label>
                    <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" autocomplete="email" required autofocus>
                    <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="recordar" name="recordar" value="1">
                    <label class="custom-control-label" for="recordar">Recordarme</label>
                </div>
                <button class="btn btn-primary btn-block">Ingresar</button>
            </div></form>
            <p class="text-center mt-3">¿Aún no tienes cuenta? <a href="<?php echo e(route('tienda.registro')); ?>">Créala aquí</a></p>
            <p class="text-center small text-muted">¿Olvidaste tu contraseña? Escríbenos y te ayudamos a recuperarla.</p>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('tienda.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/tienda/cuenta/ingresar.blade.php ENDPATH**/ ?>