/* Reuse DataTables rows and actions, including rows loaded through AJAX. */
(function ($) {
    'use strict';
    var labels = { Categoria: 'Categoría', Presentacion: 'Presentación', 'S.Min.': 'Stock mínimo',
        'P.Compra': 'Precio de compra', Cant: 'Cantidad', Vence: 'Vencimiento', No: 'Número' };

    function cleanLabel(value, index) {
        value = $('<div>').html(value || '').text().replace(/\s+/g, ' ').trim();
        return labels[value] || value || ('Dato ' + (index + 1));
    }

    function decorate(event, settings) {
        var table = settings.nTable;
        if ($(table).is('[data-mobile-cards="false"]')) return;
        var api = new $.fn.dataTable.Api(settings);
        var wrapper = $(api.table().container()).addClass('mobile-cards-wrapper');
        $(table).addClass('mobile-cards-table');
        var headers = $(table).find('thead th').map(function () {
            return cleanLabel($(this).html(), $(this).index());
        }).get();
        var configuredTitle = $(table).attr('data-card-title-column');
        var titleIndex = configuredTitle !== undefined && /^\d+$/.test(configuredTitle) ?
            Number(configuredTitle) : -1;
        if (titleIndex < 0) {
            headers.some(function (header, index) {
                if (/nombre|producto|cliente|proveedor|usuario|empleado|técnico|marca|categoría|presentación|descripci/i.test(header)) {
                    titleIndex = index;
                    return true;
                }
                return false;
            });
        }
        if (titleIndex < 0) {
            headers.some(function (header, index) {
                if (!/^(no|número|id|opciones|acciones|acción)$/i.test(header)) {
                    titleIndex = index;
                    return true;
                }
                return false;
            });
        }
        $(table).find('tbody tr').each(function () {
            if ($(this).hasClass('child')) return;
            $(this).children('td').each(function (index) {
                if (this.colSpan > 1 || $(this).hasClass('dataTables_empty')) return;
                var header = headers[index] || cleanLabel('', index);
                var isActions = /opciones|acciones|acción/i.test(header) ||
                    $(this).find('.dropdown, .btn-group, button, a.btn').length > 0;
                $(this).attr('data-card-label', header)
                    .toggleClass('card-title-cell', index === titleIndex && !isActions)
                    .toggleClass('card-actions-cell', isActions);
                $(this).find('.dropdown-toggle').attr('aria-label', 'Opciones del registro');
            });
        });
        var sort = wrapper.find('.mobile-card-sort select');
        if (!sort.length) {
            var control = $('<label class="mobile-card-sort">Ordenar por: </label>');
            sort = $('<select class="form-control" aria-label="Ordenar registros"></select>');
            headers.forEach(function (name, index) {
                if (!settings.aoColumns[index] || !settings.aoColumns[index].bSortable) return;
                ['asc', 'desc'].forEach(function (direction) {
                    $('<option>').val(index + ':' + direction)
                        .text(name + (direction === 'asc' ? ' · Ascendente' : ' · Descendente')).appendTo(sort);
                });
            });
            control.append(sort).appendTo(wrapper.find('.datatable-header'));
            sort.on('change', function () {
                var value = this.value.split(':');
                api.order([Number(value[0]), value[1]]).draw();
            });
        }
        var order = api.order();
        if (order.length) sort.val(order[0][0] + ':' + order[0][1]);
    }
    $(document).on('init.dt.mobileCards draw.dt.mobileCards', decorate);
}(jQuery));
