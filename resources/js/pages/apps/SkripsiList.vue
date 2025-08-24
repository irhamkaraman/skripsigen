<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useAlert } from '@/composables/useAlert';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ConfirmationDialog } from '@/components/ui/confirmation-dialog';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Eye, Download, Trash2, Search, FileText, Calendar, BookOpen, Upload, Plus } from 'lucide-vue-next';

interface SkripsiData {
    id: number;
    session_id: string;
    judul: string;
    bidang_ilmu: string;
    metode_penelitian: string;
    latar_belakang: string;
    rumusan_masalah: string;
    tujuan_penelitian: string;
    metodologi: string;
    file_path: string;
    created_at: string;
    updated_at: string;
}

const props = defineProps<{
    skripsiList: SkripsiData[];
}>();

const searchQuery = ref('');
const isDeleting = ref<string | null>(null);
const isUploading = ref(false);
const uploadDialogOpen = ref(false);
const { success, error } = useAlert();

// Upload form data
const uploadForm = ref({
    file: null as File | null,
    judul: '',
    bidang_ilmu: '',
    metode_penelitian: '',
    latar_belakang: '',
    rumusan_masalah: '',
    tujuan_penelitian: ''
});

const fileInput = ref<HTMLInputElement | null>(null);

// Confirmation dialog state
const confirmDialog = ref({
    open: false,
    fileId: '',
    fileName: ''
});

const breadcrumbs = computed(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Daftar Skripsi', href: '#' }
]);

