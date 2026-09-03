$(function () {
  $('#frmFel').on('submit', function (event) {
    event.preventDefault();
    var $button = $('#btnGuardarFel');
    $button.prop('disabled', true);
    $.ajax({
      type: 'POST',
      url: 'web/ajax/ajxfel.php',
      data: $(this).serialize(),
      dataType: 'json'
    }).done(function (data) {
      if (data && data.status === 'success') {
        swal('Configuración guardada', data.message, 'success');
        setTimeout(function () { window.location.reload(); }, 900);
      } else {
        $button.prop('disabled', false);
        swal('No se pudo guardar', data.message || 'Revise los datos', 'error');
      }
    }).fail(function (xhr) {
      $button.prop('disabled', false);
      var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Error procesando la configuración';
      swal('No se pudo guardar', message, 'error');
    });
  });
});

