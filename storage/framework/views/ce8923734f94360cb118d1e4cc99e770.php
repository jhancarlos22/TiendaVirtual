<?php $__env->startSection('title', 'Personal y usuarios'); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => 'Personal y usuarios','icono' => 'fas fa-id-card','migas' => ['Usuarios' => null]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => 'Personal y usuarios','icono' => 'fas fa-id-card','migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Usuarios' => null])]); ?>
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
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-inline float-left">
                <input type="search" name="buscar" value="<?php echo e(request('buscar')); ?>" class="form-control form-control-sm mr-1" placeholder="Nombre, documento o correo" style="min-width: 240px">
                <select name="rol" class="form-control form-control-sm mr-1"><option value="">Todos los roles</option><?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(request('rol') === $r): echo 'selected'; endif; ?>><?php echo e($r); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                <button class="btn btn-sm btn-default"><i class="fas fa-search"></i></button>
            </form>
            <div class="card-tools"><button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalNuevo"><i class="fas fa-user-plus"></i> Nuevo usuario</button></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Personal</th><th>Documento</th><th>Correo</th><th>Teléfono</th><th>Cargo</th><th>Roles</th><th class="text-center">Estado</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $personal; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="<?php echo e($p->estado ? '' : 'text-muted'); ?>">
                            <td class="pl-3">
                                <img src="<?php echo e($p->foto_url ?? $p->usuario?->adminlte_image()); ?>" class="img-circle mr-1" style="width: 30px; height: 30px; object-fit: cover" alt="">
                                <a href="<?php echo e(route('admin.usuarios.show', $p)); ?>" class="font-weight-bold"><?php echo e($p->nombre_completo); ?></a>
                            </td>
                            <td><?php echo e($p->tipo_documento); ?> <?php echo e($p->numero_documento); ?></td>
                            <td><?php echo e($p->usuario?->email); ?></td>
                            <td><?php echo e($p->telefono ?? '—'); ?></td>
                            <td><?php echo e($p->ocupacion ?? '—'); ?></td>
                            <td><?php $__currentLoopData = $p->usuario?->roles ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span class="badge badge-info"><?php echo e($r->name); ?></span> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></td>
                            <td class="text-center">
                                <form method="POST" action="<?php echo e(route('admin.usuarios.estado', $p)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                    <button class="btn btn-xs btn-<?php echo e($p->estado ? 'success' : 'secondary'); ?>" title="Cambiar estado"><?php echo e($p->estado ? 'Activo' : 'Inactivo'); ?></button></form>
                            </td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="<?php echo e(route('admin.usuarios.show', $p)); ?>" class="btn btn-xs btn-info" title="Ver / editar"><i class="fas fa-eye"></i></a>
                                <button class="btn btn-xs btn-danger" data-eliminar="<?php echo e(route('admin.usuarios.destroy', $p)); ?>" data-nombre="<?php echo e($p->nombre_completo); ?>" title="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Aún no hay personal registrado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($personal->hasPages()): ?><div class="card-footer"><?php echo e($personal->links()); ?></div><?php endif; ?>
    </div>

    <?php if($sinFicha->isNotEmpty()): ?>
        <div class="callout callout-info py-2">
            <p class="mb-0 small"><b>Usuarios sin ficha de personal:</b>
                <?php $__currentLoopData = $sinFicha; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo e($u->name); ?> (<?php echo e($u->email); ?><?php echo e($u->roles->isNotEmpty() ? ' · '.$u->roles->pluck('name')->implode(', ') : ''); ?>)<?php if(! $loop->last): ?>, <?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>.
                Pueden ingresar al sistema; sus datos se editan desde "Mi perfil".</p>
        </div>
    <?php endif; ?>

    <div class="modal fade" id="modalNuevo" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <form method="POST" action="<?php echo e(route('admin.usuarios.store')); ?>" enctype="multipart/form-data" class="modal-content">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="_modal" value="modalNuevo">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user-plus"></i> Nuevo usuario</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto">
                    <?php echo $__env->make('admin.usuarios._form', ['p' => new \App\Models\Personal(), 'usarOld' => old('_modal') === 'modalNuevo'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="fas fa-save"></i> Crear usuario</button></div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/usuarios/index.blade.php ENDPATH**/ ?>