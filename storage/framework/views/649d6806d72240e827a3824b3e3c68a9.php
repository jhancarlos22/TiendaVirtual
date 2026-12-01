<?php $__env->startSection('title', 'Clientes'); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => 'Clientes','icono' => 'fas fa-users','migas' => ['Clientes' => null]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => 'Clientes','icono' => 'fas fa-users','migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Clientes' => null])]); ?>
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
                <input type="search" name="buscar" value="<?php echo e(request('buscar')); ?>" class="form-control form-control-sm mr-1" placeholder="Nombre, documento, correo o teléfono" style="min-width: 260px">
                <select name="estado" class="form-control form-control-sm mr-1">
                    <option value="">Activos</option><option value="inactivos" <?php if(request('estado') === 'inactivos'): echo 'selected'; endif; ?>>Inactivos</option><option value="todos" <?php if(request('estado') === 'todos'): echo 'selected'; endif; ?>>Todos</option>
                </select>
                <button class="btn btn-sm btn-default"><i class="fas fa-search"></i></button>
            </form>
            <div class="card-tools"><a href="<?php echo e(route('admin.clientes.exportar', request()->query())); ?>" class="btn btn-sm btn-default" title="Descargar el listado filtrado para Excel"><i class="fas fa-file-excel text-success"></i> Excel</a>
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalNuevo"><i class="fas fa-user-plus"></i> Nuevo cliente</button></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Cliente</th><th>Documento</th><th>Contacto</th><th>Distrito</th><th class="text-center">Pedidos</th><th class="text-right">Comprado</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $clientes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="<?php echo e($c->activo ? '' : 'text-muted'); ?>">
                            <td class="pl-3"><a href="<?php echo e(route('admin.clientes.show', $c)); ?>" class="font-weight-bold"><?php echo e($c->nombre); ?></a> <?php if (! ($c->activo)): ?><span class="badge badge-secondary">Inactivo</span><?php endif; ?></td>
                            <td><?php echo e($c->documento); ?></td>
                            <td class="small"><?php echo e($c->email); ?><br><?php echo e($c->telefono); ?></td>
                            <td><?php echo e($c->distrito ?? '—'); ?></td>
                            <td class="text-center"><?php echo e($c->pedidos_count); ?></td>
                            <td class="text-right">S/ <?php echo e(number_format($c->pedidos_sum_total ?? 0, 2)); ?></td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="<?php echo e(route('admin.pedidos.create', ['cliente' => $c->id])); ?>" class="btn btn-xs btn-success" title="Nuevo pedido"><i class="fas fa-cart-plus"></i></a>
                                <button class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modal<?php echo e($c->id); ?>" title="Editar"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-xs btn-danger" data-eliminar="<?php echo e(route('admin.clientes.destroy', $c)); ?>" data-nombre="<?php echo e($c->nombre); ?>" title="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay clientes.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($clientes->hasPages()): ?><div class="card-footer"><?php echo e($clientes->links()); ?></div><?php endif; ?>
    </div>

    <?php $__currentLoopData = $clientes->getCollection()->concat([new \App\Models\Cliente(['activo' => true])]); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cliente): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $idModal = $cliente->exists ? 'modal'.$cliente->id : 'modalNuevo'; $usarOld = old('_modal') === $idModal; ?>
        <div class="modal fade" id="<?php echo e($idModal); ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="<?php echo e($cliente->exists ? route('admin.clientes.update', $cliente) : route('admin.clientes.store')); ?>" class="modal-content">
                    <?php echo csrf_field(); ?>
                    <?php if($cliente->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
                    <input type="hidden" name="_modal" value="<?php echo e($idModal); ?>">
                    <?php if(! $cliente->exists && request('nuevo')): ?><input type="hidden" name="volver" value="pedido"><?php endif; ?>
                    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user"></i> <?php echo e($cliente->exists ? 'Editar cliente' : 'Nuevo cliente'); ?></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body"><?php echo $__env->make('admin.clientes._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button></div>
                </form>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php if(request('nuevo') && ! $errors->any()): ?>
    <?php $__env->startPush('js'); ?><script>$(() => $('#modalNuevo').modal('show'));</script><?php $__env->stopPush(); ?>
<?php endif; ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/clientes/index.blade.php ENDPATH**/ ?>