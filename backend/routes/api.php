<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\ProviderReviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\UserStatusController;
use App\Http\Controllers\Auth\CurrentUserController;
use App\Http\Controllers\Auth\EmailController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredProviderController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TokenController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Catalog;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\GroupTripController;
use App\Http\Controllers\GroupTripRegistrationController;
use App\Http\Controllers\MapPointController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\Plans;
use App\Http\Controllers\Profile;
use App\Http\Controllers\Provider;
use App\Http\Controllers\PublicProviderController;
use App\Http\Controllers\Ratings;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:register')->name('register');
    Route::post('register/provider', [RegisteredProviderController::class, 'store'])->middleware('throttle:register')->name('register.provider');
    Route::post('login', [TokenController::class, 'store'])->middleware('throttle:login')->name('login');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.store');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('logout', [TokenController::class, 'destroy'])->name('logout');
        Route::get('me', [CurrentUserController::class, 'show'])->name('me');
        Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->name('verification.send');
        Route::put('email', [EmailController::class, 'update'])
            ->middleware('throttle:email-change-attempts')
            ->name('email.update');
    });
});

Route::get('auth/email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware('throttle:6,1')
    ->name('verification.verify');

Route::get('map/points', [MapPointController::class, 'index'])->middleware('throttle:map-points')->name('map.points');

Route::middleware('throttle:public-reads')->group(function () {
    Route::name('catalog.')->group(function () {
        Route::get('categories', [Catalog\CategoryController::class, 'index'])->name('categories.index');
        Route::get('interests', [Catalog\InterestController::class, 'index'])->name('interests.index');
        Route::get('transport-modes', [Catalog\TransportModeController::class, 'index'])->name('transport-modes.index');
        Route::get('governorates', [Catalog\GovernorateController::class, 'index'])->name('governorates.index');
        Route::get('complaint-reasons', [Catalog\ComplaintReasonController::class, 'index'])->name('complaint-reasons.index');
    });

    Route::get('group-trips', [GroupTripController::class, 'index'])->name('group-trips.index');
    Route::get('group-trips/{trip}', [GroupTripController::class, 'show'])->whereNumber('trip')->name('group-trips.show');

    Route::get('places', [PlaceController::class, 'index'])->name('places.index');
    Route::get('places/{place}', [PlaceController::class, 'show'])->name('places.show');
    Route::get('providers', [PublicProviderController::class, 'index'])->name('providers.index');
    Route::get('providers/{provider}', [PublicProviderController::class, 'show'])->whereNumber('provider')->name('providers.show');
    Route::get('services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::get('places/{place}/ratings', [Ratings\PlaceRatingController::class, 'index'])->name('places.ratings.index');
    Route::get('services/{service}/ratings', [Ratings\ServiceRatingController::class, 'index'])->name('services.ratings.index');
});

Route::middleware(['account', 'role:tourist'])->group(function () {
    Route::apiResource('plans', Plans\PlanController::class);
    Route::post('plans/{plan}/items', [Plans\PlanItemController::class, 'store'])->name('plans.items.store');
    Route::put('plan-items/{plan_item}', [Plans\PlanItemController::class, 'update'])->name('plan-items.update');
    Route::delete('plan-items/{plan_item}', [Plans\PlanItemController::class, 'destroy'])->name('plan-items.destroy');
    Route::get('plans/{plan}/anchor-services', [Plans\PlanAnchorController::class, 'index'])->name('plans.anchor-services');
    Route::put('plans/{plan}/anchor', [Plans\PlanAnchorController::class, 'update'])->name('plans.anchor.update');
    Route::delete('plans/{plan}/anchor', [Plans\PlanAnchorController::class, 'destroy'])->name('plans.anchor.destroy');
    Route::post('plans/{plan}/commitments', [Plans\PlanCommitmentController::class, 'store'])->name('plans.commitments.store');
    Route::put('plan-commitments/{plan_commitment}', [Plans\PlanCommitmentController::class, 'update'])->name('plan-commitments.update');
    Route::delete('plan-commitments/{plan_commitment}', [Plans\PlanCommitmentController::class, 'destroy'])->name('plan-commitments.destroy');
    Route::get('route', RouteController::class)->middleware('throttle:route')->name('route.show');
    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('places/{place}/my-rating', [Ratings\PlaceRatingController::class, 'show'])->name('places.my-rating.show');
    Route::put('places/{place}/my-rating', [Ratings\PlaceRatingController::class, 'update'])->name('places.my-rating.update');
    Route::delete('places/{place}/my-rating', [Ratings\PlaceRatingController::class, 'destroy'])->name('places.my-rating.destroy');
    Route::get('services/{service}/my-rating', [Ratings\ServiceRatingController::class, 'show'])->name('services.my-rating.show');
    Route::put('services/{service}/my-rating', [Ratings\ServiceRatingController::class, 'update'])->name('services.my-rating.update');
    Route::delete('services/{service}/my-rating', [Ratings\ServiceRatingController::class, 'destroy'])->name('services.my-rating.destroy');
    Route::get('group-trip-registrations', [GroupTripRegistrationController::class, 'index'])->name('group-trip-registrations.index');
    Route::get('group-trips/{trip}/my-registration', [GroupTripRegistrationController::class, 'show'])->name('group-trips.my-registration.show');
    Route::put('group-trips/{trip}/my-registration', [GroupTripRegistrationController::class, 'update'])->name('group-trips.my-registration.update');
    Route::delete('group-trips/{trip}/my-registration', [GroupTripRegistrationController::class, 'destroy'])->name('group-trips.my-registration.destroy');
    Route::get('profile/interests', [Profile\InterestAnswerController::class, 'show'])->name('profile.interests.show');
    Route::put('profile/interests', [Profile\InterestAnswerController::class, 'update'])->name('profile.interests.update');
    Route::get('profile/phone', [Profile\PhoneController::class, 'show'])->name('profile.phone.show');
    Route::put('profile/phone', [Profile\PhoneController::class, 'update'])->name('profile.phone.update');
    Route::get('complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::post('complaints', [ComplaintController::class, 'store'])->middleware('throttle:5,60')->name('complaints.store');
});

Route::get('geocode', GeocodeController::class)
    ->middleware(['account', 'role:admin,provider', 'throttle:geocode'])
    ->name('geocode');

Route::prefix('notifications')->name('notifications.')->middleware('account')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::patch('{notification}/read', [NotificationController::class, 'update'])->name('read');
    Route::post('read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
});

Route::prefix('provider')->name('provider.')
    ->middleware(['account', 'role:provider'])
    ->group(function () {
        Route::get('profile', [Provider\ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [Provider\ProfileController::class, 'update'])->name('profile.update');
        Route::put('contacts', [Provider\ContactController::class, 'update'])->name('contacts.update');
        Route::put('working-hours', [Provider\WorkingHoursController::class, 'update'])->name('working-hours.update');
        Route::post('main-image', [Provider\MainImageController::class, 'store'])->name('main-image.store');
        Route::delete('main-image', [Provider\MainImageController::class, 'destroy'])->name('main-image.destroy');
        Route::post('images', [Provider\ProviderImageController::class, 'store'])->name('images.store');
        Route::put('images/order', [Provider\ProviderImageController::class, 'order'])->name('images.order');
        Route::delete('images/{image}', [Provider\ProviderImageController::class, 'destroy'])->whereNumber('image')->name('images.destroy');
    });

Route::prefix('provider')->name('provider.')
    ->middleware(['account', 'role:provider', 'provider.approved'])
    ->group(function () {
        Route::get('service-templates', [Provider\ServiceTemplateController::class, 'index'])->name('service-templates.index');
        Route::get('bookings', [Provider\BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/summary', [Provider\BookingSummaryController::class, 'show'])->name('bookings.summary');
        Route::get('bookings/{booking}', [Provider\BookingController::class, 'show'])->name('bookings.show');
        Route::get('ratings', [Provider\RatingController::class, 'index'])->name('ratings.index');
        Route::get('ratings/summary', [Provider\RatingController::class, 'summary'])->name('ratings.summary');
        Route::get('integration', [Provider\IntegrationController::class, 'show'])->name('integration.show');
        Route::put('integration', [Provider\IntegrationController::class, 'update'])->name('integration.update');
        Route::delete('integration', [Provider\IntegrationController::class, 'destroy'])->name('integration.destroy');
        Route::post('integration/test', [Provider\IntegrationController::class, 'test'])->middleware('throttle:booking-connection-test')->name('integration.test');
        Route::get('services/{service}/booking-config', [Provider\BookingConfigController::class, 'show'])->name('services.booking-config.show');
        Route::put('services/{service}/booking-config', [Provider\BookingConfigController::class, 'update'])->name('services.booking-config.update');
        Route::delete('services/{service}/booking-config', [Provider\BookingConfigController::class, 'destroy'])->name('services.booking-config.destroy');
        Route::apiResource('services', Provider\ServiceController::class);
        Route::patch('services/{service}/visibility', [Provider\ServiceVisibilityController::class, 'update'])
            ->name('services.visibility.update');
        Route::apiResource('group-trips', Provider\GroupTripController::class)->parameters(['group-trips' => 'trip']);
        Route::patch('group-trips/{trip}/status', [Provider\GroupTripStatusController::class, 'update'])->name('group-trips.status.update');
        Route::post('group-trips/{trip}/images', [Provider\GroupTripImageController::class, 'store'])->name('group-trips.images.store');
        Route::put('group-trips/{trip}/images/order', [Provider\GroupTripImageController::class, 'order'])->name('group-trips.images.order');
        Route::delete('group-trips/{trip}/images/{image}', [Provider\GroupTripImageController::class, 'destroy'])->whereNumber('image')->name('group-trips.images.destroy');
        Route::get('group-trips/{trip}/registrations', [Provider\GroupTripRegistrationController::class, 'index'])->name('group-trips.registrations.index');
        Route::get('group-trips/{trip}/bookings', [Provider\GroupTripBookingController::class, 'index'])->name('group-trips.bookings.index');
        Route::post('group-trips/{trip}/bookings', [Provider\GroupTripBookingController::class, 'store'])->name('group-trips.bookings.store');
        Route::get('group-trips/{trip}/bookings/{booking}', [Provider\GroupTripBookingController::class, 'show'])->name('group-trips.bookings.show');
        Route::post('group-trips/{trip}/bookings/{booking}/cancel', [Provider\GroupTripBookingController::class, 'cancel'])->name('group-trips.bookings.cancel');
        Route::post('group-trips/{trip}/cancel', [Provider\GroupTripCancellationController::class, 'store'])->name('group-trips.cancel');
        Route::apiResource('services.periods', Provider\ServicePeriodController::class)
            ->only(['store', 'update', 'destroy'])
            ->shallow();
    });

Route::prefix('admin')->name('admin.')->middleware(['account', 'role:admin'])->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::patch('users/{user}/status', [UserStatusController::class, 'update'])->name('users.status.update');
    Route::patch('users/{user}/role', [UserRoleController::class, 'update'])->name('users.role.update');
    Route::get('providers', [ProviderController::class, 'index'])->name('providers.index');
    Route::patch('providers/{providerProfile}/review', [ProviderReviewController::class, 'update'])->name('providers.review.update');
    Route::get('ratings', [Admin\RatingController::class, 'index'])->name('ratings.index');
    Route::patch('ratings/{rating}/hide', [Admin\RatingController::class, 'hide'])->name('ratings.hide');
    Route::patch('ratings/{rating}/restore', [Admin\RatingController::class, 'restore'])->name('ratings.restore');
    Route::apiResource('complaints', Admin\ComplaintController::class)->only(['index', 'show', 'update']);
    Route::get('bookings/attention', [Admin\BookingAttentionController::class, 'index'])->name('bookings.attention');
    Route::get('bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('plans', [Admin\PlanController::class, 'index'])->name('plans.index');
    Route::get('services', [Admin\ServiceController::class, 'index'])->name('services.index');
    Route::get('group-trips', [Admin\GroupTripController::class, 'index'])->name('group-trips.index');
    Route::get('statistics', [Admin\StatisticsController::class, 'index'])->name('statistics.index');

    Route::apiResource('categories', Admin\CategoryController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('categories.sub-categories', Admin\SubCategoryController::class)
        ->only(['store', 'update', 'destroy'])
        ->shallow();
    Route::apiResource('interests', Admin\InterestController::class)->only(['index', 'store', 'update']);
    Route::apiResource('transport-modes', Admin\TransportModeController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('complaint-reasons', Admin\ComplaintReasonController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('service-templates', Admin\ServiceTemplateController::class);
    Route::apiResource('places', Admin\PlaceController::class);
    Route::post('places/{place}/images', [Admin\PlaceImageController::class, 'store'])->name('places.images.store');
    Route::put('places/{place}/images/order', [Admin\PlaceImageController::class, 'order'])->name('places.images.order');
    Route::put('places/{place}/main-image', [Admin\PlaceImageController::class, 'main'])->name('places.main-image.update');
    Route::put('place-images/{place_image}', [Admin\PlaceImageController::class, 'update'])->name('place-images.update');
    Route::delete('place-images/{place_image}', [Admin\PlaceImageController::class, 'destroy'])->name('place-images.destroy');
    Route::post('service-templates/{service_template}/fields', [Admin\TemplateFieldController::class, 'store'])
        ->name('service-templates.fields.store');
    Route::put('service-templates/{service_template}/field-order', [Admin\TemplateFieldOrderController::class, 'update'])
        ->name('service-templates.field-order.update');
    Route::put('template-fields/{template_field}', [Admin\TemplateFieldController::class, 'update'])->name('template-fields.update');
    Route::delete('template-fields/{template_field}', [Admin\TemplateFieldController::class, 'destroy'])->name('template-fields.destroy');
});
