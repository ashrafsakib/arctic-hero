<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\Api\AnalyticsApiController;
use App\Http\Controllers\Admin\Api\DispatchApiController;
use App\Http\Controllers\Admin\Api\DriverApiController;
use App\Http\Controllers\Admin\Api\FleetOperationsApiController;
use App\Http\Controllers\Admin\Api\MlPredictionLogApiController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ContactSubmissionController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DispatchController;
use App\Http\Controllers\Admin\DriverController as AdminDriverController;
use App\Http\Controllers\Admin\IntegrationHealthController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\PricingRuleController;
use App\Http\Controllers\Admin\PromoCodeController as AdminPromoCodeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\VehicleAssignmentController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\PromoCodeApiController;
use App\Http\Controllers\Api\SafeRoutingApiController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Driver\DriverPortalController;
use App\Http\Controllers\FleetController;
use App\Http\Controllers\JourneyPlannerController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RoutesController;
use App\Http\Controllers\SafeRoutingController;
use App\Http\Controllers\TripTrackingController;
use App\Models\Booking;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/contact', [ContactController::class, 'create'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.send');
Route::get('/fleet', [FleetController::class, 'index'])->name('fleet.index');
Route::get('/routes', [RoutesController::class, 'index'])->name('routes.index');
Route::get('/safe-routing', [SafeRoutingController::class, 'index'])->name('safe-routing.index');
Route::post('/api/safe-routing/evaluate', [SafeRoutingApiController::class, 'evaluate'])->middleware('throttle:phase2-routing')->name('api.safe-routing.evaluate');
Route::get('/api/safe-routing/corridors', [SafeRoutingApiController::class, 'corridors'])->middleware('throttle:phase2-routing')->name('api.safe-routing.corridors');
Route::get('/journey-planner', [JourneyPlannerController::class, 'index'])->name('journey-planner.index');
Route::get('/track/{token}', [TripTrackingController::class, 'show'])->name('track.show');
Route::get('/api/track/{token}', [TripTrackingController::class, 'status'])->middleware('throttle:phase2-routing')->name('api.track.status');
Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
Route::post('/api/promo-codes/validate', [PromoCodeApiController::class, 'validateCode'])->middleware('throttle:phase2-api')->name('api.promo-codes.validate');
Route::get('/booking/complete', [BookingController::class, 'complete'])->middleware(['auth', 'active'])->name('booking.complete');
Route::get('/booking/{booking}/confirmation', [BookingController::class, 'confirmation'])->middleware(['auth', 'active'])->name('booking.confirmation');
Route::get('/my/bookings/{booking}', [BookingController::class, 'show'])->middleware(['auth', 'active'])->name('bookings.show');
Route::get('/my/bookings/{booking}/receipt', [ReceiptController::class, 'customerShow'])->middleware(['auth', 'active'])->name('bookings.receipt');
Route::post('/my/bookings/{booking}/cancellation', [BookingController::class, 'requestCancellation'])->middleware(['auth', 'active'])->name('bookings.cancellation.store');
Route::post('/my/bookings/{booking}/review', [BookingController::class, 'storeReview'])->middleware(['auth', 'active'])->name('bookings.review.store');
Route::get('/my/notifications', [NotificationCenterController::class, 'index'])->middleware(['auth', 'active'])->name('notifications.index');
Route::middleware(['auth', 'active', 'throttle:phase2-api'])->prefix('api/notifications')->name('api.notifications.')->group(function () {
    Route::get('/', [NotificationApiController::class, 'index'])->name('index');
    Route::post('/read-all', [NotificationApiController::class, 'markAllRead'])->name('read-all');
    Route::patch('/preferences', [NotificationApiController::class, 'updatePreferences'])->name('preferences');
    Route::patch('/{notificationId}/read', [NotificationApiController::class, 'markRead'])->name('read');
    Route::delete('/{notificationId}', [NotificationApiController::class, 'destroy'])->name('destroy');
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isDriver()) {
        return redirect()->route('driver.dashboard');
    }

    $upcomingQuery = $user->bookings()
        ->whereDate('booking_date', '>=', today())
        ->whereNotIn('status', [Booking::COMPLETED, Booking::CANCELLED, Booking::REJECTED]);

    $upcomingCount = (clone $upcomingQuery)->count();
    $bookings = $user->bookings()
        ->with('vehicleType')
        ->orderByDesc('booking_date')
        ->orderByDesc('booking_time')
        ->limit(10)
        ->get();
    $completedTrips = $user->bookings()->where('status', Booking::COMPLETED)->count();
    $totalTrips = $user->bookings()->count();
    $firstName = explode(' ', trim($user->name))[0] ?? $user->name;

    return view('dashboard', compact('user', 'firstName', 'bookings', 'upcomingCount', 'completedTrips', 'totalTrips'));
})->middleware(['auth', 'active', 'verified'])->name('dashboard');

