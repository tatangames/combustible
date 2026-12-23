<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\Login\LoginController;
use App\Http\Controllers\Controles\ControlController;
use App\Http\Controllers\Admin\Perfil\PerfilController;
use App\Http\Controllers\Admin\Roles\PermisoController;
use App\Http\Controllers\Admin\Roles\RolesController;
use App\Http\Controllers\Admin\Factura\FacturaController;
use App\Http\Controllers\Admin\Factura\ReportesController;
use App\Http\Controllers\Admin\Equipo\EquipoController;
use App\Http\Controllers\Admin\FacturaV2\FacturaV2Controller;
use App\Http\Controllers\Admin\FacturaV2\ReporteV2Controller;
use App\Http\Controllers\Admin\Fondos\FondosController;
use App\Http\Controllers\Admin\Equipo\ContratoController;
use App\Http\Controllers\Admin\Dashboard\DashboarController;


Route::get('/', [LoginController::class,'index'])->name('login');

Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('admin.logout');

// --- RECUPERAR CONTRASEÑA ---
Route::get('/recuperar-clave', [LoginController::class, 'vistaRecuperar'])->name('password.request');
Route::post('/recuperar-clave', [LoginController::class, 'enviarEnlace'])->name('password.email')->middleware('throttle:6,1');
Route::get('/restablecer-clave/{token}', [LoginController::class, 'vistaRestablecer'])->name('password.reset');
Route::post('/restablecer-clave', [LoginController::class, 'restablecer'])->name('password.update')->middleware('throttle:6,1');

// --- CONTROL WEB ---
Route::get('/panel', [ControlController::class,'indexRedireccionamiento'])->name('admin.panel');

// --- ROLES ---
Route::get('/admin/roles/index', [RolesController::class,'index'])->name('admin.roles.index');
Route::get('/admin/roles/tabla', [RolesController::class,'tablaRoles']);
Route::get('/admin/roles/lista/permisos/{id}', [RolesController::class,'vistaPermisos']);
Route::get('/admin/roles/permisos/tabla/{id}', [RolesController::class,'tablaRolesPermisos']);
Route::post('/admin/roles/permiso/borrar', [RolesController::class, 'borrarPermiso']);
Route::post('/admin/roles/permiso/agregar', [RolesController::class, 'agregarPermiso']);
Route::get('/admin/roles/permisos/lista', [RolesController::class,'listaTodosPermisos']);
Route::get('/admin/roles/permisos-todos/tabla', [RolesController::class,'tablaTodosPermisos']);
Route::post('/admin/roles/borrar-global', [RolesController::class, 'borrarRolGlobal']);

// --- PERMISOS ---
Route::get('/admin/permisos/index', [PermisoController::class,'index'])->name('admin.permisos.index');
Route::get('/admin/permisos/tabla', [PermisoController::class,'tablaUsuarios']);
Route::post('/admin/permisos/nuevo-usuario', [PermisoController::class, 'nuevoUsuario']);
Route::post('/admin/permisos/info-usuario', [PermisoController::class, 'infoUsuario']);
Route::post('/admin/permisos/editar-usuario', [PermisoController::class, 'editarUsuario']);
Route::post('/admin/permisos/borrar-usuario', [PermisoController::class, 'borrarUsuario']);
Route::post('/admin/permisos/nuevo-rol', [PermisoController::class, 'nuevoRol']);
Route::post('/admin/permisos/extra-nuevo', [PermisoController::class, 'nuevoPermisoExtra']);
Route::post('/admin/permisos/extra-borrar', [PermisoController::class, 'borrarPermisoGlobal']);

// --- SIN PERMISOS VISTA 403 ---
Route::get('sin-permisos', [ControlController::class,'indexSinPermiso'])->name('no.permisos.index');

