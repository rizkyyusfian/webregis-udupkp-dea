<?php

use App\Domain\Accounts\Enums\UserRole;
use App\Http\Controllers\Admin\ApplicationReviewController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ParticipantAccountController;
use App\Http\Controllers\Admin\ReferenceDataController;
use App\Http\Controllers\Admin\RegistrationPeriodController;
use App\Http\Controllers\Admin\ReportController;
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
use App\Http\Controllers\Public\OfflinePageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privasi', 'public.privacy')->name('privacy');
Route::get('/pwa/{page}', OfflinePageController::class)
    ->whereIn('page', ['beranda', 'privasi']);

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [ParticipantAuthController::class, 'showRegistration'])
        ->name('participant.register');
    Route::post('/daftar', [ParticipantAuthController::class, 'register'])
        ->name('participant.register.store');
    Route::get('/masuk', [ParticipantAuthController::class, 'showLogin'])
        ->name('participant.login');
    Route::post('/masuk', [ParticipantAuthController::class, 'login'])
        ->name('participant.login.store');
    Route::get('/admin/masuk', [AdminAuthController::class, 'showLogin'])
        ->name('admin.login');
    Route::post('/admin/masuk', [AdminAuthController::class, 'login'])
        ->name('admin.login.store');
    Route::view('/lupa-kata-sandi', 'auth.forgot-password')->name('password.forgot');
});

