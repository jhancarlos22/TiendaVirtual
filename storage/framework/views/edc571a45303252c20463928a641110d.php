<?php $__env->startSection('title', $producto->nombre); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => $producto->nombre,'icono' => 'fas fa-box','migas' => ['Productos' => route('admin.productos.index'), $producto->sku => null]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($producto->nombre),'icono' => 'fas fa-box','migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Productos' => route('admin.productos.index'), $producto->sku => null])]); ?>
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
    <div class="row">
        <div class="col-lg-4">
            <div class="card card-outline card-primary">
                <div class="card-body">
                    <?php if($producto->imagen_url): ?>
                        <img src="<?php echo e($producto->imagen_url); ?>" class="img-fluid rounded mb-3" alt="">
                    <?php endif; ?>
                    <h4 class="mb-1"><?php echo e($producto->nombre); ?></h4>
                    <p class="text-muted mb-2"><?php echo e($producto->sku); ?> · <?php echo e($producto->categoria?->ruta); ?></p>
                    <span class="badge badge-<?php echo e($producto->activo ? 'success' : 'secondary'); ?>"><?php echo e($producto->activo ? 'Activo' : 'Inactivo'); ?></span>
                    <?php if($producto->destacado): ?><span class="badge badge-warning">Destacado</span><?php endif; ?>
                    <ul class="list-group list-group-unbordered mt-3 mb-3">
                        <li class="list-group-item">Precio <b class="float-right">S/ <?php echo e(number_format($producto->precio, 2)); ?></b></li>
                        <?php if($descuento): ?>
                            <li class="list-group-item text-success">Con descuento «<?php echo e($descuento->nombre); ?>» <b class="float-right">S/ <?php echo e(number_format($producto->precioFinal(), 2)); ?></b></li>
                        <?php endif; ?>
                        <li class="list-group-item">Costo <b class="float-right">S/ <?php echo e(number_format($producto->precio_compra, 2)); ?></b></li>
                        <li class="list-group-item">Margen <b class="float-right"><?php echo e($producto->margen !== null ? $producto->margen.'%' : '—'); ?></b></li>
                        <li class="list-group-item">Stock <b class="float-right"><?php echo e($producto->stock); ?> <?php echo e($producto->unidad?->abreviatura); ?></b></li>
                        <li class="list-group-item">Stock mínimo <b class="float-right"><?php echo e($producto->stock_minimo); ?></b></li>
                        <li class="list-group-item">Marca <b class="float-right"><?php echo e($producto->marca?->nombre ?? '—'); ?></b></li>
                    </ul>
                    <a href="<?php echo e(route('admin.productos.edit', $producto)); ?>" class="btn btn-warning btn-block"><i class="fas fa-edit"></i> Editar</a>
                    <a href="<?php echo e(route('admin.productos.inventario.kardex', $producto)); ?>" class="btn btn-default btn-block"><i class="fas fa-history"></i> Ver kárdex</a>
                </div>
            </div>
            <?php if($producto->descripcion): ?>
                <div class="card"><div class="card-body"><p class="mb-0" style="white-space: pre-line"><?php echo e($producto->descripcion); ?></p></div></div>
            <?php endif; ?>
        </div>

        <div class="col-lg-8">
            
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-sliders-h"></i> Variantes</h3>
                    <div class="card-tools">
                        <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#modalGenerar" <?php if($atributos->isEmpty()): echo 'disabled'; endif; ?>><i class="fas fa-magic"></i> Generar variantes</button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if($atributos->isEmpty()): ?>
                        <p class="p-3 mb-0 text-muted">Para crear variantes primero registra atributos con valores en <a href="<?php echo e(route('admin.productos.atributos.index')); ?>">Atributos y variantes</a>.</p>
                    <?php endif; ?>
                    <?php if($producto->variantes->isNotEmpty()): ?>
                        <table class="table table-sm mb-0">
                            <thead class="thead-light"><tr><th class="pl-3">Variante</th><th>SKU</th><th class="text-right">Precio</th><th class="text-center">Stock</th><th></th></tr></thead>
                            <tbody>
                                <?php $__currentLoopData = $producto->variantes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr class="<?php echo e($v->activo ? '' : 'text-muted'); ?>">
                                        <td class="pl-3">
                                            <?php $__currentLoopData = $v->valores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <span class="badge badge-light border"><?php if($val->color): ?><span class="badge-color" style="background: <?php echo e($val->color); ?>"></span><?php endif; ?> <?php echo e($val->valor); ?></span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            <?php if (! ($v->activo)): ?><small>(inactiva)</small><?php endif; ?>
                                        </td>
                                        <td><small><?php echo e($v->sku); ?></small></td>
                                        <td class="text-right">S/ <?php echo e(number_format($v->precio_venta, 2)); ?></td>
                                        <td class="text-center"><span class="badge badge-<?php echo e($v->stock > 0 ? 'success' : 'danger'); ?>"><?php echo e($v->stock); ?></span></td>
                                        <td class="text-right pr-3 text-nowrap">
                                            <button class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modalVariante<?php echo e($v->id); ?>"><i class="fas fa-edit"></i></button>
                                            <button class="btn btn-xs btn-danger" data-eliminar="<?php echo e(route('admin.productos.variantes.destroy', $v)); ?>" data-nombre="<?php echo e($v->sku); ?>"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    <?php elseif($atributos->isNotEmpty()): ?>
                        <p class="p-3 mb-0 text-muted">Este producto no tiene variantes; su stock se controla como un solo artículo.</p>
                    <?php endif; ?>
                </div>
            </div>

            
            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-history"></i> Últimos movimientos de stock</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light"><tr><th class="pl-3">Fecha</th><th>Tipo</th><th>Motivo</th><th class="text-center">Cantidad</th><th class="text-center">Stock</th><th>Usuario</th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $producto->movimientos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="pl-3 small"><?php echo e(\App\Support\Ajustes::fecha($m->created_at, true)); ?></td>
                                    <td><span class="badge badge-<?php echo e(['entrada' => 'success', 'salida' => 'danger', 'ajuste' => 'info'][$m->tipo]); ?>"><?php echo e(ucfirst($m->tipo)); ?></span></td>
                                    <td class="small"><?php echo e($m->motivo); ?> <?php echo e($m->referencia ? '('.$m->referencia.')' : ''); ?></td>
                                    <td class="text-center <?php echo e($m->cantidad > 0 ? 'text-success' : 'text-danger'); ?>"><?php echo e($m->cantidad > 0 ? '+' : ''); ?><?php echo e($m->cantidad); ?></td>
                                    <td class="text-center"><?php echo e($m->stock_resultante); ?></td>
                                    <td class="small"><?php echo e($m->usuario?->name ?? 'Sistema'); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">Sin movimientos.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="modalGenerar" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="<?php echo e(route('admin.productos.variantes.generar', $producto)); ?>" class="modal-content">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="_modal" value="modalGenerar">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-magic"></i> Generar variantes</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <p class="small text-muted">Marca los valores y se creará una variante por cada combinación (por ejemplo, 3 tallas × 2 colores = 6 variantes). Las combinaciones que ya existen no se repiten.</p>
                    <?php $__currentLoopData = $atributos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="form-group">
                            <label><?php echo e($a->nombre); ?></label>
                            <div>
                                <?php $__currentLoopData = $a->valores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="custom-control custom-checkbox custom-control-inline">
                                        <input type="checkbox" class="custom-control-input" id="val<?php echo e($val->id); ?>" name="valores[]" value="<?php echo e($val->id); ?>">
                                        <label class="custom-control-label" for="val<?php echo e($val->id); ?>"><?php if($val->color): ?><span class="badge-color" style="background: <?php echo e($val->color); ?>"></span><?php endif; ?> <?php echo e($val->valor); ?></label>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-info">Generar</button></div>
            </form>
        </div>
    </div>

    <?php $__currentLoopData = $producto->variantes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="modal fade" id="modalVariante<?php echo e($v->id); ?>" tabindex="-1">
            <div class="modal-dialog">
                <form method="POST" action="<?php echo e(route('admin.productos.variantes.update', $v)); ?>" class="modal-content">
                    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                    <input type="hidden" name="_modal" value="modalVariante<?php echo e($v->id); ?>">
                    <div class="modal-header"><h5 class="modal-title">Variante: <?php echo e($v->nombre); ?></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">
                        <div class="form-group"><label>SKU</label><input name="sku" value="<?php echo e($v->sku); ?>" class="form-control text-uppercase" required></div>
                        <div class="form-row">
                            <div class="form-group col-6"><label>Precio (S/)</label><input type="number" step="0.01" min="0" name="precio" value="<?php echo e($v->precio); ?>" class="form-control" placeholder="<?php echo e(number_format($producto->precio, 2)); ?>"><small class="text-muted">Vacío = precio del producto.</small></div>
                            <div class="form-group col-6"><label>Stock</label><input type="number" min="0" name="stock" value="<?php echo e($v->stock); ?>" class="form-control" required><small class="text-muted">Queda registrado en el kárdex.</small></div>
                        </div>
                        <div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="act<?php echo e($v->id); ?>" name="activo" value="1" <?php if($v->activo): echo 'checked'; endif; ?>><label class="custom-control-label" for="act<?php echo e($v->id); ?>">Activa</label></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div>
                </form>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/productos/show.blade.php ENDPATH**/ ?>