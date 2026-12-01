<?php
    use App\Support\Catalogos;
    $modulos = ['productos' => 'Productos', 'pedidos' => 'Pedidos', 'pagos' => 'Pagos', 'envios' => 'Envíos', 'promociones' => 'Promociones', 'configuracion' => 'Configuración'];
    $columnas = collect($def['campos'])->reject(fn ($c) => in_array($c[0], ['textarea', 'secreto']) || ! empty($c[3]['oculto_tabla']));
    $tieneImagen = collect($def['campos'])->contains(fn ($c) => $c[0] === 'imagen');
    $migas = $def['modulo'] === 'configuracion'
        ? ['Configuración' => route('admin.configuracion.index'), $def['titulo'] => null]
        : [$modulos[$def['modulo']] => null, $def['titulo'] => null];
?>

<?php $__env->startSection('title', $def['titulo']); ?>

<?php $__env->startSection('content_header'); ?>
    <?php if (isset($component)) { $__componentOriginal8add42f2b8f9551ad4968c48f7839f82 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8add42f2b8f9551ad4968c48f7839f82 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.encabezado','data' => ['titulo' => $def['titulo'],'icono' => $def['icono'],'migas' => $migas]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.encabezado'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titulo' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($def['titulo']),'icono' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($def['icono']),'migas' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($migas)]); ?>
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
                <div class="input-group input-group-sm">
                    <input type="search" name="buscar" value="<?php echo e(request('buscar')); ?>" class="form-control" placeholder="Buscar...">
                    <div class="input-group-append"><button class="btn btn-default"><i class="fas fa-search"></i></button></div>
                </div>
            </form>
            <div class="card-tools">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalNuevo">
                    <i class="fas fa-plus"></i> Nuevo
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <p class="text-muted small px-3 pt-3 mb-2"><i class="fas fa-info-circle"></i> <?php echo e($def['descripcion']); ?></p>
            <div class="table-responsive">
                <table class="table table-hover table-striped table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th class="pl-3" style="width: 50px">#</th>
                            <?php $__currentLoopData = $columnas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $campo => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th class="<?php echo e(in_array($c[0], ['checkbox', 'number', 'decimal', 'solo_lectura']) ? 'text-center' : ''); ?>"><?php echo e(\Illuminate\Support\Str::before($c[1], ' (')); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php if(isset($def['contar'])): ?><th class="text-center">En uso</th><?php endif; ?>
                            <th class="text-right pr-3" style="width: 120px">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $registros; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td class="pl-3 text-muted"><?php echo e($registros->firstItem() + $loop->index); ?></td>
                                <?php $__currentLoopData = $columnas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $campo => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $v = $r->$campo; $extra = $c[3] ?? []; ?>
                                    <td class="<?php echo e(in_array($c[0], ['checkbox', 'number', 'decimal', 'solo_lectura']) ? 'text-center' : ''); ?> <?php echo e($loop->first && $c[0] !== 'imagen' ? 'font-weight-bold' : ''); ?>">
                                        <?php switch($c[0]):
                                            case ('checkbox'): ?>
                                                <?php if($campo === 'activo'): ?>
                                                    <span class="badge badge-<?php echo e($v ? 'success' : 'secondary'); ?>"><?php echo e($v ? 'Sí' : 'No'); ?></span>
                                                <?php else: ?>
                                                    <i class="fas <?php echo e($v ? 'fa-check text-success' : 'fa-minus text-muted'); ?>"></i>
                                                <?php endif; ?>
                                                <?php break; ?>
                                            <?php case ('select'): ?>
                                                <?php if(! empty($extra['insignia'])): ?>
                                                    <span class="badge badge-<?php echo e($v); ?>"><?php echo e($extra['opciones'][$v] ?? $v); ?></span>
                                                <?php else: ?>
                                                    <?php echo e($extra['opciones'][$v] ?? $v); ?>

                                                <?php endif; ?>
                                                <?php break; ?>
                                            <?php case ('modelo'): ?>
                                                <?php echo e(isset($extra['relacion']) ? $r->{$extra['relacion']}?->{$extra['mostrar']} : ($opciones[$campo][$v] ?? '')); ?>

                                                <?php if(! $v): ?><span class="text-muted">—</span><?php endif; ?>
                                                <?php break; ?>
                                            <?php case ('imagen'): ?> <img src="<?php echo e(\App\Support\Archivos::url($v)); ?>" class="thumb" alt=""> <?php break; ?>
                                            <?php case ('decimal'): ?> <?php echo e($v === null ? '—' : number_format($v, 2)); ?> <?php break; ?>
                                            <?php case ('date'): ?> <?php echo e($v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : '—'); ?> <?php break; ?>
                                            <?php case ('datetime'): ?> <?php echo e($v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '—'); ?> <?php break; ?>
                                            <?php case ('color'): ?> <span class="badge-color" style="background: <?php echo e($v); ?>"></span> <?php echo e($v); ?> <?php break; ?>
                                            <?php default: ?> <?php echo e($v === null || $v === '' ? '—' : $v); ?>

                                        <?php endswitch; ?>
                                    </td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php if(isset($def['contar'])): ?><td class="text-center"><span class="badge badge-light"><?php echo e($r->{$def['contar'].'_count'}); ?></span></td><?php endif; ?>
                                <td class="text-right pr-3 text-nowrap">
                                    <button type="button" class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modal<?php echo e($r->id); ?>" title="Editar"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-xs btn-danger" title="Eliminar"
                                        data-eliminar="<?php echo e(route(Catalogos::ruta($slug, 'destroy'), $r->id)); ?>" data-nombre="<?php echo e($r->{array_key_first($def['campos'])} instanceof \Illuminate\Support\Carbon ? '' : $r->{array_key_first($def['campos'])}); ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="20" class="text-center text-muted py-4">No hay registros<?php echo e(request('buscar') ? ' para "'.request('buscar').'"' : ''); ?>.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($registros->hasPages()): ?>
            <div class="card-footer clearfix"><?php echo e($registros->links()); ?></div>
        <?php endif; ?>
    </div>

    
    <?php $nuevo = new ($def['modelo'])(['activo' => true, 'orden' => 0, 'comision' => 0, 'comision_porcentaje' => 0, 'comision_fija' => 0, 'minimo_compra' => 0, 'tipo_cambio' => 1, 'dias_min' => 1, 'dias_max' => 3]); ?>
    <?php $__currentLoopData = $registros->getCollection()->concat([$nuevo]); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $idModal = $r->exists ? 'modal'.$r->id : 'modalNuevo'; $usarOld = old('_modal') === $idModal; ?>
        <div class="modal fade" id="<?php echo e($idModal); ?>" tabindex="-1">
            <div class="modal-dialog <?php echo e(count($def['campos']) > 6 ? 'modal-lg' : ''); ?>">
                <form method="POST" enctype="<?php echo e($tieneImagen ? 'multipart/form-data' : 'application/x-www-form-urlencoded'); ?>"
                    action="<?php echo e($r->exists ? route(Catalogos::ruta($slug, 'update'), [$r->id, 'page' => request('page')]) : route(Catalogos::ruta($slug, 'store'))); ?>" class="modal-content">
                    <?php echo csrf_field(); ?>
                    <?php if($r->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
                    <input type="hidden" name="_modal" value="<?php echo e($idModal); ?>">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="<?php echo e($def['icono']); ?> mr-1"></i>
                            <?php echo e($r->exists ? 'Editar' : (empty($def['femenino']) ? 'Nuevo' : 'Nueva')); ?> <?php echo e($def['singular']); ?></h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <?php $__currentLoopData = $def['campos']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $campo => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $ancho = count($def['campos']) > 6 && ! in_array($c[0], ['textarea', 'imagen']) ? 'col-md-6' : 'col-12';
                                    $valor = $usarOld && ! in_array($c[0], ['imagen', 'secreto', 'solo_lectura']) ? old($campo) : $r->$campo;
                                ?>
                                <div class="<?php echo e($ancho); ?>">
                                    <?php if (isset($component)) { $__componentOriginal9dc9d6f558f66ef65274f9067ffad512 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9dc9d6f558f66ef65274f9067ffad512 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin.campo','data' => ['nombre' => $campo,'def' => $c,'valor' => $valor,'opciones' => $opciones[$campo] ?? [],'prefijo' => $idModal.'_']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin.campo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['nombre' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($campo),'def' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($c),'valor' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($valor),'opciones' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($opciones[$campo] ?? []),'prefijo' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($idModal.'_')]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9dc9d6f558f66ef65274f9067ffad512)): ?>
<?php $attributes = $__attributesOriginal9dc9d6f558f66ef65274f9067ffad512; ?>
<?php unset($__attributesOriginal9dc9d6f558f66ef65274f9067ffad512); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9dc9d6f558f66ef65274f9067ffad512)): ?>
<?php $component = $__componentOriginal9dc9d6f558f66ef65274f9067ffad512; ?>
<?php unset($__componentOriginal9dc9d6f558f66ef65274f9067ffad512); ?>
<?php endif; ?>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo e($r->exists ? 'Actualizar' : 'Guardar'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\TiendaVirtual\resources\views/admin/catalogo.blade.php ENDPATH**/ ?>