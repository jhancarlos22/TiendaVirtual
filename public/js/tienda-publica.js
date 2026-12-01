/*
 * Tienda pública (jQuery + Bootstrap 4).
 *  - Botones + / − de cantidad.
 *  - Agregar al carrito sin recargar desde las tarjetas ([data-agregar]).
 *  - En el carrito, la cantidad se guarda sola ([data-auto]).
 *  - Avisos que se ocultan solos, copiar enlace y ventana emergente una vez por sesión.
 */
(function ($) {
    'use strict';
    const token = $('meta[name=csrf-token]').attr('content');

    function aviso(texto, tipo) {
        const $a = $('<div class="alert alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button></div>')
            .addClass(tipo === 'error' ? 'alert-danger' : 'alert-success')
            .append($('<span>').text(texto));
        if (tipo !== 'error') $a.append('<a href="' + ($('body').data('carrito') || '/carrito') + '" class="alert-link d-block mt-1">Ver carrito y pagar →</a>');
        $('.tp-avisos').append($a);
        setTimeout(() => $a.alert('close'), 4500);
    }

    // Cantidad + / −
    $(document).on('click', '[data-mas], [data-menos]', function () {
        const $input = $(this).siblings('input[type=number]');
        const min = Number($input.attr('min') || 1);
        const max = Number($input.attr('max') || 99);
        const valor = Number($input.val() || 0) + ($(this).is('[data-mas]') ? 1 : -1);
        $input.val(Math.max(min, Math.min(max, valor))).trigger('change');
    });

    // Carrito: guarda la cantidad al cambiar
    let espera;
    $(document).on('change', 'form[data-auto] input', function () {
        const form = this.form;
        clearTimeout(espera);
        espera = setTimeout(() => form.submit(), 350);
    });

    // Agregar desde la tarjeta (sin salir de la página)
    $(document).on('submit', 'form[data-agregar]', function (e) {
        e.preventDefault();
        const $btn = $(this).find('button').prop('disabled', true);
        $.ajax({ url: this.action, method: 'POST', data: $(this).serialize(), headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } })
            .done(r => {
                $('[data-carrito-n]').text(r.cantidad).prop('hidden', false).removeClass('tp-pulso').width();
                $('[data-carrito-n]').addClass('tp-pulso');
                aviso(r.mensaje);
            })
            .fail(x => aviso((x.responseJSON && (x.responseJSON.error || x.responseJSON.message)) || 'No se pudo agregar.', 'error'))
            .always(() => $btn.prop('disabled', false));
    });

    // Copiar enlace
    $(document).on('click', '[data-copiar]', function () {
        const $b = $(this);
        navigator.clipboard?.writeText($b.data('copiar')).then(() => {
            const html = $b.html();
            $b.html('<i class="fas fa-check mr-1"></i> Enlace copiado');
            setTimeout(() => $b.html(html), 2000);
        });
    });

    $(function () {
        setTimeout(() => $('.tp-avisos .alert').alert('close'), 5000);

        // Ventana emergente: una vez por sesión del navegador
        const $popup = $('#tpPopup');
        if ($popup.length) {
            const clave = 'tp_popup_' + $popup.data('popup');
            try {
                if (!sessionStorage.getItem(clave)) {
                    setTimeout(() => $popup.modal('show'), 1200);
                    sessionStorage.setItem(clave, '1');
                }
            } catch (e) { /* almacenamiento no disponible */ }
        }
    });
})(jQuery);
