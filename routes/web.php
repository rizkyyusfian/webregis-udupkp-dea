<?php

use App\Domain\Accounts\Enums\UserRole;
use App\Http\Controllers\Admin\ApplicationReviewController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ParticipantAccountController;
use App\Http\Controllers\Admin\PublicContentController;
use App\Http\Controllers\Admin\ReferenceDataController;
use App\Http\Controllers\Admin\RegistrationPeriodController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RequirementController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\ParticipantAuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Participant\BiodataPdfController;
use App\Http\Controllers\Participant\CancelRegistrationController;
use App\Http\Controllers\Participant\DocumentUploadController;
use App\Http\Controllers\Participant\ProfileController;
use App\Http\Controllers\Participant\RegistrationProofPdfController;
use App\Http\Controllers\Participant\RegistrationRevisionController;
use App\Http\Controllers\Participant\RegistrationWizardController;
use App\Http\Controllers\PrivateDocumentController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PublicContentDownloadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privasi', 'public.privacy')->name('privacy');
Route::get('/unduhan/{publicContent}', PublicContentDownloadController::class)->name('public-content.download');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [ParticipantAuthController::class, 'showRegistration'])
        ->name('participant.register');
    Route::post('/daftar', [ParticipantAuthController::class, 'register'])
        ->name('participant.register.store');
    Route::get('/masuk', [ParticipantAuthController::class, 'showLogin'])
        ->name('participant.login');
    Route::post('/masuk', [ParticipantAuthController::class, 'login'])
        ->name('participant.login.store');
    Route::get('/administrator/masuk', [AdminAuthController::class, 'showLogin'])
        ->name('admin.login');
    Route::post('/administrator/masuk', [AdminAuthController::class, 'login'])
        ->name('admin.login.store');
});

Route::view('/lupa-kata-sandi', 'auth.forgot-password')->name('password.forgot');

