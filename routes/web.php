<?php

use App\Http\Controllers\Admin\AdminPanelController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Professional\StatsController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\PaymentAdminController;
use App\Http\Controllers\Admin\PremiumAdminController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Professional\PromotionController;
use App\Http\Controllers\Professional\PremiumController;
use App\Http\Controllers\Admin\WalletAdminController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\Professional\RechargeController;
use App\Http\Controllers\Professional\WalletController;
use App\Http\Controllers\Client\NearbyController;
use App\Http\Controllers\Client\ServiceRequestController;
use App\Http\Controllers\Professional\RequestFeedController;
use App\Http\Controllers\HiringController;
use App\Http\Controllers\RequestAttachmentController;
use App\Http\Controllers\Professional\ProfileController;
use App\Http\Controllers\Professional\ServiceAreaController;
use App\Services\CatalogService;
use App\Http\Controllers\Professional\ProfileItemsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome', [
    'categories' => \App\Models\Category::whereNull('parent_id')->active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'icon']),
    'stats' => [
        'professionals' => \App\Models\ProfessionalProfile::count(),
        'verified' => \App\Models\ProfessionalProfile::whereNotNull('verified_at')->count(),
    ],
]))->name('home');
Route::get('profesionales/{profile}', [ProfileController::class, 'show'])->name('professionals.show');