Route::prefix('driver')->name('driver.')->middleware(['auth', 'active', 'driver'])->group(function () {
    Route::get('/', [DriverPortalController::class, 'index'])->name('dashboard');
    Route::patch('/availability', [DriverPortalController::class, 'updateAvailability'])->name('availability.update');
    Route::patch('/trips/{booking}/status', [DriverPortalController::class, 'updateTripStatus'])->name('trips.status');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/dispatch', [DispatchController::class, 'index'])->name('dispatch.index');
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/receipt', [ReceiptController::class, 'adminShow'])->name('bookings.receipt');
    Route::patch('/bookings/{booking}', [AdminBookingController::class, 'update'])->name('bookings.update');
    Route::get('/contact-submissions', [ContactSubmissionController::class, 'index'])->name('contact-submissions.index');
    Route::get('/contact-submissions/{contactSubmission}', [ContactSubmissionController::class, 'show'])->name('contact-submissions.show');
    Route::patch('/contact-submissions/{contactSubmission}', [ContactSubmissionController::class, 'update'])->name('contact-submissions.update');
    Route::delete('/contact-submissions/{contactSubmission}', [ContactSubmissionController::class, 'destroy'])->name('contact-submissions.destroy');
    Route::resource('pricing-rules', PricingRuleController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('promo-codes', AdminPromoCodeController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('locations', AdminLocationController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}', [AdminReviewController::class, 'update'])->name('reviews.update');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/api/integrations/health', IntegrationHealthController::class)->middleware('throttle:phase2-api')->name('api.integrations.health');
    Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
    Route::patch('/customers/{customer}/status', [AdminCustomerController::class, 'updateStatus'])->name('customers.status.update');
    Route::get('/fleet/assignments', [VehicleAssignmentController::class, 'index'])->name('fleet.assignments');
    Route::resource('vehicles', VehicleController::class);
    Route::resource('drivers', AdminDriverController::class);
    Route::middleware('throttle:phase2-api')->prefix('api')->name('api.')->group(function () {
        Route::get('/drivers', [DriverApiController::class, 'index'])->name('drivers.index');
        Route::patch('/drivers/{driver}/status', [DriverApiController::class, 'updateStatus'])->name('drivers.status');
        Route::post('/drivers/{driver}/documents', [DriverApiController::class, 'storeDocument'])->name('drivers.documents.store');
        Route::patch('/drivers/{driver}/documents/{document}', [DriverApiController::class, 'updateDocument'])->name('drivers.documents.update');
        Route::delete('/drivers/{driver}/documents/{document}', [DriverApiController::class, 'destroyDocument'])->name('drivers.documents.destroy');

        Route::post('/vehicles/{vehicle}/assignments', [FleetOperationsApiController::class, 'assign'])->name('vehicles.assignments.store');
        Route::delete('/vehicles/{vehicle}/assignments', [FleetOperationsApiController::class, 'unassign'])->name('vehicles.assignments.destroy');
        Route::post('/vehicles/{vehicle}/maintenance', [FleetOperationsApiController::class, 'storeMaintenance'])->name('vehicles.maintenance.store');
        Route::patch('/maintenance/{maintenanceLog}', [FleetOperationsApiController::class, 'updateMaintenance'])->name('maintenance.update');

        Route::get('/dispatch', [DispatchApiController::class, 'index'])->name('dispatch.index');
        Route::patch('/dispatch/{booking}', [DispatchApiController::class, 'update'])->name('dispatch.update');
        Route::post('/dispatch/{booking}/check-conflicts', [DispatchApiController::class, 'checkConflicts'])->name('dispatch.check-conflicts');
        Route::get('/ml-predictions', [MlPredictionLogApiController::class, 'index'])->name('ml-predictions.index');
        Route::get('/analytics', [AnalyticsApiController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [AnalyticsApiController::class, 'exportCsv'])->name('analytics.export');
    });
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
