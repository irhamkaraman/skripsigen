<script setup lang="ts">
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
    import { Button } from '@/components/ui/button';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select/index';
    import { Label } from '@/components/ui/label';
    import { FileText, Database, RefreshCw } from 'lucide-vue-next';
    import { ref, onMounted, computed } from 'vue';
    import { useAlert } from '@/composables/useAlert';

    interface SkripsiFile {
        id: number;
        session_id: string;
        judul: string;
        bidang_ilmu: string;
        file_name: string;
        completed_at: string;
    }

    interface Props {
        selectedSkripsiId: string;
        availableSkripsi: SkripsiFile[];
        disabled: boolean;
    }

    interface Emits {
        fileSelected: [skripsiId: string];
    }

    const props = defineProps<Props>();
    const emit = defineEmits<Emits>();
    const { error } = useAlert();

    const isLoading = ref(false);
    const localSkripsiList = ref<SkripsiFile[]>([]);

    const selectedSkripsi = computed(() => {
        if (!props.selectedSkripsiId) return null;
        return localSkripsiList.value.find(s => s.session_id === props.selectedSkripsiId) ||
            props.availableSkripsi.find(s => s.session_id === props.selectedSkripsiId);
    });

    const loadSkripsiList = async () => {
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
                localSkripsiList.value = result.data || [];
            } else {
                console.error('Error loading skripsi list:', result.message);
                error('Gagal memuat daftar skripsi', 'Error');
                localSkripsiList.value = [];
            }
        } catch (err) {
            console.error('Error loading skripsi list:', err);
            error('Gagal memuat daftar skripsi', 'Error');
            localSkripsiList.value = [];
        } finally {
            isLoading.value = false;
        }
    };

    const handleSkripsiSelect = (skripsiId: string) => {
        emit('fileSelected', skripsiId);
    };

    const refreshList = () => {
        loadSkripsiList();
    };

    const formatDate = (dateString: string): string => {
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    };

    onMounted(() => {
        loadSkripsiList();
    });
</script>

<template>
    <Card :class="{ 'opacity-50': disabled }">
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <Database class="h-5 w-5" />
                Pilih File Skripsi dari Database
            </CardTitle>
            <CardDescription>
                Pilih file skripsi yang sudah pernah dibuat sebelumnya untuk melanjutkan ke Bab 2
            </CardDescription>
        </CardHeader>
        <CardContent>
            <div class="space-y-4">
                <!-- Refresh Button -->
                <div class="flex justify-between items-center">
                    <Label class="text-sm font-medium">
                        Daftar Skripsi Tersedia
                    </Label>
                    <Button @click="refreshList" variant="outline" size="sm" :disabled="disabled || isLoading"
                        class="flex items-center gap-2">
                        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': isLoading }" />
                        Refresh
                    </Button>
                </div>

                <!-- Loading State -->
                <div v-if="isLoading" class="text-center py-8">
                    <RefreshCw class="h-8 w-8 animate-spin mx-auto text-gray-400 mb-2" />
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Memuat daftar skripsi...
                    </p>
                </div>

                <!-- Empty State -->
                <div v-else-if="localSkripsiList.length === 0" class="text-center py-8">
                    <FileText class="h-12 w-12 mx-auto text-gray-400 mb-4" />
                    <p class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                        Tidak ada skripsi tersedia
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Belum ada file skripsi yang tersimpan di database
                    </p>
                </div>

                <!-- Skripsi Selection -->
                <div v-else class="space-y-4">
                    <Select :model-value="selectedSkripsiId" @update:model-value="handleSkripsiSelect"
                        :disabled="disabled">
                        <SelectTrigger>
                            <SelectValue :placeholder="selectedSkripsi ? selectedSkripsi.session_id : 'Pilih file skripsi...'" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="skripsi in localSkripsiList" :key="skripsi.id"
                                :value="String(skripsi.session_id)">
                                <div class="flex flex-col">
                                    <span class="font-medium">{{ skripsi.judul }}</span>
                                    <span class="text-xs text-gray-500">
                                        {{ skripsi.bidang_ilmu }} • {{ formatDate(skripsi.completed_at) }}
                                        <span v-if="skripsi.file_name"> • {{ skripsi.file_name }}</span>
                                    </span>
                                </div>
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Selected File Info -->
                    <div v-if="selectedSkripsi"
                        class="p-4 bg-blue-50 dark:bg-blue-950 border border-blue-200 dark:border-blue-800 rounded-lg">
                        <div class="flex items-start gap-3">
                            <FileText class="h-6 w-6 text-blue-600 dark:text-blue-400 mt-1" />
                            <div class="flex-1">
                                <h4 class="font-medium text-blue-900 dark:text-blue-100">
                                    {{ selectedSkripsi.judul }}
                                </h4>
                                <div class="mt-1 space-y-1 text-sm text-blue-700 dark:text-blue-300">
                                    <p><strong>Bidang Ilmu:</strong> {{ selectedSkripsi.bidang_ilmu }}</p>
                                    <p><strong>Dibuat:</strong> {{ formatDate(selectedSkripsi.completed_at) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Disabled State Message -->
                <div v-if="disabled"
                    class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-950 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                    <p class="text-sm text-yellow-800 dark:text-yellow-200">
                        <strong>Info:</strong> Pilihan file dari database dinonaktifkan karena Anda sudah mengupload
                        dokumen.
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
