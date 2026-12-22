<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\AlumniReferralController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobFairController;
use App\Http\Controllers\KontenController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\LamaranDocumentController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LowonganController;
use App\Http\Controllers\MouController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PerusahaanController;
use App\Http\Controllers\PklController;
use App\Http\Controllers\SertifikatController;
use App\Http\Controllers\TracerAdminController;
use App\Http\Controllers\TracerPublicController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tentang', [HomeController::class, 'tentang'])->name('tentang');
Route::get('/lowongan', [LowonganController::class, 'publik'])->name('lowongan.publik');
Route::get('/lowongan/{lowongan}', [LowonganController::class, 'show'])->name('lowongan.show');
Route::post('/lowongan/{lowongan}/laporkan', [LowonganController::class, 'laporkan'])->name('lowongan.laporkan');
Route::get('/job-fair', [JobFairController::class, 'publicList'])->name('jobfair.publik');
Route::get('/job-fair/gerbang/{gateToken}', [JobFairController::class, 'gatePublicForm'])->name('jobfair.gate.form');
Route::post('/job-fair/gerbang/{gateToken}', [JobFairController::class, 'gatePublicStore'])
    ->middleware('throttle:jobfair-register')
    ->name('jobfair.gate.store');
Route::post('/job-fair/{jobfair}/daftar-umum', [JobFairController::class, 'registerPublic'])
    ->middleware('throttle:jobfair-register')
    ->name('jobfair.public.register');
Route::post('/job-fair/cek-tiket', [JobFairController::class, 'lookupPublicTicket'])
    ->middleware('throttle:jobfair-register')
    ->name('jobfair.public.lookup');
Route::get('/job-fair/tiket/{token}', [JobFairController::class, 'publicTicket'])->name('jobfair.public.ticket');
Route::get('/job-fair/tiket/{token}/status', [JobFairController::class, 'publicTicketStatusJson'])
    ->middleware('throttle:jobfair-status')
    ->name('jobfair.public.ticket.status');
Route::post('/job-fair/tiket/{token}/pre-apply/{company}', [JobFairController::class, 'publicPreApplyBooth'])
    ->middleware('throttle:jobfair-scan')
    ->name('jobfair.public.pre-apply');
Route::post('/job-fair/tiket/{token}/scan', [JobFairController::class, 'publicScanBooth'])
    ->middleware('throttle:jobfair-scan')
    ->name('jobfair.public.scan');
Route::get('/job-fair/tiket/{token}/cv', [JobFairController::class, 'publicTicketCvDownload'])->name('jobfair.public.cv');
Route::post('/job-fair/tiket/{token}/cv', [JobFairController::class, 'publicTicketCvUpload'])
    ->middleware('throttle:jobfair-register')
    ->name('jobfair.public.cv.upload');
Route::get('/berita', [KontenController::class, 'publicBerita'])->name('berita.publik');
Route::get('/berita/{slug}', [KontenController::class, 'publicBeritaShow'])->name('berita.show');
Route::get('/galeri', [KontenController::class, 'publicGaleri'])->name('galeri.publik');
Route::view('/kontak', 'pages.kontak')->name('kontak');
Route::post('/kontak', [HomeController::class, 'submitKontak'])->name('kontak.submit');
Route::view('/bantuan', 'pages.bantuan')->name('bantuan');
Route::view('/kebijakan-privasi', 'pages.kebijakan-privasi')->name('kebijakan-privasi');
Route::view('/syarat-ketentuan', 'pages.syarat-ketentuan')->name('syarat-ketentuan');
Route::get('/kontak-alumni/{token}', [AlumniController::class, 'publicContactForm'])->name('alumni.contact.edit');
Route::post('/kontak-alumni/{token}', [AlumniController::class, 'publicContactUpdate'])->name('alumni.contact.update');
Route::get('/media/{path}', [KontenController::class, 'mediaShow'])
    ->where('path', '.*')
    ->name('media.show');

