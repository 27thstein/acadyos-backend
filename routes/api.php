<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ------------------------
// Auth Routes
// ------------------------
Route::prefix('auth')->group(function () {
    // Register a new school (with admin)
    Route::post('/register-school', [AuthController::class, 'registerSchool']);
    
    // Login any user
    Route::post('/login', [AuthController::class, 'login']);

    // Routes requiring authentication
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// ------------------------
// Dashboard Routes
// ------------------------
Route::middleware(['auth:sanctum'])->prefix('dashboard')->group(function () {

    // ------------------------
    // Admin Routes
    // ------------------------
    Route::prefix('admin')->group(function () {
        // Route::get('/overview', [DashboardController::class, 'adminOverview']);
        // Route::get('/students', [DashboardController::class, 'adminStudents']);
        // Route::get('/teachers', [DashboardController::class, 'adminTeachers']);
        // Route::get('/classes', [DashboardController::class, 'adminClasses']);
        // Route::get('/subjects', [DashboardController::class, 'adminSubjects']);
        // Route::get('/exams', [DashboardController::class, 'adminExams']);
        // Route::get('/fees', [DashboardController::class, 'adminFees']);
        // Route::get('/payments', [DashboardController::class, 'adminPayments']);
        // Route::get('/attendance', [DashboardController::class, 'adminAttendance']);
        // Route::get('/timetables', [DashboardController::class, 'adminTimetables']);
        // Route::get('/announcements', [DashboardController::class, 'adminAnnouncements']);
    });

    // ------------------------
    // Teacher Routes
    // ------------------------
    Route::prefix('teacher')->group(function () {
        // Route::get('/overview', [DashboardController::class, 'teacherOverview']);
        // Route::get('/my-classes', [DashboardController::class, 'teacherClasses']);
        // Route::get('/my-subjects', [DashboardController::class, 'teacherSubjects']);
        // Route::get('/attendance', [DashboardController::class, 'teacherAttendance']);
        // Route::get('/grades', [DashboardController::class, 'teacherGrades']);
        // Route::get('/timetables', [DashboardController::class, 'teacherTimetables']);
        // Route::get('/announcements', [DashboardController::class, 'teacherAnnouncements']);
    });

    // ------------------------
    // Parent Routes
    // ------------------------
    Route::prefix('parent')->group(function () {
        // Route::get('/overview', [DashboardController::class, 'parentOverview']);
        // Route::get('/children', [DashboardController::class, 'parentChildren']);
        // Route::get('/attendance', [DashboardController::class, 'parentAttendance']);
        // Route::get('/grades', [DashboardController::class, 'parentGrades']);
        // Route::get('/announcements', [DashboardController::class, 'parentAnnouncements']);
    });

    // ------------------------
    // Student Routes
    // ------------------------
    Route::prefix('student')->group(function () {
        // Route::get('/overview', [DashboardController::class, 'studentOverview']);
        // Route::get('/attendance', [DashboardController::class, 'studentAttendance']);
        // Route::get('/grades', [DashboardController::class, 'studentGrades']);
        // Route::get('/timetables', [DashboardController::class, 'studentTimetables']);
        // Route::get('/announcements', [DashboardController::class, 'studentAnnouncements']);
    });

});