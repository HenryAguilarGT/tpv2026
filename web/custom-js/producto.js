$(function() {

  $(document).on('click', '#print_activos', function(e){

       Print_Report('Activos');
       e.preventDefault();
  });

  $(document).on('click', '#print_inactivos', function(e){

       Print_Report('Inactivos');
       e.preventDefault();
 });

$(document).on('click', '#print_agotados', function(e){

       Print_Report('Agotados');
       e.preventDefault();
 });

$(document).on('click', '#print_vigentes', function(e){

       Print_Report('Vigentes');
       e.preventDefault();
 });


    // Table setup
    // ------------------------------

    // Setting datatable defaults
    $.extend( $.fn.dataTable.defaults, {
        autoWidth: false,
        pageLength: 50,
        columnDefs: [{
            orderable: false,
            width: '100px'
        }],
        dom: '<"datatable-header"fpl><"datatable-scroll"t><"datatable-footer"ip>',
        language: {
            search: '<span>Buscar:</span> _INPUT_',
            lengthMenu: '<span>Ver:</span> _MENU_',
            emptyTable: "No existen registros",
            processing: "Buscando productos…",
            sZeroRecords:    "No se encontraron resultados",
            sInfoEmpty:      "No existen registros que contabilizar",
            sInfoFiltered:   "(filtrado de un total de _MAX_ registros)",
            sInfo:           "Mostrando del registro _START_ al _END_ de un total de _TOTAL_ datos",
            paginate: { 'first': 'First', 'last': 'Last', 'next': '&rarr;', 'previous': '&larr;' }

        },
        drawCallback: function () {
            $(this).find('tbody tr').slice(-3).find('.dropdown, .btn-group').addClass('dropup');
        },
        preDrawCallback: function() {
            $(this).find('tbody tr').slice(-3).find('.dropdown, .btn-group').removeClass('dropup');
        }
    });


    var productLoadError = $('<div class="alert alert-warning" role="alert"></div>').hide();
    var productLoadErrorText = $('<span></span>').appendTo(productLoadError);
    var productRetry = $('<button type="button" class="btn btn-default btn-xs">Reintentar</button>')
        .css('margin-left', '12px').appendTo(productLoadError);
    var productSignIn = $('<button type="button" class="btn btn-primary btn-xs">Iniciar sesión</button>')
        .css('margin-left', '12px').appendTo(productLoadError).hide();
    productSignIn.on('click', function() { window.location.reload(); });
    $('.datatable-basic').first().before(productLoadError);

    // Server-side table: only the visible page is transferred to the browser.
    window.productTable = $('.datatable-basic').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 350,
        ajax: {
            url: 'web/ajax/products-table.php',
            error: function(xhr, status) {
                if (status === 'abort') { return; }
                var settings = window.productTable && window.productTable.settings()[0];
                if (settings) { settings.oApi._fnProcessingDisplay(settings, false); }
                var message = xhr.status === 401
                    ? 'Tu sesión venció por inactividad. Inicia sesión para continuar.'
                    : 'No se pudo actualizar el listado. Reintenta la búsqueda. Si el problema continúa, informa al administrador (HTTP ' + xhr.status + ').';
                var reference = xhr.responseJSON && xhr.responseJSON.reference;
                if (reference) { message += ' Referencia: ' + reference; }
                productLoadErrorText.text(message);
                productRetry.toggle(xhr.status !== 401);
                productSignIn.toggle(xhr.status === 401);
                productLoadError.show();
                $('#product-search-suggestions').hide();
                $('.dataTables_filter input[type=search]').attr('aria-expanded', 'false');
            }
        },
        order: [[0, 'asc']],
        columnDefs: [{
            targets: -1,
            orderable: false,
            searchable: false,
            width: '100px',
            className: 'text-center'
        }]
    });

    // One debounced request updates both the table and predictive suggestions.
    var table = window.productTable;
    productRetry.on('click', function() { table.ajax.reload(null, false); });
    $(table.table().node()).on('xhr.dt.productLoad', function(event, settings, response) {
        if (response && !response.error) { productLoadError.hide(); }
    });
    var searchInput = $(table.table().container()).find('.dataTables_filter input[type=search]');
    var searchTimer;
    var activeSuggestion = -1;
    var dismissed = false;
    var suggestionBox = $('<div id="product-search-suggestions" role="listbox"></div>').hide();
    searchInput.attr({placeholder: 'Nombre, marca o código…', autocomplete: 'off',
        role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false',
        'aria-controls': 'product-search-suggestions', 'aria-describedby': 'product-search-help'})
        .css({width: '100%', maxWidth: '100%', marginLeft: 0});
    var searchLabel = searchInput.closest('label').css({position: 'relative', display: 'block', maxWidth: '100%', width: '420px'});
    // Keep the label's search icon centered on the input, excluding the title.
    var searchTitle = searchLabel.children('span').first()
        .attr('id', 'product-search-title')
        .css({display: 'block', float: 'none', margin: '0 0 8px'});
    searchLabel.before(searchTitle);
    searchInput.attr('aria-labelledby', 'product-search-title');
    searchLabel.append(suggestionBox);
    searchLabel.after($('<small id="product-search-help" class="text-muted"></small>')
        .text('Combina palabras en cualquier orden: aceite mobil 20. Usa ↑ ↓ y Enter para elegir.'));
    suggestionBox.css({position: 'absolute', top: '100%', left: 0, right: 0, zIndex: 1000,
        background: '#fff', border: '1px solid #ddd', boxShadow: '0 4px 12px rgba(0,0,0,.15)', textAlign: 'left'});

    function closeSuggestions() {
        suggestionBox.hide();
        searchInput.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
        activeSuggestion = -1;
    }
    function chooseSuggestion(option) {
        clearTimeout(searchTimer);
        dismissed = true;
        searchInput.val($(option).data('code'));
        closeSuggestions();
        table.search(searchInput.val()).draw();
        searchInput.trigger('focus');
    }
    searchInput.off('.DT').on('input.productSearch', function() {
        clearTimeout(searchTimer);
        dismissed = false;
        closeSuggestions();
        var value = this.value;
        searchTimer = setTimeout(function() { table.search(value).draw(); }, 300);
    }).on('keydown.productSearch', function(event) {
        var options = suggestionBox.children('[role=option]');
        if (event.key === 'Escape') { dismissed = true; closeSuggestions(); }
        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && suggestionBox.is(':visible') && options.length) {
            event.preventDefault();
            activeSuggestion = activeSuggestion < 0
                ? (event.key === 'ArrowDown' ? 0 : options.length - 1)
                : (activeSuggestion + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length;
            options.attr('aria-selected', 'false').css('background', '#fff');
            var selected = options.eq(activeSuggestion).attr('aria-selected', 'true').css('background', '#e3f2fd');
            searchInput.attr('aria-activedescendant', selected.attr('id'));
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            if (suggestionBox.is(':visible') && activeSuggestion >= 0) {
                chooseSuggestion(options.eq(activeSuggestion));
            } else {
                clearTimeout(searchTimer);
                dismissed = true;
                closeSuggestions();
                table.search(this.value).draw();
            }
        }
    }).on('blur.productSearch', closeSuggestions);
    suggestionBox.on('mousedown', '[role=option]', function(event) {
        event.preventDefault();
        chooseSuggestion(this);
    });
    $(table.table().node()).on('draw.dt.productSearch', function() {
        var response = table.ajax.json();
        closeSuggestions();
        suggestionBox.empty();
        if (!response || dismissed || document.activeElement !== searchInput[0] ||
                searchInput.val() !== table.search() || !searchInput.val().trim()) { return; }
        $.each(response.suggestions || [], function(index, product) {
            var option = $('<div role="option" aria-selected="false"></div>')
                .attr('id', 'product-suggestion-' + index).data('code', product.code)
                .css({padding: '9px 12px', cursor: 'pointer', borderBottom: '1px solid #eee'});
            $('<strong></strong>').text(product.name).appendTo(option);
            $('<small class="text-muted"></small>').css('display', 'block')
                .text(product.code + (product.brand ? ' · ' + product.brand : '')).appendTo(option);
            suggestionBox.append(option);
        });
        if (suggestionBox.children().length) {
            suggestionBox.show();
            searchInput.attr('aria-expanded', 'true');
        }
    });


    // Enable Select2 select for the length option
    $('.dataTables_length select').select2({
        minimumResultsForSearch: Infinity,
        width: 'auto'
    });


    jQuery.validator.addMethod("greaterThan",function (value, element, param) {
      var $min = $(param);
      if (this.settings.onfocusout) {
        $min.off(".validate-greaterThan").on("blur.validate-greaterThan", function () {
          $(element).valid();
        });
      }return parseInt(value) > parseInt($min.val());}, "Maximo debe ser mayor a minimo");

    jQuery.validator.addMethod("lettersonly", function(value, element) {
         return this.optional(element) || /^[a-z\s 0-9 , . / () # -]+$/i.test(value);
    }, "No se permiten caracteres especiales");


     var validator2 = $("#frmPrint").validate({

      ignore: '.select2-search__field', // ignore hidden fields
      errorClass: 'validation-error-label',
      successClass: 'validation-valid-label',

      highlight: function(element, errorClass) {
          $(element).removeClass(errorClass);
      },
      unhighlight: function(element, errorClass) {
          $(element).removeClass(errorClass);
      },
      // Different components require proper error label placement
      errorPlacement: function(error, element) {

        // Input with icons and Select2
         if (element.parents('div').hasClass('has-feedback') || element.hasClass('select2-hidden-accessible')) {
              error.appendTo( element.parent() );
          }

         // Input group, styled file input
          else if (element.parent().hasClass('uploader') || element.parents().hasClass('input-group')) {
              error.appendTo( element.parent().parent() );
          }

        else {
            error.insertAfter(element);
        }

      },

      rules: {
        txtProductoP:{
          required: true
        },
        txtCodigoBarraP:{
          required: true
        },
        txtCant:{
          required: true
        },
        txtAncho:{
          required:true
        },
        txtAlto:{
          required: true
        }
      },
    validClass: "validation-valid-label",
     success: function(label) {
          label.addClass("validation-valid-label").text("Correcto.")
      },

       submitHandler: function (form) {
           Imprimir_Barra();
        }
     });



     var validator = $("#frmModal").validate({

      ignore: '.select2-search__field', // ignore hidden fields
      errorClass: 'validation-error-label',
      successClass: 'validation-valid-label',

      highlight: function(element, errorClass) {
          $(element).removeClass(errorClass);
      },
      unhighlight: function(element, errorClass) {
          $(element).removeClass(errorClass);
      },
      // Different components require proper error label placement
      errorPlacement: function(error, element) {

        // Input with icons and Select2
         if (element.parents('div').hasClass('has-feedback') || element.hasClass('select2-hidden-accessible')) {
              error.appendTo( element.parent() );
          }

         // Input group, styled file input
          else if (element.parent().hasClass('uploader') || element.parents().hasClass('input-group')) {
              error.appendTo( element.parent().parent() );
          }

        else {
            error.insertAfter(element);
        }

      },

      rules: {
        txtProducto:{
          maxlength:175,
          minlength: 4,
          required: true,
          lettersonly:true
        },
        txtPCompra:{
          required: true
        },
        txtPVenta:{
          required: true
        },
        txtPVentaM:{
          required: true
        },
        txtPVenta3:{
          required: true
        },
        txtStock:{
          required:true
        },
        txtSMin:{
          required: true
        },
        cbCategoria:{
          required: true
        },
        cbPresentacion:{
          required: true
        },
      },
    validClass: "validation-valid-label",
     success: function(label) {
          label.addClass("validation-valid-label").text("Correcto.")
      },

       submitHandler: function (form) {
           enviar_frm();
        }
     });

       var form = $('#frmModal');

       $('#cbCategoria', form).change(function () {
            form.validate().element($(this)); //revalidate the chosen dropdown value and show error or success message for the input
        });

       $('#cbPresentacion', form).change(function () {
            form.validate().element($(this)); //revalidate the chosen dropdown value and show error or success message for the input
        });

    $('#btnEditar').hide();

    // Prefix
    $("#txtPCompra").TouchSpin({
        min: 0.00,
        max: 100000000,
        step: 0.01,
        decimals: 2,
        prefix: 'Q'
    });

    $("#txtPVenta").TouchSpin({
        min: 0.00,
        max: 100000000,
        step: 0.01,
        decimals: 2,
        prefix: 'Q'
    });

    $("#txtPVentaM").TouchSpin({
        min: 0.00,
        max: 100000000,
        step: 0.01,
        decimals: 2,
        prefix: 'Q'
    });
    $("#txtPVenta3").TouchSpin({
        min: 0.00,
        max: 100000000,
        step: 0.01,
        decimals: 2,
        prefix: 'Q'
    });

    $("#txtSMin").TouchSpin({
        min: 0,
        max: 100000000,
        prefix: '<i class="icon-box-add"></i>'
    });

    $("#txtStock").TouchSpin({
        min: 0.00,
        max: 100000000,
        prefix: '<i class="icon-box"></i>'
    });

    $("#txtCant").TouchSpin({
        min: 0.00,
        max: 100000000,
        step: 5.00,
        decimals: 2
    });

    $("#txtAncho").TouchSpin({
        min: 0.00,
        max: 40.00,
        step: 0.01,
        decimals: 2,
        prefix: '<i class="icon-rulers"></i>'
    });

    $("#txtAlto").TouchSpin({
        min: 0.00,
        max: 100000000,
        step: 0.01,
        decimals: 2,
        prefix: '<i class="icon-rulers"></i>'
    });

    $('.select-search').select2();

        // Default initialization
    $(".styled, .multiselect-container input").uniform({
        radioClass: 'choice'
    });

        /*Evento change de ChkEstado en el cual al chequear o deschequear cambia el label*/
    $("#chkEstado").change(function() {
        if(this.checked) {
           $("#chkEstado").val(true);
           document.getElementById("lblchk").innerHTML = 'VIGENTE';
        } else {
          $("#chkEstado").val(false);
          document.getElementById("lblchk").innerHTML = 'DESCONTINUADA';
        }
    });

    $("#chkPerece").change(function() {
        if(this.checked) {
           $("#chkPerece").val(true);
           document.getElementById("lblchk-p").innerHTML = 'PERECEDERO';
        } else {
          $("#chkPerece").val(false);
          document.getElementById("lblchk-p").innerHTML = 'NO PERECEDERO';
        }
    });

    $("#chkInven").change(function() {
        if(this.checked) {
           $("#chkInven").val(true);
           document.getElementById("lblchk-i").innerHTML = 'INVENTARIABLE';
        } else {
          $("#chkInven").val(false);
          document.getElementById("lblchk-i").innerHTML = 'NO INVENTARIABLE';
        }
    });

  $.fn.modal.Constructor.prototype.enforceFocus = function() {};


});

  function limpiarform(){

    var form = $( "#frmModal" ).validate();
    form.resetForm();

  }

  function setSwitchery(switchElement, checkedBool) {
    if((checkedBool && !switchElement.isChecked()) || (!checkedBool && switchElement.isChecked())) {
        switchElement.setPosition(true);
        switchElement.handleOnchange(true);
    }
}

