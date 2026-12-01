<?php $__env->startSection('contenido'); ?>
    
    <?php if($carrusel->isNotEmpty()): ?>
        <section class="container mt-3">
            <div id="tpCarrusel" class="carousel slide tp-carrusel" data-ride="carousel" data-interval="6000">
                <?php if($carrusel->count() > 1): ?>
                    <ol class="carousel-indicators">
                        <?php $__currentLoopData = $carrusel; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li data-target="#tpCarrusel" data-slide-to="<?php echo e($i); ?>" class="<?php echo e($i ? '' : 'active'); ?>"></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ol>
                <?php endif; ?>
                <div class="carousel-inner">
                    <?php $__currentLoopData = $carrusel; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="carousel-item <?php echo e($i ? '' : 'active'); ?>">
                            <a href="<?php echo e($b->enlace ?: route('tienda.catalogo')); ?>">
                                <img src="<?php echo e($b->imagen_url); ?>" alt="<?php echo e($b->titulo); ?>" class="d-block w-100">
                                <div class="tp-carrusel-texto">
                                    <h2><?php echo e($b->titulo); ?></h2>
                                    <?php if($b->subtitulo): ?><p><?php echo e($b->subtitulo); ?></p><?php endif; ?>
                                    <span class="btn btn-light">Ver más <i class="fas fa-arrow-right ml-1"></i></span>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php if($carrusel->count() > 1): ?>
                    <a class="carousel-control-prev" href="#tpCarrusel" role="button" data-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="sr-only">Anterior</span></a>
                    <a class="carousel-control-next" href="#tpCarrusel" role="button" data-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="sr-only">Siguiente</span></a>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="tp-hero">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-7">
                        <span class="tp-hero-chip"><i class="fas fa-bolt"></i> Compra en línea</span>
                        <h1><?php echo e($titulo); ?></h1>
                        <p class="lead"><?php echo e($subtitulo); ?></p>
                        <a href="<?php echo e(route('tienda.catalogo')); ?>" class="btn btn-light btn-lg mr-2">Ver catálogo <i class="fas fa-arrow-right ml-1"></i></a>
                        <a href="<?php echo e(route('tienda.seguimiento')); ?>" class="btn btn-outline-light btn-lg">Sigue tu pedido</a>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block text-center">
                        <div class="tp-hero-arte"><i class="fas fa-shopping-bag"></i></div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    
    <section class="container">
        <div class="tp-beneficios">
            <div><i class="fas fa-truck"></i><span><b>Envíos a domicilio</b>Recibe tu pedido en casa</span></div>
            <div><i class="fas fa-store"></i><span><b>Recojo en tienda</b>Sin costo adicional</span></div>
            <div><i class="fas fa-mobile-alt"></i><span><b>Paga fácil</b>Yape, Plin o transferencia</span></div>
            <div><i class="fas fa-shield-alt"></i><span><b>Compra segura</b>Te avisamos cada paso</span></div>
        </div>
    </section>

    
    <?php if($categorias->isNotEmpty()): ?>
        <section class="container tp-seccion">
            <div class="tp-seccion-titulo">
                <h2>Categorías</h2>
                <a href="<?php echo e(route('tienda.catalogo')); ?>">Ver todo <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="tp-categorias">
                <?php $__currentLoopData = $categorias; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('tienda.catalogo', ['categoria' => $c->slug])); ?>" class="tp-categoria">
                        <span class="tp-categoria-img">
                            <?php if($c->portada): ?><img src="<?php echo e(\App\Support\Archivos::url($c->portada)); ?>" alt="" loading="lazy"><?php else: ?><span><?php echo e(mb_substr($c->nombre, 0, 1)); ?></span><?php endif; ?>
                        </span>
                        <span class="tp-categoria-nombre"><?php echo e($c->nombre); ?></span>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php $__currentLoopData = [['Ofertas', 'fas fa-tags', $ofertas, ['orden' => 'recientes']], ['Destacados', 'fas fa-star', $destacados, []], ['Novedades', 'fas fa-sparkles', $novedades, ['orden' => 'recientes']]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$titulo, $icono, $lista, $params]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if($lista->isNotEmpty()): ?>
            <section class="container tp-seccion">
                <div class="tp-seccion-titulo">
                    <h2><?php echo e($titulo); ?></h2>
                    <a href="<?php echo e(route('tienda.catalogo', $params)); ?>">Ver más <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="tp-grilla">
                    <?php $__currentLoopData = $lista; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo $__env->make('tienda.partials.producto', ['p' => $p], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
            <?php if($loop->first && $secundarios->isNotEmpty()): ?>
                <section class="container tp-seccion">
                    <div class="row">
                        <?php $__currentLoopData = $secundarios; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="col-md-<?php echo e(12 / $secundarios->count()); ?> mb-3">
                                <a href="<?php echo e($b->enlace ?: route('tienda.catalogo')); ?>" class="tp-banner-sec">
                                    <img src="<?php echo e($b->imagen_url); ?>" alt="<?php echo e($b->titulo); ?>" loading="lazy">
                                    <span><b><?php echo e($b->titulo); ?></b><?php echo e($b->subtitulo); ?></span>
                                </a>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php if($ofertas->isEmpty() && $destacados->isEmpty() && $novedades->isEmpty()): ?>
        <section class="container tp-seccion">
            <div class="tp-vacio"><i class="fas fa-box-open"></i><h3>Pronto tendremos productos aquí</h3><p>Estamos preparando nuestro catálogo. ¡Vuelve pronto!</p></div>
        </section>
    <?php endif; ?>

    
    <?php if($popup): ?>
        <div class="modal fade" id="tpPopup" tabindex="-1" aria-hidden="true" data-popup="<?php echo e($popup->id); ?>">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content overflow-hidden">
                    <button type="button" class="close tp-popup-cerrar" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <a href="<?php echo e($popup->enlace ?: route('tienda.catalogo')); ?>"><img src="<?php echo e($popup->imagen_url); ?>" alt="<?php echo e($popup->titulo); ?>" class="w-100"></a>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('tienda.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/tienda/inicio.blade.php ENDPATH**/ ?>