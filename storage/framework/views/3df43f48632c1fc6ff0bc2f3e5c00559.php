<?php $__env->startSection('titulo', $categoria?->nombre ?? ($buscar ? 'Resultados para "'.$buscar.'"' : 'Catálogo')); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="container tp-pagina">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb tp-migas">
                <li class="breadcrumb-item"><a href="<?php echo e(route('tienda.inicio')); ?>">Inicio</a></li>
                <li class="breadcrumb-item"><a href="<?php echo e(route('tienda.catalogo')); ?>">Catálogo</a></li>
                <?php if($categoria?->padre): ?><li class="breadcrumb-item"><a href="<?php echo e(route('tienda.catalogo', ['categoria' => $categoria->padre->slug])); ?>"><?php echo e($categoria->padre->nombre); ?></a></li><?php endif; ?>
                <?php if($categoria): ?><li class="breadcrumb-item active"><?php echo e($categoria->nombre); ?></li><?php endif; ?>
            </ol>
        </nav>

        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
            <div>
                <h1 class="tp-h1 mb-1"><?php echo e($categoria?->nombre ?? ($buscar ? 'Resultados para "'.$buscar.'"' : 'Todos los productos')); ?></h1>
                <p class="text-muted mb-0"><?php echo e($productos->total()); ?> <?php echo e($productos->total() === 1 ? 'producto' : 'productos'); ?><?php if($categoria?->descripcion): ?> · <?php echo e($categoria->descripcion); ?><?php endif; ?></p>
            </div>
            <div class="d-flex align-items-center mt-2">
                <button class="btn btn-default btn-sm d-lg-none mr-2" type="button" data-toggle="collapse" data-target="#tpFiltros"><i class="fas fa-sliders-h"></i> Filtros</button>
                <form method="GET" class="form-inline">
                    <?php $__currentLoopData = request()->except(['orden', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <label for="orden" class="mr-2 small text-muted d-none d-sm-inline">Ordenar</label>
                    <select id="orden" name="orden" class="custom-select custom-select-sm" onchange="this.form.submit()">
                        <?php $__currentLoopData = \App\Http\Controllers\Tienda\CatalogoController::ORDENES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($k); ?>" <?php if(request('orden', 'recientes') === $k): echo 'selected'; endif; ?>><?php echo e($t); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </form>
            </div>
        </div>

        <div class="row">
            
            <aside class="col-lg-3 mb-4">
                <form method="GET" id="tpFiltros" class="collapse d-lg-block tp-filtros">
                    <?php if($buscar): ?><input type="hidden" name="buscar" value="<?php echo e($buscar); ?>"><?php endif; ?>
                    <?php if(request('orden')): ?><input type="hidden" name="orden" value="<?php echo e(request('orden')); ?>"><?php endif; ?>

                    <h6>Categorías</h6>
                    <ul class="tp-filtro-cats">
                        <li><a href="<?php echo e(route('tienda.catalogo', request()->except(['categoria', 'page']))); ?>" class="<?php echo e($categoria ? '' : 'activo'); ?>">Todas</a></li>
                        <?php $__currentLoopData = $arbol; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <a href="<?php echo e(route('tienda.catalogo', ['categoria' => $c->slug] + request()->except(['categoria', 'page']))); ?>" class="<?php echo e($categoria?->id === $c->id ? 'activo' : ''); ?>"><?php echo e($c->nombre); ?></a>
                                <?php if($c->hijas->isNotEmpty() && ($categoria?->id === $c->id || $categoria?->parent_id === $c->id)): ?>
                                    <ul>
                                        <?php $__currentLoopData = $c->hijas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <li><a href="<?php echo e(route('tienda.catalogo', ['categoria' => $h->slug] + request()->except(['categoria', 'page']))); ?>" class="<?php echo e($categoria?->id === $h->id ? 'activo' : ''); ?>"><?php echo e($h->nombre); ?></a></li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                    <?php if($categoria): ?><input type="hidden" name="categoria" value="<?php echo e($categoria->slug); ?>"><?php endif; ?>

                    <?php if($marcas->isNotEmpty()): ?>
                        <h6>Marca</h6>
                        <select name="marca" class="custom-select custom-select-sm mb-3">
                            <option value="">Todas las marcas</option>
                            <?php $__currentLoopData = $marcas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('marca') == $id): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    <?php endif; ?>

                    <h6>Precio (S/)</h6>
                    <div class="d-flex mb-3">
                        <input type="number" name="min" value="<?php echo e(request('min')); ?>" min="0" step="1" class="form-control form-control-sm" placeholder="Mín." aria-label="Precio mínimo">
                        <span class="mx-2 align-self-center text-muted">–</span>
                        <input type="number" name="max" value="<?php echo e(request('max')); ?>" min="0" step="1" class="form-control form-control-sm" placeholder="Máx." aria-label="Precio máximo">
                    </div>

                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="disponibles" name="disponibles" value="1" <?php if(request('disponibles')): echo 'checked'; endif; ?>>
                        <label class="custom-control-label" for="disponibles">Solo con stock</label>
                    </div>

                    <button class="btn btn-primary btn-sm btn-block">Aplicar filtros</button>
                    <?php if(request()->hasAny(['marca', 'min', 'max', 'disponibles'])): ?>
                        <a href="<?php echo e(route('tienda.catalogo', array_filter(['categoria' => $categoria?->slug, 'buscar' => $buscar]))); ?>" class="btn btn-link btn-sm btn-block">Limpiar filtros</a>
                    <?php endif; ?>
                </form>
            </aside>

            
            <div class="col-lg-9">
                <?php if($productos->isEmpty()): ?>
                    <div class="tp-vacio">
                        <i class="fas fa-search"></i>
                        <h3>No encontramos productos</h3>
                        <p>Prueba con otra búsqueda o quita algunos filtros.</p>
                        <a href="<?php echo e(route('tienda.catalogo')); ?>" class="btn btn-primary">Ver todo el catálogo</a>
                    </div>
                <?php else: ?>
                    <div class="tp-grilla tp-grilla-3">
                        <?php $__currentLoopData = $productos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php echo $__env->make('tienda.partials.producto', ['p' => $p], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <div class="d-flex justify-content-center mt-4"><?php echo e($productos->links()); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('tienda.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/tienda/catalogo.blade.php ENDPATH**/ ?>