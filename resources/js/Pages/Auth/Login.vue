<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
});

const showPassword = ref(false);

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

const currentYear = computed(() => new Date().getFullYear());

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>


<template>
    <Head title="Masuk - SISOVI BKK Kelas I Bandung" />

    <div class="relative min-h-screen flex flex-col justify-between bg-slate-50 font-sans selection:bg-[#00B9AD] selection:text-white overflow-hidden">
        <!-- Subtle Decorative Background Circles -->
        <div class="pointer-events-none absolute -top-32 -left-32 w-96 h-96 rounded-full bg-[#00B9AD]/10 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/3 -right-32 w-96 h-96 rounded-full bg-[#60C0D0]/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 w-96 h-96 rounded-full bg-[#CDDC29]/10 blur-3xl"></div>

        <!-- Top Accent Strip (Kemenkes 4-Color Identity) -->
        <div class="w-full h-1.5 flex">
            <div class="flex-1 bg-[#00B9AD]"></div>
            <div class="flex-1 bg-[#CDDC29]"></div>
            <div class="flex-1 bg-[#60C0D0]"></div>
            <div class="flex-1 bg-[#D88D2B]"></div>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 flex items-center justify-center px-4 py-8 sm:px-6 lg:px-8 z-10">
            <div class="w-full max-w-md">
                <!-- Login Card -->
                <div class="bg-white/90 backdrop-blur-md shadow-xl shadow-slate-200/70 rounded-2xl border border-slate-200/80 overflow-hidden transition-all">
                    
                    <!-- Card Top Stripe -->
                    <div class="h-1.5 w-full flex">
                        <div class="w-2/5 bg-[#00B9AD]"></div>
                        <div class="w-1/5 bg-[#CDDC29]"></div>
                        <div class="w-1/5 bg-[#60C0D0]"></div>
                        <div class="w-1/5 bg-[#D88D2B]"></div>
                    </div>

                    <div class="p-6 sm:p-8">
                        <!-- Header / Logo Section -->
                        <div class="text-center mb-6">
                            <!-- Logo SISOVI -->
                            <div class="flex justify-center items-center mb-3">
                                <ApplicationLogo class="w-16 h-16 shadow-lg shadow-teal-500/20" />
                            </div>

                            <!-- Title & Subtitle -->
                            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-800 font-kemenkes">
                                <span class="text-[#00B9AD]">SI</span><span class="text-slate-800">SOVI</span>
                            </h1>
                            <p class="mt-1 text-xs sm:text-sm font-semibold text-slate-600 leading-tight">
                                Sistem Informasi Screening Online Vaksinasi Internasional
                            </p>
                            <p class="mt-0.5 text-xs font-medium text-slate-500">
                                Balai Kekarantinaan Kesehatan Kelas I Bandung
                            </p>
                        </div>

                        <!-- Status Alert -->
                        <div
                            v-if="status"
                            class="mb-5 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-medium text-emerald-700 flex items-center gap-2"
                        >
                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ status }}</span>
                        </div>

                        <!-- General Error Alert -->
                        <div
                            v-if="form.errors.username && !form.errors.username.includes('wajib')"
                            class="mb-5 p-3 rounded-lg bg-red-50 border border-red-200 text-xs font-medium text-red-700 flex items-start gap-2"
                        >
                            <svg class="w-4 h-4 text-red-500 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ form.errors.username }}</span>
                        </div>

                        <!-- Login Form -->
                        <form @submit.prevent="submit" class="space-y-4">
                            <!-- Username / NIP Field -->
                            <div>
                                <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nama Pengguna / NIP
                                </label>
                                <div class="relative rounded-lg shadow-sm">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="username"
                                        v-model="form.username"
                                        type="text"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="Masukkan username atau NIP"
                                        class="block w-full rounded-lg border-slate-300 pl-9 pr-3 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/25"
                                        :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.username }"
                                    />
                                </div>
                                <p v-if="form.errors.username && form.errors.username.includes('wajib')" class="mt-1.5 text-xs text-red-600">
                                    {{ form.errors.username }}
                                </p>
                            </div>

                            <!-- Password Field -->
                            <div>
                                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Kata Sandi
                                </label>
                                <div class="relative rounded-lg shadow-sm">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Masukkan kata sandi"
                                        class="block w-full rounded-lg border-slate-300 pl-9 pr-10 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/25"
                                        :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.password }"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none"
                                        tabindex="-1"
                                        :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    >
                                        <svg v-if="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                                <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-600">
                                    {{ form.errors.password }}
                                </p>
                            </div>

                            <!-- Options: Remember Me -->
                            <div class="flex items-center justify-between pt-1">
                                <label class="flex items-center cursor-pointer select-none">
                                    <input
                                        type="checkbox"
                                        v-model="form.remember"
                                        class="h-4 w-4 rounded border-slate-300 text-[#00B9AD] focus:ring-[#00B9AD]"
                                    />
                                    <span class="ml-2 text-xs text-slate-600 font-medium">Ingat Saya</span>
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <div class="pt-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="w-full flex justify-center items-center gap-2 py-2.5 px-4 rounded-lg text-sm font-semibold text-white bg-[#00B9AD] hover:bg-[#009b91] active:bg-[#008a82] shadow-md shadow-[#00B9AD]/25 transition duration-150 ease-in-out disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#00B9AD]"
                                >
                                    <svg
                                        v-if="form.processing"
                                        class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Sistem' }}</span>
                                    <svg v-if="!form.processing" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Card Footer Note -->
                    <div class="bg-slate-50/80 px-6 py-3.5 border-t border-slate-100 text-center space-y-2">
                        <p class="text-[11px] text-slate-500">
                            Khusus Petugas: Gunakan akun SIMPLY BKK Kelas I Bandung untuk masuk.
                        </p>
                        <div class="pt-1 border-t border-slate-200/60">
                            <a
                                :href="route('screening.create')"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#00B9AD] hover:text-[#009b91] transition"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Menuju Formulir Screening Pengguna Jasa</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Section with Required Copyright -->
        <footer class="w-full py-4 px-4 text-center z-10">
            <div class="max-w-md mx-auto flex flex-col items-center gap-1">
                <!-- Color Dots Indicator -->
                <div class="flex items-center gap-1.5 mb-1">
                    <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                    <span class="w-2 h-2 rounded-full bg-[#CDDC29]"></span>
                    <span class="w-2 h-2 rounded-full bg-[#60C0D0]"></span>
                    <span class="w-2 h-2 rounded-full bg-[#D88D2B]"></span>
                </div>
                <p class="text-xs text-slate-600 font-medium">
                    Copyright &copy; {{ currentYear }} IT BKK Kelas I Bandung
                </p>
                <p class="text-[11px] text-slate-400">
                    Kementerian Kesehatan Republik Indonesia
                </p>
            </div>
        </footer>
    </div>
</template>
