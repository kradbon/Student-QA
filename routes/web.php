<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\PlatformSettingsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\AtlasController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RecoveryController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PathController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/storage/avatars/{filename}', AvatarController::class)
    ->where('filename', '[a-zA-Z0-9]{40}\.(jpg|jpeg|png|webp)')->withoutMiddleware('web');
Route::get('/ready', ReadinessController::class)
    ->withoutMiddleware('web')->name('ready');
Route::get('/', LandingController::class)->name('home');
Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
Route::get('/paths', [PathController::class, 'index'])->name('paths.index');
Route::post('/paths', [PathController::class, 'store'])->middleware(['auth', 'role:moderator,admin', 'throttle:12,1'])->name('paths.store');
Route::patch('/paths/{path}', [PathController::class, 'archive'])->middleware(['auth', 'role:moderator,admin'])->name('paths.archive');
Route::put('/paths/{path}/progress', [PathController::class, 'progress'])->whereNumber('path')->middleware(['auth', 'role:student'])->name('paths.progress');
Route::get('/atlas', [AtlasController::class, 'index'])->middleware('throttle:60,1')->name('atlas');
Route::match(['put', 'delete'], '/topics/{category}/follow', [AtlasController::class, 'follow'])->middleware(['auth', 'role:student', 'throttle:30,1'])->name('topics.follow');
Route::get('/tags', [CommunityController::class, 'tags'])->name('community.tags');
Route::get('/users/{member}', [CommunityController::class, 'profile'])->whereNumber('member')->name('community.profile');
Route::post('/student/onboarding', [StudentDashboardController::class, 'onboard'])->middleware(['auth', 'role:student'])->name('student.onboard');
Route::get('/users', [CommunityController::class, 'users'])->name('community.users');
Route::get('/leaderboard', [CommunityController::class, 'leaderboard'])->name('community.leaderboard');
Route::get('/questions/similar', [QuestionController::class, 'similar'])->middleware(['auth', 'throttle:30,1'])->name('questions.similar');
Route::get('/questions/{question}', [QuestionController::class, 'show'])->whereNumber('question')->name('questions.show');
Route::post('/language', function (Request $request) {
    $data = $request->validate(['locale' => ['required', 'in:tj,ru,en']]);
    $request->session()->put('locale', $data['locale']);
    if ($request->user()) {
        $request->user()->update(['locale' => $data['locale']]);
    }

    return back();
})->name('language.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/forgot-password', [RecoveryController::class, 'form'])->name('password.request');
    Route::post('/forgot-password', [RecoveryController::class, 'send'])->middleware('throttle:3,10')->name('password.email');
    Route::get('/reset-password/{token}', [RecoveryController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [RecoveryController::class, 'reset'])->middleware('throttle:5,10')->name('password.update');
    Route::get('/challenge', [RecoveryController::class, 'form'])->name('challenge');
    Route::post('/challenge', [RecoveryController::class, 'confirm'])->middleware('throttle:5,5')->name('challenge.confirm');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/profile/account', [AccountController::class, 'manage'])->middleware('throttle:6,5')->name('account.manage');
    Route::get('/email/verify/{id}/{hash}', [RecoveryController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verify', [RecoveryController::class, 'resend'])->middleware('throttle:3,10')->name('verification.send');
    Route::get('/questions/{question}/revisions', [RevisionController::class, 'question'])->name('questions.revisions');
    Route::get('/answers/{answer}/revisions', [RevisionController::class, 'answer'])->name('answers.revisions');
    Route::middleware('role:student')->prefix('study')->name('study.')->group(function (): void {
        Route::get('/', [StudyController::class, 'index'])->name('index');
        Route::get('/review', [StudyController::class, 'review'])->name('review');
        Route::patch('/folder', [StudyController::class, 'folder'])->name('folder');
        Route::delete('/notes/{note}', [StudyController::class, 'forget'])->whereNumber('note')->name('forget');
        Route::get('/export', [StudyController::class, 'export'])->middleware('throttle:6,1')->name('export');
        Route::put('/questions/{question}', [StudyController::class, 'store'])->middleware('throttle:60,1')->name('store');
        Route::patch('/{item}', [StudyController::class, 'update'])->whereNumber('item')->name('update');
        Route::delete('/{item}', [StudyController::class, 'destroy'])->whereNumber('item')->name('destroy');
        Route::post('/{item}/grade', [StudyController::class, 'grade'])->whereNumber('item')->name('grade');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/settings', fn () => redirect()->route('profile.edit'))->name('settings');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/student/dashboard', StudentDashboardController::class)->middleware('role:student')->name('student.dashboard');
    Route::get('/student/questions/create', [QuestionController::class, 'create'])->middleware('role:student')->name('student.questions.create');
    Route::get('/student/questions', [StudentDashboardController::class, 'questions'])->middleware('role:student')->name('student.questions');
    Route::get('/student/answers', [StudentDashboardController::class, 'answers'])->middleware('role:student')->name('student.answers');

    Route::get('/questions/create', [QuestionController::class, 'create'])->middleware('role:student')->name('questions.create');
    Route::get('/ask', [QuestionController::class, 'create'])->middleware('role:student')->name('questions.ask');
    Route::post('/questions', [QuestionController::class, 'store'])->middleware('throttle:10,1')->name('questions.store');
    Route::resource('questions', QuestionController::class)->only(['edit', 'update', 'destroy']);
    Route::post('/questions/{question}/answers', [AnswerController::class, 'store'])->middleware('throttle:10,1')->name('answers.store');
    Route::put('/answers/{answer}', [AnswerController::class, 'update'])->name('answers.update');
    Route::delete('/answers/{answer}', [AnswerController::class, 'destroy'])->name('answers.destroy');
    Route::post('/questions/preview', [QuestionController::class, 'preview'])->middleware('throttle:30,1')->name('questions.preview');
    Route::delete('/answers/{answer}/accept', [AnswerController::class, 'unaccept'])->middleware('throttle:15,1')->name('answers.unaccept');
    Route::post('/answers/{answer}/accept', [AnswerController::class, 'accept'])->middleware('throttle:15,1')->name('answers.accept');
    Route::post('/questions/{question}/vote', [QuestionController::class, 'vote'])->middleware('throttle:30,1')->name('questions.vote');
    Route::patch('/questions/{question}/close', [QuestionController::class, 'close'])->name('questions.close');
    Route::post('/answers/{answer}/vote', [AnswerController::class, 'vote'])->middleware('throttle:30,1')->name('answers.vote');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'question'])->name('attachments.question');
    Route::get('/answer-attachments/{attachment}', [AttachmentController::class, 'answer'])->name('attachments.answer');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:5,1')->name('reports.store');
    Route::put('/notifications/preferences', [NotificationController::class, 'preferences'])->name('notifications.preferences');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

Route::prefix('moderator')->name('moderator.')->middleware(['auth', 'role:moderator,admin'])->group(function (): void {
    Route::get('/', [ModerationController::class, 'dashboard'])->name('dashboard');
    Route::post('/cases/{type}/{id}', [ModerationController::class, 'assign'])->whereIn('type', ['question', 'report'])->whereNumber('id')->name('assign');
    Route::post('/bulk', [ModerationController::class, 'bulk'])->name('bulk');
    Route::get('/queue', [ModerationController::class, 'queue'])->name('queue');
    Route::get('/content', [ModerationController::class, 'content'])->name('content');
    Route::post('/questions/{question}/{decision}', [ModerationController::class, 'question'])->name('questions.review');
    Route::post('/content/{question}/{decision}', [ModerationController::class, 'contentAction'])->name('content.action');
    Route::post('/answers/{answer}/{decision}', [ModerationController::class, 'answerAction'])->name('answers.action');
    Route::post('/reports/{report}/{decision}', [ModerationController::class, 'report'])->name('reports.review');
    Route::get('/history', [ModerationController::class, 'history'])->name('history');
    Route::get('/users', [ModerationController::class, 'users'])->name('users.index');
    Route::post('/users/{user}/action', [ModerationController::class, 'account'])->name('users.action');
});

Route::get('/review', fn () => redirect()->route('moderator.queue'))
    ->middleware(['auth', 'role:moderator,admin'])->name('review');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/reports/{type}', [AdminController::class, 'export'])->name('export');
    Route::get('/settings', [PlatformSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [PlatformSettingsController::class, 'update'])->name('settings.update');
    Route::get('/content', [AdminContentController::class, 'index'])->name('content.index');
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
});
