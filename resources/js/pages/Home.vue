<script setup lang="ts">
    import HomeLayout from '@/layouts/home/HomeLayout.vue';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
    import { Head, Link } from '@inertiajs/vue3';
    import { Brain, FileText, Zap, Users, Clock, Award } from 'lucide-vue-next';

    interface Props {
        auth: {
            user: any;
        };
    }

    defineProps<Props>();
</script>

<template>

    <Head title="SkripsiGen - Generator Skripsi AI" />

    <HomeLayout :user="auth.user">

        <!-- Hero Section -->
        <section class="relative min-h-screen flex items-center justify-center overflow-hidden">
            <!-- Content -->
            <div class="relative my-20 md:my-30 mx-auto max-w-7xl px-4">
                <div class="text-center space-y-8">
                    <!-- Main Heading dengan Gradient Text -->
                    <h1 class="text-5xl md:text-6xl font-black text-center leading-tight drop-shadow-2xl">
                        <span
                            class="bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-600 dark:from-blue-400 dark:via-purple-400 dark:to-indigo-400 bg-clip-text text-transparent">
                            Buat Skripsimu
                        </span>
                        <span class="text-gray-900 dark:text-white">
                            dengan
                        </span>
                        <span
                            class="bg-gradient-to-r from-orange-500 via-red-500 to-pink-500 dark:from-orange-400 dark:via-red-400 dark:to-pink-400 bg-clip-text text-transparent">
                            Cepat
                        </span>
                        <br>
                        <span class="text-gray-900 dark:text-white">
                            dalam
                        </span>
                        <span
                            class="bg-gradient-to-r from-green-500 via-emerald-500 to-teal-500 dark:from-green-400 dark:via-emerald-400 dark:to-teal-400 bg-clip-text text-transparent">
                            1 Menit
                        </span>
                    </h1>

                    <!-- Subtitle -->
                    <p
                        class="text-xl md:text-2xl text-gray-700 dark:text-gray-200 max-w-4xl mx-auto leading-relaxed ">
                        Platform AI revolusioner yang menghasilkan skripsi berkualitas tinggi tanpa ribet.
                        <span class="font-semibold text-blue-600 dark:text-blue-400">Cukup masukkan topik</span>,
                        biarkan teknologi AI terdepan bekerja untuk Anda.
                    </p>

                    <!-- CTA Button -->
                    <div class="flex flex-col sm:flex-row justify-center gap-4 pt-8">
                        <Link :href="route('register')">
                        <Button size="lg"
                            class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold px-12 py-6 text-xl rounded-full shadow-2xl hover:shadow-blue-500/25 transform hover:scale-105 transition-all duration-300 backdrop-blur-sm border border-white/20">
                            <Zap class="mr-3 h-6 w-6" />
                            Coba Sekarang - Gratis!
                        </Button>
                        </Link>
                    </div>

                    <!-- Trust Indicators -->
                    <div class="pt-12">
                        <p
                            class="text-sm text-gray-600 dark:text-gray-300 mb-6 backdrop-blur-sm bg-white/20 dark:bg-black/20 rounded-full px-6 py-2 inline-block border border-white/30 dark:border-gray-700/30">
                            Platform ini didukung oleh Hacktiv8 dan IBM Skill Build</p>
                        <div class="flex flex-wrap justify-center items-center gap-8 text-gray-600 dark:text-gray-400">
                            <div
                                class="flex items-center gap-2 backdrop-blur-sm bg-white/20 dark:bg-black/20 px-4 py-2 rounded-full border border-white/30 dark:border-gray-700/30">
                                <div
                                    class="w-2 h-2 bg-green-500 rounded-full animate-pulse shadow-lg shadow-green-500/50">
                                </div>
                                <span class="text-sm font-medium">100+ Skripsi Dihasilkan</span>
                            </div>
                            <div
                                class="flex items-center gap-2 backdrop-blur-sm bg-white/20 dark:bg-black/20 px-4 py-2 rounded-full border border-white/30 dark:border-gray-700/30">
                                <div
                                    class="w-2 h-2 bg-blue-500 rounded-full animate-pulse shadow-lg shadow-blue-500/50">
                                </div>
                                <span class="text-sm font-medium">95% Tingkat Kepuasan</span>
                            </div>
                            <div
                                class="flex items-center gap-2 backdrop-blur-sm bg-white/20 dark:bg-black/20 px-4 py-2 rounded-full border border-white/30 dark:border-gray-700/30">
                                <div
                                    class="w-2 h-2 bg-purple-500 rounded-full animate-pulse shadow-lg shadow-purple-500/50">
                                </div>
                                <span class="text-sm font-medium">24/7 AI Tersedia</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="py-20 my-20">
            <div class="mx-auto max-w-7xl px-4">
                <div class="text-center mb-16">
                    <h2 class="mb-4 text-3xl font-bold text-gray-900 dark:text-white sm:text-4xl">
                        Mengapa Memilih SkripsiGen?
                    </h2>
                    <p class="mx-auto max-w-3xl text-xl text-gray-600 dark:text-gray-300">
                        Teknologi AI terdepan yang dirancang khusus untuk membantu mahasiswa menyelesaikan skripsi
                        dengan mudah dan cepat.
                    </p>
                </div>

                <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    <Card class="border-0 shadow-lg hover:shadow-xl transition-shadow duration-300">
                        <CardHeader class="text-center pb-4">
                            <div
                                class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900">
                                <Brain class="h-8 w-8 text-blue-600 dark:text-blue-400" />
                            </div>
                            <CardTitle class="text-xl">AI Tanpa Prompting</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-center">
                                Tidak perlu memikirkan prompt yang rumit. Cukup masukkan topik dan biarkan AI
                                menghasilkan skripsi lengkap untuk Anda.
                            </CardDescription>
                        </CardContent>
                    </Card>

                    <Card class="border-0 shadow-lg hover:shadow-xl transition-shadow duration-300">
                        <CardHeader class="text-center pb-4">
                            <div
                                class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 dark:bg-green-900">
                                <Clock class="h-8 w-8 text-green-600 dark:text-green-400" />
                            </div>
                            <CardTitle class="text-xl">Hemat Waktu</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-center">
                                Proses yang biasanya memakan waktu berbulan-bulan, kini dapat diselesaikan dalam
                                hitungan jam dengan kualitas terjamin.
                            </CardDescription>
                        </CardContent>
                    </Card>

                    <Card class="border-0 shadow-lg hover:shadow-xl transition-shadow duration-300">
                        <CardHeader class="text-center pb-4">
                            <div
                                class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-purple-100 dark:bg-purple-900">
                                <Award class="h-8 w-8 text-purple-600 dark:text-purple-400" />
                            </div>
                            <CardTitle class="text-xl">Kualitas Akademik</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-center">
                                Dilatih dengan data skripsi berkualitas tinggi untuk menghasilkan karya tulis yang
                                memenuhi standar akademik.
                            </CardDescription>
                        </CardContent>
                    </Card>

                    <Card class="border-0 shadow-lg hover:shadow-xl transition-shadow duration-300">
                        <CardHeader class="text-center pb-4">
                            <div
                                class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-orange-100 dark:bg-orange-900">
                                <FileText class="h-8 w-8 text-orange-600 dark:text-orange-400" />
                            </div>
                            <CardTitle class="text-xl">Format Lengkap</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-center">
                                Menghasilkan skripsi dengan format lengkap: abstrak, pendahuluan, tinjauan pustaka,
                                metodologi, hasil, dan kesimpulan.
                            </CardDescription>
                        </CardContent>
                    </Card>

                    <Card class="border-0 shadow-lg hover:shadow-xl transition-shadow duration-300">
                        <CardHeader class="text-center pb-4">
                            <div
                                class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-red-100 dark:bg-red-900">
                                <Users class="h-8 w-8 text-red-600 dark:text-red-400" />
                            </div>
                            <CardTitle class="text-xl">Multi Disiplin</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-center">
                                Mendukung berbagai bidang studi: Teknik, Ekonomi, Sosial, Kesehatan, Pendidikan, dan
                                masih banyak lagi.
                            </CardDescription>
                        </CardContent>
                    </Card>

                    <Card class="border-0 shadow-lg hover:shadow-xl transition-shadow duration-300">
                        <CardHeader class="text-center pb-4">
                            <div
                                class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900">
                                <Zap class="h-8 w-8 text-indigo-600 dark:text-indigo-400" />
                            </div>
                            <CardTitle class="text-xl">Mudah Digunakan</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-center">
                                Interface yang intuitif dan user-friendly. Tidak memerlukan keahlian teknis khusus untuk
                                menggunakannya.
                            </CardDescription>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section class="py-20 my-20">
            <div class="mx-auto max-w-7xl px-4">
                <div class="text-center mb-16">
                    <h2 class="mb-4 text-3xl font-bold text-gray-900 dark:text-white sm:text-4xl">
                        Cara Kerja SkripsiGen
                    </h2>
                    <p class="mx-auto max-w-2xl text-xl text-gray-600 dark:text-gray-300">
                        Proses sederhana dalam 3 langkah untuk menghasilkan skripsi berkualitas tinggi.
                    </p>
                </div>

                <div class="grid gap-12 md:grid-cols-3">
                    <div class="text-center">
                        <div
                            class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-r from-blue-500 to-purple-600 text-white text-2xl font-bold">
                            1
                        </div>
                        <h3 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">
                            Masukkan Topik
                        </h3>
                        <p class="text-gray-600 dark:text-gray-300">
                            Cukup masukkan topik skripsi Anda, bidang studi, dan beberapa detail tambahan yang
                            diperlukan.
                        </p>
                    </div>

                    <div class="text-center">
                        <div
                            class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-r from-purple-500 to-pink-600 text-white text-2xl font-bold">
                            2
                        </div>
                        <h3 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">
                            AI Bekerja
                        </h3>
                        <p class="text-gray-600 dark:text-gray-300">
                            AI kami akan menganalisis topik dan menghasilkan skripsi lengkap dengan struktur yang sesuai
                            standar akademik.
                        </p>
                    </div>

                    <div class="text-center">
                        <div
                            class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-r from-pink-500 to-red-600 text-white text-2xl font-bold">
                            3
                        </div>
                        <h3 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">
                            Download & Edit
                        </h3>
                        <p class="text-gray-600 dark:text-gray-300">
                            Download hasil skripsi dalam format yang Anda inginkan dan lakukan editing sesuai kebutuhan.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section
            class="relative overflow-hidden bg-gradient-to-br from-blue-600 via-purple-600 to-indigo-700 dark:from-blue-900 dark:via-purple-900 dark:to-indigo-900 py-24">
            <!-- Background Pattern -->
            <div class="absolute inset-0 bg-black/10 dark:bg-black/20"></div>
            <div
                class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent dark:from-black/40 dark:to-transparent">
            </div>

            <!-- Floating Elements -->
            <div
                class="absolute top-10 left-10 w-20 h-20 bg-white/10 dark:bg-white/5 rounded-full blur-xl animate-pulse">
            </div>
            <div
                class="absolute bottom-10 right-10 w-32 h-32 bg-white/10 dark:bg-white/5 rounded-full blur-xl animate-pulse delay-1000">
            </div>
            <div
                class="absolute top-1/2 left-1/4 w-16 h-16 bg-white/10 dark:bg-white/5 rounded-full blur-xl animate-pulse delay-500">
            </div>

            <div class="relative mx-auto max-w-5xl px-6 text-center">
                <!-- Main Heading -->
                <div class="mb-8">
                    <h2 class="mb-4 text-4xl font-black sm:text-5xl lg:text-6xl text-white drop-shadow-lg">
                        Siap Menyelesaikan
                        <span
                            class="block bg-gradient-to-r from-yellow-300 to-orange-300 bg-clip-text text-transparent">
                            Skripsi Anda?
                        </span>
                    </h2>
                    <div class="mx-auto w-24 h-1 bg-gradient-to-r from-yellow-300 to-orange-300 rounded-full"></div>
                </div>

                <!-- Description -->
                <p
                    class="mb-12 text-xl sm:text-2xl text-white/90 dark:text-white/80 max-w-3xl mx-auto leading-relaxed font-medium">
                    Bergabunglah dengan
                    <span class="font-bold text-yellow-300">100+ mahasiswa</span>
                    yang telah berhasil menyelesaikan skripsi mereka dengan SkripsiGen.
                </p>

                <!-- CTA Buttons -->
                <div class="flex flex-col sm:flex-row justify-center items-center gap-6">
                    <Link :href="route('register')">
                    <Button size="lg"
                        class="group relative overflow-hidden bg-white dark:bg-gray-100 text-blue-600 dark:text-blue-700 hover:bg-gray-50 dark:hover:bg-gray-200 font-bold px-10 py-6 text-xl rounded-2xl shadow-2xl hover:shadow-white/25 transform hover:scale-105 transition-all duration-300 border-0">
                        <span class="relative z-10 flex items-center">
                            <Zap class="mr-3 h-6 w-6" />
                            Daftar Gratis Sekarang
                        </span>
                        <div
                            class="absolute inset-0 bg-gradient-to-r from-blue-600 to-purple-600 opacity-0 group-hover:opacity-10 transition-opacity duration-300">
                        </div>
                    </Button>
                    </Link>
                </div>

                <!-- Trust Indicators -->
                <div class="mt-16 pt-8 border-t border-white/20 dark:border-white/10">
                    <p class="text-sm text-white/70 dark:text-white/60 mb-6 font-medium">Dipercaya oleh universitas
                        terkemuka di Indonesia</p>
                    <div class="flex flex-wrap justify-center items-center gap-8 text-white/80 dark:text-white/70">
                        <div
                            class="flex items-center gap-3 bg-white/10 dark:bg-white/5 px-4 py-2 rounded-full backdrop-blur-sm">
                            <div class="w-3 h-3 bg-green-400 rounded-full animate-pulse shadow-lg shadow-green-400/50">
                            </div>
                            <span class="text-sm font-semibold">100+ Skripsi Selesai</span>
                        </div>
                        <div
                            class="flex items-center gap-3 bg-white/10 dark:bg-white/5 px-4 py-2 rounded-full backdrop-blur-sm">
                            <div class="w-3 h-3 bg-blue-400 rounded-full animate-pulse shadow-lg shadow-blue-400/50">
                            </div>
                            <span class="text-sm font-semibold">98% Tingkat Kepuasan</span>
                        </div>
                        <div
                            class="flex items-center gap-3 bg-white/10 dark:bg-white/5 px-4 py-2 rounded-full backdrop-blur-sm">
                            <div
                                class="w-3 h-3 bg-purple-400 rounded-full animate-pulse shadow-lg shadow-purple-400/50">
                            </div>
                            <span class="text-sm font-semibold">24/7 AI Support</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </HomeLayout>
</template>
