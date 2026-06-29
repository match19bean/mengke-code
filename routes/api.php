<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseMeetingController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): array {
    return ['ok' => true];
});

// auth
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/socialRegister', [AuthController::class, 'socialRegister'])->name('socialRegister');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/verify/sms', [AuthController::class, 'verifySms'])->name('verify.sms');
Route::post('/verify/email', [AuthController::class, 'verifyEmail'])->name('verify.email');
Route::post('/verify/resend', [AuthController::class, 'resend'])->name('verify.resend');

/*
|--------------------------------------------------------------------------
| 課程（Course）/ 會議（CourseMeeting）
|--------------------------------------------------------------------------
| 讀取（GET）為公開端點，不套 auth:sanctum；控制器內以 auth('sanctum')->user()
| 取選擇性身分，決定 meeting_url 是否回傳（依老師／報名學生／時間窗）。
| 寫入與開課端點則套 auth:sanctum 保護，權限細節（本人老師／admin）於控制器處理。
*/

// 公開讀取：課程
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');

// 公開讀取：課程會議（巢狀）
Route::get('/courses/{course}/meetings', [CourseMeetingController::class, 'index'])->name('courses.meetings.index');
Route::get('/courses/{course}/meetings/{meeting}', [CourseMeetingController::class, 'show'])->name('courses.meetings.show');

// 需登入：課程與會議的寫入操作，以及老師開課取 start_url
Route::middleware('auth:sanctum')->group(function (): void {
    // 課程寫入
    Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');

    // 會議寫入（巢狀）
    Route::post('/courses/{course}/meetings', [CourseMeetingController::class, 'store'])->name('courses.meetings.store');
    Route::put('/courses/{course}/meetings/{meeting}', [CourseMeetingController::class, 'update'])->name('courses.meetings.update');
    Route::delete('/courses/{course}/meetings/{meeting}', [CourseMeetingController::class, 'destroy'])->name('courses.meetings.destroy');

    // 老師開課：即時取得含 ZAK token 的 start_url
    Route::get('/courses/{course}/meetings/{meeting}/start-meeting', [CourseMeetingController::class, 'startMeeting'])->name('courses.meetings.start');

    // 測試用：簡訊 / 信件發送（FormRequest authorize 限 admin / super admin）
    Route::post('/test/sms', [TestController::class, 'sendSms'])->name('test.sms');
    Route::post('/test/mail', [TestController::class, 'sendMail'])->name('test.mail');
});
