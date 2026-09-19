/* Reuse DataTables rows and actions, including rows loaded through AJAX. */
(function ($) {
    'use strict';
    var labels = { Categoria: 'Categoría', Presentacion: 'Presentación', 'S.Min.': 'Stock mínimo',
        'P.Compra': 'Precio de compra', Cant: 'Cantidad', Vence: 'Vencimiento', No: 'Número' };

    function decorate(event, settings) {
        var table = settings.nTable;
        if (!$(table).hasClass('datatable-basic')) return;
        var api = new $.fn.dataTable.Api(settings);
        var wrapper = $(api.table().container()).addClass('mobile-cards-wrapper');
        $(table).addClass('mobile-cards-table');
        var headers = $(table).find('thead th').map(function () {
            var name = $(this).text().trim();
            return labels[name] || name;
        }).get();
        $(table).find('tbody tr').each(function () {
            $(this).children('td').each(function (index) {
                if (this.colSpan > 1 || $(this).hasClass('dataTables_empty')) return;
                $(this).attr('data-card-label', headers[index])
                    .toggleClass('card-title-cell', index === 1)
                    .toggleClass('card-actions-cell', headers[index] === 'Opciones');
                $(this).find('.dropdown-toggle').attr('aria-label', 'Opciones del registro');
            });
        });
        var sort = wrapper.find('.mobile-card-sort select');
        if (!sort.length) {
            var control = $('<label class="mobile-card-sort">Ordenar por: </label>');
            sort = $('<select class="form-control" aria-label="Ordenar registros"></select>');
            headers.forEach(function (name, index) {
                if (!settings.aoColumns[index].bSortable) return;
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