const filteredSkripsi = computed(() => {
    if (!searchQuery.value) return props.skripsiList;

    return props.skripsiList.filter(skripsi =>
        skripsi.judul.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        skripsi.bidang_ilmu.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        skripsi.metode_penelitian.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
});

const viewDetail = (session_id: string) => {
    router.visit(`/skripsi/${session_id}`);
};

const downloadFile = async (session_id: string, judul: string) => {
    try {
        const response = await fetch(`/api/skripsi/download-file/${session_id}`);

        if (!response.ok) {
            throw new Error('Gagal mengunduh file');
        }

        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${judul}.docx`;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);

        success('File berhasil diunduh!', 'Berhasil');
    } catch (err) {
        console.error('Error downloading file:', err);
        error('Gagal mengunduh file. Silakan coba lagi.', 'Error');
    }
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
        isDeleting.value = fileId;
        const response = await fetch(`/api/skripsi/delete/${fileId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        });

        if (!response.ok) {
            throw new Error('Gagal menghapus skripsi');
        }

        // Refresh halaman untuk memperbarui daftar
        router.reload();
        success('Skripsi berhasil dihapus!', 'Berhasil');
    } catch (err) {
        console.error('Error deleting skripsi:', err);
        error('Gagal menghapus skripsi. Silakan coba lagi.', 'Error');
    } finally {
        isDeleting.value = null;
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

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

const truncateText = (text: string | null | undefined, maxLength: number = 150) => {
    if (!text) return '';
    if (text.length <= maxLength) return text;
    return text.substring(0, maxLength) + '...';
};

const openUploadDialog = () => {
    uploadDialogOpen.value = true;
    resetUploadForm();
};

const resetUploadForm = () => {
    uploadForm.value = {
        file: null,
        judul: '',
        bidang_ilmu: '',
        metode_penelitian: '',
        latar_belakang: '',
        rumusan_masalah: '',
        tujuan_penelitian: ''
    };
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const handleFileSelect = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (file) {
        // Validate file type
        const allowedTypes = ['.pdf', '.doc', '.docx'];
        const fileExtension = '.' + file.name.split('.').pop()?.toLowerCase();

        if (!allowedTypes.includes(fileExtension)) {
            error('Tipe file tidak didukung. Gunakan: PDF, DOC, DOCX', 'File Tidak Valid');
            return;
        }

        // Validate file size (10MB)
        if (file.size > 10 * 1024 * 1024) {
            error('Ukuran file terlalu besar. Maksimal 10MB', 'File Terlalu Besar');
            return;
        }

        uploadForm.value.file = file;

        // Auto-extract title from filename
        const fileName = file.name.replace(/\.[^/.]+$/, '');
        if (!uploadForm.value.judul) {
            uploadForm.value.judul = fileName;
        }
    }
};

const validateUploadForm = () => {
    return uploadForm.value.file &&
           uploadForm.value.judul.trim() &&
           uploadForm.value.bidang_ilmu.trim() &&
           uploadForm.value.metode_penelitian.trim() &&
           uploadForm.value.latar_belakang.trim() &&
           uploadForm.value.rumusan_masalah.trim() &&
           uploadForm.value.tujuan_penelitian.trim();
};

const submitUploadForm = async () => {
    if (!validateUploadForm()) {
        error('Semua field harus diisi', 'Form Tidak Lengkap');
        return;
    }

    try {
        isUploading.value = true;

        const formData = new FormData();
        formData.append('file', uploadForm.value.file!);
        formData.append('judul', uploadForm.value.judul);
        formData.append('bidang_ilmu', uploadForm.value.bidang_ilmu);
        formData.append('metode_penelitian', uploadForm.value.metode_penelitian);
        formData.append('latar_belakang', uploadForm.value.latar_belakang);
        formData.append('rumusan_masalah', uploadForm.value.rumusan_masalah);
        formData.append('tujuan_penelitian', uploadForm.value.tujuan_penelitian);

        const response = await fetch('/api/skripsi/upload-revision', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        });

        if (!response.ok) {
            throw new Error('Gagal mengupload file revisi');
        }

        success('File revisi berhasil diupload!', 'Berhasil');
        uploadDialogOpen.value = false;
        resetUploadForm();

        // Refresh halaman untuk memperbarui daftar
        router.reload();
    } catch (err) {
        console.error('Error uploading revision:', err);
        error('Gagal mengupload file revisi. Silakan coba lagi.', 'Error');
    } finally {
        isUploading.value = false;
    }
};
</script>

<template>
    <Head title="Daftar Skripsi" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto my-10">
            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-foreground">Daftar Skripsi</h1>
                    <p class="text-muted-foreground mt-1">Kelola dan lihat semua skripsi yang telah dibuat</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-sm text-muted-foreground">
                        Total: {{ filteredSkripsi.length }} skripsi
                    </div>
                    <Dialog v-model:open="uploadDialogOpen">
                        <DialogTrigger asChild>
                            <Button @click="openUploadDialog" class="bg-foreground text-background hover:bg-foreground/90">
                                <Plus class="h-4 w-4 mr-2" />
                                Upload File Revisi
                            </Button>
                        </DialogTrigger>
                        <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto">
                            <DialogHeader>
                                <DialogTitle class="flex items-center gap-2">
                                    <Upload class="h-5 w-5" />
                                    Upload File Skripsi Revisi
                                </DialogTitle>
                                <DialogDescription>
                                    Upload file skripsi yang sudah direvisi beserta informasi lengkapnya
                                </DialogDescription>
                            </DialogHeader>

                            <div class="space-y-4 py-4">
                                <!-- File Upload -->
                                <div class="space-y-2">
                                    <Label for="file">File Skripsi *</Label>
                                    <div class="flex items-center gap-2">
                                        <Input
                                            ref="fileInput"
                                            type="file"
                                            accept=".pdf,.doc,.docx"
                                            @change="handleFileSelect"
                                            class="flex-1"
                                        />
                                        <div v-if="uploadForm.file" class="text-sm text-green-600 dark:text-green-400">
                                            ✓ {{ uploadForm.file.name }}
                                        </div>
                                    </div>
                                    <p class="text-xs text-muted-foreground">Format: PDF, DOC, DOCX (Maks. 10MB)</p>
                                </div>

                                <!-- Judul -->
                                <div class="space-y-2">
                                    <Label for="judul">Judul Skripsi *</Label>
                                    <Input
                                        v-model="uploadForm.judul"
                                        placeholder="Masukkan judul skripsi"
                                        class="w-full"
                                    />
                                </div>

                                <!-- Bidang Ilmu -->
                                <div class="space-y-2">
                                    <Label for="bidang_ilmu">Bidang Ilmu *</Label>
                                    <Select v-model="uploadForm.bidang_ilmu">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih bidang ilmu" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="Teknologi Informasi">Teknologi Informasi</SelectItem>
                                            <SelectItem value="Sistem Informasi">Sistem Informasi</SelectItem>
                                            <SelectItem value="Teknik Informatika">Teknik Informatika</SelectItem>
                                            <SelectItem value="Ilmu Komputer">Ilmu Komputer</SelectItem>
                                            <SelectItem value="Manajemen">Manajemen</SelectItem>
                                            <SelectItem value="Akuntansi">Akuntansi</SelectItem>
                                            <SelectItem value="Ekonomi">Ekonomi</SelectItem>
                                            <SelectItem value="Psikologi">Psikologi</SelectItem>
                                            <SelectItem value="Pendidikan">Pendidikan</SelectItem>
                                            <SelectItem value="Kesehatan">Kesehatan</SelectItem>
                                            <SelectItem value="Hukum">Hukum</SelectItem>
                                            <SelectItem value="Teknik">Teknik</SelectItem>
                                            <SelectItem value="Lainnya">Lainnya</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <!-- Metode Penelitian -->
                                <div class="space-y-2">
                                    <Label for="metode_penelitian">Metode Penelitian *</Label>
                                    <Select v-model="uploadForm.metode_penelitian">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih metode penelitian" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="Kualitatif">Kualitatif</SelectItem>
                                            <SelectItem value="Kuantitatif">Kuantitatif</SelectItem>
                                            <SelectItem value="Mixed Methods">Mixed Methods</SelectItem>
                                            <SelectItem value="Eksperimen">Eksperimen</SelectItem>
                                            <SelectItem value="Studi Kasus">Studi Kasus</SelectItem>
                                            <SelectItem value="Survey">Survey</SelectItem>
                                            <SelectItem value="Deskriptif">Deskriptif</SelectItem>
                                            <SelectItem value="Korelasional">Korelasional</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <!-- Latar Belakang -->
                                <div class="space-y-2">
                                    <Label for="latar_belakang">Latar Belakang *</Label>
                                    <Textarea
                                        v-model="uploadForm.latar_belakang"
                                        placeholder="Masukkan latar belakang penelitian"
                                        class="min-h-[100px] resize-none"
                                    />
                                </div>

                                <!-- Rumusan Masalah -->
                                <div class="space-y-2">
                                    <Label for="rumusan_masalah">Rumusan Masalah *</Label>
                                    <Textarea
                                        v-model="uploadForm.rumusan_masalah"
                                        placeholder="Masukkan rumusan masalah penelitian"
                                        class="min-h-[80px] resize-none"
                                    />
                                </div>

                                <!-- Tujuan Penelitian -->
                                <div class="space-y-2">
                                    <Label for="tujuan_penelitian">Tujuan Penelitian *</Label>
                                    <Textarea
                                        v-model="uploadForm.tujuan_penelitian"
                                        placeholder="Masukkan tujuan penelitian"
                                        class="min-h-[80px] resize-none"
                                    />
                                </div>
                            </div>

                            <DialogFooter>
                                <Button
                                    variant="outline"
                                    @click="uploadDialogOpen = false"
                                    :disabled="isUploading"
                                >
                                    Batal
                                </Button>
                                <Button
                                    @click="submitUploadForm"
                                    :disabled="!validateUploadForm() || isUploading"
                                    class="bg-foreground text-background hover:bg-foreground/90"
                                >
                                    <Upload v-if="!isUploading" class="h-4 w-4 mr-2" />
                                    <div v-else class="h-4 w-4 mr-2 animate-spin rounded-full border-2 border-background border-t-transparent"></div>
                                    {{ isUploading ? 'Mengupload...' : 'Upload File' }}
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="relative max-w-md">
                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                <Input
                    v-model="searchQuery"
                    placeholder="Cari berdasarkan judul, bidang ilmu, atau metode..."
                    class="pl-10 bg-background border-border text-foreground placeholder:text-muted-foreground"
                />
            </div>

            <!-- Skripsi Grid -->
            <div v-if="filteredSkripsi.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <Card v-for="skripsi in filteredSkripsi" :key="skripsi.id" class="bg-card border-border hover:shadow-lg dark:hover:shadow-white/10 transition-all duration-200 hover:border-foreground/20">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <CardTitle class="text-lg mb-2 line-clamp-2 text-foreground">{{ skripsi.judul }}</CardTitle>
                                <div class="flex items-center gap-3 text-sm text-muted-foreground">
                                    <div class="flex items-center gap-1">
                                        <BookOpen class="h-3 w-3" />
                                        <span>{{ skripsi.bidang_ilmu }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-muted text-muted-foreground border border-border">
                                <FileText class="h-3 w-3 mr-1" />
                                Bab 1
                            </span>
                        </div>
                    </CardHeader>

                    <CardContent>
                        <div class="space-y-3">
                            <!-- Latar Belakang Preview -->
                            <div>
                                <label class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Latar Belakang</label>
                                <p class="text-sm text-foreground mt-1 leading-relaxed">
                                    {{ truncateText(skripsi.latar_belakang || 'Tidak ada') }}
                                </p>
                            </div>

                            <!-- Metode Penelitian -->
                            <div>
                                <label class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Metode</label>
                                <span class="inline-block mt-1 px-2 py-1 bg-muted text-foreground text-xs rounded-full border border-border">
                                    {{ skripsi.metode_penelitian || 'Tidak ada' }}
                                </span>
                            </div>

                            <!-- Tanggal -->
                            <div class="flex items-center gap-1 text-xs text-muted-foreground">
                                <Calendar class="h-3 w-3" />
                                <span>{{ formatDate(skripsi.created_at) }}</span>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex gap-2 pt-2">
                                <Button @click="viewDetail(skripsi.session_id)" size="sm" class="flex-1 bg-foreground text-background hover:bg-foreground/90">
                                    <Eye class="h-3 w-3 mr-1" />
                                    Detail
                                </Button>
                                <Button @click="downloadFile(skripsi.session_id, skripsi.judul)" size="sm" variant="outline" class="border-border text-foreground hover:bg-muted">
                                    <Download class="h-3 w-3" />
                                </Button>
                                <Button
                                    @click="deleteSkripsi(skripsi.session_id, skripsi.judul)"
                                    size="sm"
                                    variant="outline"
                                    :disabled="isDeleting === skripsi.session_id"
                                    class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-950 border-red-200 dark:border-red-800"
                                >
                                    <Trash2 class="h-3 w-3" />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12">
                <FileText class="h-16 w-16 text-muted-foreground/50 mx-auto mb-4" />
                <h3 class="text-lg font-medium text-foreground mb-2">
                    {{ searchQuery ? 'Tidak ada hasil pencarian' : 'Belum ada skripsi' }}
                </h3>
                <p class="text-muted-foreground mb-6">
                    {{ searchQuery ? 'Coba ubah kata kunci pencarian Anda' : 'Mulai buat skripsi pertama Anda dari dashboard' }}
                </p>
                <Button v-if="!searchQuery" @click="router.visit('/dashboard')" variant="outline" class="border-border text-foreground hover:bg-muted">
                    Kembali ke Dashboard
                </Button>
                <Button v-else @click="searchQuery = ''" variant="outline" class="border-border text-foreground hover:bg-muted">
                    Hapus Pencarian
                </Button>
            </div>
        </div>

        <!-- Confirmation Dialog -->
        <ConfirmationDialog
            v-model:open="confirmDialog.open"
            title="Hapus Skripsi"
            :message="`Apakah Anda yakin ingin menghapus skripsi '${confirmDialog.fileName}'? Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Hapus"
            cancel-text="Batal"
            variant="destructive"
            @confirm="handleConfirmDelete"
            @cancel="handleCancelDelete"
        />
    </AppLayout>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