// --- PERFIL ---
Route::get('/admin/editar-perfil/index', [PerfilController::class,'indexEditarPerfil'])->name('admin.perfil');
Route::post('/admin/editar-perfil/actualizar', [PerfilController::class, 'editarUsuario']);
Route::post('/admin/editar-perfil/correo', [PerfilController::class, 'editarCorreo']);





// EQUIPO
Route::get('/admin/equipo/index', [EquipoController::class,'indexEquipo'])->name('admin.equipos.index');
Route::get('/admin/equipo/tabla', [EquipoController::class, 'tablaEquipo']);
Route::post('/admin/equipo/nuevo', [EquipoController::class, 'nuevoEquipo']);
Route::post('/admin/equipo/informacion', [EquipoController::class, 'informacionEquipo']);
Route::post('/admin/equipo/editar', [EquipoController::class, 'actualizarEquipo']);
Route::post('/admin/equipo/borrar', [EquipoController::class, 'borrarEquipo']);


// REGISTRAR FACTURACION
Route::get('/admin/facturav2/index', [FacturaV2Controller::class,'indexFactura'])->name('admin.facturav2.index');
Route::post('/admin/facturav2/nuevo', [FacturaV2Controller::class, 'nuevoFactura']);
Route::get('/admin/facturav2/saldo-contrato', [FacturaV2Controller::class, 'saldoContratoVigente']);


// TABLA FACTURACION
Route::get('/admin/facturav2/listado/index', [FacturaV2Controller::class,'indexFacturacion'])->name('admin.facturav2.listado.index');

Route::get('/admin/facturav2/listado/tabla', [FacturaV2Controller::class, 'tablaFacturacion']);
Route::get('/admin/facturav2/listado/datos', [FacturaV2Controller::class, 'datosFacturacion']);
Route::get('/admin/facturav2/listado/pdf', [FacturaV2Controller::class, 'pdfFacturacion']);
Route::get('/admin/facturav2/listado/excel', [FacturaV2Controller::class, 'excelFacturacion']);


Route::post('/admin/facturav2/informacion', [FacturaV2Controller::class, 'informacionFactura']);

Route::post('/admin/facturav2/actualizar', [FacturaV2Controller::class, 'actualizarFactura']);
Route::post('/admin/facturav2/borrar', [FacturaV2Controller::class, 'borrarFactura']);


// REPORTES EQUIPOS
//Para consolidado
Route::get('/admin/reportev2/consolidado/index', [ReporteV2Controller::class,'vistaReporteConsolidado'])->name('admin.reporte.equipos.consolidado');
Route::get('/admin/reportev2/generar/equipos/consolidado/{desde}/{hasta}/{equipo}/{distrito}/{fondo}', [ReporteV2Controller::class,'reporteEquipoConsolidado']);
Route::get('/admin/reportev2/excel/equipos/consolidado/{desde}/{hasta}/{equipo}/{distrito}/{fondo}', [ReporteV2Controller::class,'reporteEquipoConsolidadoExcel']);





//Para no consolidado
Route::get('/admin/reportev2/fechas/index', [ReporteV2Controller::class,'vistaReporteFechas'])->name('admin.reporte.facturacion.equipos');
Route::get('/admin/reportev2/generar/equipos/{desde}/{hasta}/{equipo}/{distrito}/{fondo}/{lugarllenado}',
    [ReporteV2Controller::class, 'reporteEquipoFechaPDF']);
Route::get('/admin/reportev2/excel/equipos/{desde}/{hasta}/{equipo}/{distrito}/{fondo}/{lugarllenado}',
    [ReporteV2Controller::class, 'reporteEquipoFechaExcel']);



// REPORTE FACTURA
Route::get('/admin/reportev2/factura/index', [ReporteV2Controller::class,'vistaReporteFactura'])->name('admin.reporte.facturacion.factura');
Route::get('/admin/reportev2/pdf/factura/{numfactura}/{iddistrito}/{idfondo}/{anio}/{idlugarllenado}',
    [ReporteV2Controller::class, 'reporteFacturaPDF']);
