<?php

namespace App\Http\Controllers;

use App\Models\SkripsiFile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class SkripsiDetailController extends Controller
{
    /**
     * Display the specified skripsi detail.
     */
    public function show($session_id)
    {
        try {
            $skripsi = SkripsiFile::where('session_id', $session_id)->firstOrFail();

            return Inertia::render('apps/SkripsiDetail', [
                'skripsi' => $skripsi
            ]);
        } catch (\Exception $e) {
            return redirect()->route('dashboard')
                ->with('error', 'Skripsi tidak ditemukan.');
        }
    }

    /**
     * Download the skripsi file.
     */
    public function downloadFile($session_id)
    {
        try {
            $skripsi = SkripsiFile::where('session_id', $session_id)->firstOrFail();

            if (!$skripsi->file_path) {
                return response()->json([
                    'error' => 'File tidak ditemukan'
                ], 404);
            }

            $filePath = public_path('downloads/' . basename($skripsi->file_path));
            
            if (!file_exists($filePath)) {
                return response()->json([
                    'error' => 'File tidak ditemukan'
                ], 404);
            }

            $fileName = $skripsi->judul . '.docx';

            return response()->download($filePath, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal mengunduh file: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all completed skripsi for listing.
     */
    public function index()
    {
        try {
            $skripsiList = SkripsiFile::orderBy('created_at', 'desc')->get();

            return Inertia::render('apps/SkripsiList', [
                'skripsiList' => $skripsiList
            ]);
        } catch (\Exception $e) {
            return redirect()->route('dashboard')
                ->with('error', 'Gagal memuat daftar skripsi.');
        }
    }

    /**
     * Upload revision file.
     */
    public function uploadRevision(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'file' => 'required|file|mimes:pdf,doc,docx|max:10240', // 10MB max
                'judul' => 'required|string|max:255',
                'bidang_ilmu' => 'required|string|max:255',
                'metode_penelitian' => 'nullable|string|max:255',
                'latar_belakang' => 'nullable|string',
                'rumusan_masalah' => 'nullable|string',
                'tujuan_penelitian' => 'nullable|string',
            ]);

            $file = $request->file('file');
            $sessionId = Str::uuid()->toString();
            
            // Store file
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('skripsi_revisions', $fileName, 'public');
            
            Log::info('File revision uploaded', [
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'user_id' => Auth::id()
            ]);

            // Save to database
            $skripsiFile = SkripsiFile::create([
                'session_id' => $sessionId,
                'user_id' => Auth::id(),
                'judul' => $request->judul,
                'bidang_ilmu' => $request->bidang_ilmu,
                'metode_penelitian' => $request->metode_penelitian,
                'latar_belakang' => $request->latar_belakang,
                'rumusan_masalah' => $request->rumusan_masalah,
                'tujuan_penelitian' => $request->tujuan_penelitian,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => $file->getSize(),
                'status' => 'completed'
            ]);

            return response()->json([
                'message' => 'File revisi berhasil diunggah',
                'session_id' => $sessionId,
                'skripsi' => $skripsiFile
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Upload revision failed', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);
            
            return response()->json([
                'error' => 'Gagal mengunggah file revisi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a skripsi.
     */
    public function destroy($session_id)
    {
        try {
            $skripsi = SkripsiFile::where('session_id', $session_id)->firstOrFail();

            // Delete the file if exists
            if ($skripsi->file_path && Storage::disk('public')->exists($skripsi->file_path)) {
                Storage::disk('public')->delete($skripsi->file_path);
            }

            $skripsi->delete();

            return response()->json([
                'message' => 'Skripsi berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal menghapus skripsi: ' . $e->getMessage()
            ], 500);
        }
    }
}