Route::middleware(['auth', 'idle', 'sensitive.no-store'])->group(function () {
    Route::get('/berkas/{documentUpload}', PrivateDocumentController::class)->name('documents.show');
    Route::get('/berkas/{documentUpload}/pratinjau', [PrivateDocumentController::class, 'preview'])->name('documents.preview');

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
            Route::get('/registrasi', [RegistrationWizardController::class, 'create'])->name('pendaftaran.create');
            Route::post('/registrasi/periksa', [RegistrationWizardController::class, 'check'])->name('pendaftaran.check');
            Route::post('/registrasi/{registration}/kirim', [RegistrationWizardController::class, 'submit'])->name('pendaftaran.submit');
            Route::get('/registrasi/{registration}', [RegistrationWizardController::class, 'show'])->name('pendaftaran.show');
            Route::get('/registrasi/{registration}/biodata.pdf', BiodataPdfController::class)->name('pendaftaran.biodata');
            Route::get('/registrasi/{registration}/bukti-registrasi.pdf', RegistrationProofPdfController::class)->name('pendaftaran.proof');
            Route::patch('/registrasi/{registration}/batalkan', CancelRegistrationController::class)->name('pendaftaran.cancel');
            Route::get('/registrasi/{registration}/perbaikan', [RegistrationRevisionController::class, 'edit'])->name('revisions.edit');
            Route::patch('/registrasi/{registration}/perbaikan', [RegistrationRevisionController::class, 'update'])->name('revisions.update');
            Route::post('/registrasi/{registration}/perbaikan/dokumen/{snapshotKey}', [RegistrationRevisionController::class, 'uploadDocument'])->name('revisions.document');
            Route::post('/registrasi/{registration}/perbaikan/kirim', [RegistrationRevisionController::class, 'submit'])->name('revisions.submit');
            Route::patch('/notifikasi/{notification}/dibaca', [NotificationController::class, 'read'])->name('notifications.read');
        });

    Route::middleware(['role:'.UserRole::Admin->value, 'password.changed'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');

            Route::get('/periode', [RegistrationPeriodController::class, 'index'])->name('periods.index');
            Route::post('/periode', [RegistrationPeriodController::class, 'store'])->name('periods.store');
            Route::put('/periode/{registrationPeriod}', [RegistrationPeriodController::class, 'update'])->name('periods.update');
            Route::patch('/periode/{registrationPeriod}/nonaktifkan', [RegistrationPeriodController::class, 'deactivate'])->name('periods.deactivate');

            Route::get('/referensi', [ReferenceDataController::class, 'index'])->name('references.index');
            Route::post('/referensi/opd', [ReferenceDataController::class, 'storeOpd'])->name('references.opds.store');
            Route::put('/referensi/opd/{workUnit}', [ReferenceDataController::class, 'updateOpd'])->name('references.opds.update');
            Route::patch('/referensi/opd/{workUnit}/aktifkan', [ReferenceDataController::class, 'activateOpd'])->name('references.opds.activate');
            Route::patch('/referensi/opd/{workUnit}/nonaktifkan', [ReferenceDataController::class, 'deactivateOpd'])->name('references.opds.deactivate');
            Route::post('/referensi/pangkat-golongan', [ReferenceDataController::class, 'storeRankGrade'])->name('references.rank-grades.store');
            Route::put('/referensi/pangkat-golongan/{rankGrade}', [ReferenceDataController::class, 'updateRankGrade'])->name('references.rank-grades.update');
            Route::patch('/referensi/pangkat-golongan/{rankGrade}/aktifkan', [ReferenceDataController::class, 'activateRankGrade'])->name('references.rank-grades.activate');
            Route::patch('/referensi/pangkat-golongan/{rankGrade}/nonaktifkan', [ReferenceDataController::class, 'deactivateRankGrade'])->name('references.rank-grades.deactivate');
            Route::post('/referensi/eselon', [ReferenceDataController::class, 'storeEchelon'])->name('references.eselon.store');
            Route::put('/referensi/eselon/{echelon}', [ReferenceDataController::class, 'updateEchelon'])->name('references.eselon.update');
            Route::patch('/referensi/eselon/{echelon}/aktifkan', [ReferenceDataController::class, 'activateEchelon'])->name('references.eselon.activate');
            Route::patch('/referensi/eselon/{echelon}/nonaktifkan', [ReferenceDataController::class, 'deactivateEchelon'])->name('references.eselon.deactivate');
            Route::post('/referensi/pendidikan', [ReferenceDataController::class, 'storeEducation'])->name('references.education.store');
            Route::put('/referensi/pendidikan/{educationLevel}', [ReferenceDataController::class, 'updateEducation'])->name('references.education.update');
            Route::patch('/referensi/pendidikan/{educationLevel}/aktifkan', [ReferenceDataController::class, 'activateEducation'])->name('references.education.activate');
            Route::patch('/referensi/pendidikan/{educationLevel}/nonaktifkan', [ReferenceDataController::class, 'deactivateEducation'])->name('references.education.deactivate');

            Route::get('/pengajuan', [ApplicationReviewController::class, 'index'])->name('applications.index');
            Route::get('/pengajuan/{registration}/riwayat', [ApplicationReviewController::class, 'history'])->name('applications.history');
            Route::get('/pengajuan/{registration}', [ApplicationReviewController::class, 'review'])->name('applications.review');
            Route::post('/pengajuan/{registration}/minta-perbaikan', [ApplicationReviewController::class, 'requestRevision'])->name('applications.request-revision');
            Route::post('/pengajuan/{registration}/verifikasi', [ApplicationReviewController::class, 'verify'])->name('applications.verify');
            Route::post('/pengajuan/{registration}/tidak-memenuhi-syarat', [ApplicationReviewController::class, 'markIneligible'])->name('applications.ineligible');
            Route::post('/pengajuan/{registration}/batalkan', [ApplicationReviewController::class, 'cancel'])->name('applications.cancel');

            Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/laporan/excel', [ReportController::class, 'excel'])->name('reports.excel');
            Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
            Route::get('/laporan/{registration}', [ReportController::class, 'detail'])->name('reports.detail');

            Route::get('/akun-peserta', [ParticipantAccountController::class, 'index'])->name('participants.index');
            Route::patch('/akun-peserta/{participant}/kata-sandi', [ParticipantAccountController::class, 'resetPassword'])->name('participants.password');
            Route::patch('/akun-peserta/{participant}/nip', [ParticipantAccountController::class, 'correctNip'])->name('participants.nip');
            Route::patch('/akun-peserta/{participant}/nonaktifkan', [ParticipantAccountController::class, 'deactivate'])->name('participants.deactivate');
            Route::patch('/akun-peserta/{participant}/aktifkan', [ParticipantAccountController::class, 'activate'])->name('participants.activate');
        });
});