Route::get('/admin/reportev2/excel/factura/{numfactura}/{iddistrito}/{idfondo}/{anio}/{idlugarllenado}',
    [ReporteV2Controller::class, 'reporteFacturaExcel']);



// REPORTE DE CONTRATO
Route::get('/admin/reportev2/contrato/index', [ReporteV2Controller::class,'vistaReporteContrato'])->name('admin.reporte.contrato');
Route::get('/admin/reportev2/contrato/info/{desde}/{hasta}/{idcontrato}/{iddistrito}', [ReporteV2Controller::class,'reporteContratoDistrito']);
Route::get('/admin/reportev2/contrato/infotodos/{desde}/{hasta}/{idcontrato}', [ReporteV2Controller::class,'reporteContratoDistritoTodos']);

// REPORTE DE RENDIMIENTO
Route::get('/admin/reporte/rendimiento/index', [ReporteV2Controller::class,'vistaReporteRendimiento'])->name('admin.reporte.rendimiento');
Route::get('/admin/reporte/pdf/rendimiento/{desde}/{hasta}/{equipo}', [ReporteV2Controller::class,'generarPdfReporteRendimiento']);
Route::get('/admin/reporte/excel/rendimiento/{desde}/{hasta}/{equipo}', [ReporteV2Controller::class,'generarExcelReporteRendimiento']);


// REPORTE DE CONTRATO PERO ALCALDIA SANTA ANA NORTE - modificado 17/03/26
Route::get('/admin/reportev3/contrato/{desde}/{hasta}/{idcontrato}/{iddistrito}', [ReporteV2Controller::class,'reporteContratoDistritoSantaAnaNorte']);
Route::get('/admin/reportev3/contrato/actageneral/{desde}/{hasta}', [ReporteV2Controller::class,'reporteContratoDistritoTodosSantaAnaNorte']);


// REPORTE DE CONTRATO PERO ALCALDIA SANTA ANA NORTE - modificado 17/03/26
Route::get('/admin/reportev4/contrato/{desde}/{hasta}/{idcontrato}/{iddistrito}', [ReporteV2Controller::class,'reporteContratoDistritoSantaAnaNorteV4']);
Route::get('/admin/reportev4/contrato/actageneral/{desde}/{hasta}/{idcontrato?}', [ReporteV2Controller::class,'reporteContratoDistritoTodosSantaAnaNorteV4']);
Route::get('/admin/reportev4/contrato/excel/{desde}/{hasta}/{idcontrato}/{iddistrito}', [ReporteV2Controller::class,'excelActaRecepcionV4']);









//***************************************************************

// TIPO DE FONDOS
Route::get('/admin/fondos/index', [FondosController::class,'indexTipoFondos'])->name('admin.fondos.index');
Route::get('/admin/fondos/tabla', [FondosController::class, 'tablaTipoFondos']);
Route::post('/admin/fondos/nuevo', [FondosController::class, 'nuevoTipoFondos']);
Route::post('/admin/fondos/informacion', [FondosController::class, 'informacionTipoFondos']);
Route::post('/admin/fondos/editar', [FondosController::class, 'actualizarTipoFondos']);
Route::post('/admin/fondos/borrar', [FondosController::class, 'borrarTipoFondos']);

// DISTRITO
Route::get('/admin/distrito/index', [FondosController::class,'indexDistritos'])->name('admin.distritos.index');
Route::get('/admin/distrito/tabla', [FondosController::class, 'tablaDistritos']);
Route::post('/admin/distrito/nuevo', [FondosController::class, 'nuevoDistritos']);
Route::post('/admin/distrito/informacion', [FondosController::class, 'informacionDistritos']);
Route::post('/admin/distrito/editar', [FondosController::class, 'actualizarDistritos']);
Route::post('/admin/distrito/borrar', [FondosController::class, 'borrarDistritos']);


