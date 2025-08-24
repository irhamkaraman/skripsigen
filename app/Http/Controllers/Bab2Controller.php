<?php

namespace App\Http\Controllers;

use App\Models\ModelConfig;
use App\Models\SkripsiFile;
use App\Models\Bab2Data;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Text;

class Bab2Controller extends Controller
{
    // AI Configuration Constants
    private const AI_CONFIG = [
        'temperature' => 0.8,
        'max_tokens' => 4096,
        'min_tokens' => 100,
        'top_k' => 50,
        'top_p' => 0.9,
        'presence_penalty' => 0.1,
        'frequency_penalty' => 0.1
    ];

    /**
     * Get user's skripsi files from database
     */
    public function getUserSkripsi()
    {
        try {
            $skripsiFiles = SkripsiFile::where('user_id', Auth::id())
                ->where('status', 'completed')
                ->select('id', 'session_id', 'judul', 'bidang_ilmu', 'file_name', 'completed_at')
                ->orderBy('completed_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $skripsiFiles
            ]);
        } catch (Exception $e) {
            Log::error('Error fetching user skripsi', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data skripsi'
            ], 500);
        }
    }

    /**
     * Upload dokumen skripsi Bab 1
     */
    public function uploadDocument(Request $request)
    {
        $request->validate([
            'document' => 'required|file|mimes:pdf,doc,docx|max:10240' // 10MB max
        ]);

        try {
            $file = $request->file('document');
            $fileName = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();

            // Store file in storage/app/uploads/bab2
            $filePath = $file->storeAs('uploads/bab2', $fileName);

            return response()->json([
                'success' => true,
                'data' => [
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $filePath,
                    'file_size' => $file->getSize()
                ]
            ]);
        } catch (Exception $e) {
            Log::error('Error uploading document', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupload dokumen'
            ], 500);
        }
    }

    /**
     * Generate konsep utama using AI
     */
    public function generateKonsepUtama(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable'
        ]);

        // Get context from source
        $context = $this->getContextFromSource($request);

        $prompt = $this->buildKonsepUtamaPrompt($context['judul'], $context['bidang_ilmu'], $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate teori pendukung using AI
     */
    public function generateTeoriPendukung(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable',
            'konsep_utama' => 'nullable|string|max:2000'
        ]);

        $context = $this->getContextFromSource($request);
        $prompt = $this->buildTeoriPendukungPrompt($context['judul'], $context['bidang_ilmu'], $request->konsep_utama, $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate penelitian terdahulu using AI
     */
    public function generatePenelitianTerdahulu(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable',
            'kata_kunci' => 'nullable|array'
        ]);

        $context = $this->getContextFromSource($request);
        $prompt = $this->buildPenelitianTerdahuluPrompt($context['judul'], $context['bidang_ilmu'], $request->kata_kunci, $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate gap penelitian using AI
     */
    public function generateGapPenelitian(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable',
            'penelitian_terdahulu' => 'nullable|string|max:2000'
        ]);

        $context = $this->getContextFromSource($request);
        $prompt = $this->buildGapPenelitianPrompt($context['judul'], $context['bidang_ilmu'], $request->penelitian_terdahulu, $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate kerangka teori using AI
     */
    public function generateKerangkaTeori(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable',
            'teori_pendukung' => 'nullable|string|max:2000'
        ]);

        $context = $this->getContextFromSource($request);
        $prompt = $this->buildKerangkaTeoriPrompt($context['judul'], $context['bidang_ilmu'], $request->teori_pendukung, $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Generate hipotesis using AI
     */
    public function generateHipotesis(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable',
            'gap_penelitian' => 'nullable|string|max:2000'
        ]);

        $context = $this->getContextFromSource($request);
        $prompt = $this->buildHipotesisPrompt($context['judul'], $context['bidang_ilmu'], $request->gap_penelitian, $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Submit Bab 2 form data
     */
    public function submitBab2(Request $request)
    {
        $request->validate([
            'skripsi_id' => 'nullable|exists:skripsi_files,id',
            'uploaded_file_path' => 'nullable|string',
            'konsep_utama' => 'required|string',
            'teori_pendukung' => 'required|string',
            'penelitian_terdahulu' => 'required|string',
            'gap_penelitian' => 'required|string',
            'kerangka_teori' => 'required|string',
            'hipotesis' => 'nullable|string',
            'kata_kunci' => 'nullable|array'
        ]);

        try {
            $bab2Data = Bab2Data::create([
                'user_id' => Auth::id(),
                'skripsi_id' => $request->skripsi_id,
                'uploaded_file_path' => $request->uploaded_file_path,
                'konsep_utama' => $request->konsep_utama,
                'teori_pendukung' => $request->teori_pendukung,
                'penelitian_terdahulu' => $request->penelitian_terdahulu,
                'gap_penelitian' => $request->gap_penelitian,
                'kerangka_teori' => $request->kerangka_teori,
                'hipotesis' => $request->hipotesis,
                'kata_kunci' => json_encode($request->kata_kunci ?? [])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data Bab 2 berhasil disimpan',
                'data' => $bab2Data
            ]);
        } catch (Exception $e) {
            Log::error('Error saving Bab 2 data', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data Bab 2'
            ], 500);
        }
    }

    /**
     * Build prompt for konsep utama
     */
    private function buildKonsepUtamaPrompt($judul, $bidangIlmu, $context = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $contextText = $context ? " KONTEKS DOKUMEN: {$context}" : '';

        return "Sebagai pakar akademik{$bidangText} yang berpengalaman dalam penelitian ilmiah, lakukan analisis mendalam terhadap konsep-konsep utama yang relevan dengan penelitian skripsi berjudul '{$judul}'.{$contextText} Susunlah satu paragraf akademik yang komprehensif dan kritis dengan struktur sebagai berikut: (1) definisi operasional konsep utama yang tepat dan terukur, (2) landasan epistemologis konsep tersebut dalam konteks keilmuan, (3) relevansi strategis konsep dengan permasalahan penelitian, (4) posisi konsep dalam paradigma teoritis yang lebih luas, dan (5) implikasi konseptual terhadap metodologi penelitian yang akan diterapkan. Gunakan bahasa Indonesia baku dengan terminologi akademik yang presisi, hindari generalisasi berlebihan, dan pastikan setiap pernyataan memiliki dasar argumentatif yang kuat. Paragraf harus memiliki panjang 150-200 kata dengan alur logis yang sistematis dan koheren.";
    }

    /**
     * Build prompt for teori pendukung
     */
    private function buildTeoriPendukungPrompt($judul, $bidangIlmu, $konsepUtama = null, $additionalContext = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $konsepText = $konsepUtama ? " KONSEP UTAMA ACUAN: {$konsepUtama}" : '';
        $contextText = $additionalContext ? " KONTEKS DOKUMEN: {$additionalContext}" : '';

        // Log context information for debugging
        Log::info('Building teori pendukung prompt', [
            'judul' => $judul,
            'bidang_ilmu' => $bidangIlmu,
            'has_konsep_utama' => !empty($konsepUtama),
            'has_context' => !empty($additionalContext),
            'context_length' => $additionalContext ? strlen($additionalContext) : 0
        ]);

        return "Sebagai teoretikus dan peneliti senior{$bidangText} dengan keahlian dalam analisis paradigmatik, lakukan kajian kritis terhadap teori-teori pendukung yang relevan dengan penelitian skripsi berjudul '{$judul}'.{$konsepText}{$contextText} Susunlah satu paragraf analitis yang mencakup: (1) identifikasi teori utama beserta tokoh pencetus dan tahun pengembangan, (2) eksposisi prinsip-prinsip fundamental teori dengan penekanan pada asumsi dasar dan proposisi kunci, (3) analisis kritis terhadap kekuatan dan keterbatasan teori dalam konteks penelitian, (4) sintesis teoritis yang menunjukkan keterkaitan antar teori pendukung, dan (5) justifikasi akademik mengapa teori-teori tersebut relevan dan aplikatif untuk menjawab permasalahan penelitian. Gunakan bahasa Indonesia baku dengan gaya penulisan akademik yang analitis dan argumentatif, hindari deskripsi superfisial, dan pastikan setiap klaim teoritis didukung oleh referensi implisit yang kredibel. Paragraf harus memiliki panjang 180-250 kata dengan struktur argumentasi yang logis dan sistematis.";
    }

    /**
     * Build prompt for penelitian terdahulu
     */
    private function buildPenelitianTerdahuluPrompt($judul, $bidangIlmu, $kataKunci = null, $additionalContext = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $kataKunciText = '';
        if ($kataKunci && is_array($kataKunci)) {
            $kataKunciText = " KATA KUNCI: " . implode(', ', $kataKunci);
        }
        $contextText = $additionalContext ? " KONTEKS DOKUMEN: {$additionalContext}" : '';

        // Log context information for debugging
        Log::info('Building penelitian terdahulu prompt', [
            'judul' => $judul,
            'bidang_ilmu' => $bidangIlmu,
            'has_kata_kunci' => !empty($kataKunci),
            'kata_kunci_count' => is_array($kataKunci) ? count($kataKunci) : 0,
            'has_context' => !empty($additionalContext),
            'context_length' => $additionalContext ? strlen($additionalContext) : 0
        ]);

        return "Sebagai peneliti senior dan reviewer akademik{$bidangText} dengan keahlian dalam analisis bibliometrik dan state-of-the-art research, lakukan tinjauan kritis terhadap penelitian-penelitian terdahulu yang relevan dengan skripsi berjudul '{$judul}'.{$kataKunciText}{$contextText} Susunlah satu paragraf tinjauan pustaka yang mencakup: (1) identifikasi penelitian-penelitian seminal dan kontemporer dengan menyebutkan nama peneliti utama, tahun publikasi, dan jurnal/institusi, (2) analisis metodologis yang membandingkan pendekatan kuantitatif, kualitatif, atau mixed-methods yang digunakan, (3) sintesis temuan kunci dengan penekanan pada pola, tren, dan konsistensi hasil penelitian, (4) evaluasi kritis terhadap kekuatan dan kelemahan metodologis penelitian-penelitian tersebut, dan (5) identifikasi evolusi pemikiran dan perkembangan paradigma dalam bidang penelitian ini. Gunakan bahasa Indonesia baku dengan gaya penulisan akademik yang analitis dan evaluatif, hindari sekadar deskripsi kronologis, dan pastikan setiap rujukan penelitian memiliki kontribusi substantif terhadap pemahaman topik. Paragraf harus memiliki panjang 200-280 kata dengan struktur argumentasi yang menunjukkan progresivitas dan kedalaman analisis.";
    }

    /**
     * Build prompt for gap penelitian
     */
    private function buildGapPenelitianPrompt($judul, $bidangIlmu, $penelitianTerdahulu = null, $additionalContext = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $penelitianText = $penelitianTerdahulu ? " PENELITIAN TERDAHULU: {$penelitianTerdahulu}" : '';
        $contextText = $additionalContext ? " KONTEKS DOKUMEN: {$additionalContext}" : '';

        // Log context information for debugging
        Log::info('Building gap penelitian prompt', [
            'judul' => $judul,
            'bidang_ilmu' => $bidangIlmu,
            'has_context' => !empty($additionalContext),
            'context_length' => $additionalContext ? strlen($additionalContext) : 0
        ]);

        return "Sebagai analis strategis dan kritikus penelitian{$bidangText} dengan keahlian dalam identifikasi peluang riset dan evaluasi signifikansi akademik, lakukan analisis mendalam terhadap kesenjangan penelitian (research gap) untuk skripsi berjudul '{$judul}'.{$penelitianText}{$contextText} Susunlah satu paragraf analitis yang mencakup: (1) identifikasi spesifik keterbatasan metodologis, teoretis, dan empiris dari penelitian-penelitian sebelumnya, (2) analisis aspek-aspek yang belum dieksplorasi secara memadai dalam literatur eksisting, (3) evaluasi peluang pengembangan pendekatan metodologis inovatif atau perspektif teoretis baru, (4) justifikasi akademik dan praktis mengapa penelitian ini memiliki urgensi dan signifikansi ilmiah, dan (5) artikulasi kontribusi potensial penelitian terhadap pengembangan keilmuan dan solusi permasalahan praktis. Gunakan bahasa Indonesia baku dengan gaya penulisan akademik yang argumentatif dan persuasif, hindari klaim yang tidak berdasar, dan pastikan setiap identifikasi gap didukung oleh analisis logis yang kuat. Paragraf harus memiliki panjang 180-250 kata dengan struktur argumentasi yang menunjukkan keunikan, originalitas, dan relevansi penelitian.";
    }

    /**
     * Build prompt for kerangka teori
     */
    private function buildKerangkaTeoriPrompt($judul, $bidangIlmu, $teoriPendukung = null, $additionalContext = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $teoriText = $teoriPendukung ? " TEORI PENDUKUNG: {$teoriPendukung}" : '';
        $contextText = $additionalContext ? " KONTEKS DOKUMEN: {$additionalContext}" : '';

        // Log context information for debugging
        Log::info('Building kerangka teori prompt', [
            'judul' => $judul,
            'bidang_ilmu' => $bidangIlmu,
            'has_context' => !empty($additionalContext),
            'context_length' => $additionalContext ? strlen($additionalContext) : 0
        ]);

        return "Sebagai arsitek teoretis dan metodolog penelitian{$bidangText} dengan keahlian dalam konstruksi framework konseptual, susunlah kerangka teori yang komprehensif dan sistematis untuk skripsi berjudul '{$judul}'.{$teoriText}{$contextText} Bangunlah satu paragraf kerangka teoritis yang mencakup: (1) sintesis integratif antar teori pendukung dengan menunjukkan keterkaitan logis dan hierarkis, (2) konstruksi model konseptual yang menggambarkan hubungan kausal atau korelasional antar variabel/konsep utama, (3) elaborasi mekanisme teoretis yang menjelaskan bagaimana teori-teori berinteraksi dalam konteks penelitian, (4) derivasi proposisi atau hipotesis penelitian yang logis dari kerangka teoritis, dan (5) spesifikasi bagaimana kerangka teori akan memandu desain metodologis, pengumpulan data, dan analisis hasil penelitian. Gunakan bahasa Indonesia baku dengan gaya penulisan akademik yang sistematis dan analitis, hindari eklektisisme teoretis yang tidak terintegrasi, dan pastikan setiap komponen kerangka memiliki justifikasi epistemologis yang kuat. Paragraf harus memiliki panjang 200-280 kata dengan struktur argumentasi yang menunjukkan koherensi dan konsistensi teoretis.";
    }

    /**
     * Build prompt for hipotesis
     */
    private function buildHipotesisPrompt($judul, $bidangIlmu, $gapPenelitian = null, $additionalContext = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $gapText = $gapPenelitian ? " GAP PENELITIAN: {$gapPenelitian}" : '';
        $contextText = $additionalContext ? " KONTEKS DOKUMEN: {$additionalContext}" : '';

        // Log context information for debugging
        Log::info('Building hipotesis prompt', [
            'judul' => $judul,
            'bidang_ilmu' => $bidangIlmu,
            'has_context' => !empty($additionalContext),
            'context_length' => $additionalContext ? strlen($additionalContext) : 0
        ]);

        return "Sebagai metodolog penelitian dan statistikus{$bidangText} dengan keahlian dalam formulasi hipotesis dan desain eksperimental, rumuskan hipotesis penelitian yang rigorous dan testable untuk skripsi berjudul '{$judul}'.{$gapText}{$contextText} Susunlah satu paragraf hipotesis yang mencakup: (1) formulasi hipotesis utama (H1) dan hipotesis nol (H0) yang spesifik, terukur, dan dapat diuji secara empiris, (2) derivasi logis hipotesis dari kerangka teoritis dengan menunjukkan alur penalaran deduktif yang sistematis, (3) spesifikasi prediksi hubungan antar variabel dengan arah dan magnitude yang jelas, (4) justifikasi metodologis mengapa hipotesis dapat diverifikasi melalui desain penelitian yang dipilih, dan (5) artikulasi kontribusi hipotesis terhadap pengisian gap penelitian dan pengembangan teori. Gunakan bahasa Indonesia baku dengan gaya penulisan akademik yang presisi dan operasional, hindari pernyataan yang ambigu atau tidak terukur, dan pastikan setiap hipotesis memiliki landasan teoretis dan empiris yang kuat. Paragraf harus memiliki panjang 150-220 kata dengan struktur argumentasi yang menunjukkan ketestabilan dan signifikansi ilmiah.";
    }

    /**
     * Generate kata kunci using AI
     */
    public function generateKataKunci(Request $request)
    {
        $request->validate([
            'source_type' => 'required|in:upload,database',
            'skripsi_id' => 'nullable|string',
            'uploaded_file' => 'nullable'
        ]);

        $context = $this->getContextFromSource($request);
        $prompt = $this->buildKataKunciPrompt($context['judul'], $context['bidang_ilmu'], $context['additional_context']);
        return $this->callReplicateAPI($prompt);
    }

    /**
     * Get context from source (database or uploaded file)
     */
    private function getContextFromSource(Request $request)
    {
        $context = [
            'judul' => '',
            'bidang_ilmu' => '',
            'additional_context' => null
        ];

        // Log the source type for debugging
        Log::info('Getting context from source', [
            'source_type' => $request->source_type,
            'skripsi_id' => $request->skripsi_id,
            'has_uploaded_file' => !empty($request->uploaded_file)
        ]);

        if ($request->source_type === 'database' && $request->skripsi_id) {
            // Try to find by session_id first (frontend sends session_id), fallback to id
            $skripsiFile = SkripsiFile::where('session_id', $request->skripsi_id)
                ->where('user_id', Auth::id())
                ->first();
            
            // If not found by session_id, try by id for backward compatibility
            if (!$skripsiFile) {
                $skripsiFile = SkripsiFile::where('id', $request->skripsi_id)
                    ->where('user_id', Auth::id())
                    ->first();
            }

            if ($skripsiFile) {
                $context['judul'] = $skripsiFile->judul;
                $context['bidang_ilmu'] = $skripsiFile->bidang_ilmu;
                
                // Log successful skripsi file retrieval
                Log::info('SkripsiFile found and context extracted', [
                    'skripsi_id_requested' => $request->skripsi_id,
                    'skripsi_file_id' => $skripsiFile->id,
                    'skripsi_session_id' => $skripsiFile->session_id,
                    'judul' => $skripsiFile->judul,
                    'bidang_ilmu' => $skripsiFile->bidang_ilmu,
                    'file_name' => $skripsiFile->file_name
                ]);

                // Extract text content from stored file if available
                if ($skripsiFile->file_path) {
                    // Check if file is in new revision storage or old downloads folder
                    if (strpos($skripsiFile->file_path, 'skripsi_revisions/') !== false) {
                        // New revision files are stored in storage/app/public/skripsi_revisions
                        $filePath = storage_path('app/public/' . $skripsiFile->file_path);
                    } else {
                        // Legacy files are stored in public/downloads
                        $filePath = public_path('downloads/' . $skripsiFile->file_name);
                    }
                    
                    $context['additional_context'] = $this->extractTextFromFile($filePath);
                    
                    // Log context extraction from database file
                    Log::info('Context extracted from database file', [
                        'skripsi_id' => $request->skripsi_id,
                        'file_name' => $skripsiFile->file_name,
                        'file_path' => $filePath,
                        'storage_path' => $skripsiFile->file_path,
                        'file_exists' => file_exists($filePath),
                        'context_extracted' => !empty($context['additional_context']),
                        'context_length' => $context['additional_context'] ? strlen($context['additional_context']) : 0
                    ]);
                }
            } else {
                // Log when skripsi file is not found
                Log::warning('SkripsiFile not found', [
                    'skripsi_id_requested' => $request->skripsi_id,
                    'user_id' => Auth::id(),
                    'source_type' => $request->source_type
                ]);
            }
        } elseif ($request->source_type === 'upload' && $request->uploaded_file) {
            // Extract context from uploaded file
            $uploadedFile = $request->uploaded_file;

            if (is_array($uploadedFile) && isset($uploadedFile['file_path'])) {
                $filePath = storage_path('app/' . $uploadedFile['file_path']);
                $context['additional_context'] = $this->extractTextFromFile($filePath);

                // Log context extraction from uploaded file
                Log::info('Context extracted from uploaded file', [
                    'file_path' => $uploadedFile['file_path'],
                    'full_path' => $filePath,
                    'file_exists' => file_exists($filePath),
                    'context_extracted' => !empty($context['additional_context']),
                    'context_length' => $context['additional_context'] ? strlen($context['additional_context']) : 0
                ]);

                // Try to extract title and field from document content
                $filename = isset($uploadedFile['file_name']) ? $uploadedFile['file_name'] : 'dokumen_upload.docx';
                $extractedInfo = $this->extractTitleAndFieldFromContent($context['additional_context'], $filename);
                $context['judul'] = $extractedInfo['judul'] ?: $request->input('judul', 'Penelitian Skripsi');
                $context['bidang_ilmu'] = $extractedInfo['bidang_ilmu'] ?: $request->input('bidang_ilmu', 'Umum');
            } else {
                $context['judul'] = $request->input('judul', 'Penelitian Skripsi');
                $context['bidang_ilmu'] = $request->input('bidang_ilmu', 'Umum');
            }
        }

        return $context;
    }

    /**
     * Build prompt for kata kunci
     */
    private function buildKataKunciPrompt($judul, $bidangIlmu, $additionalContext = null)
    {
        $bidangText = $bidangIlmu ? " dalam bidang {$bidangIlmu}" : '';
        $contextText = $additionalContext ? " KONTEKS DOKUMEN: {$additionalContext}" : '';

        // Log context information for debugging
        Log::info('Building kata kunci prompt', [
            'judul' => $judul,
            'bidang_ilmu' => $bidangIlmu,
            'has_context' => !empty($additionalContext),
            'context_length' => $additionalContext ? strlen($additionalContext) : 0
        ]);

        return "Sebagai spesialis bibliometrik dan indexing akademik{$bidangText} dengan keahlian dalam taksonomi ilmiah dan sistem klasifikasi penelitian, lakukan analisis terminologis yang komprehensif untuk menentukan kata kunci yang optimal bagi skripsi berjudul '{$judul}'.{$contextText} Identifikasi 6-8 kata kunci strategis dalam format array JSON yang mencakup: (1) konsep teoretis utama dengan terminologi yang presisi dan standar dalam literatur akademik, (2) metodologi penelitian yang spesifik dan dapat diidentifikasi dalam database ilmiah, (3) domain aplikasi atau konteks empiris yang relevan, (4) terminologi teknis yang khusus untuk bidang keilmuan, (5) kata kunci interdisipliner yang menunjukkan keterkaitan dengan bidang lain, dan (6) istilah kontemporer yang mencerminkan tren penelitian terkini. Pastikan setiap kata kunci menggunakan terminologi baku yang diakui dalam indeks sitasi internasional, dapat digunakan untuk pencarian literatur yang efektif, dan memiliki tingkat spesifisitas yang optimal untuk retrievability. Format output harus berupa array JSON yang valid: [\"kata_kunci_1\", \"kata_kunci_2\", \"kata_kunci_3\", \"kata_kunci_4\", \"kata_kunci_5\", \"kata_kunci_6\"]";
    }

    /**
     * Extract text content from Word document with enhanced section extraction
     */
    private function extractTextFromFile(string $filePath): ?string
    {
        try {
            if (!file_exists($filePath)) {
                Log::warning('File not found for text extraction', ['path' => $filePath]);
                return null;
            }

            $filename = basename($filePath);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            Log::info('Starting text extraction from uploaded file', [
                'filename' => $filename,
                'extension' => $extension,
                'file_size' => filesize($filePath)
            ]);

            if ($extension === 'docx' || $extension === 'doc') {
                $rawText = $this->extractTextFromWordDocument($filePath);
                $processedText = $this->preprocessExtractedText($rawText);
                
                // Enhanced extraction with section-based approach
                $enhancedText = $this->extractKeyContentSections($processedText, $filename);
                
                // Log detailed extraction results
                Log::info('Text extraction completed', [
                    'filename' => $filename,
                    'raw_text_length' => strlen($rawText ?? ''),
                    'processed_text_length' => strlen($processedText ?? ''),
                    'enhanced_text_length' => strlen($enhancedText ?? ''),
                    'enhanced_preview' => substr($enhancedText ?? '', 0, 500)
                ]);
                
                return $enhancedText;
            } elseif ($extension === 'pdf') {
                // For PDF files, we might need a different approach
                Log::info('PDF text extraction not implemented yet');
                return null;
            }

            return null;
        } catch (Exception $e) {
            Log::error('Error extracting text from file', [
                'path' => $filePath,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Extract text from Word document using PhpOffice\PhpWord
     */
    private function extractTextFromWordDocument(string $filePath): ?string
    {
        try {
            $phpWord = IOFactory::load($filePath);
            $text = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    $text .= $this->extractTextFromElement($element) . "\n";
                }
            }

            return trim($text);
        } catch (Exception $e) {
            Log::error('Error reading Word document', [
                'path' => $filePath,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Extract text from PhpWord element recursively
     */
    private function extractTextFromElement($element): string
    {
        $text = '';

        if ($element instanceof Text) {
            $text .= $element->getText();
        } elseif ($element instanceof TextRun) {
            foreach ($element->getElements() as $textElement) {
                $text .= $this->extractTextFromElement($textElement);
            }
        } elseif (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $subElement) {
                $text .= $this->extractTextFromElement($subElement);
            }
        } elseif (method_exists($element, 'getText')) {
            $text .= $element->getText();
        }

        return $text;
    }

    /**
     * Preprocess extracted text for better AI understanding
     */
    private function preprocessExtractedText(?string $text): ?string
    {
        if (!$text) {
            return null;
        }

        // Log original text length and preview for debugging
        Log::info('Original extracted text', [
            'length' => strlen($text),
            'preview' => substr($text, 0, 500) . '...'
        ]);

        // Clean up the text
        $cleanText = $this->cleanExtractedText($text);
        
        // Extract key sections for better context
        $processedText = $this->extractKeyDocumentSections($cleanText);
        
        // Limit text length to prevent prompt overflow
        $finalText = $this->limitTextLength($processedText, 3000);
        
        // Log final processed text with more detail for debugging
        Log::info('Final processed text for AI', [
            'original_length' => strlen($text),
            'clean_length' => strlen($cleanText),
            'processed_length' => strlen($processedText),
            'final_length' => strlen($finalText),
            'final_preview' => substr($finalText, 0, 800) . '...'
        ]);
        
        return $finalText;
    }

    /**
     * Clean extracted text from unwanted characters and formatting
     */
    private function cleanExtractedText(string $text): string
    {
        // Remove excessive whitespace and normalize line breaks
        $text = preg_replace('/\s+/', ' ', $text);
        $text = preg_replace('/\n\s*\n/', "\n\n", $text);
        
        // Remove page numbers and headers/footers patterns
        $text = preg_replace('/\b\d+\s*$/', '', $text);
        $text = preg_replace('/^\s*\d+\s*/', '', $text);
        
        // Clean up special characters but keep important punctuation
        $text = preg_replace('/[^\p{L}\p{N}\p{P}\p{Z}\n]/u', ' ', $text);
        
        return trim($text);
    }

    /**
     * Extract key sections from document for better AI context
     */
    private function extractKeyDocumentSections(string $text): string
    {
        $sections = [];
        
        // Try to identify and extract key sections
        $patterns = [
            'judul' => '/(?:JUDUL|TITLE)\s*:?\s*([^\n]+)/i',
            'abstrak' => '/(?:ABSTRAK|ABSTRACT)\s*:?\s*([\s\S]{0,500}?)(?:\n\s*\n|$)/i',
            'pendahuluan' => '/(?:BAB\s*I|PENDAHULUAN|INTRODUCTION)[\s\S]{0,1000}?(?:BAB\s*II|$)/i',
            'latar_belakang' => '/(?:LATAR\s*BELAKANG|BACKGROUND)[\s\S]{0,800}?(?:\n\s*\n|$)/i',
            'rumusan_masalah' => '/(?:RUMUSAN\s*MASALAH|PROBLEM\s*STATEMENT)[\s\S]{0,500}?(?:\n\s*\n|$)/i',
            'tujuan' => '/(?:TUJUAN|OBJECTIVE)[\s\S]{0,400}?(?:\n\s*\n|$)/i'
        ];
        
        foreach ($patterns as $section => $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $sections[$section] = trim($matches[0]);
            }
        }
        
        // If no specific sections found, use the beginning of the document
        if (empty($sections)) {
            $sections['content'] = substr($text, 0, 2000);
        }
        
        return implode("\n\n", $sections);
    }

    /**
     * Limit text length while preserving sentence boundaries
     */
    private function limitTextLength(string $text, int $maxLength): string
    {
        if (strlen($text) <= $maxLength) {
            return $text;
        }
        
        // Try to cut at sentence boundary
        $truncated = substr($text, 0, $maxLength);
        $lastPeriod = strrpos($truncated, '.');
        $lastExclamation = strrpos($truncated, '!');
        $lastQuestion = strrpos($truncated, '?');
        
        $lastSentenceEnd = max($lastPeriod, $lastExclamation, $lastQuestion);
        
        if ($lastSentenceEnd !== false && $lastSentenceEnd > $maxLength * 0.8) {
            return substr($text, 0, $lastSentenceEnd + 1);
        }
        
        // If no good sentence boundary, cut at word boundary
        $lastSpace = strrpos($truncated, ' ');
        if ($lastSpace !== false) {
            return substr($text, 0, $lastSpace) . '...';
        }
        
        return $truncated . '...';
    }

    /**
     * Extract title and field information from document content
     */
    private function extractTitleAndFieldFromContent(?string $content, string $filename = ''): array
    {
        $result = [
            'judul' => null,
            'bidang_ilmu' => null
        ];

        if (!$content) {
            return $result;
        }

        // Log content preview for debugging
        Log::info('Extracting title and field from content', [
            'filename' => $filename,
            'content_length' => strlen($content),
            'content_preview' => substr($content, 0, 500)
        ]);

        // Try to extract title from common patterns
        $titlePatterns = [
            '/JUDUL\s*:?\s*(.+?)(?:\n|$)/i',
            '/TITLE\s*:?\s*(.+?)(?:\n|$)/i',
            '/judul\s*[\'"](.*?)[\'"]\s*,?/i', // Match quoted titles
            '/(?:skripsi|penelitian)\s+(?:berjudul|dengan judul)\s*[\'"](.*?)[\'"]?(?:\n|\.|,|$)/i',
            '/^\s*(.+?)\s*(?:\n|$)/m' // First meaningful line as potential title
        ];

        foreach ($titlePatterns as $pattern) {
            if (preg_match($pattern, $content, $matches)) {
                $potentialTitle = trim($matches[1]);
                // Clean up title
                $potentialTitle = preg_replace('/[\'"]/','', $potentialTitle);
                $potentialTitle = preg_replace('/\s+/', ' ', $potentialTitle);
                
                if (strlen($potentialTitle) > 5 && strlen($potentialTitle) < 300) {
                    $result['judul'] = $potentialTitle;
                    Log::info('Title extracted', ['title' => $potentialTitle, 'pattern' => $pattern]);
                    break;
                }
            }
        }

        // Try to extract field of study from common patterns
        $fieldPatterns = [
            '/(?:bidang|field|jurusan|program studi|prodi)\s*:?\s*(.+?)(?:\n|$)/i',
            '/(?:fakultas)\s*:?\s*(.+?)(?:\n|$)/i',
            '/(?:kesehatan|mental|psikologi)/i' => 'Kesehatan/Perawatan',
            '/(?:teknik|engineering)/i' => 'Teknik',
            '/(?:ekonomi|bisnis|manajemen)/i' => 'Ekonomi/Bisnis',
            '/(?:hukum|law)/i' => 'Hukum',
            '/(?:kedokteran|medical)/i' => 'Kedokteran',
            '/(?:informatika|komputer|computer|IT)/i' => 'Informatika/Komputer',
            '/(?:akuntansi|accounting)/i' => 'Akuntansi',
            '/(?:pendidikan|education)/i' => 'Pendidikan',
            '/(?:sosial|sociology)/i' => 'Ilmu Sosial'
        ];

        foreach ($fieldPatterns as $pattern => $field) {
            if (is_string($pattern)) {
                // Pattern with predefined field mapping
                if (preg_match($pattern, $content)) {
                    $result['bidang_ilmu'] = $field;
                    Log::info('Field extracted', ['field' => $field, 'pattern' => $pattern]);
                    break;
                }
            } else {
                // Pattern for extracting field text
                if (preg_match($field, $content, $matches)) {
                    $result['bidang_ilmu'] = trim($matches[1] ?? $matches[0]);
                    Log::info('Field extracted', ['field' => $result['bidang_ilmu'], 'pattern' => $field]);
                    break;
                }
            }
        }

        Log::info('Title and field extraction result', $result);
        return $result;
    }

    /**
     * Extract key content sections from text based on keywords and structure
     */
    private function extractKeyContentSections(string $text, string $filename = ''): string
    {
        if (empty($text)) {
            return $text;
        }

        Log::info('Starting key content section extraction', [
            'filename' => $filename,
            'original_length' => strlen($text)
        ]);

        // Define key sections to extract
        $keywordSections = [
            'latar_belakang' => ['latar belakang', 'background', 'pendahuluan', 'introduction'],
            'rumusan_masalah' => ['rumusan masalah', 'problem statement', 'permasalahan'],
            'tujuan' => ['tujuan penelitian', 'tujuan', 'objectives', 'research objectives'],
            'manfaat' => ['manfaat penelitian', 'manfaat', 'benefits'],
            'tinjauan_pustaka' => ['tinjauan pustaka', 'literature review', 'kajian pustaka'],
            'metodologi' => ['metodologi', 'methodology', 'metode penelitian', 'research method'],
            'hasil' => ['hasil penelitian', 'hasil', 'findings', 'results'],
            'pembahasan' => ['pembahasan', 'discussion', 'analisis'],
            'kesimpulan' => ['kesimpulan', 'conclusion', 'simpulan']
        ];

        $extractedSections = [];
        $extractedSections[] = "DOKUMEN: {$filename}";
        $extractedSections[] = "\n=== KONTEN LENGKAP DOKUMEN ===\n";

        // First, add the complete text for AI context
        $extractedSections[] = $text;
        $extractedSections[] = "\n\n=== EKSTRAKSI BERDASARKAN BAGIAN KUNCI ===\n";

        // Extract sections based on keywords
        foreach ($keywordSections as $sectionType => $keywords) {
            $sectionContent = $this->extractSectionByKeywords($text, $keywords);
            if (!empty($sectionContent)) {
                $extractedSections[] = "\n--- " . strtoupper(str_replace('_', ' ', $sectionType)) . " ---";
                $extractedSections[] = $sectionContent;
                
                Log::info('Section extracted', [
                    'section_type' => $sectionType,
                    'content_length' => strlen($sectionContent),
                    'keywords_matched' => $keywords
                ]);
            }
        }

        $finalText = implode("\n", $extractedSections);
        
        Log::info('Key content section extraction completed', [
            'filename' => $filename,
            'original_length' => strlen($text),
            'final_length' => strlen($finalText),
            'sections_found' => count($extractedSections) - 3 // Subtract header sections
        ]);

        return $finalText;
    }

    /**
     * Extract specific section content based on keywords
     */
    private function extractSectionByKeywords(string $text, array $keywords): string
    {
        $lines = explode("\n", $text);
        $sectionContent = [];
        $inSection = false;
        $sectionStarted = false;

        foreach ($lines as $lineIndex => $line) {
            $cleanLine = strtolower(trim($line));
            
            // Check if this line contains any of our keywords
            $matchedKeyword = false;
            foreach ($keywords as $keyword) {
                if (strpos($cleanLine, strtolower($keyword)) !== false) {
                    $matchedKeyword = true;
                    $inSection = true;
                    $sectionStarted = true;
                    $sectionContent[] = $line; // Include the header line
                    break;
                }
            }

            if (!$matchedKeyword && $inSection) {
                // Check if we've reached the next major section
                if (preg_match('/^\s*(bab|chapter|\d+\.\d*|[a-z]\.)\s/i', $cleanLine) && 
                    !preg_match('/^\s*\d+\.\d+\s/', $cleanLine)) {
                    // This looks like a new major section, stop extracting
                    break;
                }
                
                // Continue adding content to this section
                if (!empty(trim($line)) || !empty($sectionContent)) {
                    $sectionContent[] = $line;
                }
                
                // Stop if we encounter too many empty lines (likely end of section)
                if (empty(trim($line))) {
                    $emptyLineCount = 1;
                    for ($i = $lineIndex + 1; $i < min($lineIndex + 3, count($lines)); $i++) {
                        if (empty(trim($lines[$i]))) {
                            $emptyLineCount++;
                        } else {
                            break;
                        }
                    }
                    if ($emptyLineCount >= 3) {
                        break;
                    }
                }
            }
        }

        return $sectionStarted ? implode("\n", $sectionContent) : '';
    }


    private function callReplicateAPI(string $prompt)
    {
        try {
            // Log the full prompt being sent to AI for debugging
            Log::info('Sending prompt to AI', [
                'prompt_length' => strlen($prompt),
                'full_prompt' => $prompt,
                'contains_konteks_dokumen' => strpos($prompt, 'KONTEKS DOKUMEN') !== false,
                'user_id' => Auth::id()
            ]);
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

            // Make request to Replicate API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Prefer' => 'wait'
            ])->timeout(120)->post($apiUrl, [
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

                // Enhanced debug logging
                Log::info('AI Response Debug for Bab 2:', [
                    'raw_output' => $data['output'] ?? null,
                    'processed_output' => $output,
                    'output_type' => gettype($output),
                    'output_length' => is_string($output) ? strlen($output) : 'not_string',
                    'is_empty' => empty($output),
                    'full_response' => $data,
                    'user_id' => Auth::id(),
                    'model_name' => $modelName,
                    'prompt_length' => strlen($prompt)
                ]);

                $responseData = [
                    'success' => true,
                    'content' => $output
                ];

                // Debug final response
                Log::info('Final JSON Response:', [
                    'response_data' => $responseData,
                    'json_encoded' => json_encode($responseData)
                ]);

                return response()->json($responseData);
            } else {
                Log::error('Replicate API Error for Bab 2', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'user_id' => Auth::id(),
                    'model_name' => $modelName
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghasilkan konten. Silakan coba lagi.'
                ], 500);
            }
        } catch (Exception $e) {
            Log::error('AI Bab 2 Generation Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat generate konten. Silakan coba lagi.'
            ], 500);
        }
    }
}
