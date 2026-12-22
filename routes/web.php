<?php

use App\Http\Controllers\Admin\AvailabilityController;
use App\Http\Controllers\Admin\BlockedDateController;
use App\Http\Controllers\Admin\BookingChargeController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\BookingNoteController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PushSubscriptionController;
use App\Http\Controllers\Admin\RateController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\BookingRequestController as AdminBookingRequestController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryPhotoController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\HelpController;
use App\Http\Controllers\Admin\LoginEventController;
use App\Http\Middleware\RecordExtranetVisit;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UnitController as AdminUnitController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GuestBookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/robots.txt', function () {
    $lines = app()->isProduction()
        ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /login', 'Disallow: /profile', 'Disallow: /invitations', 'Disallow: /ma-reservation', '', 'Sitemap: '.route('sitemap')]
        : ['User-agent: *', 'Disallow: /'];

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::get('/mentions-legales', fn () => view('legal.show'))->name('legal');

Route::get('/devis', QuoteController::class)->middleware('throttle:60,1')->name('quote');

Route::get('/ma-reservation', [GuestBookingController::class, 'lookupForm'])->name('guest.lookup');
Route::post('/ma-reservation', [GuestBookingController::class, 'lookup'])->middleware('throttle:10,1')->name('guest.lookup.submit');
Route::middleware('signed')->group(function () {
    Route::get('/ma-reservation/{reference}', [GuestBookingController::class, 'show'])->name('guest.booking.show');
    Route::post('/ma-reservation/{reference}/annuler', [GuestBookingController::class, 'cancel'])->middleware('throttle:5,1')->name('guest.booking.cancel');
});

Route::get('/hebergements', [UnitController::class, 'index'])->name('units.index');
Route::get('/hebergements/{unit}', [UnitController::class, 'show'])->name('units.show');
Route::get('/hebergements/{unit}/reserver', [BookingRequestController::class, 'create'])->name('booking-requests.create');
Route::get('/hebergements/{unit}/disponibilites', [UnitController::class, 'availability'])->middleware('throttle:120,1')->name('units.availability');

Route::middleware('throttle:5,1')->group(function () {
    Route::post('/reservations', [BookingRequestController::class, 'store'])->name('booking-requests.store');
    Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
});

Route::get('/reservations/merci', [BookingRequestController::class, 'thankYou'])->name('booking-requests.thank-you');

Route::get('/galerie', [GalleryController::class, 'index'])->name('gallery');

Route::get('/a-propos', [AboutController::class, 'index'])->name('about');

Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.accept');
Route::post('/invitations/{token}', [InvitationController::class, 'store'])->name('invitations.store');

