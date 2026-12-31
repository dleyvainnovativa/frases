<?php

use App\Http\Controllers\Admin\AiUsageController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\PerspectiveController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\VersionController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::controller(LibraryController::class)->name('library.')->group(function () {
    Route::get('/estudios', 'index')->name('index');
    Route::get('/estudios/{publication}', 'show')->name('show');
    Route::get('/estudios/{publication}/pdf', 'pdf')->middleware('throttle:20,1')->name('pdf');
    Route::get('/estudios/{publication}/imagenes/{asset}', 'image')->name('image');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
});

Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('/invitacion/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.accept');
    Route::post('/invitacion/{token}', [InvitationAcceptanceController::class, 'store'])->name('invitations.store-account');
});

Route::middleware('auth')->group(function () {
    // Studies and sections written in ChatGPT or Claude. The first group comes before /documentos/{document}.
    Route::controller(ImportController::class)->middleware('throttle:60,1')->group(function () {
        Route::get('/documentos/importar', 'create')->name('documents.import.create');
        Route::post('/documentos/importar/instrucciones', 'studyPrompt')->name('documents.import.prompt');
        Route::post('/documentos/importar/revisar', 'review')->name('documents.import.review');
        Route::post('/documentos/importar', 'storeDocument')->name('documents.import.store');
        Route::post('/documentos/{document}/importar/instrucciones', 'sectionsPrompt')->name('documents.sections.import.prompt');
        Route::post('/documentos/{document}/importar/revisar', 'review')->name('documents.sections.import.review');
        Route::post('/documentos/{document}/importar', 'storeSections')->name('documents.sections.import.store');
    });

    Route::controller(DocumentController::class)->prefix('documentos')->name('documents.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{document}', 'edit')->name('edit');
        Route::put('/{document}', 'update')->name('update');
        Route::get('/{document}/datos', 'details')->name('details');
        Route::get('/{document}/vista-previa', 'preview')->name('preview');
        Route::controller(PrintController::class)->group(function () {
            Route::get('/{document}/impresion', 'show')->name('print');
            Route::put('/{document}/impresion', 'update')->name('print.update');
            Route::get('/{document}/pdf', 'pdf')->middleware('throttle:60,1')->name('pdf');
        });
        Route::post('/{document}/duplicar', 'duplicate')->name('duplicate');
        Route::post('/{document}/archivar', 'archive')->name('archive');
        Route::post('/{document}/reactivar', 'reactivate')->name('reactivate');
    });

    Route::prefix('documentos/{document}')->name('documents.')->scopeBindings()->group(function () {
        Route::post('/secciones', [SectionController::class, 'store'])->name('sections.store');
        Route::put('/orden', [SectionController::class, 'reorder'])->name('sections.reorder');
        Route::get('/secciones/{section}', [SectionController::class, 'show'])->name('sections.show');
        Route::put('/secciones/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('/secciones/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
        Route::post('/secciones/{section}/duplicar', [SectionController::class, 'duplicate'])->name('sections.duplicate');
        Route::post('/secciones/{sectionId}/recuperar', [SectionController::class, 'restore'])->name('sections.restore');
        Route::get('/secciones/{section}/versiones', [VersionController::class, 'section'])->name('sections.versions');
        Route::post('/secciones/{section}/versiones/{version}/recuperar', [VersionController::class, 'restoreSection'])->name('sections.versions.restore');
        Route::get('/versiones', [VersionController::class, 'index'])->name('versions');
        Route::post('/versiones', [VersionController::class, 'store'])->name('versions.store');
        Route::post('/versiones/{version}/recuperar', [VersionController::class, 'restore'])->name('versions.restore');
        Route::post('/imagenes', [AssetController::class, 'store'])->middleware('throttle:30,1')->name('assets.store');

        Route::controller(AssistantController::class)->prefix('asistente')->name('assistant.')->group(function () {
            Route::get('/', 'status')->name('status');
            Route::middleware('throttle:ai')->group(function () {
                Route::post('/estudio', 'study')->name('study');
                Route::post('/acciones', 'act')->name('act');
                Route::post('/estudios/{run}/reintentar', 'retry')->name('runs.retry');
            });
            Route::post('/estudios/{run}/detener', 'stopRun')->name('runs.stop');
            Route::post('/estudios/{run}/cerrar', 'dismissRun')->name('runs.dismiss');
            Route::post('/generaciones/{generation}/detener', 'stop')->name('stop');
            Route::post('/sugerencias/{suggestion}/usar', 'accept')->name('suggestions.accept');
            Route::post('/sugerencias/{suggestion}/descartar', 'discard')->name('suggestions.discard');
        });
    });

    Route::controller(PublicationController::class)->prefix('documentos/{document}/publicar')->name('publication.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::put('/', 'update')->name('update');
        Route::post('/retirar-revision', 'withdraw')->name('withdraw');
    });

    Route::controller(ReviewController::class)->prefix('revisiones')->name('reviews.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{review}', 'show')->name('show');
        Route::post('/{review}/aprobar', 'approve')->name('approve');
        Route::post('/{review}/pedir-cambios', 'requestChanges')->name('request-changes');
    });

    Route::get('/imagenes/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/uso-de-ia', UsageController::class)->name('usage.index');
    Route::view('/cuenta', 'account.edit')->name('account.edit');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/invitaciones', [InvitationController::class, 'index'])->name('invitations.index');
        Route::post('/invitaciones', [InvitationController::class, 'store'])->name('invitations.store');
        Route::delete('/invitaciones/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');
        Route::resource('perspectivas', PerspectiveController::class)->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['perspectivas' => 'perspective'])->names('perspectives');
        Route::resource('categorias', CategoryController::class)->except('show')->parameters(['categorias' => 'category'])->names('categories');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/documentos', [ContentController::class, 'documents'])->name('documents');
        Route::get('/publicaciones', [ContentController::class, 'publications'])->name('publications');
        Route::controller(TemplateController::class)->prefix('plantillas')->name('templates.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/crear/{kind}', 'create')->name('create');
            Route::post('/{kind}', 'store')->name('store');
            Route::get('/{template}/editar', 'edit')->name('edit');
            Route::put('/{template}', 'update')->name('update');
        });
        Route::get('/configuracion', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracion', [SettingsController::class, 'update'])->name('settings.update');
        Route::controller(SystemController::class)->prefix('sistema')->name('system')->group(function () {
            Route::get('/', 'index');
            Route::delete('/errores', 'clearErrors')->name('.errors.clear');
            Route::post('/trabajos/{uuid}/reintentar', 'retryJob')->name('.jobs.retry');
            Route::delete('/trabajos/{uuid}', 'forgetJob')->name('.jobs.forget');
            Route::post('/respaldos', 'backup')->middleware('throttle:6,1')->name('.backups.store');
            Route::get('/respaldos/{name}', 'download')->middleware('password.confirm')->name('.backups.download');
        });
        Route::get('/uso-de-ia', AiUsageController::class)->name('ai-usage');
    });
});

// Sample page for reviewing the visual identity.
if (app()->isLocal()) {
    Route::view('/identidad', 'design.identity')->name('design.identity');
}