Route::middleware(['auth', 'verified'])->group(function () {
    // Punto de entrada único: lleva a cada usuario al inicio de su rol.
    Route::get('dashboard', fn (Request $request) => redirect()->route($request->user()->role->homeRoute()))->name('dashboard');

    Route::middleware('role:client')->group(function () {
        Route::get('cliente', fn (CatalogService $catalog) => Inertia::render('client/Home', ['categories' => $catalog->activeTree()]))->name('client.home');
        Route::get('cliente/cerca', [NearbyController::class, 'index'])->name('client.nearby');
        Route::put('cliente/ubicacion', [NearbyController::class, 'updateLocation'])->name('client.location');
        Route::get('cliente/solicitudes', [ServiceRequestController::class, 'index'])->name('client.requests.index');
        Route::get('cliente/solicitudes/nueva', [ServiceRequestController::class, 'create'])->name('client.requests.create');
        Route::post('cliente/solicitudes', [ServiceRequestController::class, 'store'])->middleware('throttle:10,60')->name('client.requests.store');
        Route::get('cliente/solicitudes/{id}', [ServiceRequestController::class, 'show'])->whereNumber('id')->name('client.requests.show');
        Route::post('cliente/solicitudes/{id}/ofertas/{offer}/elegir', [ServiceRequestController::class, 'select'])->name('client.requests.select');
        Route::post('cliente/solicitudes/{id}/cancelar', [ServiceRequestController::class, 'cancel'])->name('client.requests.cancel');
    });

    Route::middleware('role:professional')->prefix('profesional')->name('professional.')->group(function () {
        Route::get('/', fn () => Inertia::render('professional/Home'))->name('home');
        Route::get('perfil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('perfil', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('perfil/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
        Route::post('perfil/verificacion', [ProfileController::class, 'requestVerification'])->name('profile.verification');

        Route::post('experiencias', [ProfileItemsController::class, 'storeExperience'])->name('experiences.store');
        Route::put('experiencias/{experience}', [ProfileItemsController::class, 'updateExperience'])->name('experiences.update');
        Route::delete('experiencias/{experience}', [ProfileItemsController::class, 'destroyExperience'])->name('experiences.destroy');
        Route::post('certificaciones', [ProfileItemsController::class, 'storeCertification'])->name('certifications.store');
        Route::delete('certificaciones/{certification}', [ProfileItemsController::class, 'destroyCertification'])->name('certifications.destroy');
        Route::get('solicitudes', [RequestFeedController::class, 'index'])->name('requests.index');
        Route::get('solicitudes/{id}', [RequestFeedController::class, 'show'])->whereNumber('id')->name('requests.show');
        Route::post('solicitudes/{id}/oferta', [RequestFeedController::class, 'offer'])->middleware('throttle:30,1')->name('requests.offer');
        Route::delete('solicitudes/{id}/oferta', [RequestFeedController::class, 'withdraw'])->name('requests.withdraw');
        Route::post('solicitudes/{id}/confirmar', [RequestFeedController::class, 'confirm'])->middleware('throttle:20,1')->name('requests.confirm');
        Route::post('solicitudes/{id}/rechazar', [RequestFeedController::class, 'decline'])->name('requests.decline');
        Route::get('contrataciones', [HiringController::class, 'professionalIndex'])->name('hirings');
        Route::get('billetera', WalletController::class)->name('wallet');
        Route::get('estadisticas', StatsController::class)->name('stats');
        Route::get('promociones', [PromotionController::class, 'index'])->name('promotions');
        Route::post('promociones/{promotion}', [PromotionController::class, 'activate'])->middleware('throttle:20,1')->name('promotions.activate');
        Route::get('premium', [PremiumController::class, 'index'])->name('premium');
        Route::post('premium', [PremiumController::class, 'store'])->middleware('throttle:10,60')->name('premium.store');
        Route::get('recargas', [RechargeController::class, 'index'])->name('recharges');
        Route::post('recargas', [RechargeController::class, 'store'])->middleware('throttle:10,60')->name('recharges.store');
        Route::post('recargas/{id}/cancelar', [RechargeController::class, 'cancel'])->name('recharges.cancel');
        Route::get('zonas', [ServiceAreaController::class, 'edit'])->name('areas.edit');
        Route::post('zonas', [ServiceAreaController::class, 'storeArea'])->name('areas.store');
        Route::delete('zonas/{area}', [ServiceAreaController::class, 'destroyArea'])->name('areas.destroy');
        Route::put('horario', [ServiceAreaController::class, 'syncAvailability'])->name('availability.sync');
        Route::put('especialidades',[ProfileItemsController::class, 'syncSpecialties'])->name('specialties.sync');
        Route::post('portafolio',[ProfileItemsController::class, 'storePortfolio'])->name('portfolio.store');
        Route::delete('portafolio/{item}', [ProfileItemsController::class, 'destroyPortfolio'])->name('portfolio.destroy');
    });

    Route::get('solicitudes/fotos/{attachment}', RequestAttachmentController::class)->name('requests.attachment');
    Route::get('pagos/{payment}/comprobante', PaymentProofController::class)->name('payments.proof');

    // Acciones sobre una contratación (cliente o profesional que sean parte; se verifica en el controlador).
    Route::post('contrataciones/{id}/iniciar', [HiringController::class, 'start'])->name('hirings.start');
    Route::post('contrataciones/{id}/completar', [HiringController::class, 'complete'])->name('hirings.complete');
    Route::post('contrataciones/{id}/cancelar', [HiringController::class, 'cancel'])->name('hirings.cancel');
    Route::post('contrataciones/{id}/calificar', [FeedbackController::class, 'review'])->middleware('throttle:10,1')->name('hirings.review');
    Route::post('contrataciones/{id}/reclamo', [FeedbackController::class, 'complain'])->middleware('throttle:5,60')->name('hirings.complaint');

    Route::get('notificaciones', [NotificationController::class, 'index'])->name('notifications');
    Route::post('notificaciones/leidas', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::get('notificaciones/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    // Dueño o administrador (se verifica en el controlador).
    Route::get('certificaciones/{certification}/archivo', [ProfileItemsController::class, 'certificationFile'])->name('certifications.file');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminPanelController::class, 'dashboard'])->name('admin.home');
        Route::get('usuarios', [AdminPanelController::class, 'users'])->name('admin.users');
        Route::post('usuarios/{user}/suspension', [AdminPanelController::class, 'toggleSuspension'])->name('admin.users.suspension');
        Route::get('verificaciones', [AdminPanelController::class, 'verifications'])->name('admin.verifications');
        Route::post('verificaciones/{profile}', [AdminPanelController::class, 'decideVerification'])->name('admin.verifications.decide');
        Route::post('certificaciones/{certification}/verificar', [AdminPanelController::class, 'toggleCertification'])->name('admin.certifications.toggle');
        Route::get('reclamos', [AdminPanelController::class, 'complaints'])->name('admin.complaints');
        Route::post('reclamos/{complaint}/resolver', [AdminPanelController::class, 'resolveComplaint'])->name('admin.complaints.resolve');
        Route::get('resenas', [AdminPanelController::class, 'reviews'])->name('admin.reviews');
        Route::post('resenas/{review}/visibilidad', [AdminPanelController::class, 'toggleReview'])->name('admin.reviews.toggle');
        Route::get('auditoria', [AdminPanelController::class, 'audit'])->name('admin.audit');
        Route::get('reportes', [ReportController::class, 'index'])->name('admin.reports');
        Route::get('reportes/financiero.csv', [ReportController::class, 'exportFinancial'])->name('admin.reports.financial_csv');
        Route::get('catalogo', [CatalogController::class, 'index'])->name('admin.catalog');
        Route::get('billeteras', [WalletAdminController::class, 'index'])->name('admin.wallets');
        Route::get('billeteras/{user}', [WalletAdminController::class, 'show'])->name('admin.wallets.show');
        Route::post('billeteras/{user}/movimientos', [WalletAdminController::class, 'adjust'])->name('admin.wallets.adjust');
        Route::post('movimientos/{transaction}/devolver', [WalletAdminController::class, 'refund'])->name('admin.transactions.refund');
        Route::get('pagos', [PaymentAdminController::class, 'index'])->name('admin.payments');
        Route::post('pagos/{payment}/aprobar', [PaymentAdminController::class, 'approve'])->name('admin.payments.approve');
        Route::post('pagos/{payment}/rechazar', [PaymentAdminController::class, 'reject'])->name('admin.payments.reject');
        Route::post('paquetes', [PaymentAdminController::class, 'savePackage'])->name('admin.packages.store');
        Route::put('paquetes/{package}', [PaymentAdminController::class, 'savePackage'])->name('admin.packages.update');
        Route::post('instrucciones-pago', [PaymentAdminController::class, 'saveInstructions'])->name('admin.payment_instructions');
        Route::get('premium', [PremiumAdminController::class, 'index'])->name('admin.premium');
        Route::put('premium/plan', [PremiumAdminController::class, 'updatePlan'])->name('admin.premium.plan');
        Route::put('premium/beneficios/{benefit}', [PremiumAdminController::class, 'updateBenefit'])->name('admin.premium.benefit');
        Route::post('premium/suscripciones/{subscription}/suspender', [PremiumAdminController::class, 'suspend'])->name('admin.premium.suspend');
        Route::post('premium/suscripciones/{subscription}/reactivar', [PremiumAdminController::class, 'reactivate'])->name('admin.premium.reactivate');
        Route::get('parametros', [SettingsController::class, 'index'])->name('admin.settings');
        Route::put('parametros/{key}', [SettingsController::class, 'update'])->name('admin.settings.update');
        Route::put('promociones/{promotion}', [SettingsController::class, 'updatePromotion'])->name('admin.promotions.update');
        Route::get('tarifas', [WalletAdminController::class, 'tariffs'])->name('admin.tariffs');
        Route::put('tarifas/{code}', [WalletAdminController::class, 'updateTariff'])->name('admin.tariffs.update');
        Route::put('valor-credito', [WalletAdminController::class, 'updateCreditValue'])->name('admin.credit_value');
        Route::post('categorias', [CatalogController::class, 'storeCategory'])->name('admin.categories.store');
        Route::put('categorias/{category}', [CatalogController::class, 'updateCategory'])->name('admin.categories.update');
        Route::delete('categorias/{category}', [CatalogController::class, 'destroyCategory'])->name('admin.categories.destroy');
        Route::post('especialidades', [CatalogController::class, 'storeSpecialty'])->name('admin.specialties.store');
        Route::put('especialidades/{specialty}', [CatalogController::class, 'updateSpecialty'])->name('admin.specialties.update');
        Route::delete('especialidades/{specialty}', [CatalogController::class, 'destroySpecialty'])->name('admin.specialties.destroy');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
