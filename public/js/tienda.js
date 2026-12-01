/*
 * Comportamiento común del panel (se carga en layouts/admin.blade.php, después de jQuery).
 *
 *  - Botones de eliminar:   <button data-eliminar="URL" data-nombre="Producto X">
 *  - Confirmar un envío:    <form data-confirmar="¿Cancelar el pedido?">
 *  - Evita el doble envío de formularios (deshabilita el botón mientras se envía).
 *  - Oculta solos los avisos de éxito.
 *  - Modo claro / oscuro (luna en la barra superior), recordado con la cookie "tv_tema".
 */
(function ($) {
    'use strict';

    // ---------- Confirmación con ventana propia (en lugar de confirm()) ----------
    const $modal = $('#modalConfirmar');
    let alAceptar = null;

    function confirmar(titulo, mensaje, textoBoton, accion) {
        if (!$modal.length) { if (window.confirm(titulo)) accion(); return; }
        $modal.find('[data-titulo]').text(titulo);
        $modal.find('[data-mensaje]').text(mensaje || 'Esta acción no se puede deshacer.');
        $modal.find('[data-aceptar]').text(textoBoton || 'Sí, eliminar');
        alAceptar = accion;
        $modal.modal('show');
    }
    $modal.on('click', '[data-aceptar]', function () {
        $(this).prop('disabled', true);
        if (alAceptar) alAceptar();
    });
    $modal.on('hidden.bs.modal', function () {
        $modal.find('[data-aceptar]').prop('disabled', false);
        alAceptar = null;
    });

    $(document).on('click', '[data-eliminar]', function (e) {
        e.preventDefault();
        const url = $(this).data('eliminar');
        const nombre = $(this).data('nombre');
        confirmar(nombre ? '¿Eliminar "' + nombre + '"?' : '¿Eliminar este registro?', null, 'Sí, eliminar', function () {
            $('#formEliminar').attr('action', url).trigger('submit');
        });
    });

    $(document).on('submit', 'form[data-confirmar]', function (e) {
        const form = this;
        if (form.dataset.confirmado) return;
        e.preventDefault();
        confirmar(form.dataset.confirmar, form.dataset.mensaje || ' ', form.dataset.boton || 'Sí, continuar', function () {
            form.dataset.confirmado = '1';
            $modal.modal('hide');
            $(form).trigger('submit');
        });
    });

    // ---------- Evitar doble envío ----------
    $(document).on('submit', 'form', function (e) {
        if (e.isDefaultPrevented()) return;
        const $form = $(this);
        const metodo = ($form.attr('method') || 'get').toLowerCase();
        if (metodo === 'get' || $form.attr('target') === '_blank') return;
        if ($form.data('enviando')) { e.preventDefault(); return; }
        $form.data('enviando', true);
        // Se deshabilita después del envío para no perder el valor del botón pulsado
        setTimeout(function () {
            $form.find('button[type=submit], button:not([type]), input[type=submit]').each(function () {
                const $b = $(this);
                $b.addClass('tv-enviando').prop('disabled', true);
                if ($b.find('i').length) $b.find('i').first().attr('class', 'fas fa-spinner fa-spin');
            });
        }, 0);
    });
    // Si el usuario vuelve con "Atrás", se reactivan los botones
    window.addEventListener('pageshow', function () {
        $('form').removeData('enviando');
        $('.tv-enviando').removeClass('tv-enviando').prop('disabled', false);
    });

    // ---------- Avisos de éxito que se ocultan solos ----------
    $(function () {
        setTimeout(function () { $('.tv-toasts .alert').alert('close'); }, 4500);
    });

    // ---------- Nombre del archivo elegido ----------
    $(document).on('change', '.custom-file-input', function () {
        $(this).next('.custom-file-label').text(this.files[0] ? this.files[0].name : 'Elegir archivo');
    });

    // ---------- Modo claro / oscuro ----------
    $(function () {
        const oscuro = document.body.classList.contains('dark-mode');
        const $boton = $('<li class="nav-item"><a href="#" class="nav-link tv-tema" role="button"></a></li>');
        $boton.find('a')
            .attr('title', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro')
            .html('<i class="fas ' + (oscuro ? 'fa-sun' : 'fa-moon') + '"></i>');
        $('.main-header .navbar-nav.ml-auto').prepend($boton);

        $boton.on('click', 'a', function (e) {
            e.preventDefault();
            const activar = !document.body.classList.contains('dark-mode');
            document.cookie = 'tv_tema=' + (activar ? 'oscuro' : 'claro') + ';path=/;max-age=31536000;SameSite=Lax';
            document.body.classList.toggle('dark-mode', activar);
            $('.main-header').toggleClass('navbar-dark', activar).toggleClass('navbar-white navbar-light', !activar);
            $(this).attr('title', activar ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro')
                .find('i').attr('class', 'fas ' + (activar ? 'fa-sun' : 'fa-moon'));
            $(document).trigger('tv:tema', [activar]);
        });
    });
})(jQuery);
