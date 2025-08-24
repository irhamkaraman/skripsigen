<script setup lang="ts">
    import { Head } from '@inertiajs/vue3';
    import HomeLayout from '@/layouts/home/HomeLayout.vue';

    interface Props {
        auth: {
            user: any;
        };
    }

    defineProps<Props>();

    const technologies = [
        {
            name: 'Laravel 12',
            description: 'Framework PHP yang powerful untuk backend development',
            color: 'from-red-500 to-orange-500'
        },
        {
            name: 'Vue.js',
            description: 'Progressive JavaScript framework untuk frontend',
            color: 'from-green-500 to-emerald-500'
        },
        {
            name: 'Inertia.js',
            description: 'Modern monolith untuk membangun SPA tanpa API',
            color: 'from-purple-500 to-indigo-500'
        },
        {
            name: 'IBM Granite AI',
            description: 'AI Replicate dari IBM Granite untuk code generation',
            color: 'from-blue-500 to-cyan-500'
        }
    ];
</script>

<template>

    <Head title="Tentang SkripsiGen" />

    <HomeLayout :user="auth.user">
        <div class="min-h-screen backdrop-blur-sm">
            <!-- Hero Section -->
            <section class="relative py-20 px-6">
                <div class="max-w-4xl mx-auto text-center">
                    <div class="mb-8">
                        <h1
                            class="text-4xl md:text-6xl font-bold bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-600 bg-clip-text text-transparent mb-6 py-4">
                            Tentang SkripsiGen
                        </h1>
                        <div class="w-24 h-1 bg-gradient-to-r from-blue-500 to-purple-500 mx-auto rounded-full"></div>
                    </div>

                    <p class="text-xl md:text-2xl text-gray-700 dark:text-gray-200 max-w-3xl mx-auto leading-relaxed">
                        Platform AI-powered untuk membantu mahasiswa dalam penulisan skripsi dengan teknologi terdepan
                    </p>
                </div>
            </section>

            <!-- Developer Section -->
            <section class="py-16 px-6">
                <div class="max-w-6xl mx-auto">
                    <div
                        class="backdrop-blur-lg bg-white/10 dark:bg-gray-900/20 rounded-3xl border border-white/20 dark:border-gray-700/30 shadow-2xl p-8 md:p-12">
                        <div class="text-center mb-12">
                            <h2
                                class="text-3xl md:text-4xl font-bold bg-gradient-to-r from-blue-400 via-purple-500 to-indigo-600 bg-clip-text text-transparent mb-4">
                                Developer
                            </h2>
                            <div
                                class="w-20 h-1 bg-gradient-to-r from-blue-400 to-purple-500 mx-auto rounded-full shadow-lg">
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-12 items-stretch">
                            <!-- Developer Info -->
                            <div class="flex flex-col">
                                <div class="relative group h-full">
                                    <div
                                        class="relative backdrop-blur-md bg-white/20 dark:bg-black/30 rounded-3xl p-8 border border-white/30 dark:border-gray-600/30 h-full flex flex-col hover:shadow-xl transition-all duration-300">
                                        <h3
                                            class="text-2xl md:text-3xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent mb-4">
                                            Lazuardi Irham Karaman
                                        </h3>
                                        <div class="space-y-3 text-gray-700 dark:text-gray-200 flex-grow">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                                                <p class="font-medium">Universitas Muhammadiyah Ponorogo</p>
                                            </div>
                                            <div class="flex items-center space-x-3">
                                                <div class="w-2 h-2 bg-purple-500 rounded-full"></div>
                                                <p class="font-medium">Fakultas Teknik</p>
                                            </div>
                                            <div class="flex items-center space-x-3">
                                                <div class="w-2 h-2 bg-indigo-500 rounded-full"></div>
                                                <p class="font-medium">Program Studi Teknik Informatika</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Project Info -->
                            <div class="flex flex-col">
                                <div
                                    class="backdrop-blur-md bg-gradient-to-br from-blue-50/30 to-purple-50/30 dark:from-blue-900/20 dark:to-purple-900/20 rounded-3xl p-8 border border-white/30 dark:border-gray-600/30 hover:shadow-xl transition-all duration-300 h-full flex flex-col">
                                    <h4
                                        class="text-xl md:text-2xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent mb-6">
                                        Latar Belakang Project
                                    </h4>
                                    <div class="space-y-5 text-gray-700 dark:text-gray-200 flex-grow">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-2 h-2 bg-blue-500 rounded-full"></div>

                                            <p class="leading-relaxed">Hasil mengikuti pelatihan <span
                                                    class="font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">Code
                                                    Generation and Optimization</span> bersama IBM Granite</p>
                                        </div>
                                        <div class="flex items-center space-x-4">
                                            <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                                            <p class="leading-relaxed">SkripsiGen adalah <span
                                                    class="font-bold bg-gradient-to-r from-purple-600 to-indigo-600 bg-clip-text text-transparent">Project
                                                    Capstone</span> yang dibuat secara mandiri</p>
                                        </div>
                                        <div class="flex items-center space-x-4">
                                            <div class="w-2 h-2 bg-blue-500 rounded-full"></div>

                                            <p class="leading-relaxed">Bertujuan membantu mahasiswa dalam penulisan
                                                skripsi dengan teknologi AI</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Technologies Section -->
            <section class="py-16 px-6">
                <div class="max-w-6xl mx-auto">
                    <div class="text-center mb-12">
                        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-4">
                            Teknologi yang Digunakan
                        </h2>
                        <div class="w-16 h-1 bg-gradient-to-r from-blue-500 to-purple-500 mx-auto rounded-full mb-6">
                        </div>
                        <p class="text-lg text-gray-600 dark:text-gray-300 max-w-2xl mx-auto">
                            SkripsiGen dibangun dengan teknologi modern dan terdepan untuk memberikan pengalaman terbaik
                        </p>
                    </div>

                    <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div v-for="tech in technologies" :key="tech.name"
                            class="group bg-white dark:bg-black rounded-2xl p-6 shadow-lg hover:shadow-2xl transition-all duration-300 border border-gray-100 dark:border-gray-700 hover:scale-105">
                            <div class="text-center">
                                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">
                                    {{ tech.name }}
                                </h3>
                                <p class="text-gray-600 dark:text-gray-300 text-sm leading-relaxed">
                                    {{ tech.description }}
                                </p>
                                <div class="mt-4 h-1 rounded-full bg-gradient-to-r transition-all duration-300 group-hover:h-2"
                                    :class="tech.color"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Mission Section -->
            <section class="py-16 px-6">
                <div class="max-w-4xl mx-auto text-center">
                    <div class="bg-gradient-to-r from-blue-500 to-purple-500 rounded-3xl p-1">
                        <div class="bg-white dark:bg-black rounded-3xl p-8 md:p-12">
                            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-6">
                                Misi SkripsiGen
                            </h2>
                            <p class="text-lg md:text-xl text-gray-600 dark:text-gray-300 leading-relaxed mb-8">
                                Membantu mahasiswa Indonesia dalam menyelesaikan skripsi dengan lebih efisien dan
                                berkualitas
                                melalui teknologi AI yang canggih dan user-friendly.
                            </p>
                            <div class="flex flex-wrap justify-center gap-4">
                                <span
                                    class="bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 px-4 py-2 rounded-full text-sm font-medium">
                                    Efisiensi
                                </span>
                                <span
                                    class="bg-purple-100 dark:bg-purple-900 text-purple-800 dark:text-purple-200 px-4 py-2 rounded-full text-sm font-medium">
                                    Kualitas
                                </span>
                                <span
                                    class="bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200 px-4 py-2 rounded-full text-sm font-medium">
                                    Inovasi
                                </span>
                                <span
                                    class="bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200 px-4 py-2 rounded-full text-sm font-medium">
                                    Kolaborasi
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </HomeLayout>
</template>
