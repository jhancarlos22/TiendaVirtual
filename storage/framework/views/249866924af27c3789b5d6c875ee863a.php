<?php $editando = $producto->exists; ?>
<?php $__env->startSection('title', $editando ? 'Editar producto' : 'Nuevo producto'); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => $editando ? 'Editar: '.$producto->nombre : 'Nuevo producto','icono' => 'fas fa-box','migas' => ['Productos' => route('admin.productos.index'), ($editando ? 'Editar' : 'Nuevo') => null]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($editando ? 'Editar: '.$producto->nombre : 'Nuevo producto'),'icono' => 'fas fa-box','migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Productos' => route('admin.productos.index'), ($editando ? 'Editar' : 'Nuevo') => null])]); ?>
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
    <form method="POST" enctype="multipart/form-data" action="<?php echo e($editando ? route('admin.productos.update', $producto) : route('admin.productos.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($editando): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title">Datos del producto</h3></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-8">
                                <label>Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="nombre" value="<?php echo e(old('nombre', $producto->nombre)); ?>" class="form-control <?php $__errorArgs = ['nombre'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                                <?php $__errorArgs = ['nombre'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="invalid-feedback"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                            <div class="form-group col-md-4">
                                <label>SKU / Código <span class="text-danger">*</span></label>
                                <input type="text" name="sku" value="<?php echo e(old('sku', $producto->sku)); ?>" class="form-control text-uppercase <?php $__errorArgs = ['sku'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                                <?php $__errorArgs = ['sku'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="invalid-feedback"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Categoría <span class="text-danger">*</span></label>
                                <select name="categoria_id" class="form-control <?php $__errorArgs = ['categoria_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                                    <option value="">— Seleccionar —</option>
                                    <?php $__currentLoopData = $categorias; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(old('categoria_id', $producto->categoria_id) == $id): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <?php if($categorias->isEmpty()): ?><small class="text-danger">Primero <a href="<?php echo e(route('admin.productos.categorias.index')); ?>">crea una categoría</a>.</small><?php endif; ?>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Marca</label>
                                <select name="marca_id" class="form-control">
                                    <option value="">— Sin marca —</option>
                                    <?php $__currentLoopData = $marcas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(old('marca_id', $producto->marca_id) == $id): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Unidad de medida</label>
                                <select name="unidad_id" class="form-control">
                                    <option value="">—</option>
                                    <?php $__currentLoopData = $unidades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(old('unidad_id', $producto->unidad_id) == $id): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Descripción</label>
                            <textarea name="descripcion" rows="4" class="form-control"><?php echo e(old('descripcion', $producto->descripcion)); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title">Precio y stock</h3></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label>Precio de venta (S/) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="precio" value="<?php echo e(old('precio', $producto->precio)); ?>" class="form-control <?php $__errorArgs = ['precio'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Precio de compra (S/)</label>
                                <input type="number" step="0.01" min="0" name="precio_compra" value="<?php echo e(old('precio_compra', $producto->precio_compra)); ?>" class="form-control">
                            </div>
                            <div class="form-group col-md-3">
                                <label>Stock <?php echo e($editando ? 'actual' : 'inicial'); ?> <?php if (! ($editando)): ?><span class="text-danger">*</span><?php endif; ?></label>
                                <?php if($editando): ?>
                                    <input type="number" value="<?php echo e($producto->stock); ?>" class="form-control" readonly>
                                    <small class="text-muted">Se cambia en <a href="<?php echo e(route('admin.productos.inventario.index', ['buscar' => $producto->sku])); ?>">Inventario</a>.</small>
                                <?php else: ?>
                                    <input type="number" min="0" name="stock" value="<?php echo e(old('stock', 0)); ?>" class="form-control" required>
                                <?php endif; ?>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Stock mínimo <span class="text-danger">*</span></label>
                                <input type="number" min="0" name="stock_minimo" value="<?php echo e(old('stock_minimo', $producto->stock_minimo)); ?>" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title">Imagen y publicación</h3></div>
                    <div class="card-body">
                        <?php if($producto->imagen_url): ?>
                            <img src="<?php echo e($producto->imagen_url); ?>" class="img-fluid rounded mb-2" alt="">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="quitar_imagen" name="quitar_imagen" value="1">
                                <label class="custom-control-label" for="quitar_imagen">Quitar imagen</label>
                            </div>
                        <?php endif; ?>
                        <div class="custom-file mb-3">
                            <input type="file" name="imagen" accept="image/*" class="custom-file-input" id="imagen">
                            <label class="custom-file-label" for="imagen">Elegir imagen</label>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="activo" value="0">
                            <input type="checkbox" class="custom-control-input" id="activo" name="activo" value="1" <?php if(old('activo', $producto->activo)): echo 'checked'; endif; ?>>
                            <label class="custom-control-label" for="activo">Activo (disponible para la venta)</label>
                        </div>
                        <div class="custom-control custom-switch mt-2">
                            <input type="hidden" name="destacado" value="0">
                            <input type="checkbox" class="custom-control-input" id="destacado" name="destacado" value="1" <?php if(old('destacado', $producto->destacado)): echo 'checked'; endif; ?>>
                            <label class="custom-control-label" for="destacado">Destacado</label>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="<?php echo e($editando ? route('admin.productos.show', $producto) : route('admin.productos.index')); ?>" class="btn btn-default">Cancelar</a>
                        <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/productos/form.blade.php ENDPATH**/ ?>