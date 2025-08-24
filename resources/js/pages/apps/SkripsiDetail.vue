<script setup lang="ts">
    import { ref, computed } from 'vue';
    import { Head, router } from '@inertiajs/vue3';
    import { useAlert } from '@/composables/useAlert';
    import AppLayout from '@/layouts/AppLayout.vue';
    import { Card, CardContent, CardTitle, CardHeader } from '@/components/ui/card';
    import { Button } from '@/components/ui/button';
    import { Separator } from '@/components/ui/separator';
    import { ConfirmationDialog } from '@/components/ui/confirmation-dialog';
    import { Download, ArrowLeft, FileText, Calendar, BookOpen, Trash2 } from 'lucide-vue-next';

    interface SkripsiData {
        id: number;
        session_id: string;
        judul: string;
        bidang_ilmu: string;
        metode_penelitian: string;
        latar_belakang: string;
        rumusan_masalah: string;
        tujuan_penelitian: string;
        file_path: string;
        created_at: string;
        updated_at: string;
    }

    const props = defineProps<{
        skripsi: SkripsiData;
    }>();

    const isDownloading = ref(false);
    const { success, error } = useAlert();

    // Confirmation dialog state
    const confirmDialog = ref({
        open: false,
        fileId: '',
        fileName: ''
    });

    const breadcrumbs = computed(() => [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Daftar Skripsi', href: '/skripsi-list' },
        { title: 'Detail Skripsi', href: '#' }
    ]);

    const downloadFile = async () => {
        if (isDownloading.value) return;

        try {
            isDownloading.value = true;
            const response = await fetch(`/api/ai/download-file/${props.skripsi.id}`);

            if (!response.ok) {
                throw new Error('Gagal mengunduh file');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${props.skripsi.judul}.docx`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);

            success('File berhasil diunduh!', 'Berhasil');
        } catch (err) {
            console.error('Error downloading file:', err);
            error('Gagal mengunduh file. Silakan coba lagi.', 'Error');
        } finally {
            isDownloading.value = false;
        }
    };

    const goBack = () => {
        router.visit('/dashboard');
    };

    const formatDate = (dateString: string) => {
        return new Date(dateString).toLocaleDateString('id-ID', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    };

    const deleteSkripsi = (session_id: string, title: string) => {
        confirmDialog.value = {
            open: true,
            fileId: session_id,
            fileName: title
        };
    };

    const handleConfirmDelete = async () => {
        const { fileId } = confirmDialog.value;

        try {
            await router.delete(`/api/skripsi/delete/${fileId}`);
            success('Skripsi berhasil dihapus!', 'Berhasil');
            router.visit('/dashboard');
        } catch (err) {
            console.error('Error deleting skripsi:', err);
            error('Terjadi kesalahan saat menghapus skripsi', 'Error');
        } finally {
            confirmDialog.value = {
                open: false,
                fileId: '',
                fileName: ''
            };
        }
    };

    const handleCancelDelete = () => {
        confirmDialog.value = {
            open: false,
            fileId: '',
            fileName: ''
        };
    };
</script>

<template>

    <Head title="Detail Skripsi" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto my-10">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <Button variant="outline" size="sm" @click="goBack"
                        class="border-border text-foreground hover:bg-muted w-fit">
                        <ArrowLeft class="h-4 w-4 mr-2" />
                        Kembali
                    </Button>
                    <div class="min-w-0">
                        <h1 class="text-2xl sm:text-3xl font-bold text-foreground">Detail Skripsi</h1>
                        <p class="text-muted-foreground mt-1 text-sm sm:text-base">Informasi lengkap hasil pembuatan skripsi</p>
                    </div>
                </div>
                <Button @click="downloadFile" :disabled="isDownloading"
                    class="bg-foreground text-background hover:bg-foreground/90 w-full sm:w-auto">
                    <Download class="h-4 w-4 mr-2" />
                    {{ isDownloading ? 'Mengunduh...' : 'Unduh File' }}
                </Button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Judul dan Info Dasar -->
                    <Card class="bg-card border-border">
                        <CardHeader>
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <CardTitle class="text-xl sm:text-2xl mb-2 text-foreground break-words">{{ skripsi.judul || 'Judul tidak tersedia' }}</CardTitle>
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4 text-sm text-muted-foreground">
                                        <div class="flex items-center gap-1">
                                            <BookOpen class="h-4 w-4 flex-shrink-0" />
                                            <span class="truncate">{{ skripsi.bidang_ilmu || 'Bidang ilmu tidak tersedia' }}</span>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <Calendar class="h-4 w-4 flex-shrink-0" />
                                            <span>{{ formatDate(skripsi.created_at) }}</span>
                                        </div>
                                    </div>
                                </div>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-muted text-muted-foreground border border-border w-fit">
                                    <FileText class="h-3 w-3 mr-1" />
                                    Skripsi Bab 1
                                </span>
                            </div>
                        </CardHeader>
                    </Card>

                    <!-- Latar Belakang -->
                    <Card class="bg-card border-border">
                        <CardHeader>
                            <CardTitle class="text-xl text-foreground">Latar Belakang</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="h-64 overflow-y-auto">
                                <div v-if="skripsi.latar_belakang"
                                    class="prose prose-sm max-w-none text-foreground leading-relaxed whitespace-pre-wrap">
                                    {{ skripsi.latar_belakang }}</div>
                                <div v-else class="flex items-center justify-center h-full text-muted-foreground">
                                    <div class="text-center">
                                        <FileText class="h-8 w-8 mx-auto mb-2 opacity-50" />
                                        <p class="text-sm">Data latar belakang tidak tersedia</p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Rumusan Masalah -->
                    <Card class="bg-card border-border">
                        <CardHeader>
                            <CardTitle class="text-xl text-foreground">Rumusan Masalah</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="h-48 overflow-y-auto">
                                <div v-if="skripsi.rumusan_masalah"
                                    class="prose prose-sm max-w-none text-foreground leading-relaxed whitespace-pre-wrap">
                                    {{ skripsi.rumusan_masalah }}</div>
                                <div v-else class="flex items-center justify-center h-full text-muted-foreground">
                                    <div class="text-center">
                                        <FileText class="h-8 w-8 mx-auto mb-2 opacity-50" />
                                        <p class="text-sm">Data rumusan masalah tidak tersedia</p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Tujuan Penelitian -->
                    <Card class="bg-card border-border">
                        <CardHeader>
                            <CardTitle class="text-xl text-foreground">Tujuan Penelitian</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="h-48 overflow-y-auto">
                                <div v-if="skripsi.tujuan_penelitian"
                                    class="prose prose-sm max-w-none text-foreground leading-relaxed whitespace-pre-wrap">
                                    {{ skripsi.tujuan_penelitian }}</div>
                                <div v-else class="flex items-center justify-center h-full text-muted-foreground">
                                    <div class="text-center">
                                        <FileText class="h-8 w-8 mx-auto mb-2 opacity-50" />
                                        <p class="text-sm">Data tujuan penelitian tidak tersedia</p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Sidebar Info -->
                <div class="space-y-6">
                    <!-- Informasi File -->
                    <Card class="bg-card border-border">
                        <CardHeader>
                            <CardTitle class="text-lg text-foreground">Informasi File</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">ID Dokumen</label>
                                <p class="text-sm text-foreground font-mono">#{{ skripsi.id.toString().padStart(4, '0')
                                    }}
                                </p>
                            </div>
                            <Separator class="bg-border" />
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Dibuat</label>
                                <p class="text-sm text-foreground">{{ formatDate(skripsi.created_at) }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Terakhir Diperbarui</label>
                                <p class="text-sm text-foreground">{{ formatDate(skripsi.updated_at) }}</p>
                            </div>
                            <Separator class="bg-border" />
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Metode Penelitian</label>
                                <span
                                    class="inline-block mt-1 px-2 py-1 bg-muted text-foreground text-xs rounded-full border border-border">
                                    {{ skripsi.metode_penelitian || 'Tidak tersedia' }}
                                </span>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Aksi -->
                    <Card class="bg-card border-border">
                        <CardHeader>
                            <CardTitle class="text-lg text-foreground">Aksi</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Button @click="deleteSkripsi(skripsi.session_id, skripsi.judul)" class="w-full"
                                variant="destructive">
                                <Trash2 class="mr-2 h-4 w-4" />
                                Hapus Skripsi
                            </Button>
                        </CardContent>
                    </Card>

                    <!-- Tips -->
                    <Card class="bg-muted/50 border-border">
                        <CardHeader>
                            <CardTitle class="text-lg text-foreground">💡 Tips</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul class="text-sm text-muted-foreground space-y-2">
                                <li>• File dapat diunduh dalam format DOCX</li>
                                <li>• Anda tidak dapat mengedit file di dalam SkripsiGen</li>
                                <li>• Anda dapat melihat file Skripsi yang telah dibuat</li>
                                <li>• Anda dapat mengedit file setelah diunduh</li>
                            </ul>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>

        <!-- Confirmation Dialog -->
        <ConfirmationDialog v-model:open="confirmDialog.open" title="Hapus Skripsi"
            :message="`Apakah Anda yakin ingin menghapus skripsi '${confirmDialog.fileName}'? Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Hapus" cancel-text="Batal" variant="destructive" @confirm="handleConfirmDelete"
            @cancel="handleCancelDelete" />
    </AppLayout>
</template>

<style scoped>
    .prose {
        line-height: 1.7;
    }
</style>