function openBarcode(codigo_barra,codigo_interno,nombre_producto,idproducto){

   $('#modal_iconified_barcode').on('shown.bs.modal', function () {

      $('#txtIDP').val(idproducto);
      if(codigo_barra == ''){
        $('#txtCodigoBarraP').val(codigo_interno);
      } else {
        $('#txtCodigoBarraP').val(codigo_barra);
      }

      $('#txtProductoP').val(nombre_producto);

      $('#txtCodigoBarraP').prop( "disabled" ,  true);
      $('#txtProductoP').prop( "disabled" ,  true);

      var modal = $(this);

       modal.find('.title-form').text('Imprimir Codigo de Barra');

   });


}


function newProducto()
 {
    openProducto('nuevo',null,null,null,null,null,null,null,null,null,null);
    $('#modal_iconified').modal('show');
 }
function openProducto(action, idproducto, codigo_interno, codigo_barra, nombre_producto, precio_compra, precio_venta, precio_venta_mayoreo, precio_venta_3, stock, stock_min, idcategoria, idmarca,
idpresentacion, estado, exento, inventariable, perecedero)

 {
      var mySwitch = new Switchery($('#chkEstado')[0], {
          size:"small",
          color: '#0D74E9'
      });

      var mySwitch2 = new Switchery($('#chkPerece')[0], {
          size:"small",
          color: '#8E24AA'
      });

      var mySwitch3 = new Switchery($('#chkAplicaIva')[0], {
          size:"small",
          color: '#03A9F4'
      });

      var mySwitch4 = new Switchery($('#chkInven')[0], {
          size:"small",
          color: '#8BC34A'
      });

    $('#modal_iconified').on('shown.bs.modal', function () {
     var modal = $(this);
     if (action == 'nuevo'){

      $('#txtProceso').val('Registro');
      $('#txtID').val('');
      $('#txtCodigo').val('');
      $('#txtCodigoBarra').val('');
      $('#txtProducto').val('');
      $('#txtStock').val('');
      $('#txtPCompra').val('');
      $('#txtPVenta').val('');
      $('#txtPVentaM').val('');
      $('#txtPVenta3').val('');
      $('#txtSMin').val('');
      $("#cbCategoria").select2("val", "All");
      $("#cbMarca").select2("val", "All");
      $("#cbPresentacion").select2("val", "All");
      setSwitchery(mySwitch, true);
      setSwitchery(mySwitch2, false);
      setSwitchery(mySwitch3, true);
      setSwitchery(mySwitch4, true);

      $('#txtCodigo').prop( "disabled" , false);
      $('#txtCodigoBarra').prop( "disabled" , false);
      $('#txtProducto').prop( "disabled" , false);
      $('#txtStock').prop( "disabled" , false);
      $('#txtPCompra').prop( "disabled" , false);
      $('#txtPVenta').prop( "disabled" , false);
      $('#txtPVentaM').prop( "disabled" , false);
      $('#txtPVenta3').prop( "disabled" , false);
      $('#txtSMin').prop( "disabled" , false);
      $('#cbCategoria').prop( "disabled" , false);
      $('#cbMarca').prop( "disabled" , false);
      $('#cbPresentacion').prop( "disabled" , false);
      $('#chkEstado').prop( "disabled" , true);
      $('#chkPerece').prop( "disabled" , false);
      $('#chkAplicaIva').prop( "disabled" , false);
      $('#chkInven').prop( "disabled" , false);


      $('#btnEditar').hide();
      $('#btnGuardar').show();
      limpiarform();

      modal.find('.title-form').text('Ingresar Producto');
     }else if(action=='editar') {

      $('#modal_iconified').modal('show');

      $('#txtProceso').val('Edicion');
      $('#txtID').val(idproducto);
      $('#txtCodigo').val(codigo_interno);
      $('#txtCodigoBarra').val(codigo_barra);
      $('#txtProducto').val(nombre_producto);
      $('#txtStock').val(stock);
      $('#txtPCompra').val(precio_compra);
      $('#txtPVenta').val(precio_venta);
      $('#txtPVentaM').val(precio_venta_mayoreo);
      $('#txtPVenta3').val(precio_venta_3);
      $('#txtSMin').val(stock_min);
      $("#cbCategoria").val(idcategoria).trigger("change");
      $("#cbMarca").val(idmarca).trigger("change");
      $("#cbPresentacion").val(idpresentacion).trigger("change");

      if (estado == '1')
        {
          $("#chkEstado").val(true);
          setSwitchery(mySwitch, true);
          document.getElementById("chkEstado").checked = true;
          document.getElementById("lblchk").innerHTML = 'VIGENTE';
        }else {
          $("#chkEstado").val(false);
          setSwitchery(mySwitch, false);
          document.getElementById("chkEstado").checked = false;
          document.getElementById("lblchk").innerHTML = 'DESCONTINUADO';
        }

       if (perecedero == '1')
        {
          $("#chkPerece").val(true);
          setSwitchery(mySwitch2, true);
          document.getElementById("chkPerece").checked = true;
          document.getElementById("lblchk-p").innerHTML = 'PERECEDERO';
        }else {
          $("#chkPerece").val(false);
          setSwitchery(mySwitch2, false);
          document.getElementById("chkPerece").checked = false;
          document.getElementById("lblchk-p").innerHTML = 'NO PERECEDERO';
        }

        setSwitchery(mySwitch3, exento != '1');
        document.getElementById("chkAplicaIva").checked = exento != '1';

        if (inventariable == '1')
        {
          $("#chkInven").val(true);
          setSwitchery(mySwitch4, true);
          document.getElementById("chkInven").checked = true;
          document.getElementById("lblchk-i").innerHTML = 'INVENTARIABLE';
        }else {
          $("#chkInven").val(false);
          setSwitchery(mySwitch4, false);
          document.getElementById("chkInven").checked = false;
          document.getElementById("lblchk-i").innerHTML = 'NO INVENTARIABLE';
        }

      $('#txtCodigo').prop( "disabled" , false);
      $('#txtCodigoBarra').prop( "disabled" , false);
      $('#txtProducto').prop( "disabled" , false);
      $('#txtStock').prop( "disabled" , true);
      $('#txtPCompra').prop( "disabled" , false);
      $('#txtPVenta').prop( "disabled" , false);
      $('#txtPVentaM').prop( "disabled" , false);
      $('#txtPVenta3').prop( "disabled" , false);
      $('#txtSMin').prop( "disabled" , false);
      $('#cbCategoria').prop( "disabled" , false);
      $('#cbMarca').prop( "disabled" , false);
      $('#cbPresentacion').prop( "disabled" , false);
      $('#chkEstado').prop( "disabled" , false);
      $('#chkPerece').prop( "disabled" , false);
      $('#chkAplicaIva').prop( "disabled" , false);
      $('#chkInven').prop( "disabled" , false);


      $('#btnEditar').show();
      $('#btnGuardar').hide();

      modal.find('.title-form').text('Actualizar Producto');
     } else if(action=='ver'){
      $('#txtProceso').val('');
      $('#txtID').val(idproducto);
      $('#txtCodigo').val(codigo_interno);
      $('#txtCodigoBarra').val(codigo_barra);
      $('#txtProducto').val(nombre_producto);
      $('#txtStock').val(stock);
      $('#txtPCompra').val(precio_compra);
      $('#txtPVenta').val(precio_venta);
      $('#txtPVentaM').val(precio_venta_mayoreo);
      $('#txtPVenta3').val(precio_venta_3);
      $('#txtSMin').val(stock_min);
      $("#cbCategoria").val(idcategoria).trigger("change");
      $("#cbMarca").val(idmarca).trigger("change");
      $("#cbPresentacion").val(idpresentacion).trigger("change");

      if (estado == '1')
        {
          $("#chkEstado").val(true);
          setSwitchery(mySwitch, true);
          document.getElementById("chkEstado").checked = true;
          document.getElementById("lblchk").innerHTML = 'VIGENTE';
        }else {
          $("#chkEstado").val(false);
          setSwitchery(mySwitch, false);
          document.getElementById("chkEstado").checked = false;
          document.getElementById("lblchk").innerHTML = 'DESCONTINUADO';
        }

       if (perecedero == '1')
        {
          $("#chkPerece").val(true);
          setSwitchery(mySwitch2, true);
          document.getElementById("chkPerece").checked = true;
          document.getElementById("lblchk-p").innerHTML = 'PERECEDERO';
        }else {
          $("#chkPerece").val(false);
          setSwitchery(mySwitch2, false);
          document.getElementById("chkPerece").checked = false;
          document.getElementById("lblchk-p").innerHTML = 'NO PERECEDERO';
        }

        setSwitchery(mySwitch3, exento != '1');
        document.getElementById("chkAplicaIva").checked = exento != '1';

        if (inventariable == '1')
        {
          $("#chkInven").val(true);
          setSwitchery(mySwitch4, true);
          document.getElementById("chkInven").checked = true;
          document.getElementById("lblchk-i").innerHTML = 'INVENTARIABLE';
        }else {
          $("#chkInven").val(false);
          setSwitchery(mySwitch4, false);
          document.getElementById("chkInven").checked = false;
          document.getElementById("lblchk-i").innerHTML = 'NO INVENTARIABLE';
        }


      $('#txtCodigo').prop( "disabled" , true);
      $('#txtCodigoBarra').prop( "disabled" , true);
      $('#txtProducto').prop( "disabled" , true);
      $('#txtStock').prop( "disabled" , true);
      $('#txtPCompra').prop( "disabled" , true);
      $('#txtPVenta').prop( "disabled" , true);
      $('#txtPVentaM').prop( "disabled" , true);
      $('#txtPVenta3').prop( "disabled" , true);
      $('#txtSMin').prop( "disabled" , true);
      $('#cbCategoria').prop( "disabled" , true);
      $('#cbMarca').prop( "disabled" , true);
      $('#cbPresentacion').prop( "disabled" , true);
      $('#chkEstado').prop( "disabled" , true);
      $('#chkPerece').prop( "disabled" , true);
      $('#chkAplicaIva').prop( "disabled" , true);
      $('#chkInven').prop( "disabled" , true);


      $('#btnEditar').hide();
      $('#btnGuardar').hide();

      modal.find('.title-form').text('Ver Producto');
     }

  });

}

