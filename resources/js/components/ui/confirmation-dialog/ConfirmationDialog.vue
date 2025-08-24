<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { AlertTriangle } from 'lucide-vue-next';

interface Props {
    open: boolean;
    title?: string;
    message: string;
    confirmText?: string;
    cancelText?: string;
    variant?: 'default' | 'destructive';
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Konfirmasi',
    confirmText: 'Ya',
    cancelText: 'Batal',
    variant: 'default'
});

const emit = defineEmits<{
    confirm: [];
    cancel: [];
    'update:open': [value: boolean];
}>();

const handleConfirm = () => {
    emit('confirm');
    emit('update:open', false);
};

const handleCancel = () => {
    emit('cancel');
    emit('update:open', false);
};
</script>

<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <AlertTriangle 
                        v-if="variant === 'destructive'" 
                        class="h-5 w-5 text-red-500" 
                    />
                    {{ title }}
                </DialogTitle>
                <DialogDescription class="text-left">
                    {{ message }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="flex gap-2 sm:gap-2">
                <Button 
                    variant="outline" 
                    @click="handleCancel"
                    class="flex-1"
                >
                    {{ cancelText }}
                </Button>
                <Button 
                    :variant="variant === 'destructive' ? 'destructive' : 'default'"
                    @click="handleConfirm"
                    class="flex-1"
                >
                    {{ confirmText }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>