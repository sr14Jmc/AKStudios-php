<?php

/**
 * Rutas de la web pública y del panel (/panel). Las direcciones de la web
 * son las mismas de la versión React (y de la web actual), para no romper
 * enlaces ni buscadores.
 */

use App\Http\Controllers\Panel\AccountController;
use App\Http\Controllers\Panel\AuthController;
use App\Http\Controllers\Panel\CalendarController;
use App\Http\Controllers\Panel\CatalogController;
use App\Http\Controllers\Panel\ClientController;
use App\Http\Controllers\Panel\ContentController;
use App\Http\Controllers\Panel\ContractController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\DeliveryController;
use App\Http\Controllers\Panel\DocumentController;
use App\Http\Controllers\Panel\GalleryController;
use App\Http\Controllers\Panel\MediaController;
use App\Http\Controllers\Panel\NewsController;
use App\Http\Controllers\Panel\QuoteController;
use App\Http\Controllers\Panel\ReminderController;
use App\Http\Controllers\Panel\ReportController;
use App\Http\Controllers\Panel\ReservationController;
use App\Http\Controllers\Panel\TeamController;
use App\Http\Controllers\Panel\VoucherController;
use App\Http\Controllers\Web\ClientPortalController;
use App\Http\Controllers\Web\GalleryController as ClientGalleryController;
use App\Http\Controllers\Web\NewsController as WebNewsController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\PortfolioController;
use App\Http\Controllers\Web\PromotionController;
use App\Http\Controllers\Web\RequestController;
use App\Http\Controllers\Web\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/servicios', [PageController::class, 'inner'])->defaults('page', 'servicios')->name('services');
Route::get('/portafolio', [PageController::class, 'inner'])->defaults('page', 'portafolio')->name('portfolio');
Route::get('/portafolio/{slug}', [PortfolioController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('portfolio.show');
// Página de cada promoción (para compartir en redes); el título en la dirección es decorativo.
Route::get('/promociones/{promotion}/{slug?}', [PromotionController::class, 'show'])->whereUuid('promotion')->where('slug', '[a-z0-9-]*')->name('promotion');
// Direcciones de las sesiones del WordPress (/galerias/<sesión>).
Route::get('/galerias/{slug?}', [PortfolioController::class, 'legacy'])->where('slug', '[A-Za-z0-9%-]+');
Route::get('/nuestra-historia', [PageController::class, 'inner'])->defaults('page', 'historia')->name('story');
Route::get('/paquetes', [PageController::class, 'inner'])->defaults('page', 'paquetes')->name('packages');
Route::get('/contacto', [PageController::class, 'inner'])->defaults('page', 'contacto')->name('contact');

// Actualidad AK: publicaciones, Me gusta (lector anónimo) y comentarios revisados por el estudio.
Route::get('/actualidad', [WebNewsController::class, 'index'])->name('news');
Route::get('/actualidad/feed', [WebNewsController::class, 'feed'])->name('news.feed');
Route::get('/actualidad/{slug}', [WebNewsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('news.show');
Route::post('/actualidad/{slug}/me-gusta', [WebNewsController::class, 'like'])->where('slug', '[a-z0-9-]+')->middleware('throttle:news-likes')->name('news.like');
Route::post('/actualidad/{slug}/comentarios', [WebNewsController::class, 'comment'])->where('slug', '[a-z0-9-]+')->middleware('throttle:news-comments')->name('news.comment');
// El blog del WordPress (/blog/…) ahora es Actualidad.
Route::get('/blog/{any?}', [WebNewsController::class, 'legacy'])->where('any', '.*');

// Buscadores: mapa del sitio y robots.txt (con la dirección real de la web).
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /panel/\nDisallow: /galeria/\nDisallow: /mi-espacio-ak/\n\nSitemap: ".route('sitemap')."\n")
    ->header('Content-Type', 'text/plain; charset=UTF-8'));

// Formularios: los envíos tienen límite de intentos por visitante (antispam).
Route::get('/cotizar', [RequestController::class, 'quote'])->name('quote');
Route::post('/cotizar', [RequestController::class, 'storeQuote'])->middleware('throttle:web-requests')->name('quote.store');
Route::get('/reservar-sesion', [RequestController::class, 'booking'])->name('booking');
Route::post('/reservar-sesion', [RequestController::class, 'storeReservation'])->middleware('throttle:web-requests')->name('booking.store');
Route::get('/reservar-sesion/disponibilidad', [RequestController::class, 'month'])->middleware('throttle:availability')->name('booking.month');
// Galería privada del cliente: enlace secreto + clave de 6 números.
// Mi Espacio AK: el cliente sigue su reserva, pagos y galería (misma dirección que en el WordPress).
Route::get('/mi-espacio-ak', [ClientPortalController::class, 'show'])->name('portal');
Route::post('/mi-espacio-ak', [ClientPortalController::class, 'login'])->name('portal.login');
Route::post('/mi-espacio-ak/salir', [ClientPortalController::class, 'logout'])->name('portal.logout');
Route::get('/mi-espacio-ak/galeria/{gallery}', [ClientPortalController::class, 'gallery'])->name('portal.gallery');
Route::get('/mi-espacio-ak/entrega/descargar', [ClientPortalController::class, 'download'])->middleware('throttle:30,1')->name('portal.download');

Route::get('/galeria/{token}', [ClientGalleryController::class, 'show'])->name('gallery');
Route::post('/galeria/{token}', [ClientGalleryController::class, 'unlock'])->name('gallery.unlock');
Route::get('/galeria/{token}/foto/{photoId}', [ClientGalleryController::class, 'photo'])->name('gallery.photo');
Route::post('/galeria/{token}/elegir', [ClientGalleryController::class, 'pick'])->middleware('throttle:gallery-picks')->name('gallery.pick');
Route::post('/galeria/{token}/enviar', [ClientGalleryController::class, 'submit'])->name('gallery.submit');
Route::post('/galeria/{token}/lista', [ClientGalleryController::class, 'selection'])->middleware('throttle:gallery-picks')->name('gallery.selection');
// Pocos intentos por minuto para que no se adivinen códigos.
Route::post('/reservar-sesion/consulta', [RequestController::class, 'lookup'])->middleware('throttle:booking-lookup')->name('booking.lookup');

/*
 * Panel del estudio (/panel). Ingreso y "Solicitar acceso" son públicos;
 * el resto exige una cuenta aprobada y activa, y una contraseña propia.
 */
Route::prefix('panel')->name('panel.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:panel-login')->name('login.attempt');
        Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:web-requests')->name('register.store');
    });

    Route::middleware(['panel', 'panel.password'])->group(function () {
        Route::post('/salir', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('home');
        Route::get('/cuenta', [AccountController::class, 'show'])->name('account');
        Route::put('/cuenta/contrasena', [AccountController::class, 'updatePassword'])->name('account.password');

        Route::get('/recordatorios', [ReminderController::class, 'index'])->name('reminders');
        Route::post('/recordatorios/atendido', [ReminderController::class, 'dismiss'])->name('reminders.dismiss');

        Route::get('/cotizaciones', [QuoteController::class, 'index'])->name('quotes');
        Route::get('/cotizaciones/nueva', [QuoteController::class, 'create'])->name('quotes.create');
        Route::post('/cotizaciones', [QuoteController::class, 'store'])->name('quotes.store');
        Route::get('/cotizaciones/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
        Route::put('/cotizaciones/{quote}/estado', [QuoteController::class, 'status'])->name('quotes.status');
        Route::post('/cotizaciones/{quote}/reserva', [QuoteController::class, 'convert'])->name('quotes.convert');
        Route::get('/cotizaciones/{quote}/pdf', [DocumentController::class, 'quote'])->name('quotes.pdf');
        Route::get('/pagos/{payment}/constancia', [DocumentController::class, 'receipt'])->name('payments.receipt');

        Route::get('/reservas', [ReservationController::class, 'index'])->name('reservations');
        Route::get('/reservas/nueva', [ReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservas', [ReservationController::class, 'store'])->name('reservations.store');
        Route::get('/reservas/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
        Route::put('/reservas/{reservation}/estado', [ReservationController::class, 'status'])->name('reservations.status');
        Route::put('/reservas/{reservation}/precio', [ReservationController::class, 'pricing'])->name('reservations.pricing');
        Route::put('/reservas/{reservation}/mensaje-cliente', [ReservationController::class, 'clientMessage'])->name('reservations.clientMessage');
        Route::post('/reservas/{reservation}/entrega/actualizar', [DeliveryController::class, 'refresh'])->name('deliveries.refresh');
        Route::put('/reservas/{reservation}/entrega', [DeliveryController::class, 'publish'])->name('deliveries.publish');
        Route::get('/reservas/{reservation}/entrega/descargar', [DeliveryController::class, 'download'])->name('deliveries.download');
        Route::post('/reservas/{reservation}/pagos', [ReservationController::class, 'storePayment'])->name('reservations.payments.store');
        Route::put('/pagos/{payment}/anular', [ReservationController::class, 'voidPayment'])->name('payments.void');
        Route::get('/reservas/{reservation}/contrato', [ContractController::class, 'edit'])->name('contracts.edit');
        Route::put('/reservas/{reservation}/contrato', [ContractController::class, 'save'])->name('contracts.save');
        Route::put('/contratos/{contract}/estado', [ContractController::class, 'status'])->name('contracts.status');
        Route::get('/contratos/{contract}/pdf', [ContractController::class, 'pdf'])->name('contracts.pdf');

        Route::get('/clientes', [ClientController::class, 'index'])->name('clients');
        Route::get('/clientes/buscar', [ClientController::class, 'search'])->name('clients.search');
        Route::get('/clientes/nuevo', [ClientController::class, 'create'])->name('clients.create');
        Route::post('/clientes', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/clientes/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::get('/clientes/{client}/editar', [ClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clientes/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::post('/clientes/{client}/codigo', [ClientController::class, 'assignCode'])->name('clients.code');

        // Catálogo
        Route::get('/servicios', [CatalogController::class, 'categories'])->name('categories');
        Route::get('/servicios/nuevo', [CatalogController::class, 'categoryForm'])->name('categories.create');
        Route::post('/servicios', [CatalogController::class, 'saveCategory'])->name('categories.store');
        Route::get('/servicios/{category}', [CatalogController::class, 'categoryForm'])->name('categories.edit');
        Route::put('/servicios/{category}', [CatalogController::class, 'saveCategory'])->name('categories.update');
        Route::put('/servicios/{category}/visible', [CatalogController::class, 'toggleCategory'])->name('categories.active');
        Route::delete('/servicios/{category}', [CatalogController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/paquetes', [CatalogController::class, 'packages'])->name('packages');
        Route::get('/paquetes/nuevo', [CatalogController::class, 'packageForm'])->name('packages.create');
        Route::post('/paquetes', [CatalogController::class, 'savePackage'])->name('packages.store');
        Route::get('/paquetes/{package}', [CatalogController::class, 'packageForm'])->name('packages.edit');
        Route::put('/paquetes/{package}', [CatalogController::class, 'savePackage'])->name('packages.update');
        Route::put('/paquetes/{package}/destacar', [CatalogController::class, 'toggleFeatured'])->name('packages.featured');
        Route::put('/paquetes/{package}/visible', [CatalogController::class, 'toggleActive'])->name('packages.active');
        Route::delete('/paquetes/{package}', [CatalogController::class, 'destroyPackage'])->name('packages.destroy');
        Route::get('/extras', [CatalogController::class, 'extras'])->name('extras');
        Route::get('/extras/nuevo', [CatalogController::class, 'extraForm'])->name('extras.create');
        Route::post('/extras', [CatalogController::class, 'saveExtra'])->name('extras.store');
        Route::get('/extras/{extra}', [CatalogController::class, 'extraForm'])->name('extras.edit');
        Route::put('/extras/{extra}', [CatalogController::class, 'saveExtra'])->name('extras.update');
        Route::get('/vales', [VoucherController::class, 'index'])->name('vouchers');
        Route::get('/vales/nuevo', [VoucherController::class, 'form'])->name('vouchers.create');
        Route::get('/vales/generar', [VoucherController::class, 'generateForm'])->name('vouchers.generate');
        Route::post('/vales/generar', [VoucherController::class, 'generate'])->name('vouchers.generate.store');
        Route::get('/vales/lote/{batch}.csv', [VoucherController::class, 'batchCsv'])->where('batch', '[A-Za-z0-9]+')->name('vouchers.batch.csv');
        Route::post('/vales', [VoucherController::class, 'save'])->name('vouchers.store');
        Route::get('/vales/{voucher}', [VoucherController::class, 'form'])->name('vouchers.edit');
        Route::put('/vales/{voucher}', [VoucherController::class, 'save'])->name('vouchers.update');
        Route::delete('/vales/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

        // Contenido de la web
        Route::get('/promociones', [ContentController::class, 'promotions'])->name('promotions');
        Route::get('/promociones/nueva', [ContentController::class, 'promotionForm'])->name('promotions.create');
        Route::post('/promociones', [ContentController::class, 'savePromotion'])->name('promotions.store');
        Route::get('/promociones/{promotion}', [ContentController::class, 'promotionForm'])->name('promotions.edit');
        Route::put('/promociones/{promotion}', [ContentController::class, 'savePromotion'])->name('promotions.update');
        Route::delete('/promociones/{promotion}', [ContentController::class, 'deletePromotion'])->name('promotions.destroy');
        Route::get('/testimonios', [ContentController::class, 'testimonials'])->name('testimonials');
        Route::get('/testimonios/nuevo', [ContentController::class, 'testimonialForm'])->name('testimonials.create');
        Route::post('/testimonios', [ContentController::class, 'saveTestimonial'])->name('testimonials.store');
        Route::get('/testimonios/{testimonial}', [ContentController::class, 'testimonialForm'])->name('testimonials.edit');
        Route::put('/testimonios/{testimonial}', [ContentController::class, 'saveTestimonial'])->name('testimonials.update');
        Route::delete('/testimonios/{testimonial}', [ContentController::class, 'deleteTestimonial'])->name('testimonials.destroy');
        Route::get('/portafolio', [ContentController::class, 'portfolio'])->name('portfolio');
        Route::get('/portafolio/nuevo', [ContentController::class, 'portfolioForm'])->name('portfolio.create');
        Route::post('/portafolio', [ContentController::class, 'savePortfolio'])->name('portfolio.store');
        Route::get('/portafolio/{item}', [ContentController::class, 'portfolioForm'])->name('portfolio.edit');
        Route::put('/portafolio/{item}', [ContentController::class, 'savePortfolio'])->name('portfolio.update');
        Route::delete('/portafolio/{item}', [ContentController::class, 'deletePortfolio'])->name('portfolio.destroy');
        Route::post('/portafolio/{item}/fotos', [ContentController::class, 'uploadPortfolioPhoto'])->name('portfolio.photos.store');
        Route::put('/portafolio/{item}/fotos/{photo}/mover', [ContentController::class, 'movePortfolioPhoto'])->name('portfolio.photos.move');
        Route::delete('/portafolio/{item}/fotos/{photo}', [ContentController::class, 'deletePortfolioPhoto'])->name('portfolio.photos.destroy');
        // Actualidad AK (las rutas fijas van antes de /{post}).
        Route::get('/actualidad', [NewsController::class, 'index'])->name('news');
        Route::get('/actualidad/nueva', [NewsController::class, 'form'])->name('news.create');
        Route::post('/actualidad', [NewsController::class, 'save'])->name('news.store');
        Route::get('/actualidad/comentarios', [NewsController::class, 'comments'])->name('news.comments');
        Route::put('/actualidad/comentarios/{comment}', [NewsController::class, 'moderate'])->name('news.comments.update');
        Route::delete('/actualidad/comentarios/{comment}', [NewsController::class, 'destroyComment'])->name('news.comments.destroy');
        Route::get('/actualidad/{post}', [NewsController::class, 'form'])->name('news.edit');
        Route::put('/actualidad/{post}', [NewsController::class, 'save'])->name('news.update');
        Route::delete('/actualidad/{post}', [NewsController::class, 'destroy'])->name('news.destroy');
        Route::get('/actualidad/{post}/vista-previa', [NewsController::class, 'preview'])->name('news.preview');
        Route::post('/actualidad/{post}/fotos', [NewsController::class, 'uploadPhoto'])->name('news.photos.store');
        Route::put('/actualidad/{post}/fotos/{photo}/mover', [NewsController::class, 'movePhoto'])->name('news.photos.move');
        Route::delete('/actualidad/{post}/fotos/{photo}', [NewsController::class, 'deletePhoto'])->name('news.photos.destroy');
        Route::get('/textos', [ContentController::class, 'pages'])->name('pages');
        Route::put('/textos', [ContentController::class, 'savePages'])->name('pages.save');
        Route::get('/datos', [ContentController::class, 'site'])->name('site');
        Route::put('/datos', [ContentController::class, 'saveSite'])->name('site.save');

        // Galerías privadas
        Route::get('/galerias', [GalleryController::class, 'index'])->name('galleries');
        Route::get('/galerias/nueva', [GalleryController::class, 'create'])->name('galleries.create');
        Route::post('/galerias', [GalleryController::class, 'storeForClient'])->name('galleries.storeForClient');
        Route::post('/reservas/{reservation}/galeria', [GalleryController::class, 'store'])->name('galleries.store');
        Route::get('/galerias/{gallery}', [GalleryController::class, 'show'])->name('galleries.show');
        Route::put('/galerias/{gallery}', [GalleryController::class, 'update'])->name('galleries.update');
        Route::delete('/galerias/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');
        Route::put('/galerias/{gallery}/estado', [GalleryController::class, 'status'])->name('galleries.status');
        Route::put('/galerias/{gallery}/plazo', [GalleryController::class, 'extend'])->name('galleries.extend');
        Route::post('/galerias/{gallery}/fotos', [GalleryController::class, 'upload'])->name('galleries.upload');
        Route::get('/galerias/{gallery}/fotos/{photo}', [GalleryController::class, 'photo'])->name('galleries.photo');
        Route::delete('/galerias/{gallery}/fotos/{photo}', [GalleryController::class, 'deletePhoto'])->name('galleries.photo.destroy');
        Route::get('/galerias/{gallery}/seleccion.csv', [GalleryController::class, 'csv'])->name('galleries.csv');

        // Biblioteca de fotos
        Route::get('/fotos', [MediaController::class, 'index'])->name('media');
        Route::get('/fotos/lista', [MediaController::class, 'list'])->name('media.list');
        Route::post('/fotos', [MediaController::class, 'store'])->name('media.store');
        Route::delete('/fotos/{asset}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::get('/calendario', [CalendarController::class, 'index'])->name('calendar');
        Route::post('/calendario/bloqueos', [CalendarController::class, 'block'])->name('calendar.block');
        Route::delete('/calendario/bloqueos/{block}', [CalendarController::class, 'unblock'])->name('calendar.unblock');
        Route::get('/calendario/configuracion', [CalendarController::class, 'settings'])->name('calendar.settings');
        Route::put('/calendario/configuracion', [CalendarController::class, 'saveSettings'])->name('calendar.settings.save');

        Route::middleware('panel.admin')->group(function () {
            Route::get('/equipo', [TeamController::class, 'index'])->name('team');
            Route::post('/equipo', [TeamController::class, 'store'])->name('team.store');
            Route::put('/equipo/{member}', [TeamController::class, 'update'])->name('team.update');
            Route::post('/equipo/{member}/contrasena', [TeamController::class, 'resetPassword'])->name('team.password');
            Route::delete('/equipo/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
            Route::get('/reportes', [ReportController::class, 'index'])->name('reports');
            Route::get('/reportes/pagos.csv', [ReportController::class, 'csv'])->name('reports.csv');
            Route::get('/contrato', [ContractController::class, 'settings'])->name('contract');
            Route::put('/contrato', [ContractController::class, 'saveSettings'])->name('contract.save');
        });
    });
});