Route::middleware(['auth', 'idle'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'idle', RecordExtranetVisit::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/reservations', [AdminBookingRequestController::class, 'index'])->name('booking-requests.index');
    Route::get('/reservations/nouvelle', [AdminBookingRequestController::class, 'create'])->name('booking-requests.create');
    Route::post('/reservations', [AdminBookingRequestController::class, 'store'])->name('booking-requests.store');
    Route::get('/reservations/{bookingRequest}', [AdminBookingRequestController::class, 'show'])->name('booking-requests.show');
    Route::get('/reservations/{bookingRequest}/modifier', [AdminBookingRequestController::class, 'edit'])->name('booking-requests.edit');
    Route::put('/reservations/{bookingRequest}', [AdminBookingRequestController::class, 'updateDetails'])->name('booking-requests.update-details');
    Route::patch('/reservations/{bookingRequest}/statut', [AdminBookingRequestController::class, 'update'])->name('booking-requests.update');

    Route::post('/reservations/{bookingRequest}/paiements', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/reservations/{bookingRequest}/paiements/{payment}/recu', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::post('/reservations/{bookingRequest}/extras', [BookingChargeController::class, 'store'])->name('charges.store');
    Route::get('/reservations/{bookingRequest}/facture', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/reservations/{bookingRequest}/notes', [BookingNoteController::class, 'store'])->name('notes.store');
    Route::delete('/reservations/{bookingRequest}/notes/{note}', [BookingNoteController::class, 'destroy'])->name('notes.destroy');

    Route::get('/rapports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/rapports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/rapports/{report}/export/{format}', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/aide', HelpController::class)->name('help');

    Route::get('/disponibilites', [AvailabilityController::class, 'index'])->name('availability');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/resume', [NotificationController::class, 'summary'])->name('notifications.summary');
    Route::post('/notifications/tout-lire', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('/notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
    Route::post('/notifications/{id}/lue', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::put('/notifications/preferences', [PushSubscriptionController::class, 'preferences'])->name('push.preferences');
    Route::post('/notifications/appareils', [PushSubscriptionController::class, 'store'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::delete('/notifications/appareils', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');
    Route::post('/notifications/test', [PushSubscriptionController::class, 'test'])->middleware('throttle:5,1')->name('push.test');

    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/clients', [GuestController::class, 'index'])->name('guests.index');
    Route::get('/clients/{guest}', [GuestController::class, 'show'])->name('guests.show');
    Route::patch('/clients/{guest}', [GuestController::class, 'update'])->name('guests.update');

    Route::get('/hebergements', [AdminUnitController::class, 'index'])->name('units.index');

    Route::get('/hebergements/{unit}/calendrier', [BlockedDateController::class, 'index'])->name('units.calendar');
    Route::post('/hebergements/{unit}/blocages', [BlockedDateController::class, 'store'])->name('units.blocked-dates.store');
    Route::delete('/hebergements/{unit}/blocages/{blockedDate}', [BlockedDateController::class, 'destroy'])->name('units.blocked-dates.destroy');

    Route::middleware('manager')->group(function () {
        Route::resource('hebergements', AdminUnitController::class)
            ->parameters(['hebergements' => 'unit'])
            ->names('units')
            ->except(['index', 'show']);

        Route::resource('utilisateurs', AdminUserController::class)
            ->parameters(['utilisateurs' => 'user'])
            ->names('users')
            ->except('show');

        Route::post('/utilisateurs/{user}/renvoyer-invitation', [AdminUserController::class, 'resendInvitation'])
            ->name('users.resend-invitation');
        Route::post('/utilisateurs/{user}/desactiver', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/utilisateurs/{user}/reactiver', [AdminUserController::class, 'reactivate'])->name('users.reactivate');
        Route::get('/journal-connexions', [LoginEventController::class, 'index'])->name('login-events.index');

        Route::delete('/reservations/{bookingRequest}/paiements/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
        Route::delete('/reservations/{bookingRequest}/extras/{charge}', [BookingChargeController::class, 'destroy'])->name('charges.destroy');

        Route::get('/tarifs', [RateController::class, 'index'])->name('rates.index');
        Route::get('/tarifs/periodes/nouvelle', [RateController::class, 'create'])->name('rates.create');
        Route::post('/tarifs/periodes', [RateController::class, 'store'])->name('rates.store');
        Route::get('/tarifs/periodes/{ratePeriod}/modifier', [RateController::class, 'edit'])->name('rates.edit');
        Route::put('/tarifs/periodes/{ratePeriod}', [RateController::class, 'update'])->name('rates.update');
        Route::delete('/tarifs/periodes/{ratePeriod}', [RateController::class, 'destroy'])->name('rates.destroy');
        Route::put('/tarifs/longs-sejours', [RateController::class, 'updateLongStay'])->name('rates.long-stay');

        Route::get('/galerie', [GalleryPhotoController::class, 'index'])->name('gallery.index');
        Route::post('/galerie', [GalleryPhotoController::class, 'store'])->name('gallery.store');
        Route::put('/galerie', [GalleryPhotoController::class, 'update'])->name('gallery.update');

        Route::get('/partenaires', [PartnerController::class, 'index'])->name('partners.index');
        Route::post('/partenaires', [PartnerController::class, 'store'])->name('partners.store');
        Route::put('/partenaires', [PartnerController::class, 'update'])->name('partners.update');

        Route::get('/parametres', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/parametres', [SettingController::class, 'update'])->name('settings.update');
    });
});

require __DIR__.'/auth.php';
