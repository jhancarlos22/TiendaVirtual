<?php $__env->startSection('title', 'Productos'); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => 'Productos','icono' => 'fas fa-box','migas' => ['Productos' => null]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => 'Productos','icono' => 'fas fa-box','migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Productos' => null])]); ?>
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
            <form method="GET" class="form-row align-items-center">
                <div class="col-md mb-1" style="min-width: 200px"><input type="search" name="buscar" value="<?php echo e(request('buscar')); ?>" class="form-control form-control-sm" placeholder="Buscar por nombre o SKU"></div>
                <div class="col-md-2 mb-1">
                    <select name="categoria" class="form-control form-control-sm">
                        <option value="">Todas las categorías</option>
                        <?php $__currentLoopData = $categorias; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('categoria') == $id): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <select name="marca" class="form-control form-control-sm">
                        <option value="">Todas las marcas</option>
                        <?php $__currentLoopData = $marcas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('marca') == $id): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <select name="estado" class="form-control form-control-sm">
                        <option value="">Activos e inactivos</option>
                        <option value="activos" <?php if(request('estado') === 'activos'): echo 'selected'; endif; ?>>Solo activos</option>
                        <option value="inactivos" <?php if(request('estado') === 'inactivos'): echo 'selected'; endif; ?>>Solo inactivos</option>
                    </select>
                </div>
                <div class="col-md-auto mb-1 text-right text-nowrap">
                    <button class="btn btn-sm btn-default"><i class="fas fa-filter"></i> Filtrar</button>
                    <a href="<?php echo e(route('admin.productos.exportar', request()->query())); ?>" class="btn btn-sm btn-default" title="Descargar el listado filtrado para Excel"><i class="fas fa-file-excel text-success"></i> Excel</a>
                    <a href="<?php echo e(route('admin.productos.create')); ?>" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Nuevo</a>
                </div>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th class="pl-3" style="width: 56px"></th><th>Producto</th><th>Categoría</th><th class="text-right">Precio</th>
                        <th class="text-center">Stock</th><th class="text-center">Estado</th><th class="text-right pr-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $productos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="pl-3">
                                <?php if($p->imagen_url): ?><img src="<?php echo e($p->imagen_url); ?>" class="thumb" alt="">
                                <?php else: ?><div class="thumb d-flex align-items-center justify-content-center text-muted"><i class="fas fa-image"></i></div><?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo e(route('admin.productos.show', $p)); ?>" class="font-weight-bold"><?php echo e($p->nombre); ?></a>
                                <?php if($p->destacado): ?><i class="fas fa-star text-warning" title="Destacado"></i><?php endif; ?>
                                <div class="small text-muted"><?php echo e($p->sku); ?> <?php echo e($p->marca ? '· '.$p->marca->nombre : ''); ?> <?php echo e($p->variantes_count ? '· '.$p->variantes_count.' variantes' : ''); ?></div>
                            </td>
                            <td><?php echo e($p->categoria?->nombre); ?></td>
                            <td class="text-right">S/ <?php echo e(number_format($p->precio, 2)); ?></td>
                            <td class="text-center">
                                <span class="badge badge-<?php echo e($p->stock <= 0 ? 'danger' : ($p->stock <= $p->stock_minimo ? 'warning' : 'success')); ?>"><?php echo e($p->stock); ?></span>
                            </td>
                            <td class="text-center"><span class="badge badge-<?php echo e($p->activo ? 'success' : 'secondary'); ?>"><?php echo e($p->activo ? 'Activo' : 'Inactivo'); ?></span></td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="<?php echo e(route('admin.productos.show', $p)); ?>" class="btn btn-xs btn-info" title="Ver"><i class="fas fa-eye"></i></a>
                                <a href="<?php echo e(route('admin.productos.edit', $p)); ?>" class="btn btn-xs btn-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                <button class="btn btn-xs btn-danger" title="Eliminar" data-eliminar="<?php echo e(route('admin.productos.destroy', $p)); ?>" data-nombre="<?php echo e($p->nombre); ?>"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay productos. <a href="<?php echo e(route('admin.productos.create')); ?>">Registra el primero</a>.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($productos->hasPages()): ?><div class="card-footer"><?php echo e($productos->links()); ?></div><?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/productos/index.blade.php ENDPATH**/ ?>