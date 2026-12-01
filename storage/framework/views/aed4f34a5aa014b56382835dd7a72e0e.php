
<?php
    use App\Support\Ajustes;
    $nombreTienda = Ajustes::get('tienda.nombre');
    $logo = Ajustes::get('tienda.logo');
    $whatsapp = preg_replace('/\D/', '', (string) Ajustes::get('tienda.whatsapp'));
    $aviso = Ajustes::get('tienda-online.aviso_superior');
    $cliente = auth('cliente')->user();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php if (! empty(trim($__env->yieldContent('titulo')))): ?><?php echo $__env->yieldContent('titulo'); ?> | <?php endif; ?><?php echo e($nombreTienda); ?></title>
    <meta name="description" content="<?php echo $__env->yieldContent('descripcion', Ajustes::get('tienda-online.subtitulo_portada')); ?>">
    <link rel="icon" href="<?php echo e($logo ? \App\Support\Archivos::url($logo) : asset('img/logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('vendor/fontawesome-free/css/all.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('vendor/adminlte/dist/css/adminlte.min.css')); ?>">
    <?php echo $__env->make('partials.tema', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/tienda-publica.css')); ?>?v=<?php echo e(@filemtime(public_path('css/tienda-publica.css'))); ?>">
    <?php echo $__env->yieldPushContent('css'); ?>
</head>
<body class="tp" data-carrito="<?php echo e(route('tienda.carrito')); ?>">
    <a href="#principal" class="sr-only sr-only-focusable">Ir al contenido</a>

    
    <div class="tp-topbar">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="text-truncate"><?php if($aviso): ?><i class="fas fa-truck mr-1"></i> <?php echo e($aviso); ?><?php else: ?><i class="fas fa-shield-alt mr-1"></i> Compra segura · Pagos con Yape, Plin, transferencia y más <?php endif; ?></span>
            <span class="d-none d-md-inline">
                <a href="<?php echo e(route('tienda.seguimiento')); ?>"><i class="fas fa-map-marker-alt mr-1"></i>Sigue tu pedido</a>
                <?php if($whatsapp): ?><a href="https://wa.me/<?php echo e($whatsapp); ?>" target="_blank" rel="noopener" class="ml-3"><i class="fab fa-whatsapp mr-1"></i><?php echo e(Ajustes::get('tienda.whatsapp')); ?></a><?php endif; ?>
            </span>
        </div>
    </div>

    
    <header class="tp-header">
        <div class="container d-flex align-items-center">
            <button class="btn tp-icono d-lg-none mr-1" type="button" data-toggle="collapse" data-target="#tpMenu" aria-label="Menú"><i class="fas fa-bars"></i></button>
            <a href="<?php echo e(route('tienda.inicio')); ?>" class="tp-marca">
                <?php if($logo): ?>
                    <img src="<?php echo e(\App\Support\Archivos::url($logo)); ?>" alt="<?php echo e($nombreTienda); ?>">
                <?php else: ?>
                    <span class="tp-marca-icono"><img src="<?php echo e(asset('img/logo.svg')); ?>" alt=""></span>
                <?php endif; ?>
                <span class="tp-marca-nombre"><?php echo e($nombreTienda); ?></span>
            </a>
            <form action="<?php echo e(route('tienda.catalogo')); ?>" class="tp-buscar d-none d-md-flex" role="search">
                <input type="search" name="buscar" value="<?php echo e(request('buscar')); ?>" placeholder="¿Qué estás buscando?" aria-label="Buscar productos">
                <button aria-label="Buscar"><i class="fas fa-search"></i></button>
            </form>
            <nav class="tp-acciones ml-auto">
                <?php if(auth()->guard('web')->check()): ?>
                    
                    <a href="<?php echo e(route('dashboard')); ?>" class="tp-icono tp-ir-panel" title="Ir al panel de administración"><i class="fas fa-tachometer-alt"></i><span class="d-none d-sm-inline">Panel</span></a>
                <?php endif; ?>
                <?php if($cliente): ?>
                    <a href="<?php echo e(route('tienda.cuenta')); ?>" class="tp-icono" title="Mi cuenta"><i class="far fa-user-circle"></i><span class="d-none d-lg-inline"><?php echo e(\Illuminate\Support\Str::of($cliente->nombre)->explode(' ')->first()); ?></span></a>
                <?php else: ?>
                    <a href="<?php echo e(route('tienda.ingresar')); ?>" class="tp-icono" title="Ingresar"><i class="far fa-user"></i><span class="d-none d-lg-inline">Ingresar</span></a>
                <?php endif; ?>
                <a href="<?php echo e(route('tienda.carrito')); ?>" class="tp-icono tp-carrito" title="Carrito">
                    <i class="fas fa-shopping-bag"></i><span class="d-none d-lg-inline">Carrito</span>
                    <span class="tp-carrito-n" data-carrito-n <?php if(! $enCarrito): ?> hidden <?php endif; ?>><?php echo e($enCarrito); ?></span>
                </a>
            </nav>
        </div>
        <form action="<?php echo e(route('tienda.catalogo')); ?>" class="tp-buscar tp-buscar-movil d-md-none container" role="search">
            <input type="search" name="buscar" value="<?php echo e(request('buscar')); ?>" placeholder="Buscar productos" aria-label="Buscar productos">
            <button aria-label="Buscar"><i class="fas fa-search"></i></button>
        </form>
        <div class="tp-nav">
            <div class="container">
                <div class="collapse d-lg-block" id="tpMenu">
                    <ul class="tp-nav-lista">
                        <li><a href="<?php echo e(route('tienda.catalogo')); ?>" class="<?php echo e(request()->routeIs('tienda.catalogo') && ! request('categoria') ? 'activo' : ''); ?>"><i class="fas fa-th-large mr-1"></i> Todo</a></li>
                        <?php $__currentLoopData = $menuCategorias; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="<?php echo e($cat->hijas->isNotEmpty() ? 'tp-con-sub' : ''); ?>">
                                <a href="<?php echo e(route('tienda.catalogo', ['categoria' => $cat->slug])); ?>" class="<?php echo e(request('categoria') === $cat->slug ? 'activo' : ''); ?>"><?php echo e($cat->nombre); ?></a>
                                <?php if($cat->hijas->isNotEmpty()): ?>
                                    <ul class="tp-sub">
                                        <?php $__currentLoopData = $cat->hijas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $hija): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <li><a href="<?php echo e(route('tienda.catalogo', ['categoria' => $hija->slug])); ?>"><?php echo e($hija->nombre); ?></a></li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <li class="d-lg-none"><a href="<?php echo e(route('tienda.seguimiento')); ?>"><i class="fas fa-map-marker-alt mr-1"></i> Sigue tu pedido</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    
    <div class="tp-avisos" aria-live="polite">
        <?php $__currentLoopData = ['success' => 'check-circle', 'error' => 'exclamation-circle']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tipo => $icono): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if(session($tipo)): ?>
                <div class="alert alert-<?php echo e($tipo === 'success' ? 'success' : 'danger'); ?> alert-dismissible fade show">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
                    <i class="fas fa-<?php echo e($icono); ?> mr-1"></i> <?php echo e(session($tipo)); ?>

                    <?php if($tipo === 'success' && session('ver_carrito')): ?>
                        <a href="<?php echo e(route('tienda.carrito')); ?>" class="alert-link d-block mt-1">Ver carrito y pagar <i class="fas fa-arrow-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <main id="principal">
        <?php echo $__env->yieldContent('contenido'); ?>
    </main>

    
    <footer class="tp-pie">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="tp-marca mb-3">
                        <span class="tp-marca-icono"><img src="<?php echo e($logo ? \App\Support\Archivos::url($logo) : asset('img/logo.svg')); ?>" alt=""></span>
                        <span class="tp-marca-nombre"><?php echo e($nombreTienda); ?></span>
                    </div>
                    <p class="mb-1"><?php echo e(Ajustes::get('tienda-online.subtitulo_portada')); ?></p>
                    <?php if(Ajustes::get('tienda.razon_social') || Ajustes::get('tienda.ruc')): ?>
                        <p class="small mb-0"><?php echo e(Ajustes::get('tienda.razon_social')); ?> <?php if(Ajustes::get('tienda.ruc')): ?>· RUC <?php echo e(Ajustes::get('tienda.ruc')); ?><?php endif; ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-lg-2 mb-4">
                    <h6>Tienda</h6>
                    <ul>
                        <li><a href="<?php echo e(route('tienda.catalogo')); ?>">Catálogo</a></li>
                        <?php $__currentLoopData = $menuCategorias->take(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><a href="<?php echo e(route('tienda.catalogo', ['categoria' => $cat->slug])); ?>"><?php echo e($cat->nombre); ?></a></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
                <div class="col-6 col-lg-2 mb-4">
                    <h6>Ayuda</h6>
                    <ul>
                        <li><a href="<?php echo e(route('tienda.seguimiento')); ?>">Sigue tu pedido</a></li>
                        <li><a href="<?php echo e($cliente ? route('tienda.cuenta') : route('tienda.ingresar')); ?>">Mi cuenta</a></li>
                        <?php if(Ajustes::get('tienda-online.terminos')): ?><li><a href="<?php echo e(route('tienda.terminos')); ?>">Términos y cambios</a></li><?php endif; ?>
                    </ul>
                </div>
                <?php if(Ajustes::get('tienda.direccion') || Ajustes::get('tienda.telefono') || $whatsapp || Ajustes::get('tienda.email')): ?>
                <div class="col-lg-4 mb-4">
                    <h6>Contacto</h6>
                    <ul>
                        <?php if(Ajustes::get('tienda.direccion')): ?><li><i class="fas fa-map-marker-alt fa-fw"></i> <?php echo e(Ajustes::get('tienda.direccion')); ?></li><?php endif; ?>
                        <?php if(Ajustes::get('tienda.telefono')): ?><li><i class="fas fa-phone fa-fw"></i> <?php echo e(Ajustes::get('tienda.telefono')); ?></li><?php endif; ?>
                        <?php if($whatsapp): ?><li><a href="https://wa.me/<?php echo e($whatsapp); ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp fa-fw"></i> <?php echo e(Ajustes::get('tienda.whatsapp')); ?></a></li><?php endif; ?>
                        <?php if(Ajustes::get('tienda.email')): ?><li><a href="mailto:<?php echo e(Ajustes::get('tienda.email')); ?>"><i class="far fa-envelope fa-fw"></i> <?php echo e(Ajustes::get('tienda.email')); ?></a></li><?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            <div class="tp-pie-final">© <?php echo e(date('Y')); ?> <?php echo e($nombreTienda); ?>. Todos los derechos reservados.</div>
        </div>
    </footer>

    <?php if($whatsapp): ?>
        <a href="https://wa.me/<?php echo e($whatsapp); ?>?text=<?php echo e(rawurlencode('Hola, tengo una consulta sobre la tienda.')); ?>" class="tp-wsp" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp"><i class="fab fa-whatsapp"></i></a>
    <?php endif; ?>

    <script src="<?php echo e(asset('vendor/jquery/jquery.min.js')); ?>"></script>
    <script src="<?php echo e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')); ?>"></script>
    <script src="<?php echo e(asset('js/tienda-publica.js')); ?>?v=<?php echo e(@filemtime(public_path('js/tienda-publica.js'))); ?>"></script>
    <?php echo $__env->yieldPushContent('js'); ?>
</body>
</html>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/tienda/layout.blade.php ENDPATH**/ ?>