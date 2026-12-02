$(function () {
    'use strict';

    const API_URL = 'api/personas.php';
    const FIELDS = ['nombre', 'email', 'telefono'];
    const MOBILE_QUERY = window.matchMedia('(max-width: 991.98px)');
    // Único texto que no puede venir del backend: cuando el servidor no responde.
    const CONNECTION_ERROR = 'No pudimos conectarnos con el servidor. Revisá tu conexión e intentá nuevamente.';

    const $form = $('#persona-form');
    const $submit = $('#btn-submit');
    const $formAlert = $('#form-alert');
    const $list = $('#persona-list');
    const $listTotal = $('#list-total');
    const $tabTotal = $('#tab-total');
    const $pager = $('#pager');
    const $pagerPrev = $('#pager-prev');
    const $pagerNext = $('#pager-next');
    const $pagerStatus = $('#pager-status');
    const toast = bootstrap.Toast.getOrCreateInstance(document.getElementById('app-toast'), { delay: 3500 });

    const state = {
        page: 1,
        totalPages: 1,
        listRequest: null,
        submitting: false
    };

    // ---- API ----

    function fetchPage(page) {
        return $.ajax({ url: API_URL, method: 'GET', data: { page: page }, dataType: 'json', cache: false });
    }

    function createPersona(formData) {
        return $.ajax({ url: API_URL, method: 'POST', data: formData, dataType: 'json' });
    }

    function serverMessage(xhr) {
        return xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : CONNECTION_ERROR;
    }

    // ---- Formulario ----

    function setFieldError(field, message) {
        $('#' + field).addClass('is-invalid').attr('aria-invalid', 'true');
        $('#' + field + '-error').text(message);
    }

    function clearFieldError(field) {
        $('#' + field).removeClass('is-invalid').removeAttr('aria-invalid');
        $('#' + field + '-error').text('');
    }

    function showFieldErrors(errors) {
        FIELDS.forEach(function (field) {
            if (errors[field]) {
                setFieldError(field, errors[field]);
            }
        });

        const firstInvalid = FIELDS.find(function (field) { return errors[field]; });
        if (firstInvalid) {
            $('#' + firstInvalid).trigger('focus');
        }
    }

    function showFormAlert(message) {
        $formAlert.text(message).prop('hidden', false);
    }

    function hideFormAlert() {
        $formAlert.text('').prop('hidden', true);
    }

    function setSubmitting(submitting) {
        state.submitting = submitting;
        $submit.prop('disabled', submitting).attr('aria-busy', submitting);
        $submit.find('.spinner-border').prop('hidden', !submitting);
        $submit.find('.btn-submit__text').text(submitting ? 'Guardando…' : 'Guardar');
    }

    function handleSubmit(event) {
        event.preventDefault();
        if (state.submitting) {
            return;
        }

        FIELDS.forEach(clearFieldError);
        hideFormAlert();
        setSubmitting(true);

        createPersona($form.serialize())
            .done(function (response) {
                $form[0].reset();
                showToast(response.message);
                if (MOBILE_QUERY.matches) {
                    showView('listado');
                }
                loadPage(1, response.data.id);
            })
            .fail(function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showFieldErrors(xhr.responseJSON.errors);
                } else {
                    showFormAlert(serverMessage(xhr));
                }
            })
            .always(function () {
                setSubmitting(false);
            });
    }

    // ---- Listado ----

    function initials(nombre) {
        return nombre.split(' ').slice(0, 2).map(function (word) {
            return word.charAt(0);
        }).join('').toUpperCase();
    }

    // "2026-12-02 11:49:46" -> "02/12/2026 11:49". Se arma a mano porque Safari
    // no interpreta ese formato con new Date().
    function formatFecha(value) {
        const parts = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/.exec(value || '');
        return parts ? parts[3] + '/' + parts[2] + '/' + parts[1] + ' ' + parts[4] + ':' + parts[5] : value;
    }

    // Todo dato del usuario se inserta con .text() para evitar XSS.
    function renderPersona(persona, isNew) {
        const $meta = $('<p class="persona__meta">')
            .append($('<span class="persona__email">').text(persona.email))
            .append($('<span>').text(persona.telefono || 'Sin teléfono'));

        return $('<article class="persona">')
            .toggleClass('persona--new', isNew)
            .append($('<div class="persona__avatar" aria-hidden="true">').text(initials(persona.nombre)))
            .append($('<div class="persona__body">')
                .append($('<h3 class="persona__name">').text(persona.nombre))
                .append($meta))
            .append($('<time class="persona__date">')
                .attr('datetime', persona.fecha_creacion.replace(' ', 'T'))
                .text(formatFecha(persona.fecha_creacion)));
    }

    function renderList(personas, highlightId) {
        if (personas.length === 0) {
            $list.empty().append($('<p class="list-message">').text('Todavía no hay personas registradas.'));
            return;
        }

        $list.empty().append(personas.map(function (persona) {
            return renderPersona(persona, persona.id === highlightId);
        }));
    }

    function renderListError(message) {
        const $retry = $('<button type="button" class="btn btn-sm btn-outline-danger mt-2">')
            .text('Reintentar')
            .on('click', function () { loadPage(state.page); });

        $list.empty().append(
            $('<div class="list-message list-message--error">')
                .append($('<p class="mb-0">').text(message))
                .append($retry)
        );
    }

    function renderMeta(meta) {
        const label = meta.total === 1 ? '1 registro' : meta.total + ' registros';
        $listTotal.text(label);
        $tabTotal.text(meta.total);

        $pager.prop('hidden', meta.total_pages <= 1);
        $pagerStatus.text('Página ' + meta.page + ' de ' + meta.total_pages);
        $pagerPrev.prop('disabled', meta.page <= 1);
        $pagerNext.prop('disabled', meta.page >= meta.total_pages);
    }

    function loadPage(page, highlightId) {
        // Si el usuario cambia de página rápido, solo importa la última respuesta.
        if (state.listRequest) {
            state.listRequest.abort();
        }

        $list.attr('aria-busy', 'true');
        const request = fetchPage(page);
        state.listRequest = request;

        request
            .done(function (response) {
                state.page = response.meta.page;
                state.totalPages = response.meta.total_pages;
                renderList(response.data, highlightId);
                renderMeta(response.meta);
            })
            .fail(function (xhr, status) {
                if (status !== 'abort') {
                    renderListError(serverMessage(xhr));
                }
            })
            .always(function () {
                if (state.listRequest === request) {
                    state.listRequest = null;
                    $list.attr('aria-busy', 'false');
                }
            });
    }

    // ---- Pestañas (móvil) ----

    function showView(view) {
        $('.view-tab').each(function () {
            const active = $(this).data('view') === view;
            $(this).toggleClass('is-active', active).attr('aria-selected', active);
        });
        $('.view-panel').each(function () {
            $(this).toggleClass('is-active', this.id === 'panel-' + view);
        });
    }

    // ---- Aviso de éxito ----

    function showToast(message) {
        $('#app-toast-body').text(message);
        toast.show();
    }

    // ---- Eventos ----

    $form.on('submit', handleSubmit);

    $form.on('input', '.form-control', function () {
        if ($(this).hasClass('is-invalid')) {
            clearFieldError(this.id);
        }
    });

    $pagerPrev.on('click', function () {
        if (state.page > 1) {
            loadPage(state.page - 1);
        }
    });

    $pagerNext.on('click', function () {
        if (state.page < state.totalPages) {
            loadPage(state.page + 1);
        }
    });

    $('.view-tab').on('click', function () {
        showView($(this).data('view'));
    });

    loadPage(1);
});
