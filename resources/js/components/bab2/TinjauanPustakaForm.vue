<script setup lang="ts">
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
    import { Button } from '@/components/ui/button';
    import { Textarea } from '@/components/ui/textarea';
    import { Label } from '@/components/ui/label';
    import { Input } from '@/components/ui/input';
    import { BookOpen, Sparkles, Loader2, Plus, Trash2 } from 'lucide-vue-next';
    import { ref, computed, watch } from 'vue';
    import { useAlert } from '@/composables/useAlert';

    interface TinjauanPustakaData {
        konsep_utama: string;
        teori_pendukung: string;
        penelitian_terdahulu: string;
        gap_penelitian: string;
        kerangka_teori: string;
        hipotesis: string;
        kata_kunci: string[];
    }

    interface Props {
        modelValue: TinjauanPustakaData;
        disabled: boolean;
        isGenerating: boolean;
        currentGeneratingField: keyof TinjauanPustakaData | null;
        hasSourceFile: boolean;
    }

    interface Emits {
        'update:modelValue': [value: TinjauanPustakaData];
        'generate-ai': [field: keyof TinjauanPustakaData];
    }

    const props = defineProps<Props>();
    const emit = defineEmits<Emits>();
    const { error } = useAlert();

    const newKeyword = ref('');

    // Watch untuk memantau perubahan modelValue
    watch(
        () => props.modelValue,
        (newValue, oldValue) => {
            console.log('[DEBUG TinjauanPustakaForm] modelValue changed:');
            console.log('  Old value:', oldValue);
            console.log('  New value:', newValue);
            console.log('  Specific fields:');
            console.log('    konsep_utama:', newValue?.konsep_utama);
            console.log('    teori_pendukung:', newValue?.teori_pendukung);
            console.log('    penelitian_terdahulu:', newValue?.penelitian_terdahulu);
            console.log('    gap_penelitian:', newValue?.gap_penelitian);
            console.log('    kerangka_teori:', newValue?.kerangka_teori);
            console.log('    hipotesis:', newValue?.hipotesis);
            console.log('    kata_kunci:', newValue?.kata_kunci);
        },
        { deep: true, immediate: true }
    );

    const formData = computed({
        get: () => {
            console.log('[DEBUG TinjauanPustakaForm] Getting modelValue:', props.modelValue);
            return props.modelValue;
        },
        set: (value: TinjauanPustakaData) => {
            console.log('[DEBUG TinjauanPustakaForm] Setting modelValue:', value);
            emit('update:modelValue', value);
        }
    });

    const updateField = (field: keyof TinjauanPustakaData, value: any) => {
        console.log(`[DEBUG TinjauanPustakaForm] updateField called for ${field} with value:`, value);
        const updated = { ...formData.value };
        updated[field] = value;
        console.log(`[DEBUG TinjauanPustakaForm] Updated object:`, updated);
        emit('update:modelValue', updated);
    };

    const generateAI = async (field: keyof TinjauanPustakaData) => {
        // Hanya cek jika field yang sama sedang generate atau tidak ada source file
        if (isFieldGenerating(field) || !props.hasSourceFile) return;

        try {
            emit('generate-ai', field);
        } catch (err) {
            console.error('Error generating AI content:', err);
            error('Gagal menggenerate konten AI', 'Error');
        }
    };

    const addKeyword = () => {
        if (newKeyword.value.trim() && !formData.value.kata_kunci.includes(newKeyword.value.trim())) {
            const updated = [...formData.value.kata_kunci, newKeyword.value.trim()];
            updateField('kata_kunci', updated);
            newKeyword.value = '';
        }
    };

    const removeKeyword = (index: number) => {
        const updated = formData.value.kata_kunci.filter((_, i) => i !== index);
        updateField('kata_kunci', updated);
    };

    const isFieldGenerating = (field: keyof TinjauanPustakaData): boolean => {
        return props.currentGeneratingField === field;
    };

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

    const getFieldPlaceholder = (field: keyof TinjauanPustakaData): string => {
        const placeholders = {
            konsep_utama: 'Jelaskan konsep-konsep utama yang menjadi dasar penelitian Anda...',
            teori_pendukung: 'Uraikan teori-teori yang mendukung penelitian Anda...',
            penelitian_terdahulu: 'Deskripsikan penelitian-penelitian sebelumnya yang relevan...',
            gap_penelitian: 'Identifikasi kesenjangan atau celah dalam penelitian yang ada...',
            kerangka_teori: 'Bangun kerangka teori yang menghubungkan konsep-konsep penelitian...',
            hipotesis: 'Rumuskan hipotesis penelitian berdasarkan teori dan penelitian terdahulu...',
            kata_kunci: 'Kata kunci penelitian'
        };
        return placeholders[field];
    };
