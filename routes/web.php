<?php

declare(strict_types=1);

use App\Http\Controllers\Api\MonitorDataController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\ExpedienteController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PendientesController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\WorkflowTemplateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes — Cauce
|--------------------------------------------------------------------------
| Guests may only reach the login screen. Everything else requires auth;
| the monitor additionally requires the restricted read-only ability.
*/

// --- Authentication (spec §2/§9) ---------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// --- Authenticated application -----------------------------------------
Route::middleware('auth')->group(function () {
    // Inicio
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Mis pendientes (spec §5.8)
    Route::get('/pendientes', [PendientesController::class, 'index'])->name('pendientes');

    // Notifications (spec §5.9)
    Route::get('/notificaciones', [NotificationController::class, 'index'])->name('notificaciones.index');
    Route::post('/notificaciones/{notification}/leer', [NotificationController::class, 'read'])->name('notificaciones.read');
    Route::post('/notificaciones/leer-todo', [NotificationController::class, 'readAll'])->name('notificaciones.readAll');
    Route::post('/push/suscribir', [PushSubscriptionController::class, 'store'])->name('push.store');
    Route::delete('/push/suscribir', [PushSubscriptionController::class, 'destroy'])->name('push.destroy');

    // Monitor operativo — restricted read-only display (spec §5.11)
    Route::prefix('monitor')->middleware('can:ver-monitor')->group(function () {
        Route::get('/', [MonitorController::class, 'index'])->name('monitor');
        Route::get('/datos', MonitorDataController::class)->name('monitor.datos'); // AJAX polling feed
    });

    // Flujos de trabajo — template builder (spec §5.3)
    Route::prefix('flujos')->name('flujos.')->middleware('can:configurar-flujos')->group(function () {
        Route::get('/', [WorkflowTemplateController::class, 'index'])->name('index');
        Route::post('/', [WorkflowTemplateController::class, 'store'])->name('store');
        Route::get('/{template}/builder', [WorkflowTemplateController::class, 'builder'])->name('builder');
        Route::post('/{template}/duplicar', [WorkflowTemplateController::class, 'duplicate'])->name('duplicate');
        Route::patch('/{template}/activo', [WorkflowTemplateController::class, 'toggleActive'])->name('toggle');

        Route::post('/version/{version}/pasos', [WorkflowTemplateController::class, 'storeStep'])->name('steps.store');
        Route::post('/version/{version}/orden', [WorkflowTemplateController::class, 'reorder'])->name('steps.reorder');
        Route::post('/version/{version}/publicar', [WorkflowTemplateController::class, 'publish'])->name('publish');
        Route::post('/pasos/{step}/actualizar', [WorkflowTemplateController::class, 'updateStep'])->name('steps.update');
        Route::delete('/pasos/{step}', [WorkflowTemplateController::class, 'destroyStep'])->name('steps.destroy');
    });

    // Reportes y análisis de cuellos de botella (spec §5.12)
    Route::prefix('reportes')->name('reportes.')->middleware('can:ver-reportes')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/exportar/{report}', [ReportController::class, 'export'])->name('export');
    });

    // Administración (read-only listings for now)
    Route::get('/departamentos', [DepartamentoController::class, 'index'])->middleware('can:gestionar-departamentos')->name('departamentos.index');
    Route::get('/usuarios', [UsuarioController::class, 'index'])->middleware('can:gestionar-usuarios')->name('usuarios.index');
    Route::get('/configuracion', [ConfiguracionController::class, 'index'])->middleware('can:gestionar-configuracion')->name('configuracion.index');

    // Expedientes + workflow execution (spec §5.4/§5.5)
    Route::prefix('expedientes')->name('expedientes.')->group(function () {
        Route::get('/', [ExpedienteController::class, 'index'])->name('index');
        Route::get('/nuevo', [ExpedienteController::class, 'create'])->name('create');
        Route::post('/', [ExpedienteController::class, 'store'])->name('store');
        Route::get('/{document}', [ExpedienteController::class, 'show'])->name('show');
        Route::post('/{document}/cancelar', [ExpedienteController::class, 'cancel'])->name('cancel');

        // Private attachments (spec §5.4/§9)
        Route::post('/{document}/anexos', [AttachmentController::class, 'store'])->name('attachments.store');
        Route::get('/anexos/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');

        // Step transitions
        Route::post('/pasos/{step}/enviar', [ExpedienteController::class, 'submit'])->name('steps.submit');
        Route::post('/pasos/{step}/aprobar', [ExpedienteController::class, 'approve'])->name('steps.approve');
        Route::post('/pasos/{step}/correcciones', [ExpedienteController::class, 'requestCorrections'])->name('steps.corrections');
        Route::post('/pasos/{step}/pausar', [ExpedienteController::class, 'pause'])->name('steps.pause');
        Route::post('/pasos/{step}/reanudar', [ExpedienteController::class, 'resume'])->name('steps.resume');
        Route::post('/pasos/{step}/reasignar', [ExpedienteController::class, 'reassign'])->name('steps.reassign');
        Route::post('/pasos/{step}/regresar', [ExpedienteController::class, 'returnTo'])->name('steps.return');
    });
});

/*
| Modules still scaffolded in the sidebar but not yet built (roadmap
| Phase 8+): /departamentos /usuarios /reportes /configuracion.
*/
