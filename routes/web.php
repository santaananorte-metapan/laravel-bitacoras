<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Sistema\LoginController;
use App\Http\Controllers\Sistema\ControlController;
use App\Http\Controllers\Sistema\RolesController;
use App\Http\Controllers\Sistema\PerfilController;
use App\Http\Controllers\Sistema\PermisoController;
use App\Http\Controllers\Sistema\ConfiguracionController;
use App\Http\Controllers\Sistema\CronogramaController;
use App\Http\Controllers\Sistema\BitacorasController;
use App\Http\Controllers\Sistema\TicketController;
use App\Http\Controllers\Sistema\TicketPublicoController;

Route::get('/', [LoginController::class,'vistaLoginForm'])->name('login.admin');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('admin.logout');

// --- RECUPERAR CONTRASEÑA ---
Route::get('/recuperar-clave', [LoginController::class, 'vistaRecuperar'])->name('password.request');
Route::post('/recuperar-clave', [LoginController::class, 'enviarEnlace'])->name('password.email')->middleware('throttle:6,1');
Route::get('/restablecer-clave/{token}', [LoginController::class, 'vistaRestablecer'])->name('password.reset');
Route::post('/restablecer-clave', [LoginController::class, 'restablecer'])->name('password.update')->middleware('throttle:6,1');

// --- CONTROL WEB ---
// TICKET PÚBLICO (sin iniciar sesión)
Route::get('/soporte', [TicketPublicoController::class, 'vista'])->name('ticket.publico');
Route::post('/soporte', [TicketPublicoController::class, 'guardar'])->name('ticket.publico.guardar')->middleware('throttle:5,1');

Route::get('/panel', [ControlController::class,'indexRedireccionamiento'])->name('admin.panel');

// ===================== SOLO ADMIN: roles y usuarios =====================
Route::middleware(['auth', 'can:admin.sidebar.roles.y.permisos'])->group(function () {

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
});

// ===================== CUALQUIER USUARIO CON SESIÓN =====================
Route::middleware('auth')->group(function () {

    // --- PERFIL ---
    Route::get('/admin/editar-perfil/index', [PerfilController::class,'indexEditarPerfil'])->name('admin.perfil');
    Route::post('/admin/editar-perfil/actualizar', [PerfilController::class, 'editarUsuario']);
    Route::post('/admin/editar-perfil/correo', [PerfilController::class, 'editarCorreo']);

    Route::get('sin-permisos', [ControlController::class,'indexSinPermiso'])->name('no.permisos.index');
});

