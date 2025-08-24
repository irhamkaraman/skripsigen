<script setup lang="ts">
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
    import { Button } from '@/components/ui/button';
    import { Upload, FileText, X } from 'lucide-vue-next';
    import { ref } from 'vue';
    import { useAlert } from '@/composables/useAlert';

    interface Props {
        uploadedFile: File | null;
    }

    interface Emits {
        fileUploaded: [file: File];
    }

    defineProps<Props>();
    const emit = defineEmits<Emits>();
    const { error } = useAlert();

    const fileInput = ref<HTMLInputElement | null>(null);
    const isDragOver = ref(false);

    // Allowed file types
    const allowedTypes = ['.pdf', '.doc', '.docx'];
    const maxFileSize = 10 * 1024 * 1024; // 10MB

    const validateFile = (file: File): boolean => {
        // Check file type
        const fileExtension = '.' + file.name.split('.').pop()?.toLowerCase();
        if (!allowedTypes.includes(fileExtension)) {
            error(`Tipe file tidak didukung. Gunakan: ${allowedTypes.join(', ')}`, 'File Tidak Valid');
            return false;
        }

        // Check file size
        if (file.size > maxFileSize) {
            error('Ukuran file terlalu besar. Maksimal 10MB', 'File Terlalu Besar');
            return false;
        }

        return true;
    };

    const handleFileSelect = (event: Event) => {
        const target = event.target as HTMLInputElement;
        const file = target.files?.[0];

        if (file && validateFile(file)) {
            emit('fileUploaded', file);
        }

        // Reset input
        if (target) {
            target.value = '';
        }
    };

    const handleDrop = (event: DragEvent) => {
        event.preventDefault();
        isDragOver.value = false;

        const files = event.dataTransfer?.files;
        const file = files?.[0];

        if (file && validateFile(file)) {
            emit('fileUploaded', file);
        }
    };

    const handleDragOver = (event: DragEvent) => {
        event.preventDefault();
        isDragOver.value = true;
    };

    const handleDragLeave = () => {
        isDragOver.value = false;
    };

    const openFileDialog = () => {
        fileInput.value?.click();
    };

    const removeFile = () => {
        emit('fileUploaded', null as any);
    };

    const formatFileSize = (bytes: number): string => {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    };
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <Upload class="h-5 w-5" />
                Upload Dokumen Skripsi Bab 1
            </CardTitle>
            <CardDescription>
                Upload dokumen skripsi Bab 1 yang sudah direvisi atau versi terbaru untuk melanjutkan ke Bab 2
            </CardDescription>
        </CardHeader>
        <CardContent>
            <!-- File Upload Area -->
            <div v-if="!uploadedFile" class="space-y-4">
                <div class="border-2 border-dashed rounded-lg p-8 text-center transition-colors" :class="{
                    'border-blue-300 bg-blue-50 dark:border-blue-600 dark:bg-blue-950': isDragOver,
                    'border-gray-300 dark:border-gray-600': !isDragOver
                }" @drop="handleDrop" @dragover="handleDragOver" @dragleave="handleDragLeave">
                    <Upload class="mx-auto h-12 w-12 text-gray-400 mb-4" />
                    <div class="space-y-2">
                        <p class="text-lg font-medium text-gray-900 dark:text-white">
                            Drag & drop file di sini
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            atau
                        </p>
                        <Button @click="openFileDialog" variant="outline">
                            Pilih File
                        </Button>
                    </div>
                    <div class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                        <p>Format yang didukung: PDF, DOC, DOCX</p>
                        <p>Maksimal ukuran file: 10MB</p>
                    </div>
                </div>

                <!-- Hidden File Input -->
                <input ref="fileInput" type="file" class="hidden" :accept="allowedTypes.join(',')"
                    @change="handleFileSelect" />
            </div>

            <!-- Uploaded File Display -->
            <div v-else class="space-y-4">
                <div
                    class="flex items-center justify-between p-4 bg-green-50 dark:bg-green-950 border border-green-200 dark:border-green-800 rounded-lg">
                    <div class="flex items-center gap-3">
                        <FileText class="h-8 w-8 text-green-600 dark:text-green-400" />
                        <div>
                            <p class="font-medium text-green-900 dark:text-green-100">
                                {{ uploadedFile.name }}
                            </p>
                            <p class="text-sm text-green-600 dark:text-green-400">
                                {{ formatFileSize(uploadedFile.size) }}
                            </p>
                        </div>
                    </div>
                    <Button @click="removeFile" variant="ghost" size="sm"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:text-red-300 dark:hover:bg-red-950">
                        <X class="h-4 w-4" />
                    </Button>
                </div>

                <div class="flex gap-2">
                    <Button @click="openFileDialog" variant="outline" size="sm">
                        Ganti File
                    </Button>
                </div>

                <!-- Hidden File Input for replacement -->
                <input ref="fileInput" type="file" class="hidden" :accept="allowedTypes.join(',')"
                    @change="handleFileSelect" />
            </div>
        </CardContent>
    </Card>
</template>
