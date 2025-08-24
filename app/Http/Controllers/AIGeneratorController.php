<?php

namespace App\Http\Controllers;

use App\Models\ModelConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Style\Font;
use App\Models\SkripsiFile;

class AIGeneratorController extends Controller
{
    // AI Configuration Constants
    private const AI_CONFIG = [
        'temperature' => 0.8,        // Kreativitas dan variasi output (0.0-1.0)
        'max_tokens' => 512,         // Maksimal token output untuk field input
        'max_tokens_advanced' => 4096,         // Maksimal token output untuk Skripsi
        'min_tokens' => 50,          // Minimal token output
        'top_k' => 50,              // Top-k sampling untuk kualitas
        'top_p' => 0.9,             // Nucleus sampling
        'presence_penalty' => 0.1,   // Mengurangi repetisi
        'frequency_penalty' => 0.1   // Mengurangi pengulangan kata
    ];

    const SKRIPSI_STEPS = [
        'reading_input' => 'Membaca dan memvalidasi input',
        'generating_outline' => 'Membuat outline skripsi',
        'generating_pendahuluan' => 'Menulis Pendahuluan',
        'generating_latar_belakang' => 'Mengembangkan Latar Belakang',
        'generating_rumusan_masalah' => 'Merumuskan Masalah Penelitian',
        'generating_tujuan' => 'Menetapkan Tujuan Penelitian',
        'generating_manfaat' => 'Menjelaskan Manfaat Penelitian',
        'generating_batasan' => 'Menetapkan Batasan Penelitian',
        'generating_sistematika' => 'Menyusun Sistematika Penulisan',
        'creating_document' => 'Membuat Dokumen Word'
    ];