function enviar_frm()
{
  var urlprocess = 'web/ajax/ajxproducto.php';
  var proceso = $("#txtProceso").val();
  var id = $("#txtID").val();
  var codigo_barra =$("#txtCodigoBarra").val();
  var nombre_producto =$("#txtProducto").val();
  var precio_compra  =$("#txtPCompra").val();
  var precio_venta =$("#txtPVenta").val();
  var precio_venta_mayoreo  =$("#txtPVentaM").val();
  var precio_venta_3  =$("#txtPVenta3").val();
  var stock = $("#txtStock").val();
  var stock_min =$("#txtSMin").val();
  var idcategoria  =$("#cbCategoria").val();
  var idmarca  =$("#cbMarca").val();
  var idpresentacion  =$("#cbPresentacion").val();
  var estado = $('#chkEstado').is(':checked') ? 1 : 0;
  // La interfaz pregunta si aplica IVA; la base conserva el campo inverso `exento`.
  var exento = $('#chkAplicaIva').is(':checked') ? 0 : 1;
  var perecedero = $('#chkPerece').is(':checked') ? 1 : 0;
  var inventariable = $('#chkInven').is(':checked') ? 1 : 0;

  if (idmarca == null)
  {
    idmarca = '';
  }

  var dataString='proceso='+proceso+'&id='+id+'&codigo_barra='+codigo_barra+'&nombre_producto='+nombre_producto+'&precio_compra='+precio_compra;
  dataString+='&precio_venta='+precio_venta+'&precio_venta_mayoreo='+precio_venta_mayoreo+'&precio_venta_3='+precio_venta_3+'&stock='+stock+'&stock_min='+stock_min+'&idcategoria='+idcategoria;
  dataString+='&idmarca='+idmarca+'&idpresentacion='+idpresentacion+'&estado='+estado+'&exento='+exento+'&inventariable='+inventariable+'&perecedero='+perecedero;

  $.ajax({
     type:'POST',
     url:urlprocess,
     data: dataString,
     dataType: 'json',
     success: function(data){

        if(data=="Validado"){

             if(proceso=="Registro"){

              swal({
                  title: "Exito!",
                  text: "Producto registrado",
                  confirmButtonColor: "#66BB6A",
                  type: "success"
              });

              $('#modal_iconified').modal('toggle');

              window.productTable.ajax.reload(null, false);
              limpiarform();

              } else if(proceso == "Edicion") {


                  swal({
                      title: "Exito!",
                      text: "Producto modificado",
                      confirmButtonColor: "#2196F3",
                      type: "info"
                  });
                   $('#modal_iconified').modal('toggle');
                  window.productTable.ajax.reload(null, false);

              }

        } else if (data=="Duplicado"){

           swal({
                  title: "Ops!",
                  text: "El dato que ingresaste ya existe",
                  confirmButtonColor: "#EF5350",
                  type: "warning"
           });


        } else if(data =="Error"){

               swal({
                title: "Lo sentimos...",
                text: "No procesamos bien tus datos!",
                confirmButtonColor: "#EF5350",
                type: "error"
            });
        }

     },error: function() {

         swal({
            title: "Lo sentimos...",
            text: "Algo sucedio mal!",
            confirmButtonColor: "#EF5350",
            type: "error"
        });


     }

  });

}

