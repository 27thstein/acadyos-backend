<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Main\ClassroomController;
use App\Http\Controllers\Main\SectionController;
use App\Http\Controllers\UserManmagement\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ------------------------
// Auth Routes
// ------------------------
Route::prefix('auth')->group(function () {
    // Register a new school (with admin)
    Route::post('/register-school', [AuthController::class, 'registerSchool']);

    // Email verification
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->name('verification.verify');

    Route::post('/email/resend', [AuthController::class, 'resendVerificationEmail'])
        ->name('verification.resend');

    // Login any user
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/sanctum/csrf-cookie', [AuthController::class, 'getCsrfToken']);
    // Routes requiring authentication
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/select-school', [AuthController::class, 'selectSchool']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// ------------------------
// Dashboard Routes
// ------------------------
Route::middleware(['auth:sanctum', 'verified'])->prefix('app')->group(function () {

    Route::prefix('classrooms')->group(function () {
        // List classrooms
        Route::get('/', [ClassroomController::class, 'index'])
            ->name('classrooms.index');

        // Create classroom
        Route::post('/create', [ClassroomController::class, 'store'])
            ->name('classrooms.store');

        // Show classroom
        Route::get('{classroom}', [ClassroomController::class, 'show'])
            ->name('classrooms.show');

        // Update classroom
        Route::put('{classroom}', [ClassroomController::class, 'update'])
            ->name('classrooms.update');

        // Delete classroom
        Route::delete('{classroom}', [ClassroomController::class, 'destroy'])
            ->name('classrooms.destroy');
    });

     Route::prefix('sections')->group(function () {
        // List sections
        Route::get('/', [SectionController::class, 'index'])
            ->name('sections.index');

        // Create section
        Route::post('/create', [SectionController::class, 'store'])
            ->name('sections.store');

        // Show section
        Route::get('{section}', [SectionController::class, 'show'])
            ->name('sections.show');

        // Update section
        Route::put('{section}', [SectionController::class, 'update'])
            ->name('sections.update');

        // Delete section
        Route::delete('{section}', [SectionController::class, 'destroy'])
            ->name('sections.destroy');
    });

    // Users CRUD
    Route::prefix('users')->group(function () {

        // List users (cursor pagination)
        Route::get('/', [UserController::class, 'index'])
            ->name('users.index');

        // Create a new user
        Route::post('/create', [UserController::class, 'store'])
            ->name('users.store');

        // Show a single user
        Route::get('{user}', [UserController::class, 'show'])
            ->name('users.show');

        // Update a user
        Route::put('{user}', [UserController::class, 'update'])
            ->name('users.update');

        // Delete a user
        Route::delete('{user}', [UserController::class, 'destroy'])
            ->name('users.destroy');
    });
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