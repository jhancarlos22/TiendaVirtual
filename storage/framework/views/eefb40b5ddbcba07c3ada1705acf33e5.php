
<?php
    $precios = app(\App\Support\PreciosTienda::class);
    $precio = $precios->precio($p);
    $off = $precios->porcentaje($p);
    $agotado = $p->stock <= 0;
    $conOpciones = ($p->variantes_activas ?? 0) > 0;
?>
<article class="tp-card <?php echo e($agotado ? 'tp-agotado' : ''); ?>">
    <a href="<?php echo e(route('tienda.producto', $p)); ?>" class="tp-card-img">
        <?php if($p->imagen_url): ?>
            <img src="<?php echo e($p->imagen_url); ?>" alt="<?php echo e($p->nombre); ?>" loading="lazy">
        <?php else: ?>
            <span class="tp-sin-img"><i class="fas fa-image"></i></span>
        <?php endif; ?>
        <?php if($off): ?><span class="tp-etiqueta tp-etiqueta-oferta">-<?php echo e($off); ?>%</span><?php endif; ?>
        <?php if($agotado): ?><span class="tp-etiqueta tp-etiqueta-agotado">Agotado</span><?php elseif($p->destacado): ?><span class="tp-etiqueta tp-etiqueta-destacado"><i class="fas fa-star"></i></span><?php endif; ?>
    </a>
    <div class="tp-card-body">
        <div class="tp-card-cat"><?php echo e($p->categoria?->nombre); ?></div>
        <h3 class="tp-card-titulo"><a href="<?php echo e(route('tienda.producto', $p)); ?>"><?php echo e($p->nombre); ?></a></h3>
        <div class="tp-card-pie">
            <div class="tp-precio">
                <?php if($conOpciones): ?><small class="text-muted">desde</small><?php endif; ?>
                <strong>S/ <?php echo e(number_format($precio, 2)); ?></strong>
                <?php if($precio < (float) $p->precio): ?><del>S/ <?php echo e(number_format($p->precio, 2)); ?></del><?php endif; ?>
            </div>
            <?php if($agotado): ?>
                <a href="<?php echo e(route('tienda.producto', $p)); ?>" class="btn btn-sm btn-light" aria-label="Ver <?php echo e($p->nombre); ?>"><i class="fas fa-eye"></i></a>
            <?php elseif($conOpciones): ?>
                <a href="<?php echo e(route('tienda.producto', $p)); ?>" class="btn btn-sm btn-outline-primary" title="Elegir opciones">Opciones</a>
            <?php else: ?>
                <form method="POST" action="<?php echo e(route('tienda.carrito.agregar')); ?>" data-agregar>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="producto_id" value="<?php echo e($p->id); ?>">
                    <button class="btn btn-sm btn-primary tp-btn-agregar" aria-label="Agregar <?php echo e($p->nombre); ?> al carrito"><i class="fas fa-cart-plus"></i></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/tienda/partials/producto.blade.php ENDPATH**/ ?>