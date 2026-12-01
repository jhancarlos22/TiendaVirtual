<?php $__env->startSection('title', 'Roles y permisos'); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => 'Roles y permisos','icono' => 'fas fa-user-shield','migas' => ['Usuarios' => route('admin.usuarios.index'), 'Roles y permisos' => null]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => 'Roles y permisos','icono' => 'fas fa-user-shield','migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Usuarios' => route('admin.usuarios.index'), 'Roles y permisos' => null])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8add42f2b8f9551ad4968c48f7839f82)): ?>
<?php $attributes = $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82; ?>
<?php unset($__attributesOriginal8add42f2b8f9551ad4968c48f7839f82); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8add42f2b8f9551ad4968c48f7839f82)): ?>
<?php $component = $__componentOriginal8add42f2b8f9551ad4968c48f7839f82; ?>
<?php unset($__componentOriginal8add42f2b8f9551ad4968c48f7839f82); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="callout callout-info py-2"><p class="mb-0 small">Marca los módulos del menú a los que accede cada rol. <b>ADMINISTRADOR</b> siempre tiene acceso a todo. Un usuario con varios roles suma los permisos de todos.</p></div>
    <div class="card card-outline card-primary">
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-bordered mb-0 text-center">
                <thead class="thead-light">
                    <tr>
                        <th class="text-left pl-3">Módulo</th>
                        <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <th><?php echo e($rol->name); ?><div class="small text-muted font-weight-normal"><?php echo e($rol->users_count); ?> usuario(s)</div></th>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $modulos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $permiso => $texto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="text-left pl-3"><?php echo e($texto); ?></td>
                            <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <td>
                                    <?php if($rol->name === 'ADMINISTRADOR'): ?>
                                        <i class="fas fa-check text-success"></i>
                                    <?php else: ?>
                                        <input type="checkbox" form="rol<?php echo e($rol->id); ?>" name="permisos[]" value="<?php echo e($permiso); ?>" <?php if($rol->permissions->contains('name', $permiso)): echo 'checked'; endif; ?> style="width: 18px; height: 18px">
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <tr class="bg-light">
                        <td class="text-left pl-3"><b>Acciones</b></td>
                        <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <td class="text-nowrap">
                                <?php if($rol->name !== 'ADMINISTRADOR'): ?>
                                    <form id="rol<?php echo e($rol->id); ?>" method="POST" action="<?php echo e(route('admin.usuarios.roles.update', $rol)); ?>" class="d-inline"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                                        <input type="hidden" name="name" value="<?php echo e($rol->name); ?>">
                                        <button class="btn btn-xs btn-primary"><i class="fas fa-save"></i> Guardar</button></form>
                                    <button class="btn btn-xs btn-danger" data-eliminar="<?php echo e(route('admin.usuarios.roles.destroy', $rol)); ?>" data-nombre="<?php echo e($rol->name); ?>"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-outline card-success" style="max-width: 520px">
        <div class="card-header"><h3 class="card-title">Nuevo rol</h3></div>
        <form method="POST" action="<?php echo e(route('admin.usuarios.roles.store')); ?>" class="card-body">
            <?php echo csrf_field(); ?>
            <div class="form-group"><label>Nombre del rol</label><input name="name" class="form-control text-uppercase" placeholder="Ej.: SUPERVISOR" required></div>
            <label>Módulos</label>
            <?php $__currentLoopData = $modulos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $permiso => $texto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="n<?php echo e($loop->index); ?>" name="permisos[]" value="<?php echo e($permiso); ?>"><label class="custom-control-label" for="n<?php echo e($loop->index); ?>"><?php echo e($texto); ?></label></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <button class="btn btn-success mt-3"><i class="fas fa-plus"></i> Crear rol</button>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/usuarios/roles.blade.php ENDPATH**/ ?>