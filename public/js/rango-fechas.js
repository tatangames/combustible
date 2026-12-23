// Llena #fecha-desde y #fecha-hasta con un rango rápido (hoy, mes, mesAnterior, anio)
function rangoRapido(tipo) {
    var hoy = new Date(), desde, hasta;
    var iso = function (d) { var x = new Date(d); x.setMinutes(x.getMinutes() - x.getTimezoneOffset()); return x.toISOString().slice(0, 10); };
    if (tipo === 'hoy') { desde = hasta = hoy; }
    else if (tipo === 'mes') { desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1); hasta = hoy; }
    else if (tipo === 'mesAnterior') { desde = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1); hasta = new Date(hoy.getFullYear(), hoy.getMonth(), 0); }
    else { desde = new Date(hoy.getFullYear(), 0, 1); hasta = hoy; }
    $('#fecha-desde').val(iso(desde));
    $('#fecha-hasta').val(iso(hasta));
}

// Valida el rango de fechas; devuelve true si está bien
function validarRango() {
    var desde = $('#fecha-desde').val(), hasta = $('#fecha-hasta').val();
    if (desde === '') { toastr.error('Fecha desde es requerida'); return false; }
    if (hasta === '') { toastr.error('Fecha hasta es requerida'); return false; }
    if (hasta < desde) { toastr.error('La fecha hasta no puede ser menor que la fecha desde'); return false; }
    return true;
}
