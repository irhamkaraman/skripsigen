<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import AlertContainer from '@/components/ui/alert/AlertContainer.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
    </AppLayout>
    <AlertContainer />
</template>