// --- CONTRATOS ---
Route::get('/admin/contratos/index', [ContratoController::class,'indexContrato'])->name('admin.contratos.index');
Route::get('/admin/contratos/tabla', [ContratoController::class, 'tablaContrato']);
Route::post('/admin/contratos/nuevo', [ContratoController::class, 'nuevoContrato']);
Route::post('/admin/contratos/informacion', [ContratoController::class, 'informacionContrato']);
Route::post('/admin/contratos/editar', [ContratoController::class, 'editarContrato']);
Route::post('/admin/contratos/borrar', [ContratoController::class, 'borrarContrato']);
Route::post('/admin/contratos/vigente', [ContratoController::class, 'marcarVigente']);

// * DETALLE
Route::get('/admin/contratos/detalle/index/{id}', [ContratoController::class,'indexContratoDetalle']);
Route::get('/admin/contratos/detalle/tabla/{id}', [ContratoController::class, 'tablaContratoDetalle']);
Route::post('/admin/contratos/detalle/nuevo', [ContratoController::class, 'nuevoContratoDetalle']);
Route::post('/admin/contratos/detalle/borrar', [ContratoController::class, 'borrarContratoDetalle']);
Route::post('/admin/contratos/detalle/informacion', [ContratoController::class, 'informacionContratoDetalle']);
Route::post('/admin/contratos/detalle/editar', [ContratoController::class, 'editarContratoDetalle']);
Route::post('/admin/contratos/aumento/nuevo', [ContratoController::class, 'nuevoAumento']);
Route::post('/admin/contratos/aumento/borrar', [ContratoController::class, 'borrarAumento']);



// * DASHBOARD
Route::get('/admin/dashboard/index', [DashboarController::class, 'indexDashboard'])->name('admin.dashboard.index');
Route::post('/admin/dashboard/info', [DashboarController::class, 'infoConsumoContrato']);




















//******************** PARTE DEL SISTEMA ANTERIOR ***************************************


// FACTURA
Route::get('/admin/factura/index', [FacturaController::class,'indexFactura'])->name('admin.factura.index');
Route::get('/admin/factura/tabla', [FacturaController::class, 'tablaFactura']);
Route::get('/admin/factura/tabla/tipo/{valor}', [FacturaController::class, 'tablaFacturaTodos']);
Route::post('/admin/factura/informacion', [FacturaController::class, 'informacionFactura']);
Route::post('/admin/factura/actualizar', [FacturaController::class, 'actualizarFactura']);
Route::post('/admin/factura/borrar', [FacturaController::class, 'borrarFactura']);


// REGISTRO NUEVA FACTURA
Route::get('/admin/nuevafactura/index', [FacturaController::class,'indexNuevaFactura'])->name('admin.nuevafactura.index');
Route::post('/admin/nuevafactura/nuevo', [FacturaController::class,'nuevaFactura']);

// CAMBIO DE NOMBRE PARA REPORTES
Route::get('/admin/cambio/nombres/index', [ReportesController::class,'indexCambioNombre'])->name('admin.nombres.index');
Route::post('/admin/cambio/nombres/actualizar', [ReportesController::class,'actualizarBloqueNombre']);


// REPORTE - POR FECHAS
Route::get('/admin/reportev1/fechas/index', [ReportesController::class,'vistaReporteFechas'])->name('admin.reporte.fechas.index');
Route::get('/admin/reportev1/generar/fecha/{desde}/{hasta}/{factura}', [ReportesController::class,'reporteFacturaFecha']);

// REPORTE - POR EQUIPOS
Route::get('/admin/reportev1/equipos/index', [ReportesController::class,'vistaReporteEquipos'])->name('admin.reporte.equipos.index');
Route::get('/admin/reportev1/generar/equipos/{desde}/{hasta}/{texto}', [ReportesController::class,'reporteFacturaEquipos']);



