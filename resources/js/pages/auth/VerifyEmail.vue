<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <AuthLayout title="Verifikasi Email" description="Verifikasi email anda dengan mengklik link yang kami kirimkan ke email anda.">
        <Head title="Verifikasi Email" />

        <div v-if="status === 'verification-link-sent'" class="mb-4 text-center text-sm font-medium text-green-600">
            Link verifikasi baru telah dikirimkan ke email address yang Anda berikan selama pendaftaran.
        </div>

        <Form method="post" :action="route('verification.send')" class="space-y-6 text-center" v-slot="{ processing }">
            <Button :disabled="processing" variant="secondary">
                <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin" />
                Kirim Ulang Link Verifikasi
            </Button>

            <TextLink :href="route('logout')" method="post" as="button" class="mx-auto block text-sm"> Keluar </TextLink>
        </Form>
    </AuthLayout>
</template>
