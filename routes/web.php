<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\VolunteerApplicationController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');
Route::get('/volunteer', [VolunteerController::class, 'create'])->name('volunteer.create');
Route::post('/volunteer', [VolunteerController::class, 'store'])->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
Route::get('/invite/{token}', [TeamInviteController::class, 'show'])->name('invites.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'showPasswordForm'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');

    Route::post('/teams/{team}/requests', [TeamController::class, 'requestJoin'])->name('teams.requests.store');
    Route::post('/team-requests/{joinRequest}/withdraw', [TeamController::class, 'withdrawRequest'])->name('teams.requests.withdraw');
    Route::post('/team-requests/{joinRequest}/approve', [TeamController::class, 'approveRequest'])->name('teams.requests.approve');
    Route::post('/team-requests/{joinRequest}/reject', [TeamController::class, 'rejectRequest'])->name('teams.requests.reject');
    Route::post('/teams/{team}/kick/{member}', [TeamController::class, 'kickMember'])->name('teams.kick');
    Route::post('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::post('/teams/{team}/transfer-captaincy', [TeamController::class, 'transferCaptaincy'])->name('teams.transfer-captaincy');
    Route::post('/teams/{team}/invites', [TeamInviteController::class, 'store'])->name('teams.invites.store');
    Route::post('/teams/{team}/invites/{invite}/revoke', [TeamInviteController::class, 'revoke'])->name('teams.invites.revoke');
    Route::post('/invite/{token}', [TeamInviteController::class, 'accept'])->name('invites.accept');

    Route::post('/events/{event}/register', [EventRegistrationController::class, 'store'])->whereNumber('event')->name('events.registrations.store');
    Route::post('/events/{event}/waitlist', [EventRegistrationController::class, 'joinWaitlist'])->whereNumber('event')->name('events.waitlist.store');
    Route::post('/events/{event}/cancel-registration', [EventRegistrationController::class, 'cancel'])->whereNumber('event')->name('events.registrations.cancel');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    Route::post('/events/{event}/status', [EventController::class, 'changeStatus'])->whereNumber('event')->name('events.status');
    Route::post('/events/{event}/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->whereNumber(['event', 'registration'])->name('events.registrations.exclude');
    Route::post('/events/{event}/attendance', [EventRegistrationController::class, 'saveAttendance'])->whereNumber('event')->name('events.attendance');

    Route::get('/applications', [VolunteerApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/{application}/approve', [VolunteerApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [VolunteerApplicationController::class, 'reject'])->name('applications.reject');

    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [UserAdminController::class, 'exportCsv'])->name('users.export');
    Route::post('/users/{user}/block', [UserAdminController::class, 'block'])->name('users.block');
    Route::post('/users/{user}/unblock', [UserAdminController::class, 'unblock'])->name('users.unblock');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'exportEventCsv'])->whereNumber('event')->name('reports.event.csv');
    Route::get('/reports/events/{event}', [ReportController::class, 'event'])->whereNumber('event')->name('reports.event');
});