</script>

<template>
    <Card :class="{ 'opacity-50': disabled }">
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <BookOpen class="h-5 w-5" />
                Form Tinjauan Pustaka / Landasan Teori
            </CardTitle>
            <CardDescription>
                Isi form berikut untuk membuat Bab 2 skripsi Anda. Gunakan tombol AI untuk bantuan otomatis.
            </CardDescription>
        </CardHeader>
        <CardContent>
            <div class="space-y-6">
                <!-- Konsep Utama -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="konsep-utama" class="text-sm font-medium">
                            {{ getFieldLabel('konsep_utama') }}
                        </Label>
                        <Button
                            @click="generateAI('konsep_utama')"
                            variant="outline"
                            size="sm"
                            :disabled="isFieldGenerating('konsep_utama') || !hasSourceFile"
                            class="flex items-center gap-2"
                        >
                            <Loader2 v-if="isFieldGenerating('konsep_utama')" class="h-4 w-4 animate-spin" />
                            <Sparkles v-else class="h-4 w-4" />
                            Generate AI
                        </Button>
                    </div>
                    <Textarea
                        id="konsep-utama"
                        :model-value="formData.konsep_utama"
                        @update:model-value="updateField('konsep_utama', $event)"
                        :placeholder="getFieldPlaceholder('konsep_utama')"
                        :disabled="disabled"
                        :rows="4"
                        class="resize-none"
                    />
                </div>

                <!-- Teori Pendukung -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="teori-pendukung" class="text-sm font-medium">
                            {{ getFieldLabel('teori_pendukung') }}
                        </Label>
                        <Button
                            @click="generateAI('teori_pendukung')"
                            variant="outline"
                            size="sm"
                            :disabled="isFieldGenerating('teori_pendukung') || !hasSourceFile"
                            class="flex items-center gap-2"
                        >
                            <Loader2 v-if="isFieldGenerating('teori_pendukung')" class="h-4 w-4 animate-spin" />
                            <Sparkles v-else class="h-4 w-4" />
                            Generate AI
                        </Button>
                    </div>
                    <Textarea
                        id="teori-pendukung"
                        :model-value="formData.teori_pendukung"
                        @update:model-value="updateField('teori_pendukung', $event)"
                        :placeholder="getFieldPlaceholder('teori_pendukung')"
                        :disabled="disabled"
                        :rows="4"
                        class="resize-none"
                    />
                </div>

                <!-- Penelitian Terdahulu -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="penelitian-terdahulu" class="text-sm font-medium">
                            {{ getFieldLabel('penelitian_terdahulu') }}
                        </Label>
                        <Button
                            @click="generateAI('penelitian_terdahulu')"
                            variant="outline"
                            size="sm"
                            :disabled="isFieldGenerating('penelitian_terdahulu') || !hasSourceFile"
                            class="flex items-center gap-2"
                        >
                            <Loader2 v-if="isFieldGenerating('penelitian_terdahulu')" class="h-4 w-4 animate-spin" />
                            <Sparkles v-else class="h-4 w-4" />
                            Generate AI
                        </Button>
                    </div>
                    <Textarea
                        id="penelitian-terdahulu"
                        :model-value="formData.penelitian_terdahulu"
                        @update:model-value="updateField('penelitian_terdahulu', $event)"
                        :placeholder="getFieldPlaceholder('penelitian_terdahulu')"
                        :disabled="disabled"
                        :rows="5"
                        class="resize-none"
                    />
                </div>

                <!-- Gap Penelitian -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="gap-penelitian" class="text-sm font-medium">
                            {{ getFieldLabel('gap_penelitian') }}
                        </Label>
                        <Button
                            @click="generateAI('gap_penelitian')"
                            variant="outline"
                            size="sm"
                            :disabled="isFieldGenerating('gap_penelitian') || !hasSourceFile"
                            class="flex items-center gap-2"
                        >
                            <Loader2 v-if="isFieldGenerating('gap_penelitian')" class="h-4 w-4 animate-spin" />
                            <Sparkles v-else class="h-4 w-4" />
                            Generate AI
                        </Button>
                    </div>
                    <Textarea
                        id="gap-penelitian"
                        :model-value="formData.gap_penelitian"
                        @update:model-value="updateField('gap_penelitian', $event)"
                        :placeholder="getFieldPlaceholder('gap_penelitian')"
                        :disabled="disabled"
                        :rows="3"
                        class="resize-none"
                    />
                </div>

                <!-- Kerangka Teori -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="kerangka-teori" class="text-sm font-medium">
                            {{ getFieldLabel('kerangka_teori') }}
                        </Label>
                        <Button
                            @click="generateAI('kerangka_teori')"
                            variant="outline"
                            size="sm"
                            :disabled="isFieldGenerating('kerangka_teori') || !hasSourceFile"
                            class="flex items-center gap-2"
                        >
                            <Loader2 v-if="isFieldGenerating('kerangka_teori')" class="h-4 w-4 animate-spin" />
                            <Sparkles v-else class="h-4 w-4" />
                            Generate AI
                        </Button>
                    </div>
                    <Textarea
                        id="kerangka-teori"
                        :model-value="formData.kerangka_teori"
                        @update:model-value="updateField('kerangka_teori', $event)"
                        :placeholder="getFieldPlaceholder('kerangka_teori')"
                        :disabled="disabled"
                        :rows="4"
                        class="resize-none"
                    />
                </div>

                <!-- Hipotesis -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="hipotesis" class="text-sm font-medium">
                            {{ getFieldLabel('hipotesis') }}
                        </Label>
                        <Button
                            @click="generateAI('hipotesis')"
                            variant="outline"
                            size="sm"
                            :disabled="isFieldGenerating('hipotesis') || !hasSourceFile"
                            class="flex items-center gap-2"
                        >
                            <Loader2 v-if="isFieldGenerating('hipotesis')" class="h-4 w-4 animate-spin" />
                            <Sparkles v-else class="h-4 w-4" />
                            Generate AI
                        </Button>
                    </div>
                    <Textarea
                        id="hipotesis"
                        :model-value="formData.hipotesis"
                        @update:model-value="updateField('hipotesis', $event)"
                        :placeholder="getFieldPlaceholder('hipotesis')"
                        :disabled="disabled"
                        :rows="3"
                        class="resize-none"
                    />
                </div>

                <!-- Kata Kunci -->
                <div class="space-y-2">
                    <Label class="text-sm font-medium">
                        {{ getFieldLabel('kata_kunci') }}
                    </Label>

                    <!-- Add Keyword Input -->
                    <div class="flex gap-2">
                        <Input
                            v-model="newKeyword"
                            :placeholder="getFieldPlaceholder('kata_kunci')"
                            :disabled="disabled"
                            @keyup.enter="addKeyword"
                            class="flex-1"
                        />
                        <Button
                            @click="addKeyword"
                            variant="outline"
                            size="sm"
                            :disabled="disabled || !newKeyword.trim()"
                            class="flex items-center gap-2"
                        >
                            <Plus class="h-4 w-4" />
                            Tambah
                        </Button>
                    </div>

                    <!-- Keywords List -->
                    <div v-if="formData.kata_kunci.length > 0" class="flex flex-wrap gap-2 mt-3">
                        <div
                            v-for="(keyword, index) in formData.kata_kunci"
                            :key="index"
                            class="flex items-center gap-2 px-3 py-1 bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 rounded-full text-sm"
                        >
                            <span>{{ keyword }}</span>
                            <Button
                                @click="removeKeyword(index)"
                                variant="ghost"
                                size="sm"
                                :disabled="disabled"
                                class="h-4 w-4 p-0 hover:bg-blue-200 dark:hover:bg-blue-800"
                            >
                                <Trash2 class="h-3 w-3" />
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
