<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
/*
|--------------------------------------------------------------------------
| Controllers Import
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HomePageController;
use App\Http\Controllers\Api\HospitalController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\NotificationController;
use App\Services\FCMService;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/google-login', [AuthController::class, 'googleLogin']);

// Hospitals
Route::get('/hospitals', [HospitalController::class, 'index']);

// Appointment (requires auth)
Route::post('/appointments/create', [AppointmentController::class, 'store'])
    ->middleware('auth:sanctum');


/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // User
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/update-profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Home
    Route::get('/home', [HomePageController::class, 'index']);
    Route::post('/toggle-donation', [HomePageController::class, 'toggleDonation']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);

    // Send Notifications
    Route::post('/notify/user', [NotificationController::class, 'sendToUser']);
    Route::post('/notify/all', [NotificationController::class, 'sendToAll']);

    // Save FCM Token
    Route::post('/save-fcm-token', [NotificationController::class, 'saveToken']);
});


/*
|--------------------------------------------------------------------------
| 🔥 Test FCM Route — Works Without Auth
|--------------------------------------------------------------------------
*/use App\Models\User;


Route::get('/notify/user', function  (Request $request) {

    $users = User::whereNotNull('fcm_token')->get();

    foreach ($users as $user) {
        FCMService::send(
            $user->fcm_token,
            $request->title,
            $request->body,
            [
                "click_action" => "FLUTTER_NOTIFICATION_CLICK",
                "user_id" => (string)$user->id
            ]
        );
    }

    return "✅ تم إرسال الإشعارات للجميع";
});
