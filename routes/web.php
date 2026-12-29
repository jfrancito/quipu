<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ResumenCalidadController;
use App\Http\Controllers\AcopioPrecioZonaController;
use App\Http\Controllers\AcopioAnalisisPrecioCalidadController;
use App\Http\Controllers\AcopioPrecioUnitarioHumedoController;
use App\Http\Controllers\AcopioPromedioIHController;
use App\Http\Controllers\AcopioPrecioUnitarioSecoController;
use App\Http\Controllers\AcopioTendenciaController;
use App\Http\Controllers\AcopioResumenMsfController;
use App\Http\Controllers\AcopioDashboardController;
use App\Http\Controllers\VentasPorMesController;
use App\Http\Controllers\AsistenteInteligenteController;
use App\Http\Controllers\PrecioPromedioMesController;
use App\Http\Controllers\MargenAcumuladoController;
use App\Http\Controllers\MargenMarcaMercadoController;
use App\Http\Controllers\PrecioPromedioController;
use App\Http\Controllers\PrecioPromedioDiarioController;
use App\Http\Controllers\ResultadoProduccionController;
use App\Http\Controllers\CostoPromedioController;
use App\Http\Controllers\RendimientoPiladoResumenController;
use App\Http\Controllers\RendimientoPiladoDetalleController;
use App\Http\Controllers\ValidadCalidadController;
use App\Http\Controllers\ConsumoResultadoController;
use App\Http\Controllers\DetalleCostoController;
use App\Http\Controllers\VolumenProduccionCostoController;
use App\Http\Controllers\MargenMarcaController;
use App\Http\Controllers\PrecioCostoController;
use App\Http\Controllers\Margen01Controller;
use App\Http\Controllers\MargenProductoController;
use App\Http\Controllers\MargenPresentacionController;
use App\Http\Controllers\MargenClienteController;
use App\Http\Controllers\MargenJefeVentaController;
use App\Http\Controllers\ResumenMargenController;
use App\Http\Controllers\VentaMarcaMesBrutoController;
use App\Http\Controllers\VentaMarcaMesNetoController;
use App\Http\Controllers\CostoHistoricoController;
use App\Http\Controllers\PrecioNetoHistoricoController;
use App\Http\Controllers\MargenPacasController;
use App\Http\Controllers\ResumenGeneralNcController;
use App\Http\Controllers\IFamiliaInventarioController;
use App\Http\Controllers\ProductoTerminadoGeneralInventarioController;
use App\Http\Controllers\ProductoTerminadoTerceroInventarioController;
use App\Http\Controllers\CascaraInventarioController;
use App\Http\Controllers\GeneralInventarioController;
use App\Http\Controllers\AcPsInventarioController;


// Rutas para invitados (no autenticados)
Route::middleware(['guestaw'])->group(function () {
	Route::any('/', [UserController::class, 'actionLogin']);
	Route::any('/login', [UserController::class, 'actionLogin'])->name('login');
});

Route::get('/cerrarsession', [UserController::class, 'actionCerrarSesion']);

