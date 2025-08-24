<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
</script>

<template>
    <AuthLayout title="Konfirmasi Kata Sandi" description="Ini adalah area yang aman dari aplikasi. Silakan konfirmasikan kata sandi Anda sebelum melanjutkan.">
        <Head title="Confirm password" />

        <Form method="post" :action="route('password.confirm')" reset-on-success v-slot="{ errors, processing }">
            <div class="space-y-6">
                <div class="grid gap-2">
                    <Label htmlFor="password">Kata Sandi</Label>
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        class="block w-full mt-1"
                        required
                        autocomplete="current-password"
                        autofocus
                    />

                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center">
                    <Button class="w-full" :disabled="processing">
                        <LoaderCircle v-if="processing" class="w-4 h-4 animate-spin" />
                        Konfirmasi Kata Sandi
                    </Button>
                </div>
            </div>
        </Form>
    </AuthLayout>
</template>