function cargarDiv(div,url)
{
      $(div).load(url);
}

function Print_Report(Criterio)
{

  if(Criterio == 'Activos')
  {
       window.open('reportes/Productos_Activos.php',
      'win2',
      'status=yes,toolbar=yes,scrollbars=yes,titlebar=yes,menubar=yes,'+
      'resizable=yes,width=800,height=800,directories=no,location=no'+
      'fullscreen=yes');

  } else if (Criterio == 'Inactivos') {

       window.open('reportes/Productos_Inactivos.php',
      'win2',
      'status=yes,toolbar=yes,scrollbars=yes,titlebar=yes,menubar=yes,'+
      'resizable=yes,width=600,height=600,directories=no,location=no'+
      'fullscreen=yes');

  } else if (Criterio == 'Agotados') {

       window.open('reportes/Productos_Agotados.php',
      'win2',
      'status=yes,toolbar=yes,scrollbars=yes,titlebar=yes,menubar=yes,'+
      'resizable=yes,width=600,height=600,directories=no,location=no'+
      'fullscreen=yes');

  } else if (Criterio == 'Vigentes'){

       window.open('reportes/Productos_Vigentes.php',
      'win2',
      'status=yes,toolbar=yes,scrollbars=yes,titlebar=yes,menubar=yes,'+
      'resizable=yes,width=600,height=600,directories=no,location=no'+
      'fullscreen=yes');
  }



}

function Imprimir_Barra(){

      var id = $("#txtIDP").val();
      var cant = $("#txtCant").val();
      var ancho = $("#txtAncho").val();
      var alto = $("#txtAlto").val();

      window.open('reportes/Print_Barras.php?ref='+btoa(id)+'&ancho='+ancho+'&alto='+alto+'&cant='+cant,
      'win2',
      'status=yes,toolbar=yes,scrollbars=yes,titlebar=yes,menubar=yes,'+
      'resizable=yes,width=900,height=600,directories=no,location=no'+
      'fullscreen=yes');
}
