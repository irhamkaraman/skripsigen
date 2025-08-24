/* eslint-disable @typescript-eslint/no-unused-vars */
import { ref, computed, reactive } from 'vue';
import { useAlert } from '@/composables/useAlert';
import { apiRequest } from '@/utils/csrf';

export interface TinjauanPustakaData {
    konsep_utama: string;
    teori_pendukung: string;
    penelitian_terdahulu: string;
    gap_penelitian: string;
    kerangka_teori: string;
    hipotesis: string;
    kata_kunci: string[];
}

export interface UploadedDocument {
    file: File;
    name: string;
    size: number;
    type: string;
    uploadedAt: Date;
}

export interface Bab2FormData {
    uploadedDocument: UploadedDocument | null;
    selectedSkripsiId: string;
    tinjauanPustaka: TinjauanPustakaData;
    useUploadedFile: boolean;
}

export interface ValidationErrors {
    uploadedDocument?: string;
    selectedSkripsiId?: string;
    tinjauanPustaka?: Partial<Record<keyof TinjauanPustakaData, string>>;
}

export const useBab2 = () => {
    const { error, success, warning } = useAlert();

    // State management
    const isLoading = ref(false);
    const isGeneratingAI = ref(false);
    const currentGeneratingField = ref<keyof TinjauanPustakaData | null>(null);
    const validationErrors = ref<ValidationErrors>({});

    // Form data dengan nilai default
    const formData = reactive<Bab2FormData>({
        uploadedDocument: null,
        selectedSkripsiId: '',
        tinjauanPustaka: {
            konsep_utama: '',
            teori_pendukung: '',
            penelitian_terdahulu: '',
            gap_penelitian: '',
            kerangka_teori: '',
            hipotesis: '',
            kata_kunci: []
        },
        useUploadedFile: false
    });

    // Computed properties
    const isDocumentUploaded = computed(() => {
        return formData.uploadedDocument !== null;
    });

    const isSkripsiSelected = computed(() => {
        return formData.selectedSkripsiId !== '';
    });

    const hasValidSource = computed(() => {
        return isDocumentUploaded.value || isSkripsiSelected.value;
    });

    const isTinjauanPustakaComplete = computed(() => {
        const { tinjauanPustaka } = formData;
        return (
            tinjauanPustaka.konsep_utama.trim() !== '' &&
            tinjauanPustaka.teori_pendukung.trim() !== '' &&
            tinjauanPustaka.penelitian_terdahulu.trim() !== '' &&
            tinjauanPustaka.gap_penelitian.trim() !== '' &&
            tinjauanPustaka.kerangka_teori.trim() !== '' &&
            tinjauanPustaka.hipotesis.trim() !== '' &&
            tinjauanPustaka.kata_kunci.length > 0
        );
    });

    const canSubmit = computed(() => {
        return hasValidSource.value && isTinjauanPustakaComplete.value && !isLoading.value;
    });

    // File upload methods
    const handleFileUpload = (file: File): boolean => {
        try {
            // Validasi tipe file
            const allowedTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];

            if (!allowedTypes.includes(file.type)) {
                error('Tipe file tidak didukung. Gunakan PDF, DOC, atau DOCX.', 'File Error');
                return false;
            }

            // Validasi ukuran file (maksimal 10MB)
            const maxSize = 10 * 1024 * 1024; // 10MB
            if (file.size > maxSize) {
                error('Ukuran file terlalu besar. Maksimal 10MB.', 'File Error');
                return false;
            }

            // Set uploaded document
            formData.uploadedDocument = {
                file,
                name: file.name,
                size: file.size,
                type: file.type,
                uploadedAt: new Date()
            };

            // Reset selected skripsi dan set flag
            formData.selectedSkripsiId = '';
            formData.useUploadedFile = true;

            // Clear validation errors
            if (validationErrors.value.uploadedDocument) {
                delete validationErrors.value.uploadedDocument;
            }

            success('File berhasil diupload', 'Upload Success');
            return true;
        } catch (err) {
            console.error('Error uploading file:', err);
            error('Gagal mengupload file', 'Upload Error');
            return false;
        }
    };

    const removeUploadedFile = () => {
        formData.uploadedDocument = null;
        formData.useUploadedFile = false;
        success('File berhasil dihapus', 'File Removed');
    };

    // Skripsi selection methods
    const handleSkripsiSelection = (skripsiId: string) => {
        formData.selectedSkripsiId = skripsiId;
        formData.useUploadedFile = false;

        // Clear validation errors
        if (validationErrors.value.selectedSkripsiId) {
            delete validationErrors.value.selectedSkripsiId;
        }
    };

    // AI generation methods
    const generateAIContent = async (field: keyof TinjauanPustakaData): Promise<void> => {
        if (isGeneratingAI.value) {
            warning('Sedang memproses permintaan AI lainnya', 'Please Wait');
            return;
        }

        isGeneratingAI.value = true;
        currentGeneratingField.value = field;

        try {
            // Mapping field ke endpoint
            const fieldEndpoints = {
                konsep_utama: '/api/bab2/generate-konsep-utama',
                teori_pendukung: '/api/bab2/generate-teori-pendukung',
                penelitian_terdahulu: '/api/bab2/generate-penelitian-terdahulu',
                gap_penelitian: '/api/bab2/generate-gap-penelitian',
                kerangka_teori: '/api/bab2/generate-kerangka-teori',
                hipotesis: '/api/bab2/generate-hipotesis',
                kata_kunci: '/api/bab2/generate-kata-kunci'
            };

            // Prepare request data
            const requestData: any = {
                source_type: formData.useUploadedFile ? 'upload' : 'database',
                skripsi_id: formData.selectedSkripsiId || null,
                uploaded_file: formData.uploadedDocument || null
            };

            // Add context based on field
            if (field === 'teori_pendukung' && formData.tinjauanPustaka.konsep_utama) {
                requestData.konsep_utama = formData.tinjauanPustaka.konsep_utama;
            } else if (field === 'penelitian_terdahulu' && formData.tinjauanPustaka.kata_kunci.length > 0) {
                requestData.kata_kunci = formData.tinjauanPustaka.kata_kunci;
            } else if (field === 'gap_penelitian' && formData.tinjauanPustaka.penelitian_terdahulu) {
                requestData.penelitian_terdahulu = formData.tinjauanPustaka.penelitian_terdahulu;
            } else if (field === 'kerangka_teori' && formData.tinjauanPustaka.teori_pendukung) {
                requestData.teori_pendukung = formData.tinjauanPustaka.teori_pendukung;
            } else if (field === 'hipotesis' && formData.tinjauanPustaka.gap_penelitian) {
                requestData.gap_penelitian = formData.tinjauanPustaka.gap_penelitian;
            }

            console.log(`[DEBUG] Sending request to ${fieldEndpoints[field]} with data:`, requestData);
            
            const result = await apiRequest(fieldEndpoints[field], {
                method: 'POST',
                body: JSON.stringify(requestData)
            });

            console.log(`[DEBUG] Response received successfully`);
            console.log(`[DEBUG] Full response result:`, result);
            console.log(`[DEBUG] Response success:`, result.success);
            console.log(`[DEBUG] Response content:`, result.content);
            console.log(`[DEBUG] Response content type:`, typeof result.content);

            if (result.success) {
                console.log(`[DEBUG] Before update - formData.tinjauanPustaka.${field}:`, formData.tinjauanPustaka[field]);
                console.log(`[DEBUG] Before update - formData.tinjauanPustaka:`, formData.tinjauanPustaka);
                
                // Pastikan reactive update dengan membuat object baru
                const updatedTinjauanPustaka = { ...formData.tinjauanPustaka };
                console.log(`[DEBUG] Created new object updatedTinjauanPustaka:`, updatedTinjauanPustaka);
                
                if (field === 'kata_kunci') {
                    // Untuk array kata kunci, pastikan array baru dibuat
                    updatedTinjauanPustaka.kata_kunci = Array.isArray(result.content) ? [...result.content] : [];
                    console.log(`[DEBUG] Updated kata_kunci:`, updatedTinjauanPustaka.kata_kunci);
                } else {
                    // Untuk string fields, pastikan assignment ke object baru
                    updatedTinjauanPustaka[field] = result.content || '';
                    console.log(`[DEBUG] Updated ${field}:`, updatedTinjauanPustaka[field]);
                }
                
                console.log(`[DEBUG] Final updatedTinjauanPustaka before assignment:`, updatedTinjauanPustaka);
                
                // Assign object baru untuk memicu reactive update
                formData.tinjauanPustaka = updatedTinjauanPustaka;
                
                console.log(`[DEBUG] After assignment - formData.tinjauanPustaka:`, formData.tinjauanPustaka);
                console.log(`[DEBUG] After assignment - formData.tinjauanPustaka.${field}:`, formData.tinjauanPustaka[field]);
                console.log(`[DEBUG] formData object reference:`, formData);
                
                success(`Konten ${getFieldLabel(field)} berhasil digenerate`, 'AI Generated');
            } else {
                throw new Error(result.message || `Gagal generate ${getFieldLabel(field)}`);
            }
        } catch (err) {
            console.error('Error generating AI content:', err);
            error(`Gagal menggenerate konten ${getFieldLabel(field)}`, 'AI Error');
        } finally {
            isGeneratingAI.value = false;
            currentGeneratingField.value = null;
        }
    };

    // Validation methods
    const validateForm = (): boolean => {
        const errors: ValidationErrors = {};

        // Validasi sumber dokumen
        if (!hasValidSource.value) {
            errors.uploadedDocument = 'Pilih file upload atau skripsi dari database';
        }

        // Validasi tinjauan pustaka
        const tinjauanErrors: Partial<Record<keyof TinjauanPustakaData, string>> = {};

        // Pastikan formData.tinjauanPustaka tidak undefined
        if (!formData.tinjauanPustaka) {
            return false;
        }

        if (!formData.tinjauanPustaka.konsep_utama?.trim()) {
            tinjauanErrors.konsep_utama = 'Konsep utama harus diisi';
        }

        if (!formData.tinjauanPustaka.teori_pendukung?.trim()) {
            tinjauanErrors.teori_pendukung = 'Teori pendukung harus diisi';
        }

        if (!formData.tinjauanPustaka.penelitian_terdahulu?.trim()) {
            tinjauanErrors.penelitian_terdahulu = 'Penelitian terdahulu harus diisi';
        }

        if (!formData.tinjauanPustaka.gap_penelitian?.trim()) {
            tinjauanErrors.gap_penelitian = 'Gap penelitian harus diisi';
        }

        if (!formData.tinjauanPustaka.kerangka_teori?.trim()) {
            tinjauanErrors.kerangka_teori = 'Kerangka teori harus diisi';
        }

        if (!formData.tinjauanPustaka.hipotesis?.trim()) {
            tinjauanErrors.hipotesis = 'Hipotesis harus diisi';
        }

        if (!formData.tinjauanPustaka.kata_kunci || formData.tinjauanPustaka.kata_kunci.length === 0) {
            tinjauanErrors.kata_kunci = 'Minimal satu kata kunci harus diisi';
        }

        if (Object.keys(tinjauanErrors).length > 0) {
            errors.tinjauanPustaka = tinjauanErrors;
        }

        validationErrors.value = errors;
        return Object.keys(errors).length === 0;
    };

    // Submit methods
    const submitForm = async (): Promise<boolean> => {
        if (!validateForm()) {
            error('Mohon lengkapi semua field yang diperlukan', 'Validation Error');
            return false;
        }

        isLoading.value = true;

        try {
            const requestData = {
                source_type: formData.useUploadedFile ? 'upload' : 'database',
                skripsi_id: formData.selectedSkripsiId || null,
                uploaded_document: formData.uploadedDocument || null,
                konsep_utama: formData.tinjauanPustaka.konsep_utama,
                teori_pendukung: formData.tinjauanPustaka.teori_pendukung,
                penelitian_terdahulu: formData.tinjauanPustaka.penelitian_terdahulu,
                gap_penelitian: formData.tinjauanPustaka.gap_penelitian,
                kerangka_teori: formData.tinjauanPustaka.kerangka_teori,
                hipotesis: formData.tinjauanPustaka.hipotesis,
                kata_kunci: formData.tinjauanPustaka.kata_kunci
            };

            const response = await fetch('/api/bab2/submit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify(requestData)
            });

            const result = await response.json();

            if (result.success) {
                success(result.message || 'Bab 2 skripsi berhasil dibuat!', 'Success');
                return true;
            } else {
                throw new Error(result.message || 'Gagal membuat Bab 2 skripsi');
            }
        } catch (err) {
            console.error('Error submitting form:', err);
            const errorMessage = err instanceof Error ? err.message : 'Gagal membuat Bab 2 skripsi';
            error(errorMessage, 'Submit Error');
            return false;
        } finally {
            isLoading.value = false;
        }
    };

    // Reset methods
    const resetForm = () => {
        formData.uploadedDocument = null;
        formData.selectedSkripsiId = '';
        formData.useUploadedFile = false;
        formData.tinjauanPustaka = {
            konsep_utama: '',
            teori_pendukung: '',
            penelitian_terdahulu: '',
            gap_penelitian: '',
            kerangka_teori: '',
            hipotesis: '',
            kata_kunci: []
        };
        validationErrors.value = {};
    };

    // Helper functions
    const getFieldLabel = (field: keyof TinjauanPustakaData): string => {
        const labels = {
            konsep_utama: 'Konsep Utama',
            teori_pendukung: 'Teori Pendukung',
            penelitian_terdahulu: 'Penelitian Terdahulu',
            gap_penelitian: 'Gap Penelitian',
            kerangka_teori: 'Kerangka Teori',
            hipotesis: 'Hipotesis',
            kata_kunci: 'Kata Kunci'
        };
        return labels[field];
    };

    const generateMockContent = (field: keyof TinjauanPustakaData): any => {
        const mockContents = {
            konsep_utama: 'Konsep utama dalam penelitian ini meliputi sistem informasi manajemen, efisiensi operasional, dan teknologi digital yang berperan dalam transformasi proses bisnis modern.',
            teori_pendukung: 'Teori yang mendukung penelitian ini antara lain Technology Acceptance Model (TAM), Teori Sistem Informasi, dan Model Kesuksesan Sistem Informasi DeLone & McLean.',
            penelitian_terdahulu: 'Penelitian sebelumnya oleh Smith (2022) menunjukkan bahwa implementasi sistem informasi dapat meningkatkan efisiensi hingga 40%. Studi Jones (2021) juga mengkonfirmasi dampak positif teknologi terhadap produktivitas organisasi.',
            gap_penelitian: 'Meskipun banyak penelitian tentang sistem informasi, masih terdapat kesenjangan dalam pemahaman implementasi di konteks organisasi kecil dan menengah di Indonesia.',
            kerangka_teori: 'Kerangka teori penelitian ini menggabungkan TAM dengan faktor kontekstual organisasi untuk menjelaskan adopsi dan penggunaan sistem informasi dalam meningkatkan kinerja.',
            hipotesis: 'H1: Terdapat pengaruh positif dan signifikan antara implementasi sistem informasi terhadap efisiensi operasional. H2: Faktor organisasi memoderasi hubungan antara sistem informasi dan kinerja.',
            kata_kunci: ['sistem informasi', 'efisiensi operasional', 'teknologi digital', 'kinerja organisasi']
        };
        return mockContents[field];
    };

    const formatFileSize = (bytes: number): string => {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    };

    // Fetch available skripsi from database
    const fetchAvailableSkripsi = async () => {
        isLoading.value = true;
        try {
            const response = await fetch('/api/bab2/user-skripsi', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            const result = await response.json();

            if (result.success) {
                return result.data || [];
            } else {
                throw new Error(result.message || 'Gagal mengambil data skripsi');
            }
        } catch (err) {
            console.error('Error fetching skripsi:', err);
            error('Gagal mengambil data skripsi', 'Fetch Error');
            return [];
        } finally {
            isLoading.value = false;
        }
    };

    // Keyword management methods
    const addKeyword = (keyword: string) => {
        if (keyword.trim() && !formData.tinjauanPustaka.kata_kunci.includes(keyword.trim())) {
            formData.tinjauanPustaka.kata_kunci.push(keyword.trim());
        }
    };

    const removeKeyword = (index: number) => {
        if (index >= 0 && index < formData.tinjauanPustaka.kata_kunci.length) {
            formData.tinjauanPustaka.kata_kunci.splice(index, 1);
        }
    };

    return {
        // State
        formData,
        isLoading,
        isGeneratingAI,
        currentGeneratingField,
        validationErrors,

        // Computed
        isDocumentUploaded,
        isSkripsiSelected,
        hasValidSource,
        isTinjauanPustakaComplete,
        canSubmit,

        // Methods
        handleFileUpload,
        removeUploadedFile,
        handleSkripsiSelection,
        generateAIContent,
        addKeyword,
        removeKeyword,
        validateForm,
        submitForm,
        resetForm,
        getFieldLabel,
        formatFileSize,
        fetchAvailableSkripsi
    };
};

export default useBab2;