Route::middleware(['auth', 'idle', 'sensitive.no-store'])->group(function () {
    Route::get('/berkas/{documentUpload}', PrivateDocumentController::class)->name('documents.show');

    Route::post('/keluar', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');

    Route::get('/ubah-kata-sandi', [ChangePasswordController::class, 'edit'])->name('password.change.edit');
    Route::put('/ubah-kata-sandi', [ChangePasswordController::class, 'update'])->name('password.change.update');

    Route::middleware(['role:'.UserRole::Participant->value, 'password.changed'])
        ->prefix('peserta')
        ->name('participant.')
        ->group(function () {
            Route::get('/', [ProfileController::class, 'dashboard'])->name('dashboard');
            Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('/persyaratan/{periodRequirement}/unggah', [DocumentUploadController::class, 'store'])->name('documents.store');
            Route::get('/registrasi', [RegistrationWizardController::class, 'create'])->name('registrations.create');
            Route::post('/registrasi/draf', [RegistrationWizardController::class, 'storeDraft'])->name('registrations.draft');
            Route::post('/registrasi/{registration}/kirim', [RegistrationWizardController::class, 'submit'])->name('registrations.submit');
            Route::get('/registrasi/{registration}', [RegistrationWizardController::class, 'show'])->name('registrations.show');
            Route::get('/registrasi/{registration}/biodata.pdf', BiodataPdfController::class)->name('registrations.biodata');
            Route::get('/registrasi/{registration}/bukti-registrasi.pdf', RegistrationProofPdfController::class)->name('registrations.proof');
            Route::patch('/registrasi/{registration}/batalkan', CancelRegistrationController::class)->name('registrations.cancel');
            Route::get('/registrasi/{registration}/perbaikan', [RegistrationRevisionController::class, 'edit'])->name('revisions.edit');
            Route::patch('/registrasi/{registration}/perbaikan', [RegistrationRevisionController::class, 'update'])->name('revisions.update');
            Route::post('/registrasi/{registration}/perbaikan/dokumen/{snapshotKey}', [RegistrationRevisionController::class, 'uploadDocument'])->name('revisions.document');
            Route::post('/registrasi/{registration}/perbaikan/kirim', [RegistrationRevisionController::class, 'submit'])->name('revisions.submit');
            Route::patch('/notifikasi/{notification}/dibaca', [NotificationController::class, 'read'])->name('notifications.read');
        });

    Route::middleware(['role:'.UserRole::Admin->value, 'password.changed', 'audit.admin'])
        ->prefix('administrator')
        ->name('admin.')
        ->group(function () {
            Route::view('/', 'admin.dashboard')->name('dashboard');

            Route::get('/periode', [RegistrationPeriodController::class, 'index'])->name('periods.index');
            Route::post('/periode', [RegistrationPeriodController::class, 'store'])->name('periods.store');
            Route::put('/periode/{registrationPeriod}', [RegistrationPeriodController::class, 'update'])->name('periods.update');
            Route::patch('/periode/{registrationPeriod}/nonaktifkan', [RegistrationPeriodController::class, 'deactivate'])->name('periods.deactivate');

            Route::get('/referensi', [ReferenceDataController::class, 'index'])->name('references.index');
            Route::post('/referensi/kategori', [ReferenceDataController::class, 'storeCategory'])->name('references.categories.store');
            Route::patch('/referensi/kategori/{examCategory}/aktifkan', [ReferenceDataController::class, 'activateCategory'])->name('references.categories.activate');
            Route::patch('/referensi/kategori/{examCategory}/nonaktifkan', [ReferenceDataController::class, 'deactivateCategory'])->name('references.categories.deactivate');
            Route::post('/referensi/jenjang', [ReferenceDataController::class, 'storeLevel'])->name('references.levels.store');
            Route::patch('/referensi/jenjang/{upkpLevel}/aktifkan', [ReferenceDataController::class, 'activateLevel'])->name('references.levels.activate');
            Route::patch('/referensi/jenjang/{upkpLevel}/nonaktifkan', [ReferenceDataController::class, 'deactivateLevel'])->name('references.levels.deactivate');
            Route::post('/referensi/instansi', [ReferenceDataController::class, 'storeInstitution'])->name('references.institutions.store');
            Route::put('/referensi/instansi/{institution}', [ReferenceDataController::class, 'updateInstitution'])->name('references.institutions.update');
            Route::patch('/referensi/instansi/{institution}/aktifkan', [ReferenceDataController::class, 'activateInstitution'])->name('references.institutions.activate');
            Route::patch('/referensi/instansi/{institution}/nonaktifkan', [ReferenceDataController::class, 'deactivateInstitution'])->name('references.institutions.deactivate');
            Route::post('/referensi/unit-kerja', [ReferenceDataController::class, 'storeWorkUnit'])->name('references.work-units.store');
            Route::put('/referensi/unit-kerja/{workUnit}', [ReferenceDataController::class, 'updateWorkUnit'])->name('references.work-units.update');
            Route::patch('/referensi/unit-kerja/{workUnit}/aktifkan', [ReferenceDataController::class, 'activateWorkUnit'])->name('references.work-units.activate');
            Route::patch('/referensi/unit-kerja/{workUnit}/nonaktifkan', [ReferenceDataController::class, 'deactivateWorkUnit'])->name('references.work-units.deactivate');

            Route::get('/persyaratan', [RequirementController::class, 'index'])->name('requirements.index');
            Route::post('/persyaratan', [RequirementController::class, 'store'])->name('requirements.store');
            Route::put('/persyaratan/{requirement}', [RequirementController::class, 'revise'])->name('requirements.revise');
            Route::patch('/persyaratan/{requirement}/aktifkan', [RequirementController::class, 'activate'])->name('requirements.activate');
            Route::patch('/persyaratan/{requirement}/nonaktifkan', [RequirementController::class, 'deactivate'])->name('requirements.deactivate');
            Route::post('/penerapan-persyaratan', [RequirementController::class, 'storeApplicability'])->name('requirements.applicabilities.store');
            Route::patch('/penerapan-persyaratan/{periodRequirement}/nonaktifkan', [RequirementController::class, 'deactivateApplicability'])->name('requirements.applicabilities.deactivate');

            Route::get('/pengajuan', [ApplicationReviewController::class, 'index'])->name('applications.index');
            Route::get('/pengajuan/{registration}', [ApplicationReviewController::class, 'review'])->name('applications.review');
            Route::post('/pengajuan/{registration}/mulai-verifikasi', [ApplicationReviewController::class, 'start'])->name('applications.start-review');
            Route::put('/pengajuan/{registration}/item', [ApplicationReviewController::class, 'saveItem'])->name('applications.items.save');
            Route::post('/pengajuan/{registration}/minta-perbaikan', [ApplicationReviewController::class, 'requestRevision'])->name('applications.request-revision');
            Route::post('/pengajuan/{registration}/verifikasi', [ApplicationReviewController::class, 'verify'])->name('applications.verify');
            Route::post('/pengajuan/{registration}/tidak-memenuhi-syarat', [ApplicationReviewController::class, 'markIneligible'])->name('applications.ineligible');
            Route::post('/pengajuan/{registration}/batalkan', [ApplicationReviewController::class, 'cancel'])->name('applications.cancel');

            Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/laporan/excel', [ReportController::class, 'excel'])->name('reports.excel');
            Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

            Route::get('/konten-publik', [PublicContentController::class, 'index'])->name('content.index');
            Route::post('/konten-publik', [PublicContentController::class, 'store'])->name('content.store');
            Route::put('/konten-publik/{publicContent}', [PublicContentController::class, 'update'])->name('content.update');
            Route::patch('/konten-publik/{publicContent}/aktifkan', [PublicContentController::class, 'activate'])->name('content.activate');
            Route::patch('/konten-publik/{publicContent}/nonaktifkan', [PublicContentController::class, 'deactivate'])->name('content.deactivate');

            Route::get('/akun-peserta', [ParticipantAccountController::class, 'index'])->name('participants.index');
            Route::patch('/akun-peserta/{participant}/kata-sandi', [ParticipantAccountController::class, 'resetPassword'])->name('participants.password');
            Route::patch('/akun-peserta/{participant}/nip', [ParticipantAccountController::class, 'correctNip'])->name('participants.nip');
            Route::patch('/akun-peserta/{participant}/nonaktifkan', [ParticipantAccountController::class, 'deactivate'])->name('participants.deactivate');
            Route::patch('/akun-peserta/{participant}/aktifkan', [ParticipantAccountController::class, 'activate'])->name('participants.activate');
            Route::get('/log-aktivitas', [AuditLogController::class, 'index'])->name('audit.index');
        });
});
