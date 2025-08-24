<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Settings, Key, ExternalLink, Cpu, Save } from 'lucide-vue-next';
import { useAlert } from '@/composables/useAlert';

interface Props {
    apiKey?: string;
}

const props = withDefaults(defineProps<Props>(), {
    apiKey: ''
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Konfigurasi Model',
        href: '/model-config',
    },
];

const { success, error } = useAlert();

const form = useForm({
    api_key: props.apiKey
});

const submitForm = () => {
    if (!form.api_key) {
        error('API Key tidak boleh kosong', 'Error Validasi');
        return;
    }
    
    form.post('/model-config', {
        onSuccess: () => {
            success('API Key berhasil disimpan', 'Berhasil');
        },
        onError: () => {
            error('Gagal menyimpan API Key', 'Error');
        }
    });
};
</script>

<template>
    <Head title="Konfigurasi Model - SkripsiGen" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto my-10">
            <!-- Header Section -->
            <div class="text-center space-y-4">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                    Konfigurasi Model AI
                </h1>
                <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
                    Atur konfigurasi model AI untuk mengoptimalkan pembuatan skripsi Anda
                </p>
            </div>

            <!-- Main Configuration Card -->
            <Card class="max-w-2xl mx-auto w-full">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Settings class="h-5 w-5" />
                        Pengaturan API Key
                    </CardTitle>
                    <CardDescription>
                        Masukkan API Key untuk mengakses layanan AI
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- API Key Info -->
                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <Key class="h-5 w-5 text-blue-600 dark:text-blue-400 mt-0.5" />
                            <div class="space-y-2">
                                <p class="text-sm text-blue-800 dark:text-blue-200">
                                    Belum memiliki API Key? Kunjungi 
                                    <a 
                                        href="https://replicate.com/account/api-tokens" 
                                        target="_blank" 
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 underline"
                                    >
                                        Replicate API Tokens
                                        <ExternalLink class="h-3 w-3" />
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- API Key Input -->
                    <div class="space-y-2">
                        <Label for="api_key" class="text-sm font-medium">
                            API Key <span class="text-red-500">*</span>
                        </Label>
                        <Input
                            id="api_key"
                            v-model="form.api_key"
                            type="password"
                            placeholder="Masukkan API Key Anda"
                            class="w-full"
                            :class="{ 'border-red-500': form.errors.api_key }"
                        />
                        <p v-if="form.errors.api_key" class="text-sm text-red-500">
                            {{ form.errors.api_key }}
                        </p>
                    </div>

                    <!-- Model Info -->
                    <div class="bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <Cpu class="h-5 w-5 text-gray-600 dark:text-gray-400 mt-0.5" />
                            <div class="space-y-2">
                                <h3 class="text-sm font-medium text-gray-900 dark:text-white">
                                    Model yang Digunakan
                                </h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    Model ini menggunakan <span class="font-mono bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded text-xs">ibm-granite/granite-3.3-8b-instruct</span>
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-500">
                                    Dari Hacktiv8 bersama IBM Skill Build
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4 border-t">
                        <Button
                            @click="submitForm"
                            :disabled="form.processing"
                            class="w-full bg-black hover:bg-gray-800 dark:bg-white dark:text-black dark:hover:bg-gray-200 text-white font-semibold py-3"
                            size="lg"
                        >
                            <Save class="mr-2 h-5 w-5" />
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Konfigurasi' }}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Additional Info Cards -->
            <div class="grid md:grid-cols-2 gap-4 max-w-2xl mx-auto w-full">
                <Card class="text-center">
                    <CardContent class="pt-6">
                        <Key class="h-8 w-8 mx-auto mb-2 text-gray-600 dark:text-gray-400" />
                        <h3 class="font-semibold mb-1">Keamanan</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">API Key Anda disimpan dengan enkripsi yang aman</p>
                    </CardContent>
                </Card>
                <Card class="text-center">
                    <CardContent class="pt-6">
                        <Cpu class="h-8 w-8 mx-auto mb-2 text-gray-600 dark:text-gray-400" />
                        <h3 class="font-semibold mb-1">Performa</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Model AI terdepan untuk hasil terbaik</p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>