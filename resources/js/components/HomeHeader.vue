<script setup lang="ts">
    import SkripsiGenLogo from '@/components/SkripsiGenLogo.vue';
    import { Button } from '@/components/ui/button';
    import { NavigationMenu, NavigationMenuItem, NavigationMenuList, navigationMenuTriggerStyle } from '@/components/ui/navigation-menu';
    import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
    import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
    import type { NavItem } from '@/types';
    import { Link } from '@inertiajs/vue3';
    import { Menu, LogIn, UserPlus, Moon, Sun, LayoutDashboard } from 'lucide-vue-next';

    // Props untuk menerima data user dari parent component
    interface Props {
        user?: {
            id: number;
            name: string;
            email: string;
        } | null;
    }

    const props = withDefaults(defineProps<Props>(), {
        user: null
    });

    const mainNavItems: NavItem[] = [
        {
            title: 'Beranda',
            href: '/',
            icon: undefined,
        },
        {
            title: 'Tentang',
            href: '/about',
            icon: undefined,
        },
    ];

    // Theme toggle functionality
    import { ref, onMounted } from 'vue';

    const isDark = ref(false);

    const toggleTheme = () => {
        isDark.value = !isDark.value;
        if (isDark.value) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        }
    };

    onMounted(() => {
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
            isDark.value = true;
            document.documentElement.classList.add('dark');
        }
    });

    const authItems: NavItem[] = [
        {
            title: 'Masuk',
            href: '/login',
            icon: LogIn,
        },
        {
            title: 'Daftar',
            href: '/register',
            icon: UserPlus,
        },
    ];

    const dashboardItem: NavItem = {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutDashboard,
    };
</script>

<template>
    <div>
        <div class="border-b border-sidebar-border/80">
            <div class="mx-auto flex h-16 items-center px-4 md:max-w-7xl">
                <!-- Mobile Menu -->
                <div class="lg:hidden">
                    <Sheet>
                        <SheetTrigger :as-child="true">
                            <Button variant="ghost" size="icon" class="mr-2 h-9 w-9">
                                <Menu class="h-5 w-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="left" class="w-[300px] p-6">
                            <SheetTitle class="sr-only">Navigation Menu</SheetTitle>
                            <SheetHeader class="flex justify-start text-left">
                                <SkripsiGenLogo :height="24" class="text-blue-600 dark:text-white" />
                            </SheetHeader>
                            <div class="flex h-full flex-1 flex-col justify-between space-y-4 py-6">
                                <nav class="-mx-3 space-y-1">
                                    <Link v-for="item in mainNavItems" :key="item.title" :href="item.href"
                                        class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                                    <component v-if="item.icon" :is="item.icon" class="h-5 w-5" />
                                    {{ item.title }}
                                    </Link>

                                    <!-- Auth Links for Mobile -->
                                    <div class="border-t pt-4 mt-4">
                                        <!-- Show Dashboard if user is logged in -->
                                        <template v-if="props.user">
                                            <Link :href="dashboardItem.href"
                                                class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                                                <component v-if="dashboardItem.icon" :is="dashboardItem.icon" class="h-5 w-5" />
                                                {{ dashboardItem.title }}
                                            </Link>
                                        </template>
                                        <!-- Show Login/Register if user is not logged in -->
                                        <template v-else>
                                            <Link v-for="item in authItems" :key="item.title" :href="item.href"
                                                class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                                                <component v-if="item.icon" :is="item.icon" class="h-5 w-5" />
                                                {{ item.title }}
                                            </Link>
                                        </template>
                                    </div>
                                </nav>
                                <div class="flex flex-col space-y-4">
                                    <Button @click="toggleTheme" variant="ghost"
                                        class="flex items-center justify-start gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                                        <Sun v-if="isDark" class="h-5 w-5" />
                                        <Moon v-else class="h-5 w-5" />
                                        <span>{{ isDark ? 'Mode Terang' : 'Mode Gelap' }}</span>
                                    </Button>
                                </div>
                            </div>
                        </SheetContent>
                    </Sheet>
                </div>

                <Link :href="route('home')" class="flex items-center gap-x-2">
                <SkripsiGenLogo :height="20" class="text-blue-600 dark:text-blue-400" />
                </Link>

                <!-- Desktop Menu -->
                <div class="hidden h-full lg:flex lg:flex-1">
                    <NavigationMenu class="ml-10 flex h-full items-stretch">
                        <NavigationMenuList class="flex h-full items-stretch space-x-2">
                            <NavigationMenuItem v-for="(item, index) in mainNavItems" :key="index"
                                class="relative flex h-full items-center">
                                <Link :class="[navigationMenuTriggerStyle(), 'h-9 cursor-pointer px-3']"
                                    :href="item.href">
                                <component v-if="item.icon" :is="item.icon" class="mr-2 h-4 w-4" />
                                {{ item.title }}
                                </Link>
                            </NavigationMenuItem>
                        </NavigationMenuList>
                    </NavigationMenu>
                </div>

                <div class="ml-auto flex items-center space-x-2">
                    <!-- Theme Toggle -->
                    <TooltipProvider :delay-duration="0">
                        <Tooltip>
                            <TooltipTrigger>
                                <Button @click="toggleTheme" variant="ghost" size="icon" class="h-9 w-9">
                                    <Sun v-if="isDark" class="h-4 w-4" />
                                    <Moon v-else class="h-4 w-4" />
                                    <span class="sr-only">Toggle theme</span>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                <p>{{ isDark ? 'Mode Terang' : 'Mode Gelap' }}</p>
                            </TooltipContent>
                        </Tooltip>
                    </TooltipProvider>

                    <!-- Auth Buttons for Desktop -->
                    <div class="hidden lg:flex items-center space-x-2 ml-4">
                        <!-- Show Dashboard if user is logged in -->
                        <template v-if="props.user">
                            <Link :href="route('dashboard')">
                                <Button size="sm">
                                    <LayoutDashboard class="mr-2 h-4 w-4" />
                                    Dashboard
                                </Button>
                            </Link>
                        </template>
                        <!-- Show Login/Register if user is not logged in -->
                        <template v-else>
                            <Link :href="route('login')">
                                <Button variant="ghost" size="sm">
                                    <LogIn class="mr-2 h-4 w-4" />
                                    Masuk
                                </Button>
                            </Link>
                            <Link :href="route('register')">
                                <Button size="sm">
                                    <UserPlus class="mr-2 h-4 w-4" />
                                    Daftar
                                </Button>
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
