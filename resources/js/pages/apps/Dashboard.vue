<script setup lang="ts">
    import AppLayout from '@/layouts/AppLayout.vue';
    import { type BreadcrumbItem } from '@/types';
    import { Head, router } from '@inertiajs/vue3';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea/index';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select/index';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
    import { ConfirmationDialog } from '@/components/ui/confirmation-dialog';
    import { Sparkles, FileText, Loader2 } from 'lucide-vue-next';
    import { ref, onUnmounted, onMounted, watch } from 'vue';
    import { useAlert } from '@/composables/useAlert';
    import { apiRequest } from '@/utils/csrf';

    // Cleanup on unmount
    onUnmounted(() => {
        if (progressInterval.value) {
            clearInterval(progressInterval.value);
        }
    });

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
    ];

    // Form data
    const formData = ref({
        judul: '',
        bidangIlmu: '',
        bidangIlmuLainnya: '',
        latarBelakang: '',
        rumusanMasalah: '',
        tujuanPenelitian: '',
        metodePenelitian: '',
        populasiSampel: ''
    });

    const bidangIlmuOptions = [
        'Pendidikan',
        'Teknik Informatika',
        'Ekonomi/Manajemen',
        'Kesehatan/Perawatan',
        'Psikologi',
        'Hukum',
        'Sosial dan Politik',
        'Agama',
        'Lainnya'
    ];

    const metodePenelitianOptions = [
        'Kualitatif',
        'Kuantitatif'
    ];

    const { success, error, warning } = useAlert();

    // Loading states for AI generation
    const loadingStates = ref({
        latarBelakang: false,
        rumusanMasalah: false,
        tujuanPenelitian: false,
        metodePenelitian: false
    });

    // Store AI recommendations for guidance
    const aiRecommendations = ref({
        metodePenelitian: ''
    });

    // Skripsi generation state
    const isGeneratingSkripsi = ref(false);
    const isValidatingApiKey = ref(false);
    const apiKeyValid = ref(false);
    const hasAttemptedValidation = ref(false);
    const skripsiProgress = ref({
        current_step: '',
        step_name: '',
        progress: 0,
        message: '',
        estimated_time: 0,
        milestoneSent: false,
        alertShown: false
    });
    const sessionId = ref('');
    const progressInterval = ref<ReturnType<typeof setInterval> | null>(null);
    const downloadUrl = ref('');
    const isCompleted = ref(false);
    const completedFiles = ref<any[]>([]);
    const showCompletedFiles = ref(false);

    // State untuk menahan tampilan unduhan sudah tidak diperlukan lagi

    // Confirmation dialog state
    const confirmDialog = ref({
        open: false,
        fileId: '',
        fileName: ''
    });

    // AI Generation functions
    const generateLatarBelakang = async () => {
        if (!formData.value.judul) {
            warning('Mohon isi judul skripsi terlebih dahulu', 'Peringatan');
            return;
        }

        loadingStates.value.latarBelakang = true;

        try {
            const result = await apiRequest('/api/ai/generate-latar-belakang', {
                method: 'POST',
                body: JSON.stringify({
                    judul: formData.value.judul,
                    bidang_ilmu: formData.value.bidangIlmu
                })
            });

            if (result.success) {
                formData.value.latarBelakang = result.data;
                success('Latar belakang berhasil di-generate!', 'Berhasil');
            } else {
                error(result.message || 'Gagal generate latar belakang', 'Error');
            }
        } catch (err) {
            console.error('Error generating latar belakang:', err);
            error('Terjadi kesalahan saat generate latar belakang', 'Error');
        } finally {
            loadingStates.value.latarBelakang = false;
        }
    };

    const generateRumusanMasalah = async () => {
        if (!formData.value.judul) {
            warning('Mohon isi judul skripsi terlebih dahulu', 'Peringatan');
            return;
        }

        loadingStates.value.rumusanMasalah = true;

        try {
            const result = await apiRequest('/api/ai/generate-rumusan-masalah', {
                method: 'POST',
                body: JSON.stringify({
                    judul: formData.value.judul,
                    bidang_ilmu: formData.value.bidangIlmu,
                    latar_belakang: formData.value.latarBelakang
                })
            });

            if (result.success) {
                formData.value.rumusanMasalah = result.data;
                success('Rumusan masalah berhasil di-generate!', 'Berhasil');
            } else {
                error(result.message || 'Gagal generate rumusan masalah', 'Error');
            }
        } catch (err) {
            console.error('Error generating rumusan masalah:', err);
            error('Terjadi kesalahan saat generate rumusan masalah', 'Error');
        } finally {
            loadingStates.value.rumusanMasalah = false;
        }
    };

    const generateTujuanPenelitian = async () => {
        if (!formData.value.judul) {
            warning('Mohon isi judul skripsi terlebih dahulu', 'Peringatan');
            return;
        }

        loadingStates.value.tujuanPenelitian = true;

        try {
            const result = await apiRequest('/api/ai/generate-tujuan-penelitian', {
                method: 'POST',
                body: JSON.stringify({
                    judul: formData.value.judul,
                    bidang_ilmu: formData.value.bidangIlmu,
                    rumusan_masalah: formData.value.rumusanMasalah
                })
            });

            if (result.success) {
                formData.value.tujuanPenelitian = result.data;
                success('Tujuan penelitian berhasil di-generate!', 'Berhasil');
            } else {
                error(result.message || 'Gagal generate tujuan penelitian', 'Error');
            }
        } catch (err) {
            console.error('Error generating tujuan penelitian:', err);
            error('Terjadi kesalahan saat generate tujuan penelitian', 'Error');
        } finally {
            loadingStates.value.tujuanPenelitian = false;
        }
    };

    const generateMetodePenelitian = async () => {
        if (!formData.value.judul || !formData.value.bidangIlmu) {
            warning('Mohon isi judul dan bidang ilmu terlebih dahulu', 'Peringatan');
            return;
        }

        loadingStates.value.metodePenelitian = true;

        try {
            const result = await apiRequest('/api/ai/generate-metode-penelitian', {
                method: 'POST',
                body: JSON.stringify({
                    judul: formData.value.judul,
                    bidang_ilmu: formData.value.bidangIlmu
                })
            });

            if (result.success) {
                // Store the full AI recommendation for guidance display
                aiRecommendations.value.metodePenelitian = result.data;
                // Extract and normalize method name from the response
                const methodMatch = result.data.match(/(Kualitatif|Kuantitatif)/i);
                if (methodMatch) {
                    // Don't auto-select, just show recommendation
                    success('Rekomendasi metode penelitian berhasil di-generate! Silakan pilih metode yang sesuai.', 'Berhasil');
                } else {
                    // If no match found, try to find any valid method in the response
                    const foundMethod = metodePenelitianOptions.find(option =>
                        result.data.toLowerCase().includes(option.toLowerCase())
                    );
                    if (foundMethod) {
                        formData.value.metodePenelitian = foundMethod;
                        success('Metode penelitian berhasil di-generate!', 'Berhasil');
                    } else {
                        console.warn('No valid method found in response:', result.data);
                        error('Tidak dapat mengekstrak metode penelitian yang valid', 'Error');
                    }
                }
            } else {
                error(result.message || 'Gagal generate metode penelitian', 'Error');
            }
        } catch (err) {
            console.error('Error generating metode penelitian:', err);
            error('Terjadi kesalahan saat generate metode penelitian', 'Error');
        } finally {
            loadingStates.value.metodePenelitian = false;
        }
    };

    const resetSkripsiState = () => {
        console.log('Resetting skripsi state');

        // Clear any existing interval first
        if (progressInterval.value) {
            console.log('Clearing existing interval:', progressInterval.value);
            clearInterval(progressInterval.value);
            progressInterval.value = null;
        }

        skripsiProgress.value = {
            current_step: 'step_1',
            step_name: 'Memulai',
            progress: 0,
            message: 'Memulai proses pembuatan skripsi...',
            estimated_time: 180,
            milestoneSent: false,
            alertShown: false
        };

        isGeneratingSkripsi.value = false;
        isValidatingApiKey.value = false;
        // Don't reset apiKeyValid here - keep the validation status
        // apiKeyValid.value = false;
        isCompleted.value = false;
        downloadUrl.value = '';
        sessionId.value = '';

        // State untuk menahan tampilan unduhan sudah tidak diperlukan lagi
    };

    // API Key validation function
    const validateApiKey = async () => {
        isValidatingApiKey.value = true;
        apiKeyValid.value = false;
        hasAttemptedValidation.value = true;

        try {
            const result = await apiRequest('/api/validate-api-key', {
                method: 'POST'
            });

            if (result.success) {
                apiKeyValid.value = true;
                return true;
            } else {
                // Handle specific error cases based on response status
                let errorTitle = 'Error Validasi API';
                const errorMessage = result.message || 'API key tidak valid';

                if (result.status === 401) {
                    errorTitle = 'API Key Tidak Valid';
                } else if (result.status === 403) {
                    errorTitle = 'Akses Ditolak';
                } else if (result.status === 404) {
                    errorTitle = 'Model Tidak Ditemukan';
                } else if (result.status >= 500) {
                    errorTitle = 'Server Error';
                }

                error(errorMessage, errorTitle);
                return false;
            }
        } catch (err) {
            console.error('Error validating API key:', err);

            let errorMessage = 'Gagal memvalidasi API key';

            if (err instanceof Error) {
                if (err.message.includes('fetch') || err.message.includes('network')) {
                    errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
                } else if (err.message.includes('401') || err.message.includes('unauthorized')) {
                    errorMessage = 'API key tidak valid atau sudah kedaluwarsa. Silakan periksa kembali API key Anda.';
                } else if (err.message.includes('403') || err.message.includes('forbidden')) {
                    errorMessage = 'API key tidak memiliki akses yang diperlukan. Periksa izin API key Anda.';
                } else if (err.message.includes('429') || err.message.includes('rate limit')) {
                    errorMessage = 'Terlalu banyak permintaan. Silakan tunggu beberapa saat sebelum mencoba lagi.';
                }
            }

            error(errorMessage, 'Error Validasi API');
            return false;
        } finally {
            isValidatingApiKey.value = false;
        }
    };

    // Skripsi generation functions
    const startSkripsiGeneration = async () => {
        if (!formData.value.judul || !formData.value.bidangIlmu) {
            error('Mohon isi judul dan bidang ilmu terlebih dahulu', 'Error Validasi');
            return;
        }

        // Validate API key first
        const isApiKeyValid = await validateApiKey();
        if (!isApiKeyValid) {
            return; // Stop if API key is invalid
        }

        // Reset state before starting new generation
        resetSkripsiState();
        isGeneratingSkripsi.value = true;

        try {
            console.log('Starting API call to generate-complete-skripsi');
            const result = await apiRequest('/api/ai/generate-complete-skripsi', {
                method: 'POST',
                body: JSON.stringify({
                    judul: formData.value.judul,
                    bidang_ilmu: formData.value.bidangIlmu,
                    latar_belakang: formData.value.latarBelakang,
                    rumusan_masalah: formData.value.rumusanMasalah,
                    tujuan_penelitian: formData.value.tujuanPenelitian,
                    metode_penelitian: formData.value.metodePenelitian,
                    populasi_sampel: formData.value.populasiSampel
                })
            });

            console.log('API response result:', result);

            if (result.success) {
                console.log('API call successful, session_id:', result.session_id);
                sessionId.value = result.session_id;
                console.log('sessionId.value set to:', sessionId.value);
                // Don't set downloadUrl here, wait until process is complete
                console.log('Starting client-controlled progress tracking...');
                startClientControlledProgress();
                success('Pembuatan skripsi dimulai!', 'Berhasil');
            } else {
                // Handle specific error cases
                let errorMessage = result.message || 'Gagal memulai pembuatan skripsi';

                // Check for API key or provider connection issues
                if (result.message && (
                    result.message.includes('API key') ||
                    result.message.includes('provider') ||
                    result.message.includes('connection') ||
                    result.message.includes('authentication')
                )) {
                    errorMessage = 'Terjadi masalah dengan konfigurasi API. Silakan periksa pengaturan API key atau koneksi provider.';
                }

                error(errorMessage, 'Error');
                isGeneratingSkripsi.value = false;

                // Reset progress state jika ada error
                resetSkripsiState();
            }
        } catch (err) {
            console.error('Error starting skripsi generation:', err);

            // Handle network or other errors
            let errorMessage = 'Terjadi kesalahan saat memulai pembuatan skripsi';

            if (err instanceof Error) {
                if (err.message.includes('fetch') || err.message.includes('network')) {
                    errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
                } else if (err.message.includes('API') || err.message.includes('key')) {
                    errorMessage = 'Terjadi masalah dengan konfigurasi API. Silakan periksa pengaturan API key.';
                }
            }

            error(errorMessage, 'Error');
            isGeneratingSkripsi.value = false;

            // Reset semua state saat ada error
            resetSkripsiState();
        }
    };

    const startClientControlledProgress = () => {
        console.log('Starting client-controlled progress for session:', sessionId.value);

        // Stop any existing interval first
        if (progressInterval.value) {
            console.log('Clearing existing interval before starting new one');
            clearInterval(progressInterval.value);
            progressInterval.value = null;
        }

        // Additional check to prevent multiple intervals
        if (isCompleted.value) {
            console.log('Already completed, not starting new interval');
            return;
        }

        // Additional check to prevent starting if already generating
        if (isGeneratingSkripsi.value && progressInterval.value) {
            console.log('Progress interval already running, not starting new one');
            return;
        }

        // Initialize progress
        skripsiProgress.value = {
            current_step: 'reading_input',
            step_name: 'Memulai...',
            progress: 0,
            message: 'Memulai proses pembuatan skripsi...',
            estimated_time: 180,
            milestoneSent: false,
            alertShown: false
        };

        const steps = [
            { step: 'reading_input', name: 'Membaca Input', duration: 5, message: 'Memproses input yang diberikan...' },
            { step: 'generating_outline', name: 'Membuat Outline', duration: 10, message: 'Menyusun kerangka skripsi...' },
            { step: 'writing_pendahuluan', name: 'Menulis Pendahuluan', duration: 12, message: 'Menulis bab pendahuluan...' },
            { step: 'writing_latar_belakang', name: 'Menulis Latar Belakang', duration: 15, message: 'Mengembangkan latar belakang penelitian...' },
            { step: 'writing_rumusan_masalah', name: 'Menulis Rumusan Masalah', duration: 8, message: 'Menyusun rumusan masalah...' },
            { step: 'writing_tujuan', name: 'Menulis Tujuan', duration: 5, message: 'Menuliskan tujuan penelitian...' },
            { step: 'writing_metodologi', name: 'Menulis Metodologi', duration: 10, message: 'Menyusun metodologi penelitian...' },
            { step: 'formatting_document', name: 'Format Dokumen', duration: 10, message: 'Memformat dokumen akhir...' },
            { step: 'finalizing', name: 'Finalisasi', duration: 10, message: 'Menyelesaikan dan menyimpan dokumen...' }
        ];

        let currentStepIndex = 0;
        let stepStartTime = Date.now();
        let totalProgress = 0;

        progressInterval.value = setInterval(async () => {
            try {
                // Check if already completed to prevent duplicate processing
                if (isCompleted.value || !isGeneratingSkripsi.value) {
                    console.log('Process completed or not generating, stopping interval');
                    if (progressInterval.value) {
                        clearInterval(progressInterval.value);
                        progressInterval.value = null;
                    }
                    return;
                }
                const currentStep = steps[currentStepIndex];
                const stepElapsed = (Date.now() - stepStartTime) / 1000;
                const stepProgress = Math.min((stepElapsed / currentStep.duration) * 100, 100);

                // Calculate total progress
                const completedStepsProgress = currentStepIndex * (100 / steps.length);
                const currentStepProgress = (stepProgress / 100) * (100 / steps.length);
                totalProgress = Math.min(completedStepsProgress + currentStepProgress, 100);

                // Update progress state
                skripsiProgress.value = {
                    current_step: currentStep.step,
                    step_name: currentStep.name,
                    progress: Math.round(totalProgress),
                    message: currentStep.message,
                    estimated_time: Math.max(0, Math.round(
                        steps.slice(currentStepIndex).reduce((total, step, index) => {
                            if (index === 0) {
                                return total + Math.max(0, step.duration - stepElapsed);
                            }
                            return total + step.duration;
                        }, 0)
                    )),
                    milestoneSent: skripsiProgress.value.milestoneSent,
                    alertShown: skripsiProgress.value.alertShown
                };

                console.log('Client progress update:', {
                    step: currentStep.name,
                    progress: skripsiProgress.value.progress,
                    estimated_time: skripsiProgress.value.estimated_time
                });

                // Move to next step when current step is complete
                if (stepProgress >= 100 && currentStepIndex < steps.length - 1) {
                    currentStepIndex++;
                    stepStartTime = Date.now();
                }

                // Send progress update to server at key milestones
                const progressMilestones = [25, 50, 75, 100];
                const currentMilestone = progressMilestones.find(milestone =>
                    skripsiProgress.value.progress >= milestone &&
                    skripsiProgress.value.progress < milestone + 5
                );

                if (currentMilestone && !skripsiProgress.value.milestoneSent) {
                    console.log(`Sending progress update to server: ${currentMilestone}%`);
                    const updateResult = await sendProgressUpdate(currentMilestone, currentStep.step);
                    skripsiProgress.value.milestoneSent = true;

                    // If server indicates completion, tampilkan hasil langsung
                    if (updateResult && updateResult.completed && updateResult.download_url) {
                        console.log('Server indicates generation is complete');
                        console.log('Showing results immediately');

                        // Set completion state langsung
                        skripsiProgress.value.progress = 100;
                        skripsiProgress.value.message = 'Skripsi berhasil dibuat!';
                        downloadUrl.value = updateResult.download_url;
                        isCompleted.value = true;
                        isGeneratingSkripsi.value = false;

                        // Stop loading interval karena server sudah selesai
                        if (progressInterval.value) {
                            clearInterval(progressInterval.value);
                            progressInterval.value = null;
                        }

                        // Refresh completed files list
                        fetchCompletedFiles().catch(err => {
                            console.error('Error refreshing completed files:', err);
                        });

                        // Tampilkan alert hanya jika belum pernah ditampilkan
                        if (!skripsiProgress.value.alertShown) {
                            success('Skripsi berhasil dibuat dan siap diunduh!', 'Berhasil');
                            skripsiProgress.value.alertShown = true;
                        }

                        return; // Stop interval karena sudah selesai
                    }
                }

                // Reset milestone flag when moving to next step
                if (stepProgress < 50 && currentStepIndex > 0) {
                    skripsiProgress.value.milestoneSent = false;
                }

                // Stop interval if we've reached 100% progress locally (fallback)
                if (totalProgress >= 100) {
                    console.log('Local progress reached 100%, stopping interval');

                    // Stop interval
                    if (progressInterval.value) {
                        clearInterval(progressInterval.value);
                        progressInterval.value = null;
                    }

                    // Jika belum completed (server belum selesai), set progress ke 100% tapi tetap generating
                    if (!isCompleted.value) {
                        skripsiProgress.value.progress = 100;
                        skripsiProgress.value.message = 'Menunggu server menyelesaikan pembuatan skripsi...';
                    }

                    return;
                }
            } catch (err) {
                console.error('Error in client-controlled progress:', err);

                // Stop interval and reset state on error
                if (progressInterval.value) {
                    clearInterval(progressInterval.value);
                    progressInterval.value = null;
                }

                isGeneratingSkripsi.value = false;
                isCompleted.value = false;
                skripsiProgress.value.milestoneSent = false;
                skripsiProgress.value.alertShown = false;

                error('Terjadi kesalahan saat tracking progress', 'Error');
            }
        }, 1000);
    };

    const sendProgressUpdate = async (progress: number, step: string) => {
        try {
            console.log(`Sending progress update: ${progress}% for step: ${step}`);
            const result = await apiRequest(`/api/ai/update-skripsi-progress/${sessionId.value}`, {
                method: 'POST',
                body: JSON.stringify({
                    progress: progress,
                    step: step
                })
            });
            console.log('Progress update response:', result);

            if (result.success && result.completed) {
                console.log('Server indicates generation is complete!');
                if (result.download_url) {
                    downloadUrl.value = result.download_url;
                    console.log('Download URL received from server:', result.download_url);
                }
            }

            return result;
        } catch (error) {
            console.error('Error sending progress update:', error);
            return { success: false, error: error instanceof Error ? error.message : 'Unknown error' };
        }
    };

    const formatTime = (seconds: number): string => {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
    };

    const submitForm = () => {
        startSkripsiGeneration();
    };

    const fetchCompletedFiles = async () => {
        try {
            const response = await fetch('/api/ai/completed-files');
            const data = await response.json();
            if (data.success) {
                completedFiles.value = data.files;
            }
        } catch (error) {
            console.error('Error fetching completed files:', error);
        }
    };

    const toggleCompletedFiles = () => {
        showCompletedFiles.value = !showCompletedFiles.value;
        if (showCompletedFiles.value) {
            fetchCompletedFiles();
        }
    };

    const downloadCompletedFile = (sessionId: string) => {
        window.open(`/api/skripsi/download-file/${sessionId}`, '_blank');
    };

    const handleConfirmDelete = async () => {
        const { fileId } = confirmDialog.value;

        try {
            const result = await apiRequest(`/api/skripsi/delete/${fileId}`, {
                method: 'DELETE'
            });

            if (result.success) {
                success('File berhasil dihapus!', 'Berhasil');
                // Refresh the completed files list
                fetchCompletedFiles();
            } else {
                error(result.message || 'Gagal menghapus file', 'Error');
            }
        } catch (err) {
            console.error('Error deleting file:', err);
            error('Terjadi kesalahan saat menghapus file', 'Error');
        }
    };

    const handleCancelDelete = () => {
        confirmDialog.value = {
            open: false,
            fileId: '',
            fileName: ''
        };
    };

    const viewSkripsiDetail = (sessionId: string) => {
        router.visit(`/skripsi/${sessionId}`);
    };

    const formatFileSize = (bytes: number): string => {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    };

    // Watch for changes in skripsiProgress to update UI
    watch(skripsiProgress, (newProgress, oldProgress) => {
        console.log('Progress watcher triggered:');
        console.log('Old progress:', oldProgress);
        console.log('New progress:', newProgress);
        console.log('Progress value changed from', oldProgress?.progress, 'to', newProgress?.progress);
        console.log('Step changed from', oldProgress?.step_name, 'to', newProgress?.step_name);
    }, { deep: true, immediate: true });

    // Load completed files on component mount
    onMounted(() => {
        fetchCompletedFiles();
    });
