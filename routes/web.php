<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AIGeneratorController;
use App\Http\Controllers\ModelConfigController;
use App\Http\Controllers\SkripsiDetailController;
use App\Http\Controllers\Bab2Controller;

Route::get('/', [HomeController::class, 'home'])->name('home');

Route::get('about', function () {
    return Inertia::render('About');
})->name('about');

Route::get('dashboard', function () {
    return Inertia::render('apps/Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('bab2', function () {
    return Inertia::render('apps/Bab2');
})->middleware(['auth', 'verified'])->name('bab2');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('model-config', [ModelConfigController::class, 'index'])->name('model-config');
    Route::post('model-config', [ModelConfigController::class, 'store']);
    Route::get('api/model-config', [ModelConfigController::class, 'show']);

    // CSRF Token route
    Route::get('/api/csrf-token', function () {
        return response()->json(['token' => csrf_token()]);
    })->name('api.csrf-token');

    // AI Generator routes
    Route::post('/api/ai/validate-api-key', [AIGeneratorController::class, 'validateApiKey'])->name('ai.validate-api-key');
    Route::post('/api/ai/generate-latar-belakang', [AIGeneratorController::class, 'generateLatarBelakang'])->name('ai.generate-latar-belakang');
    Route::post('/api/ai/generate-rumusan-masalah', [AIGeneratorController::class, 'generateRumusanMasalah'])->name('ai.generate-rumusan-masalah');
    Route::post('/api/ai/generate-tujuan-penelitian', [AIGeneratorController::class, 'generateTujuanPenelitian'])->name('ai.generate-tujuan-penelitian');
    Route::post('/api/ai/generate-metode-penelitian', [AIGeneratorController::class, 'generateMetodePenelitian'])->name('ai.generate-metode-penelitian');
    Route::post('/api/ai/generate-complete-skripsi', [AIGeneratorController::class, 'generateCompleteSkripsi'])->name('ai.generate-complete-skripsi');
    Route::post('/api/ai/update-skripsi-progress/{sessionId}', [AIGeneratorController::class, 'updateSkripsiProgress'])->name('ai.update-skripsi-progress');
    Route::get('/api/ai/skripsi-progress/{sessionId}', [AIGeneratorController::class, 'getProgress'])->name('ai.skripsi-progress');
    Route::get('/api/ai/completed-files', [AIGeneratorController::class, 'getCompletedFiles'])->name('ai.completed-files');
    Route::get('/api/ai/download-file/{id}', [AIGeneratorController::class, 'downloadFile'])->name('ai.download-file');
    Route::delete('/api/ai/delete-file/{id}', [AIGeneratorController::class, 'deleteFile'])->name('ai.delete-file');
    Route::get('/api/skripsi/progress/{sessionId}', [AIGeneratorController::class, 'getProgress'])->name('skripsi.progress');

    // Skripsi Detail routes
    Route::get('skripsi/{session_id}', [SkripsiDetailController::class, 'show'])->name('skripsi.detail');
    Route::get('skripsi-list', [SkripsiDetailController::class, 'index'])->name('skripsi.list');
    Route::get('/api/skripsi/download-file/{session_id}', [SkripsiDetailController::class, 'downloadFile'])->name('skripsi.download-file');
    Route::delete('/api/skripsi/delete/{session_id}', [SkripsiDetailController::class, 'destroy'])->name('skripsi.delete');
    Route::post('/api/skripsi/upload-revision', [SkripsiDetailController::class, 'uploadRevision'])->name('skripsi.upload-revision');

    // Bab 2 routes
    Route::get('/api/bab2/user-skripsi', [Bab2Controller::class, 'getUserSkripsi'])->name('bab2.user-skripsi');
    Route::post('/api/bab2/upload-document', [Bab2Controller::class, 'uploadDocument'])->name('bab2.upload-document');
    Route::post('/api/bab2/generate-konsep-utama', [Bab2Controller::class, 'generateKonsepUtama'])->name('bab2.generate-konsep-utama');
    Route::post('/api/bab2/generate-teori-pendukung', [Bab2Controller::class, 'generateTeoriPendukung'])->name('bab2.generate-teori-pendukung');
    Route::post('/api/bab2/generate-penelitian-terdahulu', [Bab2Controller::class, 'generatePenelitianTerdahulu'])->name('bab2.generate-penelitian-terdahulu');
    Route::post('/api/bab2/generate-gap-penelitian', [Bab2Controller::class, 'generateGapPenelitian'])->name('bab2.generate-gap-penelitian');
    Route::post('/api/bab2/generate-kerangka-teori', [Bab2Controller::class, 'generateKerangkaTeori'])->name('bab2.generate-kerangka-teori');
    Route::post('/api/bab2/generate-hipotesis', [Bab2Controller::class, 'generateHipotesis'])->name('bab2.generate-hipotesis');
    Route::post('/api/bab2/submit', [Bab2Controller::class, 'submitBab2'])->name('bab2.submit');
    
});

// Download route
Route::get('/downloads/{filename}', function ($filename) {
    $path = public_path('downloads/' . $filename);

    if (!file_exists($path)) {
        abort(404);
    }

    return response()->download($path);
})->name('download.file');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