// Rutas para usuarios autenticados
Route::middleware(['authaw'])->group(function () {

	Route::get('/bienvenido', [UserController::class, 'actionBienvenido'])->name('bienvenido');

	//GESTION DE USUARIOS
	Route::any('/gestion-de-usuarios/{idopcion}', [UserController::class, 'actionListarUsuarios']);
	Route::any('/agregar-usuario/{idopcion}', [UserController::class, 'actionAgregarUsuario']);
	Route::any('/modificar-usuario/{idopcion}/{idusuario}', [UserController::class, 'actionModificarUsuario']);

	//GESTION DE ROLES
	Route::any('/gestion-de-roles/{idopcion}', [UserController::class, 'actionListarRoles']);
	Route::any('/agregar-rol/{idopcion}', [UserController::class, 'actionAgregarRol']);
	Route::any('/modificar-rol/{idopcion}/{idrol}', [UserController::class, 'actionModificarRol']);

	//GESTION DE PERMISOS
	Route::any('/gestion-de-permisos/{idopcion}', [UserController::class, 'actionListarPermisos']);
	Route::any('/ajax-listado-de-opciones', [UserController::class, 'actionAjaxListarOpciones']);
	Route::any('/ajax-activar-permisos', [UserController::class, 'actionAjaxActivarPermisos']);

	//RESUMEN CALIDAD
	Route::any('/gestion-de-resumen-calidad/{idopcion}', [ResumenCalidadController::class, 'actionListarResumenCalidad']);
	Route::any('/ajax-listado-resumen-calidad', [ResumenCalidadController::class, 'actionAjaxListarResumenCalidad']);
	Route::any('/ajax-filtros-dependientes-resumencalidad', [ResumenCalidadController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-resumen-mensual', [ResumenCalidadController::class, 'actionAjaxResumenMensual']);
	Route::any('/ajax-resumen-calidad-mensual', [ResumenCalidadController::class, 'actionAjaxResumenCalidadMensual']);
	Route::any('/ajax-exportar-detalle-resumen-calidad', [ResumenCalidadController::class, 'actionExportarDetalleResumenCalidad']);

	//DASHBOARD
	Route::any('/ajax-dashboard-metrics', [AcopioDashboardController::class, 'actionAjaxGetDashboardMetrics']);

	//TENDENCIA
	Route::any('/gestion-de-tendencia/{idopcion}', [AcopioTendenciaController::class, 'actionListarTendencia']);
	Route::any('/ajax-listado-tendencia', [AcopioTendenciaController::class, 'actionAjaxListarTendencia']);
	Route::any('/ajax-filtros-dependientes-tendencia', [AcopioTendenciaController::class, 'actionAjaxFiltrosDependientes']);
	//PRECIO ZONA
	Route::any('/gestion-de-precio-zona/{idopcion}', [AcopioPrecioZonaController::class, 'actionListarPrecioZona']);
	Route::any('/ajax-listado-precio-zona', [AcopioPrecioZonaController::class, 'actionAjaxListarPrecioZona']);
	Route::any('/ajax-filtros-dependientes-preciozona', [AcopioPrecioZonaController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-comparativo-precios-mensual', [AcopioPrecioZonaController::class, 'actionAjaxComparativoPreciosMensual']);
	Route::any('/ajax-exportar-detalle-precio-zona', [AcopioPrecioZonaController::class, 'actionExportarDetallePrecioZona']);

	//ANALISIS PRECIO CALIDAD
	Route::any('/gestion-de-analisis-precio-calidad/{idopcion}', [AcopioAnalisisPrecioCalidadController::class, 'actionListarAnalisisPrecioCalidad']);
	Route::any('/ajax-listado-analisis-precio-calidad', [AcopioAnalisisPrecioCalidadController::class, 'actionAjaxListarAnalisisPrecioCalidad']);
	Route::any('/ajax-filtros-dependientes-analisispreciocalidad', [AcopioAnalisisPrecioCalidadController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-analisis', [AcopioAnalisisPrecioCalidadController::class, 'actionExportarDetalleAnalisis']);

	//PRECIO UNITARIO HUMEDO
	Route::any('/gestion-de-precio-unitario-humedo/{idopcion}', [AcopioPrecioUnitarioHumedoController::class, 'actionListarPrecioUnitarioHumedo']);
	Route::any('/ajax-listado-precio-unitario-humedo', [AcopioPrecioUnitarioHumedoController::class, 'actionAjaxListarPrecioUnitarioHumedo']);
	Route::any('/ajax-filtros-dependientes-preciounitariohumedo', [AcopioPrecioUnitarioHumedoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-preciounitario-humedo', [AcopioPrecioUnitarioHumedoController::class, 'actionExportarDetallePrecioUnitario']);

	//PRECIO UNITARIO SECO
	Route::any('/gestion-de-precio-unitario-seco/{idopcion}', [AcopioPrecioUnitarioSecoController::class, 'actionListarPrecioUnitarioSeco']);
	Route::any('/ajax-listado-precio-unitario-seco', [AcopioPrecioUnitarioSecoController::class, 'actionAjaxListarPrecioUnitarioSeco']);
	Route::any('/ajax-filtros-dependientes-preciounitarioseco', [AcopioPrecioUnitarioSecoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-preciounitario-seco', [AcopioPrecioUnitarioSecoController::class, 'actionExportarDetallePrecioUnitarioSeco']);

	//PROMEDIO I-H
	Route::any('/gestion-de-promedio-i-h/{idopcion}', [AcopioPromedioIHController::class, 'actionListarPromedioIH']);

// ACOPIO - RESUMEN MSF (03 Resumen-MSF)
Route::any('/gestion-de-resumen-msf/{idopcion}', [AcopioResumenMsfController::class, 'actionListarResumenMsf']);
Route::any('/ajax-filtros-dependientes-resumen-msf', [AcopioResumenMsfController::class, 'actionAjaxFiltrosDependientes']);
Route::any('/ajax-listado-resumen-msf', [AcopioResumenMsfController::class, 'actionAjaxListarResumenMsf']);
Route::any('/ajax-exportar-detalle-resumen-msf', [AcopioResumenMsfController::class, 'actionExportarDetalleResumenMsf']);
	Route::any('/ajax-listado-promedio-i-h', [AcopioPromedioIHController::class, 'actionAjaxListarPromedioIH']);
	Route::any('/ajax-filtros-dependientes-promedioih', [AcopioPromedioIHController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-promedio-ih', [AcopioPromedioIHController::class, 'actionExportarDetallePromedioIH']);


	//VENTAS POR MES
	Route::any('/gestion-de-ventas-por-mes/{idopcion}', [VentasPorMesController::class, 'actionListarVentasPorMes']);
	Route::any('/ajax-listado-ventas-por-mes', [VentasPorMesController::class, 'actionAjaxListarVentasPorMes']);
	Route::any('/ajax-filtros-dependientes-ventasxmes', [VentasPorMesController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-ventas-por-mes', [VentasPorMesController::class, 'actionExportarDetalleVentasPorMes']);


	//PRECIO PROMEDIO POR MES
	Route::any('/gestion-de-precio-promedio-mes/{idopcion}', [PrecioPromedioMesController::class, 'actionListarPrecioPromedioMes']);
	Route::any('/ajax-listado-precio-promedio-mes', [PrecioPromedioMesController::class, 'actionAjaxListarPrecioPromedioMes']);
	Route::any('/ajax-filtros-dependientes-preciopromediomes', [PrecioPromedioMesController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-precio-promedio-mes', [PrecioPromedioMesController::class, 'actionExportarDetallePrecioPromedioMes']);


	//PRECIO PROMEDIO POR DIA
	Route::any('/gestion-de-precio-promedio-diario/{idopcion}', [PrecioPromedioDiarioController::class, 'actionListarPrecioPromedioDiario']);
	Route::any('/ajax-listado-precio-promedio-diario', [PrecioPromedioDiarioController::class, 'actionAjaxListarPrecioPromedioDiario']);
	Route::any('/ajax-filtros-dependientes-preciopromediodiario', [PrecioPromedioDiarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-precio-promedio-diario', [PrecioPromedioDiarioController::class, 'actionExportarDetallePrecioPromedioDiario']);


	//PRECIO PROMEDIO 2
	Route::any('/gestion-de-precio-promedio-2/{idopcion}', [\App\Http\Controllers\PrecioPromedio2Controller::class, 'actionListarPrecioPromedio2']);
	Route::any('/ajax-listado-precio-promedio-2', [\App\Http\Controllers\PrecioPromedio2Controller::class, 'actionAjaxListarPrecioPromedio2']);
	Route::any('/ajax-filtros-dependientes-preciopromedio2', [\App\Http\Controllers\PrecioPromedio2Controller::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-exportar-detalle-precio-promedio-2', [\App\Http\Controllers\PrecioPromedio2Controller::class, 'actionExportarDetallePrecioPromedio2']);


	Route::any('/gestion-de-asistente-inteligente/{idopcion}', [AsistenteInteligenteController::class, 'actionListarAsistenteInteligente']);
	Route::post('/ajax-consultar-asistente-ventas', [AsistenteInteligenteController::class, 'actionAjaxConsultarAsistente']);
	Route::post('/ajax-listar-sesiones-chat', [AsistenteInteligenteController::class, 'actionAjaxListarSesiones']);
	Route::post('/ajax-cargar-sesion-chat', [AsistenteInteligenteController::class, 'actionAjaxCargarSesion']);
	Route::post('/ajax-filtros-chat', [AsistenteInteligenteController::class, 'actionAjaxFiltrosDisponibles']);
	Route::post('/ajax-alertas-chat', [AsistenteInteligenteController::class, 'actionAjaxAlertasProactivas']);
	Route::post('/ajax-autocomplete-chat', [AsistenteInteligenteController::class, 'actionAjaxAutocomplete']);
	Route::post('/ajax-chat-feedback', [AsistenteInteligenteController::class, 'actionAjaxFeedback']);
Route::post('/ajax-sincronizar-asistente-ventas', [AsistenteInteligenteController::class, 'actionAjaxSincronizarDatos']);


	//VENTAS COSTO MARGEN
	Route::any('/gestion-de-margen-acumulado/{idopcion}', [MargenAcumuladoController::class, 'actionListarMargenAcumulado']);
	Route::any('/ajax-filtros-dependientes-margenacumulado', [MargenAcumuladoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-acumulado', [MargenAcumuladoController::class, 'actionAjaxListarMargenAcumulado']);
	Route::any('/ajax-exportar-detalle-margen-acumulado', [MargenAcumuladoController::class, 'actionExportarDetalleMargenAcumulado']);

	// MARGEN MARCA MERCADO
	Route::any('/gestion-de-margen-marca-mercado-venta/{idopcion}', [MargenMarcaMercadoController::class, 'actionListarMargenMarcaMercado']);
	Route::any('/ajax-filtros-dependientes-margenmarcamercado', [MargenMarcaMercadoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-marca-mercado', [MargenMarcaMercadoController::class, 'actionAjaxListarMargenMarcaMercado']);
	Route::any('/ajax-exportar-detalle-margen-marca-mercado', [MargenMarcaMercadoController::class, 'actionExportarDetalleMargenMarcaMercado']);

	// MARGEN MARCA
	Route::any('/gestion-de-margen-marca-venta/{idopcion}', [MargenMarcaController::class, 'actionListarMargenMarca']);
	Route::any('/ajax-filtros-dependientes-margenmarca', [MargenMarcaController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-marca', [MargenMarcaController::class, 'actionAjaxListarMargenMarca']);
	Route::any('/ajax-exportar-detalle-margen-marca', [MargenMarcaController::class, 'actionExportarDetalleMargenMarca']);

	// PRECIO COSTO
	Route::any('/gestion-de-precio-costo-venta/{idopcion}', [PrecioCostoController::class, 'actionListarPrecioCosto']);
	Route::any('/ajax-filtros-dependientes-preciocosto', [PrecioCostoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-precio-costo', [PrecioCostoController::class, 'actionAjaxListarPrecioCosto']);
	Route::any('/ajax-exportar-detalle-precio-costo', [PrecioCostoController::class, 'actionExportarDetallePrecioCosto']);
	Route::any('/descargar-precio-costo-detalle', [PrecioCostoController::class, 'actionExportarDetallePrecioCosto']);

	// MARGEN 01
	Route::any('/gestion-de-margen-01-venta/{idopcion}', [Margen01Controller::class, 'actionListarMargen01']);
	Route::any('/ajax-filtros-dependientes-margen01', [Margen01Controller::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-01', [Margen01Controller::class, 'actionAjaxListarMargen01']);
	Route::any('/ajax-exportar-detalle-margen-01', [Margen01Controller::class, 'actionExportarDetalleMargen01']);
	Route::any('/descargar-margen-01-detalle', [Margen01Controller::class, 'actionExportarDetalleMargen01']);

	// MARGEN PRODUCTO
	Route::any('/gestion-de-margen-producto-venta/{idopcion}', [MargenProductoController::class, 'actionListarMargenProducto']);
	Route::any('/ajax-filtros-dependientes-margenproducto', [MargenProductoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-producto', [MargenProductoController::class, 'actionAjaxListarMargenProducto']);
	Route::any('/ajax-exportar-detalle-margen-producto', [MargenProductoController::class, 'actionExportarDetalleMargenProducto']);
	Route::any('/descargar-margen-producto-detalle', [MargenProductoController::class, 'actionExportarDetalleMargenProducto']);

	// MARGEN PRESENTACION
	Route::any('/gestion-de-margen-presentacion-venta/{idopcion}', [MargenPresentacionController::class, 'actionListarMargenPresentacion']);
	Route::any('/ajax-filtros-dependientes-margenpresentacion', [MargenPresentacionController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-presentacion', [MargenPresentacionController::class, 'actionAjaxListarMargenPresentacion']);
	Route::any('/ajax-exportar-detalle-margen-presentacion', [MargenPresentacionController::class, 'actionExportarDetalleMargenPresentacion']);
	Route::any('/descargar-margen-presentacion-detalle', [MargenPresentacionController::class, 'actionExportarDetalleMargenPresentacion']);

	// MARGEN CLIENTE
	Route::any('/gestion-de-margen-cliente-venta/{idopcion}', [MargenClienteController::class, 'actionListarMargenCliente']);
	Route::any('/ajax-filtros-dependientes-margencliente', [MargenClienteController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-cliente', [MargenClienteController::class, 'actionAjaxListarMargenCliente']);
	Route::any('/ajax-exportar-detalle-margen-cliente', [MargenClienteController::class, 'actionExportarDetalleMargenCliente']);
	Route::any('/descargar-margen-cliente-detalle', [MargenClienteController::class, 'actionExportarDetalleMargenCliente']);

	// MARGEN JEFE VENTA
	Route::any('/gestion-de-margen-jefe-venta-venta/{idopcion}', [MargenJefeVentaController::class, 'actionListarMargenJefeVenta']);
	Route::any('/ajax-filtros-dependientes-margenjefeventa', [MargenJefeVentaController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-jefe-venta', [MargenJefeVentaController::class, 'actionAjaxListarMargenJefeVenta']);
	Route::any('/ajax-exportar-detalle-margen-jefe-venta', [MargenJefeVentaController::class, 'actionExportarDetalleMargenJefeVenta']);
	Route::any('/descargar-margen-jefe-venta-detalle', [MargenJefeVentaController::class, 'actionExportarDetalleMargenJefeVenta']);

	// RESUMEN MARGEN
	Route::any('/gestion-de-resumen-margen-venta/{idopcion}', [ResumenMargenController::class, 'actionListarResumenMargen']);
	Route::any('/ajax-filtros-dependientes-resumenmargen', [ResumenMargenController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-resumen-margen', [ResumenMargenController::class, 'actionAjaxListarResumenMargen']);
	Route::any('/ajax-exportar-detalle-resumen-margen', [ResumenMargenController::class, 'actionExportarDetalleResumenMargen']);
	Route::any('/descargar-resumen-margen-detalle', [ResumenMargenController::class, 'actionExportarDetalleResumenMargen']);

	// VENTA MARCA MES BRUTO
	Route::any('/gestion-de-venta-marca-mes-bruto-venta/{idopcion}', [VentaMarcaMesBrutoController::class, 'actionListarVentaMarcaMesBruto']);
	Route::any('/ajax-filtros-dependientes-ventamarcamesbruto', [VentaMarcaMesBrutoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-venta-marca-mes-bruto', [VentaMarcaMesBrutoController::class, 'actionAjaxListarVentaMarcaMesBruto']);
	Route::any('/ajax-exportar-detalle-venta-marca-mes-bruto', [VentaMarcaMesBrutoController::class, 'actionExportarDetalleVentaMarcaMesBruto']);
	Route::any('/descargar-venta-marca-mes-bruto-detalle', [VentaMarcaMesBrutoController::class, 'actionExportarDetalleVentaMarcaMesBruto']);

	// VENTA MARCA MES NETO
	Route::any('/gestion-de-venta-marca-mes-neto-venta/{idopcion}', [VentaMarcaMesNetoController::class, 'actionListarVentaMarcaMesNeto']);
	Route::any('/ajax-filtros-dependientes-ventamarcamesneto', [VentaMarcaMesNetoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-venta-marca-mes-neto', [VentaMarcaMesNetoController::class, 'actionAjaxListarVentaMarcaMesNeto']);
	Route::any('/ajax-exportar-detalle-venta-marca-mes-neto', [VentaMarcaMesNetoController::class, 'actionExportarDetalleVentaMarcaMesNeto']);
	Route::any('/descargar-venta-marca-mes-neto-detalle', [VentaMarcaMesNetoController::class, 'actionExportarDetalleVentaMarcaMesNeto']);

	// CONTROL / COSTO HISTORICO
	Route::any('/gestion-de-control-historico-venta/{idopcion}', [CostoHistoricoController::class, 'actionListarCostoHistorico']);
	Route::any('/ajax-filtros-dependientes-costohistorico', [CostoHistoricoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-costo-historico', [CostoHistoricoController::class, 'actionAjaxListarCostoHistorico']);
	Route::any('/ajax-exportar-detalle-costo-historico', [CostoHistoricoController::class, 'actionExportarDetalleCostoHistorico']);
	Route::any('/descargar-costo-historico-detalle', [CostoHistoricoController::class, 'actionExportarDetalleCostoHistorico']);

	// PRECIO NETO HISTORICO
	Route::any('/gestion-de-precio-neto-historico-venta/{idopcion}', [PrecioNetoHistoricoController::class, 'actionListarPrecioNetoHistorico']);
	Route::any('/ajax-filtros-dependientes-precionetohistorico', [PrecioNetoHistoricoController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-precio-neto-historico', [PrecioNetoHistoricoController::class, 'actionAjaxListarPrecioNetoHistorico']);
	Route::any('/ajax-exportar-detalle-precio-neto-historico', [PrecioNetoHistoricoController::class, 'actionExportarDetallePrecioNetoHistorico']);
	Route::any('/descargar-precio-neto-historico-detalle', [PrecioNetoHistoricoController::class, 'actionExportarDetallePrecioNetoHistorico']);

	// MARGEN PACAS
	Route::any('/gestion-de-margen-pacas-venta/{idopcion}', [MargenPacasController::class, 'actionListarMargenPacas']);
	Route::any('/ajax-filtros-dependientes-margenpacas', [MargenPacasController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-margen-pacas', [MargenPacasController::class, 'actionAjaxListarMargenPacas']);
	Route::any('/ajax-exportar-detalle-margen-pacas', [MargenPacasController::class, 'actionExportarDetalleMargenPacas']);
	Route::any('/descargar-margen-pacas-detalle', [MargenPacasController::class, 'actionExportarDetalleMargenPacas']);

	// PRECIO PROMEDIO
	Route::any('/gestion-de-precio-promedio-venta/{idopcion}', [PrecioPromedioController::class, 'actionListarPrecioPromedio']);
	Route::any('/ajax-filtros-dependientes-preciopromedio', [PrecioPromedioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-precio-promedio', [PrecioPromedioController::class, 'actionAjaxListarPrecioPromedio']);
	Route::any('/ajax-exportar-detalle-precio-promedio', [PrecioPromedioController::class, 'actionExportarDetallePrecioPromedio']);

	// RESUMEN GENERAL NOTAS DE CREDITO
	Route::any('/gestion-de-resumen-general-nc/{idopcion}', [ResumenGeneralNcController::class, 'actionListarResumenGeneralNc']);
	Route::any('/ajax-filtros-dependientes-resumengeneralnc', [ResumenGeneralNcController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-resumen-general-nc', [ResumenGeneralNcController::class, 'actionAjaxListarResumenGeneralNc']);
	Route::any('/ajax-exportar-detalle-resumen-general-nc', [ResumenGeneralNcController::class, 'actionExportarDetalleResumenGeneralNc']);
	Route::any('/descargar-resumen-general-nc-detalle', [ResumenGeneralNcController::class, 'actionExportarDetalleResumenGeneralNc']);
	Route::any('/exportar-detalle-resumen-general-nc', [ResumenGeneralNcController::class, 'actionExportarDetalleResumenGeneralNc']);

	//RESULTADO PRODUCCION
	Route::any('/gestion-de-resultado-produccion/{idopcion}', [ResultadoProduccionController::class, 'actionListarResultadoProduccion']);
	Route::any('/ajax-listado-resultado-produccion', [ResultadoProduccionController::class, 'actionAjaxListarResultadoProduccion']);
	Route::any('/ajax-listado-resultado-ingresos', [ResultadoProduccionController::class, 'actionAjaxListarResultadoIngresos']);
	Route::any('/ajax-meses-produccion', [ResultadoProduccionController::class, 'actionAjaxMesesProduccion']);
	Route::any('/ajax-filtros-dependientes-produccion', [ResultadoProduccionController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-detalle-produccion', [ResultadoProduccionController::class, 'actionAjaxDetalleProduccion']);
	Route::any('/ajax-detalle-ingresos', [ResultadoProduccionController::class, 'actionAjaxDetalleIngresos']);

	// GESTION DE COSTO PROMEDIO
	Route::any('/gestion-de-costo-promedio/{idopcion}', [CostoPromedioController::class, 'actionListarCostoPromedio']);
	Route::any('/ajax-filtros-dependientes-costopromedio', [CostoPromedioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-costopromedio', [CostoPromedioController::class, 'actionAjaxListarCostoPromedio']);
	Route::any('/ajax-detalle-costopromedio', [CostoPromedioController::class, 'actionAjaxDetalleCostoPromedio']);

	// RENDIMIENTO PILADO RESUMEN
	Route::any('/gestion-de-rendimiento-pilado-resumen/{idopcion}', [RendimientoPiladoResumenController::class, 'actionListarRendimientoPiladoResumen']);
	Route::any('/ajax-filtros-dependientes-rendimientopilado', [RendimientoPiladoResumenController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-rendimientozona', [RendimientoPiladoResumenController::class, 'actionAjaxRendimientoZona']);
	Route::any('/ajax-detalle-rendimientozona', [RendimientoPiladoResumenController::class, 'actionAjaxDetalleRendimientoZona']);
	Route::any('/ajax-listado-rendimientomes', [RendimientoPiladoResumenController::class, 'actionAjaxRendimientoMes']);
	Route::any('/ajax-listado-rendimientoaniomes', [RendimientoPiladoResumenController::class, 'actionAjaxRendimientoAnioMes']);
	Route::any('/ajax-detalle-rendimientoanio', [RendimientoPiladoResumenController::class, 'actionAjaxDetalleRendimientoAnio']);
	Route::any('/ajax-listado-rendimientoacumuladomes', [RendimientoPiladoResumenController::class, 'actionAjaxRendimientoAcumuladoMes']);
	Route::any('/ajax-detalle-rendimientoacumuladomes', [RendimientoPiladoResumenController::class, 'actionAjaxDetalleRendimientoAcumuladoMes']);
	Route::any('/ajax-listado-rendimientocalidad', [RendimientoPiladoResumenController::class, 'actionAjaxRendimientoAcumuladoCalidad']);
	Route::any('/ajax-detalle-rendimientocalidad', [RendimientoPiladoResumenController::class, 'actionAjaxDetalleRendimientoAcumuladoCalidad']);

	// RENDIMIENTO PILADO DETALLE
	Route::any('/gestion-de-rendimiento-pilado-detalle/{idopcion}', [RendimientoPiladoDetalleController::class, 'actionListarRendimientoPiladoDetalle']);
	Route::any('/gestion-de-rendimineto-pilado-detalle/{idopcion}', [RendimientoPiladoDetalleController::class, 'actionListarRendimientoPiladoDetalle']);
	Route::any('/ajax-filtros-dependientes-rendimientopiladodetalle', [RendimientoPiladoDetalleController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-rendimientopiladodetalle', [RendimientoPiladoDetalleController::class, 'actionAjaxListadoDetalle']);
	Route::any('/ajax-listado-rendimientomaquilacalidad', [RendimientoPiladoDetalleController::class, 'actionAjaxRendimientoAcumuladoCalidad']);
	Route::any('/ajax-detalle-rendimientomaquilacalidad', [RendimientoPiladoDetalleController::class, 'actionAjaxDetalleRendimientoAcumuladoCalidad']);
	Route::any('/ajax-pivot-maquilacalidad', [RendimientoPiladoDetalleController::class, 'actionAjaxPivotMaquilaCalidad']);
	Route::any('/ajax-detalle-maquila', [RendimientoPiladoDetalleController::class, 'actionAjaxDetalleMaquila']);

	// VALIDAD DE CALIDAD
	Route::any('/gestion-de-validad-calidad/{idopcion}', [ValidadCalidadController::class, 'actionListarValidadCalidad']);
	Route::any('/ajax-listado-validad-calidad', [ValidadCalidadController::class, 'actionAjaxListadoValidadCalidad']);
	Route::any('/ajax-detalle-validad-calidad', [ValidadCalidadController::class, 'actionAjaxDetalleValidadCalidad']);
	Route::any('/ajax-filtros-dependientes-validadcalidad', [ValidadCalidadController::class, 'actionAjaxFiltrosDependientes']);

	// CONSUMO Y RESULTADO
	Route::any('/gestion-de-consumo-resultado/{idopcion}', [ConsumoResultadoController::class, 'actionListarConsumoResultado']);
	Route::any('/ajax-listado-consumo-resultado', [ConsumoResultadoController::class, 'actionAjaxListadoConsumoResultado']);
	Route::any('/ajax-detalle-consumo-resultado', [ConsumoResultadoController::class, 'actionAjaxDetalleConsumoResultado']);
	Route::any('/ajax-filtros-dependientes-consumoresultado', [ConsumoResultadoController::class, 'actionAjaxFiltrosDependientes']);

	// DETALLE COSTO
	Route::any('/gestion-de-detalle-costo/{idopcion}', [DetalleCostoController::class, 'actionListarDetalleCosto']);
	Route::any('/ajax-listado-detalle-costo', [DetalleCostoController::class, 'actionAjaxListadoDetalleCosto']);
	Route::any('/ajax-detalle-detalle-costo', [DetalleCostoController::class, 'actionAjaxDetalleDetalleCosto']);
	Route::any('/ajax-filtros-dependientes-detallecosto', [DetalleCostoController::class, 'actionAjaxFiltrosDependientes']);

	// VOLUMEN Y COSTO DE PRODUCCION
	Route::any('/gestion-de-volumen-produccion-costo/{idopcion}', [VolumenProduccionCostoController::class, 'actionListarVolumenProduccionCosto']);
	Route::any('/ajax-listado-volumenproduccion', [VolumenProduccionCostoController::class, 'actionAjaxListadoVolumenProduccionCosto']);
	Route::any('/ajax-detalle-volumenproduccion', [VolumenProduccionCostoController::class, 'actionAjaxDetalleVolumenProduccion']);
	Route::any('/ajax-filtros-dependientes-volumenproduccion', [VolumenProduccionCostoController::class, 'actionAjaxFiltrosDependientes']);

	// RENDIMIENTO UNION
	Route::any('/gestion-de-rendimiento-union/{idopcion}', [\App\Http\Controllers\RendimientoUnionController::class, 'actionListarRendimientoUnion']);
	Route::any('/ajax-listado-rendimiento-union', [\App\Http\Controllers\RendimientoUnionController::class, 'actionAjaxListadoRendimientoUnion']);
	Route::any('/ajax-detalle-rendimiento-union', [\App\Http\Controllers\RendimientoUnionController::class, 'actionAjaxDetalleRendimientoUnion']);
	Route::any('/ajax-filtros-dependientes-rendimientounion', [\App\Http\Controllers\RendimientoUnionController::class, 'actionAjaxFiltrosDependientes']);

	// GESTION DE BOBINAS Y ENVASES
	Route::any('/gestion-de-bobinas-envases/{idopcion}', [\App\Http\Controllers\BobinasEnvasesController::class, 'actionListarBobinasEnvases']);
	Route::any('/ajax-listado-bobinasenvases', [\App\Http\Controllers\BobinasEnvasesController::class, 'actionAjaxListadoBobinasEnvases']);
	Route::any('/ajax-detalle-bobinasenvases', [\App\Http\Controllers\BobinasEnvasesController::class, 'actionAjaxDetalleBobinasEnvases']);
	Route::any('/ajax-filtros-dependientes-bobinasenvases', [\App\Http\Controllers\BobinasEnvasesController::class, 'actionAjaxFiltrosDependientes']);

	// INVENTARIO COMERCIAL - I FAMILIA
	Route::any('/gestion-de-i-familia-inventario-comercial/{idopcion}', [IFamiliaInventarioController::class, 'actionListarIFamilia']);
	Route::any('/ajax-filtros-dependientes-ifamilia-inventario', [IFamiliaInventarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-ifamilia-inventario', [IFamiliaInventarioController::class, 'actionAjaxListarIFamilia']);
	Route::any('/ajax-exportar-detalle-ifamilia-inventario', [IFamiliaInventarioController::class, 'actionExportarDetalleIFamilia']);

	// INVENTARIO COMERCIAL - PRODUCTO TERMINADO GENERAL
	Route::any('/gestion-de-producto-terminado-general-inventario-comercial/{idopcion}', [ProductoTerminadoGeneralInventarioController::class, 'actionListarProductoTerminadoGeneral']);
	Route::any('/ajax-filtros-dependientes-ptgeneral-inventario', [ProductoTerminadoGeneralInventarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-ptgeneral-inventario', [ProductoTerminadoGeneralInventarioController::class, 'actionAjaxListarProductoTerminadoGeneral']);
	Route::any('/ajax-exportar-detalle-ptgeneral-inventario', [ProductoTerminadoGeneralInventarioController::class, 'actionExportarDetalleProductoTerminadoGeneral']);

	// INVENTARIO COMERCIAL - PRODUCTO TERMINADO TERCEROS
	Route::any('/gestion-de-producto-terminado-tercero-inventario-comercial/{idopcion}', [ProductoTerminadoTerceroInventarioController::class, 'actionListarProductoTerminadoTercero']);
	Route::any('/ajax-filtros-dependientes-pttercero-inventario', [ProductoTerminadoTerceroInventarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-pttercero-inventario', [ProductoTerminadoTerceroInventarioController::class, 'actionAjaxListarProductoTerminadoTercero']);
	Route::any('/ajax-exportar-detalle-pttercero-inventario', [ProductoTerminadoTerceroInventarioController::class, 'actionExportarDetalleProductoTerminadoTercero']);

	// INVENTARIO COMERCIAL - CASCARA
	Route::any('/gestion-de-cascara-inventario-comercial/{idopcion}', [CascaraInventarioController::class, 'actionListarCascara']);
	Route::any('/ajax-filtros-dependientes-cascara-inventario', [CascaraInventarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-cascara-inventario', [CascaraInventarioController::class, 'actionAjaxListarCascara']);
	Route::any('/ajax-exportar-detalle-cascara-inventario', [CascaraInventarioController::class, 'actionExportarDetalleCascara']);

	// INVENTARIO COMERCIAL - GENERAL
	Route::any('/gestion-de-general-inventario-comercial/{idopcion}', [GeneralInventarioController::class, 'actionListarGeneral']);
	Route::any('/ajax-filtros-dependientes-general-inventario', [GeneralInventarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-general-inventario', [GeneralInventarioController::class, 'actionAjaxListarGeneral']);
	Route::any('/ajax-exportar-detalle-general-inventario', [GeneralInventarioController::class, 'actionExportarDetalleGeneral']);

	// INVENTARIO COMERCIAL - AC-PS
	Route::any('/gestion-de-acps-inventario-comercial/{idopcion}', [AcPsInventarioController::class, 'actionListarAcPs']);
	Route::any('/ajax-filtros-dependientes-acps-inventario', [AcPsInventarioController::class, 'actionAjaxFiltrosDependientes']);
	Route::any('/ajax-listado-acps-inventario', [AcPsInventarioController::class, 'actionAjaxListarAcPs']);
	Route::any('/ajax-exportar-detalle-acps-inventario', [AcPsInventarioController::class, 'actionExportarDetalleAcPs']);

});