// ===================== SOLO EDITOR: bitácoras, tickets, reportes y unidades =====================
Route::middleware(['auth', 'can:editor.sidebar.dashboard'])->group(function () {

    // === UNIDAD ===
    Route::get('/admin/unidad/index', [ConfiguracionController::class,'indexUnidad'])->name('admin.unidad.index');
    Route::get('/admin/unidad/tabla', [ConfiguracionController::class,'tablaUnidad']);
    Route::post('/admin/unidad/nuevo', [ConfiguracionController::class,'nuevoUnidad']);
    Route::post('/admin/unidad/informacion', [ConfiguracionController::class,'informacionUnidad']);
    Route::post('/admin/unidad/editar', [ConfiguracionController::class,'actualizarUnidad']);
    Route::post('/admin/unidad/borrar', [ConfiguracionController::class,'borrarUnidad']);

    // REGISTRO - ACCESO Y NOVEDADES
    Route::get('/admin/registro/novedades-acceso/index', [BitacorasController::class,'registroNovedadesAcceso'])->name('admin.registro.novedades.acceso.index');
    Route::post('/admin/bitacora-novedades/registro', [BitacorasController::class,'guardarNovedadesAcceso']);

    Route::get('/admin/bitacora/lista/novedadesacceso/index', [BitacorasController::class,'indexBitacoraNovedadesAcceso'])->name('admin.listado.acceso.novedades');
    Route::get('/admin/bitacora/lista/novedadesacceso/tabla', [BitacorasController::class,'tablaBitacoraNovedadesAcceso']);
    Route::post('/admin/bitacora/novedadesacceso/informacion', [BitacorasController::class,'informacionNovedadesAcceso']);
    Route::post('/admin/bitacora/novedadesacceso/actualizar', [BitacorasController::class,'actualizarNovedadesAcceso']);

    // REGISTRO - MANTENIMIENTO
    Route::get('/admin/registro/mantenimiento/index', [BitacorasController::class,'registroBitacoraMantenimiento'])->name('admin.registro.mantenimiento.index');
    Route::post('/admin/bitacora-mantenimiento/registro', [BitacorasController::class,'guardarMantenimiento']);

    Route::get('/admin/bitacora/lista/mantenimiento/index', [BitacorasController::class,'indexBitacoraMantenimiento'])->name('admin.listado.mantenimientos');
    Route::post('/admin/bitacora/lista/mantenimiento/tabla', [BitacorasController::class,'tablaBitacoraMantenimiento']);

    Route::post('/admin/bitacora/mantenimiento/informacion', [BitacorasController::class,'informacionMantenimiento']);
    Route::post('/admin/bitacora/mantenimiento/actualizar', [BitacorasController::class,'actualizarMantenimiento']);

    // REGISTRO - INCIDENCIAS
    Route::get('/admin/registro/incidencias/index', [BitacorasController::class,'registroBitacoraIncidencias'])->name('admin.registro.incidencias.index');
    Route::post('/admin/bitacora-incidencias/registro', [BitacorasController::class,'guardarIncidencias']);

    // vista para ver todos
    Route::get('/admin/bitacora/lista/incidencias/index', [BitacorasController::class,'indexBitacoraIncidencias'])->name('admin.listado.incidencias');
    Route::match(['get', 'post'], '/admin/bitacora/lista/incidencias/tabla', [BitacorasController::class, 'tablaBitacoraIncidencias']);

    Route::post('/admin/bitacora/incidencias/informacion', [BitacorasController::class,'informacionIncidencias']);
    Route::post('/admin/bitacora/incidencias/actualizar', [BitacorasController::class,'actualizarIncidencias']);
    Route::post('/admin/bitacora/incidencias/borrar', [BitacorasController::class,'borrarIncidencias']);

    // SOPORTE

    Route::get('/admin/registro/soporte/index', [BitacorasController::class,'registroBitacoraSoporte'])->name('admin.registro.soporte.index');
    Route::post('/admin/bitacora-soporte/registro', [BitacorasController::class,'guardarSoporte']);

    Route::get('/admin/bitacora/lista/soporte/index', [BitacorasController::class,'indexBitacoraSoporte'])->name('admin.listado.soporte');
    Route::post('/admin/bitacora/lista/soporte/tabla', [BitacorasController::class, 'tablaBitacoraSoporte']);

    Route::post('/admin/bitacora/soporte/informacion', [BitacorasController::class,'informacionSoporte']);
    Route::post('/admin/bitacora/soporte/actualizar', [BitacorasController::class,'actualizarSoporte']);

    // CRONOGRAMAS DE DESARROLLO DE SISTEMAS
    Route::get('/admin/cronogramas', [CronogramaController::class, 'index'])->name('admin.cronogramas.index');
    Route::get('/admin/cronogramas/tabla', [CronogramaController::class, 'tabla']);
    Route::post('/admin/cronogramas/nuevo', [CronogramaController::class, 'nuevo']);
    Route::post('/admin/cronogramas/borrar', [CronogramaController::class, 'borrar']);
    Route::get('/admin/cronogramas/{id}', [CronogramaController::class, 'ver'])->whereNumber('id')->name('admin.cronogramas.ver');
    Route::post('/admin/cronogramas/{id}/guardar', [CronogramaController::class, 'guardar'])->whereNumber('id');
    Route::get('/admin/cronogramas/{id}/pdf', [CronogramaController::class, 'pdf'])->whereNumber('id');
    Route::get('/admin/cronogramas/{id}/excel', [CronogramaController::class, 'excel'])->whereNumber('id');

    // PDF de cada listado, con los filtros de la pantalla
    Route::get('/admin/bitacora/reporte/{tipo}/pdf', [BitacorasController::class, 'reportePdf'])
        ->whereIn('tipo', ['acceso', 'mantenimiento', 'soporte', 'incidencias']);

    // TICKET

    Route::get('/admin/ticket/incidencias-porrevisar/index', [TicketController::class,'indexTicketPendientePorRevisar'])->name('admin.ticket.incidencias.porrevisar.index');
    Route::get('/admin/ticket-incidencias-porrevisar/tabla', [TicketController::class,'tablaTicketPendientePorRevisar']);
    Route::post('/admin/ticket-incidencias/actualizar/porrevisar', [TicketController::class,'revisadoTicketCompletado']);
    Route::post('/admin/ticket-incidencias/modificar/estado', [TicketController::class,'completarRevisionTicket']);
});
