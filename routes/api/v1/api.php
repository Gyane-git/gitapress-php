<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\RegistrationController;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\BannerController;
use App\Http\Controllers\API\V1\CategoryController;
use App\Http\Controllers\API\V1\GuruController;
use App\Http\Controllers\API\V1\AudioController;
use App\Http\Controllers\API\V1\VideoController;
use App\Http\Controllers\API\V1\BookController;
use App\Http\Controllers\API\V1\MagazineController;
use App\Http\Controllers\API\V1\CustomerController;

    Route::post('/register', [RegistrationController::class, 'register']);
    Route::post('/verify-account', [RegistrationController::class, 'VerifyAccount']);
    Route::post('/resend-code', [RegistrationController::class, 'ResendCode']);

    Route::group(['prefix' => 'auth'], function () {
        Route::post('/forgot-password-code', [AuthController::class, 'forgot_password_code']);
        Route::post('/reset-password-verify', [AuthController::class, 'reset_password_verify']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::get('/banners', [BannerController::class, 'get_banners']);
    Route::get('/categories', [CategoryController::class, 'get_categories']);
    Route::get('/gurus', [GuruController::class, 'get_gurus']);
    Route::get('/audios', [AudioController::class, 'get_audios']);
    Route::get('/videos', [VideoController::class, 'get_videos']);
    Route::get('/books', [BookController::class, 'get_books']);
    Route::get('/books-by-categories', [BookController::class, 'get_books_by_category']);
    Route::get('/audios-by-categories', [AudioController::class, 'get_audios_by_category']);
    Route::get('/prabachans-by-categories', [AudioController::class, 'get_prabachans_by_category']);
    
    Route::get('/magazines', [MagazineController::class, 'get_magazines']);

    Route::group(['prefix' => 'customer', 'middleware' => 'auth:api'], function () {
        Route::get('info', [CustomerController::class, 'get_info']);
        Route::post('update-profile', [CustomerController::class, 'update_profile']);
        Route::post('change-password', [CustomerController::class, 'change_password']);
        Route::delete('remove-account', [CustomerController::class, 'remove_account']);
    });
