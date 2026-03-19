<?php

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It's a breeze. Simply tell Laravel the URIs it should respond to
| and give it the controller to call when that URI is requested.
|
*/

Route::get('/', function () {
    //return view('welcome');
    return 1;
    
});


/*Route::get('test', function () {
    \Log::info('Info log test');
});*/

Route::get('logs', '\Rap2hpoutre\LaravelLogViewer\LogViewerController@index');

Route::group(  ['middleware' =>'cors'], function(){

    //----Pruebas ProxyController
    Route::get('/proxy','ProxyController@proxy');

    //----Pruebas PruebasController
    Route::get('/pruebas/archivo/productos','PruebasController@productos');
    Route::get('/pruebas/archivo/medidas','PruebasController@medidas');
    Route::get('/pruebas/catalogo/productos','PruebasController@catalogoProductos');
    Route::get('/pruebas/comision/{peso}/{precio}','PruebasController@calculoComision');
    Route::get('/pruebas/peso_cotizar/{alto}/{ancho}/{largo}/{peso}','PruebasController@calculoPesoCotizar');
    Route::get('/pruebas/cotizar','PruebasController@cotizar');
    Route::get('/pruebas/envia_todo/zip_code/{zip_code}','PruebasController@zipCode');
    Route::get('/pruebas/envia_todo/cotizar','PruebasController@cotizarET');
    Route::get('/pruebas/quitar_acentos','PruebasController@testAcentos');
    Route::get('/pruebas/generate_pdf','PruebasController@generatePdf');
    Route::get('/pruebas/cargomart/cotizar','PruebasController@cotizarCM');
    Route::get('/pruebas/cargomart/ordenar','PruebasController@ordenarCM');
    Route::get('/pruebas/cargomart/imprimir','PruebasController@imprimirCM');
    Route::get('/pruebas/cargomart/rastrear','PruebasController@rastrearCM');
    Route::get('/pruebas/manuable/login','PruebasController@loginMan');
    Route::get('/pruebas/manuable/cotizar','PruebasController@cotizarMan');
    Route::get('/pruebas/manuable/ordenar','PruebasController@ordenarMan');
    Route::get('/pruebas/get_guia/{guia_id}','PruebasController@getGuia');
    Route::get('/pruebas/test-manuable-connection','PruebasController@diagnoseManuableConnection');
    Route::post('/pruebas/agregar-imagen-pdf', 'PruebasController@agregarImagenAPDF');
    Route::get('/pruebas/pak2go/cotizar','PruebasController@cotizarP2G');
    Route::get('/pruebas/pak2go/envio','PruebasController@envioP2G');
    Route::get('/pruebas/pak2go/ordenar','PruebasController@ordenarP2G');
    Route::get('/pruebas/pak2go/cancelar','PruebasController@cancelarP2G');
    Route::get('/pruebas/pak2go/rastrear','PruebasController@rastrearP2G');
    //----Pruebas LoginController
    Route::post('/login/web','LoginController@loginWeb');

    //----Pruebas CotizadorGenericoController
    Route::post('/cotizador/generico/cotizar','CotizadorGenericoController@cotizarModoGenerico');
    Route::get('/cotizador/generico/zipcodes/{code}','CotizadorGenericoController@zipcodes');
    Route::get('/cotizador/generico/get_codigo_postal/{cp}','CotizadorGenericoController@getCodigoPostal');
    Route::post('/cotizador/generico/cotizar_prepagado','CotizadorGenericoController@cotizarModoPrepagado');

    //----Pruebas UsuarioController
    Route::post('/usuarios','UsuarioController@store');
    Route::put('/usuarios/update_password','UsuarioController@updatePassword');
    Route::post('/usuarios/email_recover_password','UsuarioController@emailRecoverPassword');
    //Route::get('/usuarios/store_archivos','UsuarioController@storeArchivos');
    Route::get('/usuarios/store_paqueterias','UsuarioController@storePaqueterias');
    Route::get('/usuarios/email_admin_new_user/{user_id}','UsuarioController@emailAdminNewUser');
    Route::get('/usuarios/email_bienvenida_user/{user_id}','UsuarioController@emailUserBienvenida');

    //----Pruebas CotizadorController
    Route::post('/cotizador/cancelar','CotizadorController@cancelarCotizacion');

    //----Pruebas EmailController
    Route::get('/email/saldo/proveedores','EmailController@saldoProveedores');

    //Route::get('/cotizador/email/guia_pendiente/{guia_id}','CotizadorController@emailGuiaPendiente');

    Route::post('/guias/descargar_test','GuiasController@descagarGuiaTest');

    //----Pruebas PaqueteriaServicioController
    Route::post('/paqueteria_sevicios','PaqueteriaServicioController@store');
    Route::get('/paqueteria_sevicios','PaqueteriaServicioController@index');

    Route::group(['middleware' => 'jwt-auth'], function(){
       
        //----Pruebas CotizadorController
        Route::post('/cotizador/iniciar','CotizadorController@iniciarCotizacion');
        Route::post('/cotizador/remitente','CotizadorController@storeRemitente');
        Route::post('/cotizador/destino','CotizadorController@storeDestino');
        Route::post('/cotizador/paquete','CotizadorController@storePaquete');
        Route::post('/cotizador/cotizar','CotizadorController@cotizar');
        Route::post('/cotizador/seleccionar/servicio','CotizadorController@selServicio');
        Route::get('/cotizador/pago_pendiente','CotizadorController@pagoPendiente');
        Route::post('/cotizador/pagar/servicio','CotizadorController@pagarServicio');
        Route::post('/cotizador/pagar/servicio/paypal','CotizadorController@pagarServicioPayPal');
        Route::post('/cotizador/crear/guia','CotizadorController@storeGuia');
        Route::post('/cotizador/crear/guia/prepagada','CotizadorController@storeGuiaPrepagada');
        
        //----Pruebas DireccionesController
        Route::get('/direcciones/mis/remitentes','DireccionesController@misRemitentes');
        Route::get('/direcciones/mis/destinos','DireccionesController@misDestinos');

        //----Pruebas CartaPorteController
        Route::get('/carta_porte/catalogo/productos','CartaPorteController@catalogoProductos');
        Route::get('/carta_porte/catalogo/medidas','CartaPorteController@catalogoMedidas');

        //----Pruebas ApiConektaController
        Route::post('/conekta/order','ApiConektaController@postOrderConekta');
        Route::post('/conekta/order/recargar/saldo','ApiConektaController@postOrderConektaRecargarSaldo');

        //----Pruebas UsuarioController
        Route::get('/usuario/saldo','UsuarioController@getSaldo');
        Route::put('/usuarios/faturacion','UsuarioController@updateFacturacion');
        Route::put('/usuarios/status/{usuario_id}','UsuarioController@updateStatus');
        Route::get('/usuarios/clientes','UsuarioController@getClientes');
        Route::post('/usuarios/recargar/saldo','UsuarioController@recargarSaldo');
        Route::put('/usuarios/validado/{usuario_id}','UsuarioController@updateValidado');
        Route::get('/usuario/documentacion/api','UsuarioController@getDocumentacionApi');
        Route::put('/usuarios/comision/{usuario_id}','UsuarioController@updateComision');
        Route::get('/usuarios/get_archivos/{usuario_id}','UsuarioController@getArchivo');
        Route::post('/usuarios/store_archivos/{archivo_id}/{flag_archivo}','UsuarioController@storeArchivo');
        Route::get('/usuarios/get_paqueterias/{usuario_id}','UsuarioController@getPaqueterias');
        Route::put('/usuarios/update_paqueterias','UsuarioController@updatePaqueterias');
        Route::delete('/usuarios/destroy_cuenta','UsuarioController@destroyCuenta');
        Route::put('/usuarios/usuario/{usuario_id}','UsuarioController@update');
        Route::get('/usuarios/catalogo/clientes','UsuarioController@catalogoClientes');
        Route::post('/usuarios/subusuario','UsuarioController@storeSubUser');
        Route::get('/usuarios/subusuarios','UsuarioController@getSubusuarios');

        //----Pruebas GuiasController
        Route::get('/guias/mis/guias','GuiasController@getMisGuias');
        Route::post('/guias/descargar','GuiasController@descagarGuia');
        Route::post('/guias/cancelar','GuiasController@cancelarGuia');
        Route::post('/guias/aprobar/cancelacion','GuiasController@aprobarCancelacion');
        Route::get('/guias/filter/fecha','GuiasController@filterFechaGuias');
        Route::post('/guias/adjuntar','GuiasController@adjuntarGuia');
        Route::get('/guias/buscar','GuiasController@buscarGuia');
        Route::get('/guias/contador/diario','GuiasController@contador');
        Route::get('/guias/rastrear','GuiasController@rastrearGuia');
        Route::delete('/guias/eliminar_pendiente/{guia_id}','GuiasController@eliminarGuiaPendiente');

        //----Pruebas MovimientoController
        Route::get('/movimientos/mis/movimientos','MovimientoController@getMisMovimientos');
        Route::post('/movimientos/facturar','MovimientoController@facturar');
        Route::get('/movimientos/filter/fecha','MovimientoController@filterFechaMovimientos'); 
        Route::post('/movimientos/generar/facturas','MovimientoController@generarFacturas');
        Route::get('/movimientos/recargas','MovimientoController@getRecargas');

        //----Pruebas SobrepesoController
        Route::get('/sobrepesos/mis/sobrepesos','SobrepesoController@getMisSobrepesos');
        Route::post('/sobrepesos','SobrepesoController@store');
        Route::post('/sobrepesos/pagar','SobrepesoController@pagar');
        Route::get('/sobrepesos/contador/pendientes','SobrepesoController@countSobrepesosPendientes');

        //----Pruebas DashboardController
        Route::get('/dashboard/contadores','DashboardController@contadores');
        Route::get('/dashboard/guias/filter/mes','DashboardController@filterGuias');
        Route::get('/dashboard/admin/contadores','DashboardController@contadoresAdmin');
        Route::get('/dashboard/admin/guias/filter/mes','DashboardController@filterGuiasAdmin');

        //----Pruebas UploadImagenController
        Route::post('/upload/imagen','UploadImagenController@store');
        Route::post('/upload/archivo','UploadImagenController@storeArchivo');

        //----Pruebas EmailController
        Route::post('/email/recibo/transferencia','EmailController@reciboTransferencia');

        //----Pruebas CurpController
        Route::post('/curp','CurpController@store');
        Route::get('/curp/{usuario_id}','CurpController@show');

        //----Pruebas SistemaController
        Route::get('/sistema/balance','SistemaController@getBalance');
        Route::post('/sistema/recargar/saldo/api','SistemaController@recargarSaldoAPI');
        Route::post('/sistema/descontar/saldo/api','SistemaController@descontarSaldoAPI');
        Route::post('/sistema/reintegrar/saldo/api','SistemaController@reintegrarSaldoAPI');

        //----Pruebas SaldoController
        Route::get('/saldos','SaldoController@getSaldos');

        //----Pruebas PayPalController
        Route::post('/paypal/recargar/saldo','PayPalController@recargarSaldo');

        //----Pruebas GuiasSandboxController
        Route::post('/cotizador/cotizar/sandbox','GuiasSandboxController@cotizar');
        Route::post('/cotizador/pagar/servicio/sandbox','GuiasSandboxController@pagarServicio');
        Route::post('/cotizador/crear/guia/sandbox','GuiasSandboxController@storeGuia');
        Route::post('/guias/descargar/sandbox','GuiasSandboxController@descagarGuia');
        Route::post('/guias/cancelar/sandbox','GuiasSandboxController@cancelarGuia');

        //----Pruebas TokenController
        Route::post('/token','TokenController@storeToken');
        Route::get('/token','TokenController@getToken');

        //----Pruebas PaquetesController
        Route::get('/paquetes/mis/paquetes','PaquetesController@misPaquetes');

        //----Pruebas PaquetesPrepagadosController
        Route::post('/paquetes_prepagados','PaquetesPrepagadosController@store');
        Route::get('/paquetes_prepagados','PaquetesPrepagadosController@index');
        Route::delete('/paquetes_prepagados/{id}','PaquetesPrepagadosController@destroy');
        Route::get('/paquetes_prepagados/mis/paquetes','PaquetesPrepagadosController@misPaquetes');

        //----Pruebas AvisoController
        Route::get('/avisos', 'AvisoController@index');
        Route::post('/avisos', 'AvisoController@store');
        Route::get('/avisos/{id}', 'AvisoController@show');
        Route::put('/avisos/{id}', 'AvisoController@update');
        Route::delete('/avisos/{id}', 'AvisoController@destroy');
        Route::get('/avisos/cliente/vigentes', 'AvisoController@vigentes');
        Route::post('/avisos/store_archivo', 'AvisoController@storeArchivo');


    });


                
});
