<script setup lang="ts">
    import NavFooter from '@/components/NavFooter.vue';
    import NavMain from '@/components/NavMain.vue';
    import NavUser from '@/components/NavUser.vue';
    import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu } from '@/components/ui/sidebar';
    import { type NavItem } from '@/types';
    import { Link } from '@inertiajs/vue3';
    import { Instagram, User, LayoutGrid, Settings, FileText, BookOpen } from 'lucide-vue-next';
    import SkripsiGenLogo from './SkripsiGenLogo.vue';

    const dashboardNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
            icon: LayoutGrid,
        },
        {
            title: 'File Skripsi',
            href: '/skripsi-list',
            icon: FileText,
        },
    ];

    const skripsiNavItems: NavItem[] = [
        {
            title: 'Bab 2 - Tinjauan Pustaka',
            href: '/bab2',
            icon: BookOpen,
        },
    ];

    const configNavItems: NavItem[] = [
        {
            title: 'Konfigurasi Model',
            href: '/model-config',
            icon: Settings,
        },
    ];

    const footerNavItems: NavItem[] = [
        {
            title: 'Kunjungi Portfolio',
            href: 'https://irhamkaraman.my.id/',
            icon: User,
        },
        {
            title: 'Ikuti Instagram Kami',
            href: 'https://www.instagram.com/irhamkaraman/',
            icon: Instagram,
        },
    ];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <Link :href="route('dashboard')">
                <SkripsiGenLogo :height="30" class="p-1 my-5" />
                </Link>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="dashboardNavItems" />
            <NavMain :items="skripsiNavItems" group-label="Lanjutan Skripsi" />
            <NavMain :items="configNavItems" group-label="Konfigurasi Model" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