</script>

<template>

    <Head title="SkripsiGen - Buat Skripsi AI" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto my-10">
            <!-- Header Section -->
            <div class="text-center space-y-4">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                    SkripsiGen - Generative Skripsi AI
                </h1>
                <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
                    Buat skripsi berkualitas tinggi dengan bantuan AI. Isi form di bawah ini untuk memulai proses
                    pembuatan skripsi Anda.
                </p>
            </div>

            <!-- Main Form -->
            <Card class="max-w-4xl mx-auto w-full">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <FileText class="h-5 w-5" />
                        Informasi Skripsi
                    </CardTitle>
                    <CardDescription>
                        Lengkapi informasi berikut untuk menghasilkan skripsi yang sesuai dengan kebutuhan Anda
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- 1. Judul Skripsi -->
                    <div class="space-y-2">
                        <Label for="judul" class="text-sm font-medium">
                            Judul Skripsi <span class="text-red-500">*</span>
                        </Label>
                        <Input id="judul" v-model="formData.judul" placeholder="Masukkan judul skripsi Anda"
                            class="w-full" />
                    </div>

                    <!-- 2. Bidang Ilmu/Jurusan -->
                    <div class="space-y-2">
                        <Label for="bidangIlmu" class="text-sm font-medium">
                            Bidang Ilmu/Jurusan <span class="text-red-500">*</span>
                        </Label>
                        <Select v-model="formData.bidangIlmu">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih bidang ilmu" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="bidang in bidangIlmuOptions" :key="bidang" :value="bidang">
                                    {{ bidang }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <!-- Input untuk "Lainnya" -->
                        <div v-if="formData.bidangIlmu === 'Lainnya'" class="mt-2">
                            <Input v-model="formData.bidangIlmuLainnya" placeholder="Sebutkan bidang ilmu lainnya"
                                class="w-full" />
                        </div>
                    </div>

                    <!-- 3. Latar Belakang -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label for="latarBelakang" class="text-sm font-medium">
                                Latar Belakang <span class="text-gray-500">(Opsional)</span>
                            </Label>
                            <Button @click="generateLatarBelakang"
                                :disabled="loadingStates.latarBelakang || !formData.judul || isGeneratingSkripsi"
                                variant="outline" size="sm" class="flex items-center gap-2">
                                <Loader2 v-if="loadingStates.latarBelakang" class="h-4 w-4 animate-spin" />
                                <Sparkles v-else class="h-4 w-4" />
                                {{ loadingStates.latarBelakang ? 'Generating...' : 'Generate AI' }}
                            </Button>
                        </div>
                        <Textarea id="latarBelakang" v-model="formData.latarBelakang"
                            placeholder="Masukkan latar belakang penelitian atau gunakan AI untuk generate" :rows="4"
                            class="w-full" />
                    </div>

                    <!-- 4. Rumusan Masalah -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label for="rumusanMasalah" class="text-sm font-medium">
                                Rumusan Masalah <span class="text-gray-500">(Opsional)</span>
                            </Label>
                            <Button @click="generateRumusanMasalah"
                                :disabled="loadingStates.rumusanMasalah || !formData.judul || isGeneratingSkripsi"
                                variant="outline" size="sm" class="flex items-center gap-2">
                                <Loader2 v-if="loadingStates.rumusanMasalah" class="h-4 w-4 animate-spin" />
                                <Sparkles v-else class="h-4 w-4" />
                                {{ loadingStates.rumusanMasalah ? 'Generating...' : 'Generate AI' }}
                            </Button>
                        </div>
                        <Textarea id="rumusanMasalah" v-model="formData.rumusanMasalah"
                            placeholder="Masukkan rumusan masalah atau gunakan AI untuk generate" :rows="4"
                            class="w-full" />
                    </div>

                    <!-- 5. Tujuan Penelitian -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label for="tujuanPenelitian" class="text-sm font-medium">
                                Tujuan Penelitian <span class="text-gray-500">(Opsional)</span>
                            </Label>
                            <Button @click="generateTujuanPenelitian"
                                :disabled="loadingStates.tujuanPenelitian || !formData.judul || isGeneratingSkripsi"
                                variant="outline" size="sm" class="flex items-center gap-2">
                                <Loader2 v-if="loadingStates.tujuanPenelitian" class="h-4 w-4 animate-spin" />
                                <Sparkles v-else class="h-4 w-4" />
                                {{ loadingStates.tujuanPenelitian ? 'Generating...' : 'Generate AI' }}
                            </Button>
                        </div>
                        <Textarea id="tujuanPenelitian" v-model="formData.tujuanPenelitian"
                            placeholder="Masukkan tujuan penelitian atau gunakan AI untuk generate" :rows="4"
                            class="w-full" />
                    </div>

                    <!-- 6. Metode Penelitian -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label for="metodePenelitian" class="text-sm font-medium">
                                Metode Penelitian
                            </Label>
                            <Button @click="generateMetodePenelitian"
                                :disabled="loadingStates.metodePenelitian || !formData.judul || !formData.bidangIlmu || isGeneratingSkripsi"
                                variant="outline" size="sm" class="flex items-center gap-2">
                                <Loader2 v-if="loadingStates.metodePenelitian" class="h-4 w-4 animate-spin" />
                                <Sparkles v-else class="h-4 w-4" />
                                {{ loadingStates.metodePenelitian ? 'Generating...' : 'Generate AI' }}
                            </Button>
                        </div>

                        <!-- AI Recommendation Guidance -->
                        <div v-if="aiRecommendations.metodePenelitian"
                            class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm">
                            <div class="flex items-start gap-2">
                                <div class="flex-shrink-0 mt-0.5">
                                    <svg class="h-4 w-4 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-blue-800 mb-1">Rekomendasi AI:</p>
                                    <p class="text-blue-700 leading-relaxed">{{ aiRecommendations.metodePenelitian }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <Select v-model="formData.metodePenelitian">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih metode penelitian" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="metode in metodePenelitianOptions" :key="metode" :value="metode">
                                    {{ metode }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- 7. Populasi/Sampel -->
                    <div class="space-y-2">
                        <Label for="populasiSampel" class="text-sm font-medium">
                            Populasi/Sampel <span class="text-gray-500">(Opsional)</span>
                        </Label>
                        <Textarea id="populasiSampel" v-model="formData.populasiSampel"
                            placeholder="Masukkan informasi populasi dan sampel penelitian" :rows="3" class="w-full" />
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-6 border-t">
                        <!-- API Key Status Indicator - only show if validation was attempted and failed -->
                        <div v-if="apiKeyValid === false && (isValidatingApiKey || hasAttemptedValidation)"
                            class="mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-center gap-2">
                                <svg class="h-5 w-5 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                <span class="text-yellow-800 font-medium">Memeriksa API Key</span>
                            </div>
                            <p class="text-yellow-700 text-sm mt-1">Silakan periksa konfigurasi API Key Anda di halaman
                                pengaturan.</p>
                        </div>

                        <Button @click="submitForm"
                            :disabled="isGeneratingSkripsi || isValidatingApiKey || (hasAttemptedValidation && apiKeyValid === false)"
                            class="w-full bg-black hover:bg-gray-800 dark:bg-white dark:text-black dark:hover:bg-gray-200 text-white font-semibold py-3 text-lg disabled:opacity-50"
                            size="lg">
                            <Loader2 v-if="isGeneratingSkripsi || isValidatingApiKey"
                                class="mr-2 h-5 w-5 animate-spin" />
                            <FileText v-else class="mr-2 h-5 w-5" />
                            {{ isValidatingApiKey ? 'Memvalidasi API Key...' : isGeneratingSkripsi ? 'Sedang Membuat Skripsi...' : 'Mulai Buat Skripsimu' }}
                        </Button>
                    </div>

                    <!-- Progress Tracking -->
                    <div v-if="isGeneratingSkripsi" class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-semibold text-blue-800">{{ skripsiProgress.step_name || 'Memulai...' }}</h3>
                            <span class="text-sm text-blue-600">{{ skripsiProgress.progress }}%</span>
                        </div>

                        <!-- Progress Bar -->
                        <div class="w-full bg-blue-200 rounded-full h-2 mb-3">
                            <div class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                                :key="'progress-' + skripsiProgress.progress"
                                :style="{ width: skripsiProgress.progress + '%' }"
                                @click="console.log('Progress bar clicked, current progress:', skripsiProgress.progress)">
                            </div>
                        </div>

                        <!-- Progress Message -->
                        <p class="text-sm text-blue-700 mb-2">{{ skripsiProgress.message || 'Sedang memproses...' }}</p>

                        <!-- Estimated Time -->
                        <div v-if="skripsiProgress.estimated_time > 0"
                            class="flex items-center gap-2 text-sm text-blue-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Estimasi waktu tersisa: {{ formatTime(skripsiProgress.estimated_time) }}</span>
                        </div>

                        <!-- Download Button -->
                        <div v-if="isCompleted && downloadUrl" class="mt-4">
                            <a :href="downloadUrl"
                                class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200"
                                download>
                                <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                                Download Skripsi Bab 1
                            </a>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Completed Files Section -->
            <Card class="max-w-4xl mx-auto w-full">
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="flex items-center gap-2">
                                <FileText class="h-5 w-5" />
                                File Skripsi yang Telah Selesai
                            </CardTitle>
                            <CardDescription>
                                Daftar file skripsi yang telah berhasil dibuat sebelumnya
                            </CardDescription>
                        </div>
                        <Button @click="toggleCompletedFiles" variant="outline" size="sm">
                            {{ showCompletedFiles ? 'Sembunyikan' : 'Tampilkan' }}
                        </Button>
                    </div>
                </CardHeader>
                <CardContent v-if="showCompletedFiles">
                    <div v-if="completedFiles.length === 0" class="text-center py-8 text-gray-500">
                        <FileText class="h-12 w-12 mx-auto mb-4 opacity-50" />
                        <p>Belum ada file skripsi yang selesai</p>
                    </div>
                    <div v-else class="space-y-4">
                        <div v-for="file in completedFiles" :key="file.id"
                            class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors space-y-3 sm:space-y-0">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-medium text-gray-900 dark:text-white truncate">{{ file.judul }}</h4>
                                <p class="text-sm text-gray-500 dark:text-gray-400 truncate">{{ file.bidang_ilmu }}</p>
                                <div
                                    class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4 mt-2 text-xs text-gray-400">
                                    <span>{{ new Date(file.created_at).toLocaleDateString('id-ID') }}</span>
                                    <span>{{ formatFileSize(file.file_size || 0) }}</span>
                                </div>
                            </div>
                            <div
                                class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-2 w-full sm:w-auto">
                                <Button @click="viewSkripsiDetail(file.session_id)" variant="default" size="sm"
                                    class="flex items-center justify-center gap-2 w-full sm:w-auto">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z">
                                        </path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                        </path>
                                    </svg>
                                    <span class="hidden sm:inline">Lihat Detail</span>
                                    <span class="sm:hidden">Detail</span>
                                </Button>
                                <Button @click="downloadCompletedFile(file.session_id)" variant="outline" size="sm"
                                    class="flex items-center justify-center gap-2 w-full sm:w-auto">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    Download
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Credit Section -->
            <div class="max-w-4xl mx-auto w-full">
                <Card class="relative overflow-hidden border shadow-xl bg-white dark:bg-gray-900">
                    <CardContent class="relative px-8 py-12">
                        <!-- Decorative Elements -->
                        <div
                            class="absolute top-0 right-0 w-32 h-32 bg-gray-100 dark:bg-gray-800 rounded-full -translate-y-16 translate-x-16">
                        </div>
                        <div
                            class="absolute bottom-0 left-0 w-24 h-24 bg-gray-200 dark:bg-gray-700 rounded-full translate-y-12 -translate-x-12">
                        </div>

                        <!-- Main Content -->
                        <div class="relative text-center space-y-8">
                            <!-- Title Section -->
                            <div class="space-y-4">
                                <div
                                    class="inline-flex items-center justify-center w-16 h-16 bg-black dark:bg-white rounded-2xl mb-4">
                                    <Sparkles class="w-8 h-8 text-white dark:text-black" />
                                </div>
                                <h3 class="text-4xl font-bold text-black dark:text-white">
                                    SkripsiGen
                                </h3>
                                <p
                                    class="text-xl text-gray-600 dark:text-gray-300 font-medium max-w-2xl mx-auto leading-relaxed">
                                    Skripsi Generative AI-Powered by IBM Granite AI
                                </p>
                                <div
                                    class="flex items-center justify-center space-x-2 text-sm text-gray-700 dark:text-gray-300 font-medium">
                                    <div class="w-2 h-2 bg-black dark:bg-white rounded-full animate-pulse"></div>
                                    <span>Powered by IBM Granite AI</span>
                                    <div class="w-2 h-2 bg-black dark:bg-white rounded-full animate-pulse"></div>
                                </div>
                            </div>

                            <!-- Project Info -->
                            <div
                                class="bg-gray-50 dark:bg-gray-800 rounded-2xl p-6 border border-gray-200 dark:border-gray-700">
                                <div class="space-y-4">
                                    <div class="inline-flex items-center px-4 py-2 bg-black dark:bg-white rounded-full">
                                        <span class="text-sm font-semibold text-white dark:text-black">🎓 Project
                                            Capstone</span>
                                    </div>
                                    <p class="text-gray-700 dark:text-gray-300 font-medium">
                                        Pelatihan Hacktiv8 bersama IBM Skill Build
                                    </p>
                                </div>
                            </div>

                            <!-- Author Section -->
                            <div
                                class="bg-gray-100 dark:bg-gray-800 rounded-2xl p-6 border border-gray-200 dark:border-gray-700">
                                <div class="space-y-3">
                                    <p
                                        class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Dibuat oleh
                                    </p>
                                    <div class="space-y-2">
                                        <h4 class="text-xl font-bold text-gray-800 dark:text-gray-200">
                                            Lazuardi Irham Karaman
                                        </h4>
                                        <p class="text-gray-600 dark:text-gray-400 font-medium">
                                            Universitas Muhammadiyah Ponorogo
                                        </p>
                                    </div>
                                    <div class="flex items-center justify-center space-x-4 pt-2">
                                        <div
                                            class="flex items-center space-x-2 text-xs text-gray-500 dark:text-gray-400">
                                            <div class="w-1.5 h-1.5 bg-black dark:bg-white rounded-full"></div>
                                            <span>2025</span>
                                        </div>
                                        <div class="w-px h-4 bg-gray-300 dark:bg-gray-600"></div>
                                        <div
                                            class="flex items-center space-x-2 text-xs text-gray-500 dark:text-gray-400">
                                            <div class="w-1.5 h-1.5 bg-black dark:bg-white rounded-full"></div>
                                            <span>Capstone Project</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Confirmation Dialog -->
        <ConfirmationDialog v-model:open="confirmDialog.open" title="Hapus File Skripsi"
            :message="`Apakah Anda yakin ingin menghapus file '${confirmDialog.fileName}'? Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Hapus" cancel-text="Batal" variant="destructive" @confirm="handleConfirmDelete"
            @cancel="handleCancelDelete" />
    </AppLayout>
</template>