// Tracer Study publik (tautan unik, tanpa login)
Route::get('/tracer/{token}', [TracerPublicController::class, 'show'])->name('tracer.show');
Route::post('/tracer/{token}', [TracerPublicController::class, 'submit'])->name('tracer.submit');
Route::get('/tracer/{token}/terima-kasih', [TracerPublicController::class, 'thanks'])->name('tracer.thanks');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register/alumni', [AuthController::class, 'showAlumniRegisterForm'])->name('register.alumni');
    Route::post('/register/alumni', [AuthController::class, 'registerAlumni']);
    Route::get('/register/perusahaan', [AuthController::class, 'showPerusahaanRegisterForm'])->name('register.perusahaan');
    Route::post('/register/perusahaan', [AuthController::class, 'registerPerusahaan']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard');

    // In-app notifications
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Admin / Staf / Kepsek / Guru
    Route::get('/admin/dashboard', [HomeController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::get('/admin/alumni', [AdminController::class, 'alumniIndex'])->name('admin.alumni.index');
    Route::get('/admin/alumni-export', [AdminController::class, 'alumniExport'])->name('admin.alumni.export');
    Route::get('/admin/alumni-template', [AdminController::class, 'alumniTemplate'])->name('admin.alumni.template');
    Route::get('/admin/alumni-import', [AdminController::class, 'alumniImportForm'])->name('admin.alumni.import');
    Route::post('/admin/alumni-import/preview', [AdminController::class, 'alumniImportPreview'])->name('admin.alumni.import.preview');
    Route::post('/admin/alumni-import/commit', [AdminController::class, 'alumniImportCommit'])->name('admin.alumni.import.commit');
    Route::post('/admin/alumni-promote-kelas12', [AdminController::class, 'alumniPromoteKelas12'])->name('admin.alumni.promote');
    Route::post('/admin/alumni-verify-bulk', [AdminController::class, 'alumniVerifyBulk'])->name('admin.alumni.verify-bulk');
    Route::get('/admin/alumni/create', [AdminController::class, 'alumniCreate'])->name('admin.alumni.create');
    Route::post('/admin/alumni', [AdminController::class, 'alumniStore'])->name('admin.alumni.store');
    Route::get('/admin/alumni/{alumni}', [AdminController::class, 'alumniShow'])->name('admin.alumni.show');
    Route::get('/admin/alumni/{alumni}/edit', [AdminController::class, 'alumniEdit'])->name('admin.alumni.edit');
    Route::put('/admin/alumni/{alumni}', [AdminController::class, 'alumniUpdate'])->name('admin.alumni.update');
    Route::delete('/admin/alumni/{alumni}', [AdminController::class, 'alumniDestroy'])->name('admin.alumni.destroy');
    Route::post('/admin/alumni/{alumni}/verify', [AdminController::class, 'alumniVerify'])->name('admin.alumni.verify');
    Route::post('/admin/alumni/{alumni}/merge', [AdminController::class, 'alumniMerge'])->name('admin.alumni.merge');
    Route::post('/admin/alumni/{alumni}/contact-log', [AdminController::class, 'alumniAddContactLog'])->name('admin.alumni.contact-log');
    Route::post('/admin/alumni/{alumni}/contact-token', [AdminController::class, 'alumniGenerateContactToken'])->name('admin.alumni.contact-token');
    Route::post('/admin/alumni/{alumni}/clear-deletion', [AdminController::class, 'alumniClearDeletionRequest'])->name('admin.alumni.clear-deletion');
    Route::get('/admin/logs', [AdminController::class, 'logs'])->name('admin.logs');
    Route::get('/admin/email-logs', [AdminController::class, 'emailLogs'])->name('admin.email-logs');

    // Perusahaan admin & MoU
    Route::get('/admin/perusahaan', [AdminController::class, 'perusahaanIndex'])->name('admin.perusahaan.index');
    Route::get('/admin/perusahaan/create', [AdminController::class, 'perusahaanCreate'])->name('admin.perusahaan.create');
    Route::post('/admin/perusahaan', [AdminController::class, 'perusahaanStore'])->name('admin.perusahaan.store');
    Route::get('/admin/perusahaan/{perusahaan}/edit', [AdminController::class, 'perusahaanEdit'])->name('admin.perusahaan.edit');
    Route::put('/admin/perusahaan/{perusahaan}', [AdminController::class, 'perusahaanUpdate'])->name('admin.perusahaan.update');
    Route::delete('/admin/perusahaan/{perusahaan}', [AdminController::class, 'perusahaanDestroy'])->name('admin.perusahaan.destroy');
    Route::patch('/admin/perusahaan/{perusahaan}/verify', [AdminController::class, 'perusahaanVerify'])->name('admin.perusahaan.verify');
    Route::patch('/admin/perusahaan/{perusahaan}/mou', [AdminController::class, 'perusahaanMou'])->name('admin.perusahaan.mou');
    Route::patch('/admin/perusahaan/{perusahaan}/suspend', [AdminController::class, 'perusahaanToggleSuspend'])->name('admin.perusahaan.suspend');
    Route::get('/admin/mou/template', [MouController::class, 'builder'])->name('admin.mou.template');
    Route::get('/admin/mou/download', [MouController::class, 'downloadTemplate'])->name('admin.mou.download');
    Route::get('/admin/perusahaan/{perusahaan}/mou-file/{type}', [MouController::class, 'downloadSignedFile'])->name('admin.perusahaan.mou.file');
    Route::get('/admin/sertifikat/{sertifikat}/download', [SertifikatController::class, 'download'])->name('admin.sertifikat.download');

    // Laporan Lowongan & Pengguna & Jurusan & Konten
    Route::get('/admin/laporan-lowongan', [AdminController::class, 'lowonganReportsIndex'])->name('admin.lowongan-reports.index');
    Route::patch('/admin/laporan-lowongan/{report}', [AdminController::class, 'lowonganReportsUpdate'])->name('admin.lowongan-reports.update');
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::put('/admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
    Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    Route::get('/admin/pesan-kontak', [AdminController::class, 'contactMessagesIndex'])->name('admin.pesan-kontak.index');
    Route::patch('/admin/pesan-kontak/{message}', [AdminController::class, 'contactMessagesUpdate'])->name('admin.pesan-kontak.update');
    Route::delete('/admin/pesan-kontak/{message}', [AdminController::class, 'contactMessagesDestroy'])->name('admin.pesan-kontak.destroy');
    Route::get('/admin/sistem', [AdminController::class, 'systemIndex'])->name('admin.sistem.index');
    Route::get('/admin/sistem/backup', [AdminController::class, 'systemDownloadBackup'])->name('admin.sistem.backup');
    Route::post('/admin/sistem/cleanup', [AdminController::class, 'systemCleanupStorage'])->name('admin.sistem.cleanup');
    Route::get('/admin/jurusans', [AdminUserController::class, 'jurusansIndex'])->name('admin.jurusans.index');
    Route::post('/admin/jurusans', [AdminUserController::class, 'jurusansStore'])->name('admin.jurusans.store');
    Route::put('/admin/jurusans/{jurusan}', [AdminUserController::class, 'jurusansUpdate'])->name('admin.jurusans.update');
    Route::patch('/admin/jurusans/{jurusan}/toggle', [AdminUserController::class, 'jurusansToggle'])->name('admin.jurusans.toggle');
    Route::delete('/admin/jurusans/{jurusan}', [AdminUserController::class, 'jurusansDestroy'])->name('admin.jurusans.destroy');
    Route::get('/admin/konten/berita', [KontenController::class, 'adminPostsIndex'])->name('admin.posts.index');
    Route::post('/admin/konten/berita', [KontenController::class, 'adminPostsStore'])->name('admin.posts.store');
    Route::get('/admin/konten/berita/{post}/edit', [KontenController::class, 'adminPostsEdit'])->name('admin.posts.edit');
    Route::put('/admin/konten/berita/{post}', [KontenController::class, 'adminPostsUpdate'])->name('admin.posts.update');
    Route::delete('/admin/konten/berita/{post}', [KontenController::class, 'adminPostsDestroy'])->name('admin.posts.destroy');
    Route::get('/admin/konten/galeri', [KontenController::class, 'adminGaleriIndex'])->name('admin.galeri.index');
    Route::post('/admin/konten/galeri', [KontenController::class, 'adminGaleriStore'])->name('admin.galeri.store');
    Route::delete('/admin/konten/galeri/{gallery}', [KontenController::class, 'adminGaleriDestroy'])->name('admin.galeri.destroy');
    Route::get('/admin/pengaturan', [KontenController::class, 'adminSettingsEdit'])->name('admin.settings.edit');
    Route::put('/admin/pengaturan', [KontenController::class, 'adminSettingsUpdate'])->name('admin.settings.update');

    // Job Fair admin
    Route::get('/admin/jobfair', [JobFairController::class, 'index'])->name('admin.jobfair.index');
    Route::get('/admin/jobfair/create', [JobFairController::class, 'create'])->name('admin.jobfair.create');
    Route::post('/admin/jobfair', [JobFairController::class, 'store'])->name('admin.jobfair.store');
    Route::get('/admin/jobfair/{jobfair}', [JobFairController::class, 'show'])->name('admin.jobfair.show');
    Route::get('/admin/jobfair/{jobfair}/edit', [JobFairController::class, 'edit'])->name('admin.jobfair.edit');
    Route::put('/admin/jobfair/{jobfair}', [JobFairController::class, 'update'])->name('admin.jobfair.update');
    Route::patch('/admin/jobfair/{jobfair}/status', [JobFairController::class, 'updateStatus'])->name('admin.jobfair.status');
    Route::delete('/admin/jobfair/{jobfair}', [JobFairController::class, 'destroy'])->name('admin.jobfair.destroy');
    Route::post('/admin/jobfair/{jobfair}/duplicate', [JobFairController::class, 'duplicate'])->name('admin.jobfair.duplicate');
    Route::patch('/admin/jobfair/company/{company}', [JobFairController::class, 'updateCompanyBooth'])->name('admin.jobfair.company.update');
    Route::get('/admin/jobfair/company/{company}/print-tenant', [JobFairController::class, 'printTenantSign'])->name('admin.jobfair.company.print-tenant');
    Route::get('/admin/jobfair/company/{company}/print-interview', [JobFairController::class, 'printInterviewSign'])->name('admin.jobfair.company.print-interview');
    Route::get('/admin/jobfair/{jobfair}/scan', [JobFairController::class, 'scanPage'])->name('admin.jobfair.scan');
    Route::post('/admin/jobfair/{jobfair}/scan', [JobFairController::class, 'scanSubmit'])->name('admin.jobfair.scan.submit');
    Route::get('/admin/jobfair/{jobfair}/print-gerbang', [JobFairController::class, 'printGatePoster'])->name('admin.jobfair.print-gate');
    Route::post('/admin/jobfair/{jobfair}/regenerate-gate-token', [JobFairController::class, 'regenerateGateToken'])->name('admin.jobfair.regenerate-gate');
    Route::post('/admin/jobfair/{jobfair}/daftar-umum', [JobFairController::class, 'adminRegisterPublic'])->name('admin.jobfair.public.store');
    Route::get('/admin/jobfair/peserta/{participant}/cv', [JobFairController::class, 'adminPublicCvDownload'])->name('admin.jobfair.participant.cv');
    Route::get('/admin/jobfair/{jobfair}/presensi/export', [JobFairController::class, 'exportAttendance'])->name('admin.jobfair.attendance.export');
    Route::get('/admin/jobfair/{jobfair}/sarpras-pdf', [JobFairController::class, 'sarprasPdf'])->name('admin.jobfair.sarpras-pdf');
    Route::patch('/admin/jobfair/presensi/{participant}', [JobFairController::class, 'updateAttendance'])->name('admin.jobfair.attendance.update');
    Route::delete('/admin/jobfair/presensi/{participant}', [JobFairController::class, 'destroyAttendance'])->name('admin.jobfair.attendance.destroy');
    Route::get('/admin/jobfair/checkin/{token}', [JobFairController::class, 'checkinForm'])->name('admin.jobfair.checkin');
    Route::post('/admin/jobfair/checkin/{token}', [JobFairController::class, 'checkinConfirm'])->name('admin.jobfair.checkin.confirm');

    // Lowongan admin
    Route::get('/admin/lowongan', [LowonganController::class, 'adminIndex'])->name('admin.lowongan.index');
    Route::get('/admin/lowongan/create', [LowonganController::class, 'adminCreate'])->name('admin.lowongan.create');
    Route::post('/admin/lowongan', [LowonganController::class, 'adminStore'])->name('admin.lowongan.store');
    Route::get('/admin/lowongan/{lowongan}/edit', [LowonganController::class, 'adminEdit'])->name('admin.lowongan.edit');
    Route::put('/admin/lowongan/{lowongan}', [LowonganController::class, 'adminUpdate'])->name('admin.lowongan.update');
    Route::delete('/admin/lowongan/{lowongan}', [LowonganController::class, 'adminDestroy'])->name('admin.lowongan.destroy');
    Route::post('/admin/lowongan/{lowongan}/toggle-status', [LowonganController::class, 'adminToggleStatus'])->name('admin.lowongan.toggle');
    Route::get('/admin/lowongan/{lowongan}/pelamar', [LowonganController::class, 'adminPelamar'])->name('admin.lowongan.pelamar');
    Route::get('/admin/lowongan/{lowongan}/pelamar/export', [LowonganController::class, 'adminExportPelamar'])->name('admin.lowongan.pelamar.export');
    Route::post('/admin/lowongan/{lowongan}/rekomendasi', [LowonganController::class, 'adminRecommendCandidate'])->name('admin.lowongan.rekomendasi');
    Route::patch('/admin/lamaran/{lamaran}/status', [LowonganController::class, 'adminUpdateStatusLamaran'])->name('admin.lamaran.status');

    // Laporan & Penempatan
    Route::get('/admin/rekomendasi-alumni', [AlumniReferralController::class, 'adminIndex'])->name('admin.rekomendasi.index');
    Route::patch('/admin/rekomendasi-alumni/{referral}/status', [AlumniReferralController::class, 'adminUpdateStatus'])->name('admin.rekomendasi.status');
    Route::post('/admin/rekomendasi-alumni/{referral}/tayangkan', [AlumniReferralController::class, 'adminPublishLowongan'])->name('admin.rekomendasi.tayangkan');
    Route::get('/admin/laporan', [LaporanController::class, 'index'])->name('admin.laporan.index');
    Route::get('/admin/laporan/pdf', [LaporanController::class, 'exportPdf'])->name('admin.laporan.pdf');
    Route::get('/admin/laporan/penempatan-export', [LaporanController::class, 'exportPenempatan'])->name('admin.laporan.penempatan.export');
    Route::get('/admin/laporan/dinas-export', [LaporanController::class, 'exportDinasRekap'])->name('admin.laporan.dinas.export');
    Route::get('/admin/penempatan', [LaporanController::class, 'penempatanIndex'])->name('admin.penempatan.index');
    Route::get('/admin/penempatan/create', [LaporanController::class, 'penempatanCreate'])->name('admin.penempatan.create');
    Route::post('/admin/penempatan', [LaporanController::class, 'penempatanStore'])->name('admin.penempatan.store');
    Route::get('/admin/penempatan/{penempatan}/edit', [LaporanController::class, 'penempatanEdit'])->name('admin.penempatan.edit');
    Route::put('/admin/penempatan/{penempatan}', [LaporanController::class, 'penempatanUpdate'])->name('admin.penempatan.update');
    Route::delete('/admin/penempatan/{penempatan}', [LaporanController::class, 'penempatanDestroy'])->name('admin.penempatan.destroy');

    // PKL admin
    Route::get('/admin/pkl', [PklController::class, 'index'])->name('admin.pkl.index');
    Route::get('/admin/pkl/create', [PklController::class, 'create'])->name('admin.pkl.create');
    Route::post('/admin/pkl', [PklController::class, 'store'])->name('admin.pkl.store');
    Route::get('/admin/pkl/{pkl}/edit', [PklController::class, 'edit'])->name('admin.pkl.edit');
    Route::put('/admin/pkl/{pkl}', [PklController::class, 'update'])->name('admin.pkl.update');
    Route::delete('/admin/pkl/{pkl}', [PklController::class, 'destroy'])->name('admin.pkl.destroy');
    Route::get('/admin/pkl-template', [PklController::class, 'template'])->name('admin.pkl.template');
    Route::get('/admin/pkl-import', [PklController::class, 'importForm'])->name('admin.pkl.import');
    Route::post('/admin/pkl-import/preview', [PklController::class, 'importPreview'])->name('admin.pkl.import.preview');
    Route::post('/admin/pkl-import/commit', [PklController::class, 'importCommit'])->name('admin.pkl.import.commit');

    // Tracer Study admin
    Route::get('/admin/tracer', [TracerAdminController::class, 'index'])->name('admin.tracer.index');
    Route::get('/admin/tracer/create', [TracerAdminController::class, 'create'])->name('admin.tracer.create');
    Route::post('/admin/tracer', [TracerAdminController::class, 'store'])->name('admin.tracer.store');
    Route::get('/admin/tracer/{period}', [TracerAdminController::class, 'show'])->name('admin.tracer.show');
    Route::get('/admin/tracer/{period}/edit', [TracerAdminController::class, 'edit'])->name('admin.tracer.edit');
    Route::put('/admin/tracer/{period}', [TracerAdminController::class, 'update'])->name('admin.tracer.update');
    Route::delete('/admin/tracer/{period}', [TracerAdminController::class, 'destroy'])->name('admin.tracer.destroy');
    Route::post('/admin/tracer/{period}/questions', [TracerAdminController::class, 'storeQuestion'])->name('admin.tracer.questions.store');
    Route::post('/admin/tracer/{period}/seed-dinas', [TracerAdminController::class, 'seedDinasTemplate'])->name('admin.tracer.seed-dinas');
    Route::delete('/admin/tracer/{period}/questions/{question}', [TracerAdminController::class, 'destroyQuestion'])->name('admin.tracer.questions.destroy');
    Route::post('/admin/tracer/{period}/invitations', [TracerAdminController::class, 'generateInvitations'])->name('admin.tracer.invitations.generate');
    Route::post('/admin/tracer/{period}/reminder', [TracerAdminController::class, 'sendReminder'])->name('admin.tracer.reminder');
    Route::get('/admin/tracer/{period}/export', [TracerAdminController::class, 'export'])->name('admin.tracer.export');
    Route::get('/admin/tracer/{period}/pdf', [TracerAdminController::class, 'exportPdf'])->name('admin.tracer.pdf');

    // Alumni
    Route::get('/alumni/dashboard', [HomeController::class, 'alumniDashboard'])->name('alumni.dashboard');
    Route::get('/alumni/tracer-study', [AlumniController::class, 'tracerIndex'])->name('alumni.tracer.index');
    Route::get('/alumni/profil', [AlumniController::class, 'editProfil'])->name('alumni.profil.edit');
    Route::put('/alumni/profil', [AlumniController::class, 'updateProfil'])->name('alumni.profil.update');
    Route::delete('/alumni/profil/portofolio', [AlumniController::class, 'destroyPortofolio'])->name('alumni.portofolio.destroy');
    Route::get('/alumni/{alumni}/portofolio', [AlumniController::class, 'previewPortofolio'])->name('alumni.portofolio.preview');
    Route::post('/alumni/profil/hapus-data', [AlumniController::class, 'requestDeletion'])->name('alumni.profil.request-deletion');
    Route::get('/alumni/sertifikat', [SertifikatController::class, 'index'])->name('alumni.sertifikat.index');
    Route::post('/alumni/sertifikat', [SertifikatController::class, 'store'])->name('alumni.sertifikat.store');
    Route::get('/alumni/sertifikat/{sertifikat}/download', [SertifikatController::class, 'download'])->name('alumni.sertifikat.download');
    Route::get('/sertifikat/{sertifikat}/preview', [SertifikatController::class, 'preview'])->name('sertifikat.preview');
    Route::delete('/alumni/sertifikat/{sertifikat}', [SertifikatController::class, 'destroy'])->name('alumni.sertifikat.destroy');
    Route::post('/alumni/lamar/{lowongan}', [LamaranController::class, 'store'])->name('alumni.lamar');
    Route::get('/alumni/lowongan', [LowonganController::class, 'alumniIndex'])->name('alumni.lowongan');
    Route::get('/alumni/lamaran', [LamaranController::class, 'indexSaya'])->name('alumni.lamaran');
    Route::post('/alumni/berkas-pendukung/{document}/upload', [LamaranDocumentController::class, 'uploadDocument'])->name('alumni.berkas.upload');
    Route::delete('/alumni/berkas-pendukung/{document}/file', [LamaranDocumentController::class, 'deleteUploadedFile'])->name('alumni.berkas.delete-file');
    Route::get('/berkas-pendukung/{document}/download', [LamaranDocumentController::class, 'download'])->name('berkas-pendukung.download');
    Route::get('/berkas-pendukung/{document}/preview', [LamaranDocumentController::class, 'preview'])->name('berkas-pendukung.preview');
    Route::post('/alumni/job-fair/{jobfair}/daftar', [JobFairController::class, 'registerSelf'])->name('alumni.jobfair.register');
    Route::post('/alumni/job-fair/stan/{company}/pre-apply', [JobFairController::class, 'preApplyBooth'])
        ->middleware('throttle:jobfair-scan')
        ->name('alumni.jobfair.pre-apply');
    Route::get('/alumni/job-fair/{jobfair}/tiket', [JobFairController::class, 'myTicket'])->name('alumni.jobfair.ticket');
    Route::get('/alumni/walk-in-interview', [JobFairController::class, 'alumniWalkInIndex'])->name('alumni.walk-in-interview');
    Route::get('/alumni/walk-in-interview/status', [JobFairController::class, 'alumniWalkInStatusJson'])
        ->middleware('throttle:jobfair-status')
        ->name('alumni.walk-in-interview.status');
    Route::post('/alumni/walk-in-interview/scan', [JobFairController::class, 'alumniScanBooth'])
        ->middleware('throttle:jobfair-scan')
        ->name('alumni.walk-in-interview.scan');
    Route::get('/alumni/cv', [CvController::class, 'show'])->name('alumni.cv');
    Route::get('/alumni/cv/download', [CvController::class, 'download'])->name('alumni.cv.download');
    Route::get('/alumni/rekomendasi', [AlumniReferralController::class, 'alumniIndex'])->name('alumni.rekomendasi.index');
    Route::post('/alumni/rekomendasi', [AlumniReferralController::class, 'alumniStore'])->name('alumni.rekomendasi.store');
    Route::delete('/alumni/rekomendasi/{referral}', [AlumniReferralController::class, 'alumniDestroy'])->name('alumni.rekomendasi.destroy');

    // Perusahaan
    Route::get('/perusahaan/dashboard', [HomeController::class, 'perusahaanDashboard'])->name('perusahaan.dashboard');
    Route::get('/perusahaan/mou/{type}/file', [MouController::class, 'perusahaanDownloadSignedFile'])->name('perusahaan.mou.file');
    Route::get('/perusahaan/mou/{type}/template', [MouController::class, 'perusahaanDownloadTemplate'])->name('perusahaan.mou.template');
    Route::get('/perusahaan/profil', [PerusahaanController::class, 'editProfil'])->name('perusahaan.profil.edit');
    Route::put('/perusahaan/profil', [PerusahaanController::class, 'updateProfil'])->name('perusahaan.profil.update');
    Route::get('/perusahaan/akun', [PerusahaanController::class, 'accountEdit'])->name('perusahaan.akun.edit');
    Route::put('/perusahaan/akun', [PerusahaanController::class, 'accountUpdate'])->name('perusahaan.akun.update');
    Route::get('/perusahaan/laporan', [PerusahaanController::class, 'laporanIndex'])->name('perusahaan.laporan.index');
    Route::get('/perusahaan/laporan/pdf', [PerusahaanController::class, 'laporanPdf'])->name('perusahaan.laporan.pdf');
    Route::get('/perusahaan/laporan/export', [PerusahaanController::class, 'laporanExport'])->name('perusahaan.laporan.export');
    Route::get('/perusahaan/lowongan', [LowonganController::class, 'perusahaanIndex'])->name('perusahaan.lowongan.index');
    Route::get('/perusahaan/lowongan/create', [LowonganController::class, 'perusahaanCreate'])->name('perusahaan.lowongan.create');
    Route::post('/perusahaan/lowongan', [LowonganController::class, 'perusahaanStore'])->name('perusahaan.lowongan.store');
    Route::get('/perusahaan/lowongan/{lowongan}/edit', [LowonganController::class, 'perusahaanEdit'])->name('perusahaan.lowongan.edit');
    Route::put('/perusahaan/lowongan/{lowongan}', [LowonganController::class, 'perusahaanUpdate'])->name('perusahaan.lowongan.update');
    Route::delete('/perusahaan/lowongan/{lowongan}', [LowonganController::class, 'perusahaanDestroy'])->name('perusahaan.lowongan.destroy');
    Route::post('/perusahaan/lowongan/{lowongan}/duplicate', [LowonganController::class, 'perusahaanDuplicate'])->name('perusahaan.lowongan.duplicate');
    Route::post('/perusahaan/lowongan/{lowongan}/extend', [LowonganController::class, 'perusahaanExtend'])->name('perusahaan.lowongan.extend');
    Route::post('/perusahaan/lowongan/{lowongan}/toggle-status', [LowonganController::class, 'perusahaanToggleStatus'])->name('perusahaan.lowongan.toggle');
    Route::get('/perusahaan/lowongan/{lowongan}/pelamar', [LowonganController::class, 'perusahaanPelamar'])->name('perusahaan.lowongan.pelamar');
    Route::post('/perusahaan/lowongan/{lowongan}/pelamar/bulk', [LowonganController::class, 'perusahaanBulkStatus'])->name('perusahaan.lowongan.pelamar.bulk');
    Route::get('/perusahaan/lowongan/{lowongan}/pelamar/export', [LowonganController::class, 'perusahaanExportPelamar'])->name('perusahaan.lowongan.pelamar.export');
    Route::get('/perusahaan/lamaran/{lamaran}/cv', [LowonganController::class, 'perusahaanPelamarCv'])->name('perusahaan.lamaran.cv');
    Route::get('/perusahaan/lamaran/{lamaran}/cv/download', [LowonganController::class, 'perusahaanPelamarCvDownload'])->name('perusahaan.lamaran.cv.download');
    Route::get('/perusahaan/sertifikat/{sertifikat}/download', [SertifikatController::class, 'download'])->name('perusahaan.sertifikat.download');
    Route::patch('/perusahaan/lamaran/{lamaran}/status', [LowonganController::class, 'perusahaanUpdateStatusLamaran'])->name('perusahaan.lamaran.status');
    Route::post('/perusahaan/lamaran/{lamaran}/berkas/request', [LamaranDocumentController::class, 'requestDocuments'])->name('perusahaan.lamaran.berkas.request');
    Route::patch('/perusahaan/berkas-pendukung/{document}/review', [LamaranDocumentController::class, 'reviewDocument'])->name('perusahaan.berkas.review');
    Route::delete('/perusahaan/berkas-pendukung/{document}', [LamaranDocumentController::class, 'destroyDocument'])->name('perusahaan.berkas.destroy');
    Route::get('/perusahaan/talent-pool', [PerusahaanController::class, 'talentPool'])->name('perusahaan.talent-pool');
    Route::get('/perusahaan/talent-pool/{alumni}/cv', [PerusahaanController::class, 'talentPoolCv'])->name('perusahaan.talent-pool.cv');
    Route::get('/perusahaan/talent-pool/{alumni}/cv/download', [PerusahaanController::class, 'talentPoolCvDownload'])->name('perusahaan.talent-pool.cv.download');
    Route::post('/perusahaan/talent-pool/{alumni}/invite', [PerusahaanController::class, 'talentPoolInvite'])->name('perusahaan.talent-pool.invite');
    Route::get('/perusahaan/evaluasi', [PerusahaanController::class, 'evaluasiIndex'])->name('perusahaan.evaluasi.index');
    Route::post('/perusahaan/evaluasi', [PerusahaanController::class, 'evaluasiStore'])->name('perusahaan.evaluasi.store');
    Route::get('/perusahaan/tim', [PerusahaanController::class, 'teamIndex'])->name('perusahaan.tim.index');
    Route::post('/perusahaan/tim', [PerusahaanController::class, 'teamStore'])->name('perusahaan.tim.store');
    Route::put('/perusahaan/tim/{member}', [PerusahaanController::class, 'teamUpdate'])->name('perusahaan.tim.update');
    Route::delete('/perusahaan/tim/{member}', [PerusahaanController::class, 'teamDestroy'])->name('perusahaan.tim.destroy');
    Route::get('/perusahaan/job-fair', [JobFairController::class, 'companyBoothList'])->name('perusahaan.jobfair.index');
    Route::get('/perusahaan/job-fair/{jobfair}/stan', [JobFairController::class, 'companyBoothShow'])->name('perusahaan.jobfair.stan');
    Route::get('/perusahaan/job-fair/{jobfair}/stan/status', [JobFairController::class, 'companyBoothStatusJson'])
        ->middleware('throttle:jobfair-status')
        ->name('perusahaan.jobfair.stan.status');
    Route::get('/perusahaan/job-fair/{jobfair}/stan/export', [JobFairController::class, 'companyBoothExport'])->name('perusahaan.jobfair.stan.export');
    Route::get('/perusahaan/job-fair/{jobfair}/stan/pdf', [JobFairController::class, 'companyBoothPdf'])->name('perusahaan.jobfair.stan.pdf');
    Route::post('/perusahaan/job-fair/{jobfair}/stan/scan', [JobFairController::class, 'companyBoothScan'])->name('perusahaan.jobfair.stan.scan');
    Route::post('/perusahaan/job-fair/{jobfair}/stan/call-next', [JobFairController::class, 'companyBoothCallNext'])->name('perusahaan.jobfair.stan.call-next');
    Route::post('/perusahaan/job-fair/lamaran/{application}/pass', [JobFairController::class, 'companyBoothPassStage'])->name('perusahaan.jobfair.application.pass');
    Route::post('/perusahaan/job-fair/lamaran/{application}/nilai', [JobFairController::class, 'companyBoothScore'])->name('perusahaan.jobfair.application.score');
    Route::post('/perusahaan/job-fair/lamaran/{application}/lewati', [JobFairController::class, 'companyBoothSkip'])->name('perusahaan.jobfair.application.skip');
    Route::patch('/perusahaan/job-fair/lamaran/{application}/status', [JobFairController::class, 'companyBoothUpdateStatus'])->name('perusahaan.jobfair.application.status');
    Route::delete('/perusahaan/job-fair/lamaran/{application}', [JobFairController::class, 'companyBoothDestroyApplication'])->name('perusahaan.jobfair.application.destroy');
    Route::get('/perusahaan/job-fair/lamaran/{application}/cv', [JobFairController::class, 'companyBoothApplicantCv'])->name('perusahaan.jobfair.application.cv');
    Route::get('/perusahaan/job-fair/lamaran/{application}/cv/download', [JobFairController::class, 'companyBoothApplicantCvDownload'])->name('perusahaan.jobfair.application.cv.download');
    Route::post('/perusahaan/job-fair/{jobfair}/daftar', [JobFairController::class, 'registerCompany'])->name('perusahaan.jobfair.register');
    Route::post('/perusahaan/job-fair/{jobfair}/toggle-interview', [JobFairController::class, 'toggleCompanyInterview'])->name('perusahaan.jobfair.toggle-interview');
});
