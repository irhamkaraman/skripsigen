<script setup lang="ts">
    import HomeHeader from '@/components/HomeHeader.vue';
    import NavFooter from '@/components/NavFooter.vue';
    import AppShell from '@/components/AppShell.vue';
    import type { NavItem } from '@/types';
    import { Instagram, GalleryVertical } from 'lucide-vue-next';

    interface Props {
        showFooter?: boolean;
        user?: {
            id: number;
            name: string;
            email: string;
        } | null;
    }

    const props = withDefaults(defineProps<Props>(), {
        showFooter: true,
        user: null
    });

    // Footer navigation items
    const footerNavItems: NavItem[] = [
        {
            title: 'Portfolio',
            href: 'https://irhamkaraman.my.id',
            icon: GalleryVertical,
        },
        {
            title: 'Instagram',
            href: 'https://instagram.com/irhamkaraman',
            icon: Instagram,
        },
    ];
</script>

<template>
    <AppShell class="flex-col min-h-screen">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0" style="z-index: 0;">
            <!-- Blob 1 - Top Left -->
            <div
                class="absolute -top-40 -left-40 w-80 h-80 bg-gradient-to-br from-blue-400/30 to-purple-500/30 dark:from-blue-600/20 dark:to-purple-700/20 rounded-full blur-3xl animate-pulse">
            </div>

            <!-- Blob 2 - Top Right -->
            <div class="absolute -top-20 -right-32 w-96 h-96 bg-gradient-to-bl from-purple-400/25 to-pink-500/25 dark:from-purple-600/15 dark:to-pink-700/15 rounded-full blur-3xl animate-bounce"
                style="animation-duration: 6s;"></div>

            <!-- Blob 3 - Bottom Left -->
            <div class="absolute -bottom-32 -left-20 w-72 h-72 bg-gradient-to-tr from-green-400/30 to-teal-500/30 dark:from-green-600/20 dark:to-teal-700/20 rounded-full blur-3xl animate-pulse"
                style="animation-delay: 2s;"></div>

            <!-- Blob 4 - Center Right -->
            <div class="absolute top-1/2 -right-20 w-64 h-64 bg-gradient-to-l from-orange-400/25 to-red-500/25 dark:from-orange-600/15 dark:to-red-700/15 rounded-full blur-3xl animate-bounce"
                style="animation-duration: 8s; animation-delay: 1s;"></div>

            <!-- Blob 5 - Center -->
            <div class="absolute top-1/3 left-1/2 transform -translate-x-1/2 w-56 h-56 bg-gradient-to-br from-indigo-400/20 to-blue-500/20 dark:from-indigo-600/10 dark:to-blue-700/10 rounded-full blur-3xl animate-pulse"
                style="animation-delay: 3s;"></div>
        </div>

        <!-- Header/Navbar -->
        <HomeHeader :user="props.user" class="relative" style="z-index: 10;" />

        <!-- Main Content -->
        <main class="flex-1 relative" style="z-index: 10;">
            <slot />
        </main>

        <!-- Footer -->
        <footer v-if="showFooter" class="border-t border-sidebar-border/70 bg-background relative" style="z-index: 10;">
            <div class="mx-auto max-w-7xl px-4 py-8">
                <div class="flex flex-col items-center justify-between space-y-4 md:flex-row md:space-y-0">
                    <div class="text-sm text-muted-foreground">
                        © {{ new Date().getFullYear() }} SkripsiGen. All rights reserved.
                    </div>
                    <NavFooter :items="footerNavItems" class="flex-row" />
                </div>
            </div>
        </footer>
    </AppShell>
</template>
