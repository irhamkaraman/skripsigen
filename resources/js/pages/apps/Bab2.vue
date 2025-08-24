<script setup lang="ts">
    import { ref, onMounted } from 'vue';
    import AppLayout from '@/layouts/AppLayout.vue';
    import { type BreadcrumbItem } from '@/types';
    import { Head } from '@inertiajs/vue3';
    import { Button } from '@/components/ui/button';
    import { Separator } from '@/components/ui/separator';
    import { BookOpen, Loader2, Save, RotateCcw } from 'lucide-vue-next';
    import { computed } from 'vue';
    import { useAlert } from '@/composables/useAlert';
    import { useBab2 } from '@/composables/useBab2';

    // Import komponen
    import FileSelectionSection from '@/components/bab2/FileSelectionSection.vue';
    import TinjauanPustakaForm from '@/components/bab2/TinjauanPustakaForm.vue';

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
        {
            title: 'Bab 2 - Tinjauan Pustaka',
            href: '/bab2',
        },
    ];

    // Composables
    const { success } = useAlert();
    const {
        formData,
        isLoading,
        isGeneratingAI,
        currentGeneratingField,
        handleSkripsiSelection,
        generateAIContent,
        validateForm,
        submitForm,
        resetForm,
        fetchAvailableSkripsi
    } = useBab2();

    // Data skripsi yang tersedia dari database
    const availableSkripsi = ref([]);

    // Computed properties
    const hasSourceFile = computed(() => {
        return formData.selectedSkripsiId !== '';
    });

    const isFormDisabled = computed(() => {
        // Form hanya disabled saat loading submit, tidak saat generate AI
        return isLoading.value;
    });

    const canSubmit = computed(() => {
        return validateForm();
    });

    // Lifecycle
    onMounted(async () => {
        // Fetch data skripsi dari database
        try {
            availableSkripsi.value = await fetchAvailableSkripsi();
        } catch (error) {
            console.error('Error fetching skripsi data:', error);
        }
    });

    // Methods
    const handleFileSelect = (skripsiId: string) => {
        handleSkripsiSelection(skripsiId);
    };

    const handleGenerateAI = (field: any) => {
        generateAIContent(field);
    };

    const handleSubmit = async () => {
        const result = await submitForm();
        if (result) {
            success('Bab 2 berhasil dibuat!', 'Success');
            // TODO: Redirect atau tindakan lanjutan
        }
    };

    const handleReset = () => {
        resetForm();
        success('Form berhasil direset', 'Reset Complete');
    };
</script>

<template>

    <Head title="Bab 2 - Tinjauan Pustaka" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto px-4 py-8 max-w-6xl">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center gap-3 mb-4">
                    <BookOpen class="h-8 w-8 text-blue-600 dark:text-blue-400" />
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                            Bab 2 - Tinjauan Pustaka / Landasan Teori
                        </h1>
                        <p class="text-gray-600 dark:text-gray-400 mt-1">
                            Lanjutkan skripsi Anda dengan membuat Bab 2 yang komprehensif
                        </p>
                    </div>
                </div>
                <Separator class="my-6" />
            </div>

            <!-- Document Source Selection -->
            <div class="mb-8">
                <!-- File Selection Section -->
                <FileSelectionSection :selected-skripsi-id="formData.selectedSkripsiId"
                    :available-skripsi="availableSkripsi" :disabled="isFormDisabled"
                    @file-selected="handleFileSelect" />
            </div>

            <!-- Form Tinjauan Pustaka -->
            <div class="mb-8">
                <TinjauanPustakaForm v-model="formData.tinjauanPustaka" :disabled="isFormDisabled"
                    :is-generating="isGeneratingAI" :current-generating-field="currentGeneratingField" :has-source-file="hasSourceFile" @generate-ai="handleGenerateAI" />
            </div>

            <!-- Action Buttons -->
            <div
                class="flex flex-col sm:flex-row gap-4 justify-between items-center pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span v-if="isLoading" class="flex items-center gap-2">
                        <Loader2 class="h-4 w-4 animate-spin" />
                        Sedang memproses...
                    </span>
                    <span v-else-if="isGeneratingAI" class="flex items-center gap-2">
                        <Loader2 class="h-4 w-4 animate-spin" />
                        Menggenerate konten AI...
                    </span>
                    <span v-else-if="canSubmit">
                        ✓ Siap untuk disubmit
                    </span>
                    <span v-else>
                        Lengkapi form untuk melanjutkan
                    </span>
                </div>

                <div class="flex gap-3">
                    <Button @click="handleReset" variant="outline" :disabled="isFormDisabled"
                        class="flex items-center gap-2">
                        <RotateCcw class="h-4 w-4" />
                        Reset Form
                    </Button>

                    <Button @click="handleSubmit" :disabled="!canSubmit" class="flex items-center gap-2 px-8">
                        <Loader2 v-if="isLoading" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        {{ isLoading ? 'Memproses...' : 'Buat Bab 2 Skripsi' }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