    /**
     * Generate latar belakang using AI
     */
    public function generateLatarBelakang(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:500',
            'bidang_ilmu' => 'nullable|string|max:100'
        ]);

        $prompt = $this->buildLatarBelakangPrompt($request->judul, $request->bidang_ilmu);

        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate rumusan masalah using AI
     */
    public function generateRumusanMasalah(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:500',
            'bidang_ilmu' => 'nullable|string|max:100',
            'latar_belakang' => 'nullable|string|max:2000'
        ]);

        $prompt = $this->buildRumusanMasalahPrompt($request->judul, $request->bidang_ilmu, $request->latar_belakang);

        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate tujuan penelitian using AI
     */
    public function generateTujuanPenelitian(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:500',
            'bidang_ilmu' => 'nullable|string|max:100',
            'rumusan_masalah' => 'nullable|string|max:2000'
        ]);

        $prompt = $this->buildTujuanPenelitianPrompt($request->judul, $request->bidang_ilmu, $request->rumusan_masalah);

        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate metode penelitian using AI
     */
    public function generateMetodePenelitian(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:500',
            'bidang_ilmu' => 'required|string|max:100'
        ]);

        $prompt = $this->buildMetodePenelitianPrompt($request->judul, $request->bidang_ilmu);

        return $this->callReplicateAPI($prompt);
    }

    /**
     * Call AI service with the given prompt
     */
    private function callAI(string $prompt)
    {
        return $this->callReplicateAPIForSkripsi($prompt);
    }

    /**
     * Call Replicate API specifically for skripsi generation with advanced tokens
     */
    private function callReplicateAPIForSkripsi(string $prompt)
    {
        try {
            // Get user's API key from database
            $modelConfig = ModelConfig::where('user_id', Auth::id())
                ->where('is_active', true)
                ->first();

            if (!$modelConfig) {
                return response()->json([
                    'success' => false,
                    'message' => 'API Key belum dikonfigurasi. Silakan konfigurasi API Key terlebih dahulu di halaman Konfigurasi Model.'
                ], 400);
            }

            $apiKey = $modelConfig->api_key; // Will be decrypted automatically by accessor
            $modelName = $modelConfig->model_name;

            // Build dynamic API URL based on user's model configuration
            $apiUrl = "https://api.replicate.com/v1/models/{$modelName}/predictions";

            // Use advanced token configuration for skripsi generation
            $skripsiConfig = array_merge(self::AI_CONFIG, [
                'max_tokens' => self::AI_CONFIG['max_tokens_advanced']
            ]);
            unset($skripsiConfig['max_tokens_advanced']);

            // Make request to Replicate API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Prefer' => 'wait' // Wait for completion
            ])->timeout(120)->post($apiUrl, [
                'input' => array_merge([
                    'prompt' => $prompt
                ], $skripsiConfig)
            ]);

            if ($response->successful()) {
                $data = $response->json();

                // Extract the output text
                $output = '';
                if (isset($data['output']) && is_array($data['output'])) {
                    $output = implode('', $data['output']);
                } elseif (isset($data['output']) && is_string($data['output'])) {
                    $output = $data['output'];
                }

                return $output; // Return string directly for skripsi generation
            } else {
                Log::error('Replicate API Error for Skripsi', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                return 'Gagal menghasilkan konten. Silakan coba lagi.';
            }
        } catch (\Exception $e) {
            Log::error('AI Skripsi Generation Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return 'Terjadi kesalahan saat generate konten. Silakan coba lagi.';
        }
    }

    /**
     * Call Replicate API with the given prompt
     */
    private function callReplicateAPI(string $prompt)
    {
        try {
            // Get user's API key from database
            $modelConfig = ModelConfig::where('user_id', Auth::id())
                ->where('is_active', true)
                ->first();

            if (!$modelConfig) {
                return response()->json([
                    'success' => false,
                    'message' => 'API Key belum dikonfigurasi. Silakan konfigurasi API Key terlebih dahulu di halaman Konfigurasi Model.'
                ], 400);
            }

            $apiKey = $modelConfig->api_key; // Will be decrypted automatically by accessor
            $modelName = $modelConfig->model_name;

            // Build dynamic API URL based on user's model configuration
            $apiUrl = "https://api.replicate.com/v1/models/{$modelName}/predictions";

            // Make request to Replicate API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Prefer' => 'wait' // Wait for completion
            ])->timeout(60)->post($apiUrl, [
                'input' => array_merge([
                    'prompt' => $prompt
                ], self::AI_CONFIG)
            ]);

            if ($response->successful()) {
                $data = $response->json();

                // Extract the output text
                $output = '';
                if (isset($data['output']) && is_array($data['output'])) {
                    $output = implode('', $data['output']);
                } elseif (isset($data['output']) && is_string($data['output'])) {
                    $output = $data['output'];
                }

                return response()->json([
                    'success' => true,
                    'data' => $output,
                    'message' => 'Konten berhasil di-generate'
                ]);
            } else {
                Log::error('Replicate API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghubungi AI service. Silakan coba lagi.'
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('AI Generation Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat generate konten. Silakan coba lagi.'
            ], 500);
        }
    }

    /**
     * Build prompt for latar belakang generation
     */
    private function buildLatarBelakangPrompt(string $judul, ?string $bidangIlmu): string
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';

        return "Sebagai ahli akademik{$bidangText}, buatlah latar belakang penelitian untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang komprehensif dan terstruktur. Paragraf harus mencakup: konteks umum dan pentingnya topik, identifikasi kesenjangan pengetahuan atau masalah yang ada, urgensi penelitian, dan kontribusi yang diharapkan. Gunakan bahasa akademik formal dengan transisi yang halus antar kalimat. Jangan gunakan bullet points, numbering, atau pemisahan paragraf. Hasilkan hanya satu paragraf yang kohesif dan logis dengan panjang 80-100 kata.";
    }

    /**
     * Build prompt for rumusan masalah generation
     */
    private function buildRumusanMasalahPrompt(string $judul, ?string $bidangIlmu, ?string $latarBelakang): string
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $latarText = $latarBelakang ? " KONTEKS LATAR BELAKANG: {$latarBelakang}" : '';

        return "Sebagai peneliti berpengalaman{$bidangText}, rumuskan masalah penelitian untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang tajam dan spesifik.{$latarText} Paragraf harus menjelaskan gap atau kesenjangan yang akan diteliti, relevansi dengan perkembangan terkini, dan mengapa masalah ini penting untuk diteliti. Gunakan bahasa akademik yang jelas dan terstruktur tanpa bullet points atau numbering. Pastikan rumusan masalah bersifat spesifik, dapat diukur, dan dapat dijawab melalui metodologi penelitian yang tepat. Hasilkan hanya satu paragraf kohesif dengan panjang 80-100 kata.";
    }

    /**
     * Build prompt for tujuan penelitian generation
     */
    private function buildTujuanPenelitianPrompt(string $judul, ?string $bidangIlmu, ?string $rumusanMasalah): string
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $rumusanText = $rumusanMasalah ? " RUMUSAN MASALAH ACUAN: {$rumusanMasalah}" : '';

        return "Sebagai akademisi senior{$bidangText}, rumuskan tujuan penelitian untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang jelas dan terukur.{$rumusanText} Paragraf harus menjelaskan apa yang ingin dicapai dari penelitian ini, menggunakan kata kerja operasional yang tepat (menganalisis, mengevaluasi, mengidentifikasi, menjelaskan), dan menunjukkan output atau hasil yang diharapkan. Gunakan bahasa akademik yang formal tanpa bullet points atau numbering. Pastikan tujuan sejalan dengan rumusan masalah, realistis untuk lingkup skripsi, dan memberikan arah yang jelas. Hasilkan hanya satu paragraf kohesif dengan panjang 80-100 kata.";
    }

    /**
     * Build prompt for metode penelitian generation
     */
    private function buildMetodePenelitianPrompt(string $judul, string $bidangIlmu): string
    {
        return "Sebagai metodolog penelitian dalam bidang {$bidangIlmu}, berikan rekomendasi metode penelitian untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang komprehensif. Paragraf harus menjelaskan jenis penelitian yang tepat (kualitatif, kuantitatif, atau mixed methods), pendekatan penelitian, teknik pengumpulan data, metode analisis data, dan justifikasi mengapa metode tersebut paling cocok untuk menjawab rumusan masalah. Gunakan bahasa akademik yang formal tanpa bullet points atau numbering. Sertakan pertimbangan praktis dan keterbatasan metodologi. Hasilkan hanya satu paragraf kohesif dengan panjang 50-90 kata yang memberikan panduan metodologi yang jelas dan dapat diterapkan.";
    }

    /**
     * Validate API key with a simple test prompt
     */
    public function validateApiKey(Request $request)
    {
        try {
            // Get user's API key from database
            $modelConfig = ModelConfig::where('user_id', Auth::id())
                ->where('is_active', true)
                ->first();

            if (!$modelConfig) {
                return response()->json([
                    'success' => false,
                    'message' => 'API Key belum dikonfigurasi. Silakan konfigurasi API Key terlebih dahulu di halaman Konfigurasi Model.'
                ], 400);
            }

            $apiKey = $modelConfig->api_key;
            $modelName = $modelConfig->model_name;

            // Build dynamic API URL based on user's model configuration
            $apiUrl = "https://api.replicate.com/v1/models/{$modelName}/predictions";

            // Simple test prompt
            $testPrompt = "Tuliskan kata 'test' dalam bahasa Indonesia.";

            // Make test request to Replicate API with shorter timeout
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Prefer' => 'wait'
            ])->timeout(30)->post($apiUrl, [
                'input' => [
                    'prompt' => $testPrompt,
                    'max_tokens' => 10,
                    'temperature' => 0.1
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                // Check if we got a valid response
                if (isset($data['output']) && !empty($data['output'])) {
                    return response()->json([
                        'success' => true,
                        'message' => 'API Key valid dan dapat terhubung ke provider.'
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'API Key valid tetapi tidak mendapat respons yang diharapkan dari provider.'
                    ], 400);
                }
            } else {
                $errorBody = $response->json();
                $errorMessage = 'API Key tidak valid atau tidak dapat terhubung ke provider.';
                
                // Check for specific error types
                if ($response->status() === 401) {
                    $errorMessage = 'API Key tidak valid atau tidak memiliki akses.';
                } elseif ($response->status() === 403) {
                    $errorMessage = 'API Key tidak memiliki izin untuk menggunakan model ini.';
                } elseif ($response->status() === 404) {
                    $errorMessage = 'Model tidak ditemukan. Periksa konfigurasi model.';
                } elseif ($response->status() >= 500) {
                    $errorMessage = 'Server provider sedang bermasalah. Coba lagi nanti.';
                }

                Log::error('API Key Validation Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'user_id' => Auth::id()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('API Key Validation Exception', [
                'message' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);

            $errorMessage = 'Terjadi kesalahan saat memvalidasi API Key.';
            
            if (strpos($e->getMessage(), 'timeout') !== false) {
                $errorMessage = 'Timeout saat menghubungi provider. Periksa koneksi internet atau coba lagi.';
            } elseif (strpos($e->getMessage(), 'Connection') !== false) {
                $errorMessage = 'Tidak dapat terhubung ke provider. Periksa koneksi internet.';
            }

            return response()->json([
                'success' => false,
                'message' => $errorMessage
            ], 500);
        }
    }

    /**
     * Initialize skripsi generation session
     */
    public function generateCompleteSkripsi(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:500',
            'bidang_ilmu' => 'required|string|max:100',
            'latar_belakang' => 'nullable|string',
            'rumusan_masalah' => 'nullable|string',
            'tujuan_penelitian' => 'nullable|string',
            'metode_penelitian' => 'nullable|string',
            'populasi_sampel' => 'nullable|string'
        ]);

        try {
            // Validate API key first before starting generation
            $validationResponse = $this->validateApiKey($request);
            $validationData = $validationResponse->getData(true);
            
            if (!$validationData['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $validationData['message']
                ], 400);
            }

            $sessionId = uniqid('skripsi_', true);
            
            // Create database record
            $skripsiFile = SkripsiFile::create([
                'session_id' => $sessionId,
                'user_id' => Auth::id(),
                'judul' => $request->judul,
                'bidang_ilmu' => $request->bidang_ilmu,
                'latar_belakang' => $request->latar_belakang,
                'rumusan_masalah' => $request->rumusan_masalah,
                'tujuan_penelitian' => $request->tujuan_penelitian,
                'metode_penelitian' => $request->metode_penelitian,
                'populasi_sampel' => $request->populasi_sampel,
                'file_path' => '',
                'file_name' => '',
                'status' => 'generating'
            ]);
            
            // Store request data in cache for processing
            cache()->put("skripsi_data_{$sessionId}", $request->all(), 600);
            
            // Initialize progress
            $this->updateProgress($sessionId, 'reading_input', 0, 'Sesi berhasil dibuat. Siap memulai proses...');

            return response()->json([
                'success' => true,
                'message' => 'Sesi pembuatan skripsi berhasil dibuat!',
                'session_id' => $sessionId
            ]);

        } catch (\Exception $e) {
            Log::error('Error initializing skripsi generation: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat sesi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update progress from client and process next step
     */
    public function updateSkripsiProgress(Request $request, $sessionId)
    {
        $request->validate([
            'progress' => 'required|integer|min:0|max:100',
            'step' => 'required|string'
        ]);

        try {
            $progress = $request->progress;
            $step = $request->step;
            
            // Get stored data
            $requestData = cache()->get("skripsi_data_{$sessionId}");
            if (!$requestData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi tidak ditemukan atau sudah kedaluwarsa'
                ], 404);
            }

            // Process based on progress percentage
            $result = $this->processSkripsiStep($sessionId, $progress, $step, $requestData);
            
            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error updating skripsi progress: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui progress: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get progress status
     */
    public function getProgress($sessionId)
    {
        $progress = cache()->get("skripsi_progress_{$sessionId}");
        return response()->json($progress ?: [
            'current_step' => 'reading_input',
            'progress' => 0,
            'message' => 'Memulai proses...',
            'estimated_time' => 180
        ]);
    }

    /**
     * Update progress in cache
     */
    private function updateProgress($sessionId, $step, $progress, $message)
    {
        $estimatedTime = $this->calculateEstimatedTime($progress);
        
        cache()->put("skripsi_progress_{$sessionId}", [
            'current_step' => $step,
            'step_name' => self::SKRIPSI_STEPS[$step] ?? $step,
            'progress' => $progress,
            'message' => $message,
            'estimated_time' => $estimatedTime,
            'timestamp' => now()
        ], 600); // 10 minutes
    }

    /**
     * Update progress with download URL
     */
    private function updateProgressWithDownload($sessionId, $step, $progress, $message, $downloadUrl)
    {
        $estimatedTime = $this->calculateEstimatedTime($progress);
        
        cache()->put("skripsi_progress_{$sessionId}", [
            'current_step' => $step,
            'step_name' => self::SKRIPSI_STEPS[$step] ?? $step,
            'progress' => $progress,
            'message' => $message,
            'estimated_time' => $estimatedTime,
            'download_url' => $downloadUrl,
            'timestamp' => now()
        ], 600); // 10 minutes
    }

    /**
     * Process skripsi step based on progress
     */
    private function processSkripsiStep($sessionId, $progress, $step, $requestData)
    {
        // Update progress first
        $this->updateProgress($sessionId, $step, $progress, $this->getStepMessage($step, $progress));
        
        // If progress is 100%, check if document already exists
        if ($progress >= 100) {
            // Check if document already generated for this session
            $skripsiFile = SkripsiFile::where('session_id', $sessionId)
                                    ->where('status', 'completed')
                                    ->first();
            
            if ($skripsiFile && file_exists(public_path($skripsiFile->file_path))) {
                // Document already exists, clear cache and return existing download URL
                cache()->forget("skripsi_progress_{$sessionId}");
                
                return [
                    'success' => true,
                    'progress' => 100,
                    'step' => 'creating_document',
                    'message' => 'Dokumen berhasil dibuat!',
                    'download_url' => $skripsiFile->file_path,
                    'completed' => true
                ];
            }
            
            // Generate new document only if not exists
            return $this->generateCompleteDocument($sessionId, $requestData);
        }
        
        // For other progress levels, just return updated progress
        return [
            'success' => true,
            'progress' => $progress,
            'step' => $step,
            'message' => $this->getStepMessage($step, $progress)
        ];
    }
    
    /**
     * Generate complete document when progress reaches 100%
     */
    private function generateCompleteDocument($sessionId, $requestData)
    {
        try {
            // Generate all content
            $outline = $this->generateOutline($requestData['judul'], $requestData['bidang_ilmu']);
            $pendahuluan = $this->generatePendahuluan($requestData['judul'], $requestData['bidang_ilmu']);
            $latarBelakang = $requestData['latar_belakang'] ?: $this->generateLatarBelakangContent($requestData['judul'], $requestData['bidang_ilmu']);
            $rumusanMasalah = $requestData['rumusan_masalah'] ?: $this->generateRumusanMasalahContent($requestData['judul'], $requestData['bidang_ilmu'], $latarBelakang);
            $tujuanPenelitian = $requestData['tujuan_penelitian'] ?: $this->generateTujuanPenelitianContent($requestData['judul'], $requestData['bidang_ilmu'], $rumusanMasalah);
            $manfaatPenelitian = $this->generateManfaatPenelitian($requestData['judul'], $requestData['bidang_ilmu']);
            $batasanPenelitian = $this->generateBatasanPenelitian($requestData['judul'], $requestData['bidang_ilmu']);
            $sistematikaPenulisan = $this->generateSistematikaPenulisan($requestData['judul'], $requestData['bidang_ilmu']);
            
            // Create document
            $documentPath = $this->createWordDocument([
                'judul' => $requestData['judul'],
                'bidang_ilmu' => $requestData['bidang_ilmu'],
                'outline' => $outline,
                'pendahuluan' => $pendahuluan,
                'latar_belakang' => $latarBelakang,
                'rumusan_masalah' => $rumusanMasalah,
                'tujuan_penelitian' => $tujuanPenelitian,
                'manfaat_penelitian' => $manfaatPenelitian,
                'batasan_penelitian' => $batasanPenelitian,
                'sistematika_penulisan' => $sistematikaPenulisan
            ]);
            
            // Update database record
            $skripsiFile = SkripsiFile::where('session_id', $sessionId)->first();
            if ($skripsiFile) {
                $filename = basename($documentPath);
                $filePath = public_path('downloads/' . $filename);
                $fileSize = file_exists($filePath) ? filesize($filePath) : 0;
                
                $skripsiFile->update([
                    'file_path' => $documentPath,
                    'file_name' => $filename,
                    'file_size' => $fileSize,
                    'status' => 'completed',
                    'completed_at' => now()
                ]);
            }
            
            // Update final progress with download URL
            $this->updateProgressWithDownload($sessionId, 'creating_document', 100, 'Dokumen berhasil dibuat!', $documentPath);
            
            // Clear progress cache after completion to prevent further updates
            cache()->forget("skripsi_progress_{$sessionId}");
            
            return [
                'success' => true,
                'progress' => 100,
                'step' => 'creating_document',
                'message' => 'Dokumen berhasil dibuat!',
                'download_url' => $documentPath,
                'completed' => true
            ];
            
        } catch (\Exception $e) {
            Log::error('Error generating complete document: ' . $e->getMessage());
            
            // Update database status to failed
            $skripsiFile = SkripsiFile::where('session_id', $sessionId)->first();
            if ($skripsiFile) {
                $skripsiFile->update(['status' => 'failed']);
            }
            
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat dokumen: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get step message based on progress
     */
    private function getStepMessage($step, $progress)
    {
        $messages = [
            'reading_input' => 'Memvalidasi input...',
            'generating_outline' => 'Membuat struktur outline...',
            'generating_pendahuluan' => 'Menulis pendahuluan...',
            'generating_latar_belakang' => 'Mengembangkan latar belakang...',
            'generating_rumusan_masalah' => 'Merumuskan masalah penelitian...',
            'generating_tujuan' => 'Menetapkan tujuan penelitian...',
            'generating_manfaat' => 'Menjelaskan manfaat penelitian...',
            'generating_batasan' => 'Menetapkan batasan penelitian...',
            'generating_sistematika' => 'Menyusun sistematika penulisan...',
            'creating_document' => 'Membuat dokumen Word...'
        ];
        
        $baseMessage = $messages[$step] ?? 'Memproses...';
        
        if ($progress >= 100) {
            return 'Dokumen berhasil dibuat!';
        }
        
        return $baseMessage . " ({$progress}%)";
    }

    /**
     * Get list of completed skripsi files for current user
     */
    public function getCompletedFiles()
    {
        $files = SkripsiFile::where('user_id', Auth::id())
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->get();
            
        return response()->json([
            'success' => true,
            'files' => $files
        ]);
    }
    
    /**
     * Download skripsi file
     */
    public function downloadFile($id)
    {
        $file = SkripsiFile::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'completed')
            ->first();
            
        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak ditemukan'
            ], 404);
        }
        
        $filePath = public_path('downloads/' . $file->file_name);
        
        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak tersedia'
            ], 404);
        }
        
        return response()->download($filePath, $file->file_name);
    }
    
    /**
     * Delete skripsi file from database and storage
     */
    public function deleteFile($id)
    {
        $file = SkripsiFile::where('id', $id)
            ->where('user_id', Auth::id())
            ->first();
            
        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak ditemukan'
            ], 404);
        }
        
        // Delete physical file if exists
        $filePath = public_path('downloads/' . $file->file_name);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete from database
        $file->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'File berhasil dihapus'
        ]);
    }

    /**
     * Calculate estimated time remaining
     */
    private function calculateEstimatedTime($progress)
    {
        $totalEstimatedTime = 180; // 3 minutes total
        $remainingProgress = 100 - $progress;
        return max(0, round(($remainingProgress / 100) * $totalEstimatedTime));
    }

    // Additional generation methods for complete skripsi
    private function generateOutline($judul, $bidangIlmu)
    {
        $prompt = "Sebagai ahli akademik dalam bidang {$bidangIlmu}, buatkan outline lengkap untuk skripsi dengan judul '{$judul}'. Outline harus mencakup struktur BAB I sampai BAB V dengan sub-bab yang detail dan logis. Format dalam bentuk hierarki yang jelas dengan penomoran yang tepat.";
        
        return $this->callAI($prompt);
    }

    private function generatePendahuluan($judul, $bidangIlmu)
    {
        $prompt = "Sebagai akademisi dalam bidang {$bidangIlmu}, tuliskan paragraf pembuka pendahuluan untuk skripsi dengan judul '{$judul}'. Paragraf harus menjelaskan konteks umum penelitian, relevansi topik, dan mengapa penelitian ini penting dilakukan. Gunakan bahasa akademik formal dalam satu paragraf yang komprehensif dengan panjang 100-150 kata.";
        
        return $this->callAI($prompt);
    }

    private function generateLatarBelakangContent($judul, $bidangIlmu)
    {
        $prompt = $this->buildLatarBelakangPrompt($judul, $bidangIlmu);
        return $this->callAI($prompt);
    }

    private function generateRumusanMasalahContent($judul, $bidangIlmu, $latarBelakang)
    {
        $prompt = $this->buildRumusanMasalahPrompt($judul, $bidangIlmu, $latarBelakang);
        return $this->callAI($prompt);
    }

    private function generateTujuanPenelitianContent($judul, $bidangIlmu, $rumusanMasalah)
    {
        $prompt = $this->buildTujuanPenelitianPrompt($judul, $bidangIlmu, $rumusanMasalah);
        return $this->callAI($prompt);
    }

    private function generateManfaatPenelitian($judul, $bidangIlmu)
    {
        $prompt = "Sebagai peneliti dalam bidang {$bidangIlmu}, jelaskan manfaat penelitian untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang komprehensif. Paragraf harus mencakup manfaat teoritis (kontribusi terhadap pengembangan ilmu pengetahuan), manfaat praktis (aplikasi dalam dunia nyata), dan manfaat bagi stakeholder terkait. Gunakan bahasa akademik formal tanpa bullet points atau numbering. Hasilkan satu paragraf kohesif dengan panjang 120-180 kata yang menunjukkan nilai dan dampak positif penelitian.";
        
        return $this->callAI($prompt);
    }

    private function generateBatasanPenelitian($judul, $bidangIlmu)
    {
        $prompt = "Sebagai metodolog penelitian dalam bidang {$bidangIlmu}, tentukan batasan penelitian untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang jelas. Paragraf harus menjelaskan ruang lingkup penelitian, keterbatasan metodologi, batasan waktu dan tempat, serta aspek-aspek yang tidak akan diteliti dengan alasan yang logis. Gunakan bahasa akademik formal tanpa bullet points atau numbering. Hasilkan satu paragraf kohesif dengan panjang 100-150 kata yang memberikan kejelasan tentang fokus dan keterbatasan penelitian.";
        
        return $this->callAI($prompt);
    }

    private function generateSistematikaPenulisan($judul, $bidangIlmu)
    {
        $prompt = "Sebagai pembimbing akademik dalam bidang {$bidangIlmu}, susun sistematika penulisan untuk skripsi dengan judul '{$judul}' dalam SATU PARAGRAF yang terstruktur. Paragraf harus menjelaskan organisasi penulisan dari BAB I hingga BAB V, mendeskripsikan isi setiap bab secara singkat, dan menunjukkan alur logis penelitian dari pendahuluan hingga kesimpulan. Gunakan bahasa akademik formal tanpa bullet points atau numbering. Hasilkan satu paragraf kohesif dengan panjang 150-200 kata yang memberikan gambaran jelas tentang struktur keseluruhan skripsi.";
        
        return $this->callAI($prompt);
    }

    private function createWordDocument($data)
    {
        try {
            $phpWord = new PhpWord();
            
            // Set document properties
            $properties = $phpWord->getDocInfo();
            $properties->setCreator('SkripsiGen AI');
            $properties->setCompany('SkripsiGen');
            $properties->setTitle($data['judul']);
            $properties->setDescription('Skripsi Bab 1 - ' . $data['bidang_ilmu']);
            $properties->setCategory('Academic Document');
            $properties->setLastModifiedBy('SkripsiGen AI');
            $properties->setCreated(time());
            $properties->setModified(time());
            $properties->setSubject('Skripsi');
            $properties->setKeywords('skripsi, penelitian, ' . strtolower($data['bidang_ilmu']));

            // Add section
            $section = $phpWord->addSection([
                'marginLeft' => 1134, // 2cm in twips
                'marginRight' => 1134,
                'marginTop' => 1134,
                'marginBottom' => 1134,
            ]);

            // Title styles
            $titleStyle = ['name' => 'Times New Roman', 'size' => 16, 'bold' => true];
            $headingStyle = ['name' => 'Times New Roman', 'size' => 14, 'bold' => true];
            $normalStyle = ['name' => 'Times New Roman', 'size' => 12];
            $centerAlign = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER];
            $justifyAlign = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH];

            // Cover Page
            $section->addText('SKRIPSI', $titleStyle, $centerAlign);
            $section->addTextBreak(2);
            $section->addText(strtoupper($data['judul']), $titleStyle, $centerAlign);
            $section->addTextBreak(3);
            $section->addText('BAB I', $headingStyle, $centerAlign);
            $section->addText('PENDAHULUAN', $headingStyle, $centerAlign);
            $section->addTextBreak(3);
            $section->addText('Bidang Ilmu: ' . $data['bidang_ilmu'], $normalStyle, $centerAlign);
            $section->addPageBreak();

            // BAB I PENDAHULUAN
            $section->addText('BAB I', $headingStyle, $centerAlign);
            $section->addText('PENDAHULUAN', $headingStyle, $centerAlign);
            $section->addTextBreak(2);

            // 1.1 Latar Belakang
            $section->addText('1.1 Latar Belakang', $headingStyle);
            $section->addTextBreak();
            $section->addText($data['latar_belakang'], $normalStyle, $justifyAlign);
            $section->addTextBreak(2);

            // 1.2 Rumusan Masalah
            $section->addText('1.2 Rumusan Masalah', $headingStyle);
            $section->addTextBreak();
            $section->addText($data['rumusan_masalah'], $normalStyle, $justifyAlign);
            $section->addTextBreak(2);

            // 1.3 Tujuan Penelitian
            $section->addText('1.3 Tujuan Penelitian', $headingStyle);
            $section->addTextBreak();
            $section->addText($data['tujuan_penelitian'], $normalStyle, $justifyAlign);
            $section->addTextBreak(2);

            // 1.4 Manfaat Penelitian
            $section->addText('1.4 Manfaat Penelitian', $headingStyle);
            $section->addTextBreak();
            $section->addText($data['manfaat_penelitian'], $normalStyle, $justifyAlign);
            $section->addTextBreak(2);

            // 1.5 Batasan Penelitian
            $section->addText('1.5 Batasan Penelitian', $headingStyle);
            $section->addTextBreak();
            $section->addText($data['batasan_penelitian'], $normalStyle, $justifyAlign);
            $section->addTextBreak(2);

            // 1.6 Sistematika Penulisan
            $section->addText('1.6 Sistematika Penulisan', $headingStyle);
            $section->addTextBreak();
            $section->addText($data['sistematika_penulisan'], $normalStyle, $justifyAlign);

            // Create downloads directory if not exists
            $downloadsPath = public_path('downloads');
            if (!file_exists($downloadsPath)) {
                mkdir($downloadsPath, 0755, true);
            }

            // Save document
            $filename = 'skripsi_bab1_' . time() . '.docx';
            $filePath = $downloadsPath . '/' . $filename;
            
            $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($filePath);

            return '/downloads/' . $filename;
            
        } catch (Exception $e) {
            Log::error('Error creating Word document: ' . $e->getMessage());
            throw new Exception('Gagal membuat dokumen Word: ' . $e->getMessage());
        }
    }
}
