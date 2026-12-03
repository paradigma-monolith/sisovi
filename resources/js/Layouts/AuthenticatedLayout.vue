<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const page = usePage();
const sidebarOpen = ref(false);
const currentYear = new Date().getFullYear();

// Navigasi Dropdown Stok Vaksin
const isStokVaksinActive = () => {
    try {
        return (
            route().current('penerimaan-stok.*') ||
            route().current('mutasi-stok.*')
        );
    } catch (e) {
        return false;
    }
};

const stokVaksinOpen = ref(true);

const toggleStokVaksin = () => {
    stokVaksinOpen.value = !stokVaksinOpen.value;
};

// Profile Dropdown & Foto Modal State
const profileDropdownOpen = ref(false);
const profileContainerRef = ref(null);
const showFotoModal = ref(false);
const fotoPreview = ref(null);
const fileInput = ref(null);
const isUploading = ref(false);

const toggleProfileDropdown = () => {
    profileDropdownOpen.value = !profileDropdownOpen.value;
};

// Tutup dropdown saat klik di luar
const handleOutsideClick = (event) => {
    if (profileContainerRef.value && !profileContainerRef.value.contains(event.target)) {
        profileDropdownOpen.value = false;
    }
};

// Rekonsiliasi Alert Logic
const showRekonsiliasiAlert = computed(() => {
    const user = page.props.auth.user;
    if (!user) return false;
    
    // Cek apakah punya akses rekonsiliasi
    const hasAkses = user.is_superadmin || user.role === 'Administrator' || user.hak_akses?.akses_rekonsiliasi;
    if (!hasAkses) return false;

    // Tampilkan jika jam 15:00 (jam 3 sore) atau lebih
    const currentHour = new Date().getHours();
    return currentHour >= 15;
});

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    if (isStokVaksinActive()) {
        stokVaksinOpen.value = true;
    }
});

watch(
    () => page.url,
    () => {
        if (isStokVaksinActive()) {
            stokVaksinOpen.value = true;
        }
    }
);

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
});

// Modal Foto Profil Handlers
const openFotoModal = () => {
    profileDropdownOpen.value = false;
    fotoPreview.value = page.props.auth.user.foto_url || null;
    showFotoModal.value = true;
};

const closeFotoModal = () => {
    showFotoModal.value = false;
    fotoPreview.value = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const triggerFileInput = () => {
    fileInput.value?.click();
};

const onFileChange = (e) => {
    const file = e.target.files[0];
    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        Swal.fire({
            icon: 'warning',
            title: 'File Terlalu Besar',
            text: 'Ukuran foto maksimal adalah 2MB.',
            confirmButtonColor: '#00B9AD',
        });
        if (fileInput.value) fileInput.value.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = (event) => {
        fotoPreview.value = event.target.result;
    };
    reader.readAsDataURL(file);
};

const submitFoto = () => {
    if (!fileInput.value?.files[0]) {
        Swal.fire({
            icon: 'info',
            title: 'Pilih Foto',
            text: 'Silakan pilih file foto profil terlebih dahulu.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    const formData = new FormData();
    formData.append('foto', fileInput.value.files[0]);

    isUploading.value = true;
    router.post(route('petugas.update-foto'), formData, {
        preserveScroll: true,
        onSuccess: () => {
            isUploading.value = false;
            closeFotoModal();
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Foto profil Anda berhasil diperbarui.',
                timer: 2000,
                showConfirmButton: false,
            });
        },
        onError: (errors) => {
            isUploading.value = false;
            const msg = Object.values(errors).flat().join('<br>');
            Swal.fire({
                icon: 'error',
                title: 'Gagal Mengunggah',
                html: msg || 'Terjadi kesalahan saat mengunggah foto.',
                confirmButtonColor: '#00B9AD',
            });
        },
    });
};

const hapusFoto = () => {
    Swal.fire({
        title: 'Hapus Foto Profil?',
        text: 'Foto profil Anda akan dihapus dan kembali menggunakan inisial default.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('petugas.hapus-foto'), {}, {
                preserveScroll: true,
                onSuccess: () => {
                    closeFotoModal();
                    Swal.fire({
                        icon: 'success',
                        title: 'Foto Dihapus',
                        text: 'Foto profil telah dihapus.',
                        timer: 2000,
                        showConfirmButton: false,
                    });
                },
            });
        }
    });
};

// Global Flash Notification via SweetAlert2 Pop up
watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;

        // SKIP Swal if it's antrian.generate success (silent background task, no need pop-up)
        // Adjust the condition as necessary if the flash text matches
        if (flash.success && typeof flash.success === 'string' && flash.success.includes('berhasil dibuat') && flash.success.includes('Nomor antrian')) {
            return;
        }
        
        // SKIP Swal for pembayaran success as it will trigger print directly
        if (flash.success && typeof flash.success === 'string' && flash.success.includes('Pembayaran untuk') && flash.success.includes('berhasil disimpan')) {
            return;
        }

        if (flash.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: flash.success,
                confirmButtonColor: '#00B9AD',
                confirmButtonText: 'OK',
                timer: 4000,
                timerProgressBar: true,
                customClass: {
                    popup: 'rounded-2xl shadow-xl',
                    confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
                },
            });
        } else if (flash.error) {
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                text: flash.error,
                confirmButtonColor: '#E11D48',
                confirmButtonText: 'Tutup',
                customClass: {
                    popup: 'rounded-2xl shadow-xl',
                    confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
                },
            });
        } else if (flash.warning) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian',
                text: flash.warning,
                confirmButtonColor: '#F59E0B',
                confirmButtonText: 'Mengerti',
                customClass: {
                    popup: 'rounded-2xl shadow-xl',
                    confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
                },
            });
        } else if (flash.info) {
            Swal.fire({
                icon: 'info',
                title: 'Informasi',
                text: flash.info,
                confirmButtonColor: '#00B9AD',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'rounded-2xl shadow-xl',
                    confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
                },
            });
        }
    },
    { deep: true, immediate: true }
);
</script>

<template>
    <div class="min-h-screen bg-slate-50 font-sans flex flex-col selection:bg-[#00B9AD] selection:text-white">
        <!-- Top Accent 4-Color Identity Strip -->
        <div class="w-full h-1 flex fixed top-0 left-0 right-0 z-50">
            <div class="flex-1 bg-[#00B9AD]"></div>
            <div class="flex-1 bg-[#CDDC29]"></div>
            <div class="flex-1 bg-[#60C0D0]"></div>
            <div class="flex-1 bg-[#D88D2B]"></div>
        </div>

        <div class="flex flex-1 pt-1">
            <!-- Mobile Sidebar Backdrop -->
            <div
                v-if="sidebarOpen"
                @click="sidebarOpen = false"
                class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 lg:hidden transition-opacity"
            ></div>

            <!-- Left Navigation Sidebar -->
            <aside
                :class="[
                    'fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 pt-1',
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full'
                ]"
            >
                <!-- Sidebar Header / Logo SISOVI (Tinggi Selaras dengan Header Topbar) -->
                <div class="h-16 sm:h-[72px] px-5 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <Link :href="route('dashboard')" class="flex items-center gap-3 group">
                        <ApplicationLogo class="w-10 h-10 shrink-0 group-hover:scale-105 transition" />
                        <div>
                            <span class="text-xl font-black tracking-tight text-[#00B9AD] group-hover:text-[#008a82] transition leading-none block font-kemenkes">
                                SISOVI
                            </span>
                            <span class="block text-[11px] font-semibold text-slate-500 tracking-wide mt-0.5">
                                BKK Kelas I Bandung
                            </span>
                        </div>
                    </Link>
                    <!-- Close button on mobile -->
                    <button
                        @click="sidebarOpen = false"
                        class="lg:hidden text-slate-400 hover:text-slate-600 p-1"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation Links Scroll Container -->
                <div class="flex-1 overflow-y-auto">
                    <nav class="px-3 py-4 space-y-6">
                        <!-- Group 1: Menu Utama -->
                        <div>
                            <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Menu Utama
                            </div>
                            <div class="space-y-1">
                                <Link
                                    :href="route('dashboard')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('dashboard')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span>Dashboard</span>
                                </Link>

                                <!-- Pendaftaran Screening Langsung di Tempat (Di Bawah Menu Dashboard) -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_antrian || $page.props.auth.user?.hak_akses?.akses_pemeriksaan"
                                    :href="route('pendaftaran-screening.create')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('pendaftaran-screening.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Pendaftaran Screening</span>
                                </Link>

                                <!-- Antrian Pelayanan -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_antrian"
                                    :href="route('antrian.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('antrian.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    <span>Antrian & Cetak Tiket</span>
                                </Link>

                                <!-- Pemeriksaan Kesehatan -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_pemeriksaan"
                                    :href="route('pemeriksaan.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('pemeriksaan.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <span>Pemeriksaan Kesehatan</span>
                                </Link>

                                <!-- Pembuatan Kode Billing -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_billing"
                                    :href="route('billing.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('billing.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z" />
                                    </svg>
                                    <span>Kode Billing</span>
                                </Link>

                                <!-- Kasir & Pembayaran -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_pembayaran"
                                    :href="route('pembayaran.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('pembayaran.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span>Pembayaran & Struk</span>
                                </Link>

                                <!-- Input & Penerbitan ICV -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_icv"
                                    :href="route('icv.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('icv.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Input ICV</span>
                                </Link>

                                <!-- Rekonsiliasi Pengeluaran -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_rekonsiliasi"
                                    :href="route('rekonsiliasi.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('rekonsiliasi.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                    <span>Rekonsiliasi Pengeluaran</span>
                                </Link>

                                <!-- Laporan (Vaksinasi & Billing) -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_antrian || $page.props.auth.user?.hak_akses?.akses_pemeriksaan || $page.props.auth.user?.hak_akses?.akses_billing || $page.props.auth.user?.hak_akses?.akses_pembayaran"
                                    :href="route('laporan.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('laporan.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Laporan</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Group 2: Master Data -->
                        <div>
                            <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Master Data
                            </div>
                            <div class="space-y-1">
                                <!-- Jenis Pelayanan -->
                                <Link
                                    :href="route('jenis-pelayanan.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('jenis-pelayanan.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    <span>Pelayanan</span>
                                </Link>

                                <!-- Pertanyaan Screening -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_master_screening"
                                    :href="route('pertanyaan-screening.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('pertanyaan-screening.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                    <span>Pertanyaan Screening</span>
                                </Link>

                                <!-- Kontrol Pegawai & Hak Akses SISOVI -->
                                <Link
                                    v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.hak_akses?.akses_kontrol_pegawai || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.role === 'Admin'"
                                    :href="route('kontrol-pegawai.index')"
                                    :class="[
                                        'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150',
                                        route().current('kontrol-pegawai.*')
                                            ? 'bg-[#00B9AD] text-white shadow-sm shadow-[#00B9AD]/30 font-bold'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span>Kontrol Pegawai</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Group 3: Navigasi Utama: Stok Vaksin (Accordion / Dropdown) -->
                        <div class="space-y-1">
                            <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Stok Vaksin
                            </div>
                            <div class="pt-0">
                                <button
                                    @click="toggleStokVaksin"
                                    type="button"
                                    :class="[
                                        'w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 text-left focus:outline-none cursor-pointer',
                                        isStokVaksinActive()
                                            ? 'bg-[#00B9AD]/10 text-[#008a82] font-bold border border-[#00B9AD]/20'
                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                    ]"
                                >
                                    <div class="flex items-center gap-3">
                                        <svg
                                            :class="[
                                                'w-4 h-4 shrink-0 transition-colors',
                                                isStokVaksinActive() ? 'text-[#00B9AD]' : 'text-slate-500'
                                            ]"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                        </svg>
                                        <span>Stok Vaksin</span>
                                    </div>
                                    <svg
                                        :class="[
                                            'w-3.5 h-3.5 transition-transform duration-200 shrink-0',
                                            stokVaksinOpen ? 'rotate-180 text-[#00B9AD]' : 'text-slate-400'
                                        ]"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <!-- Sub-navigasi Stok Vaksin -->
                                <transition
                                    enter-active-class="transition duration-150 ease-out"
                                    enter-from-class="transform -translate-y-1 opacity-0"
                                    enter-to-class="transform translate-y-0 opacity-100"
                                    leave-active-class="transition duration-100 ease-in"
                                    leave-from-class="transform translate-y-0 opacity-100"
                                    leave-to-class="transform -translate-y-1 opacity-0"
                                >
                                    <div
                                        v-show="stokVaksinOpen"
                                        class="pl-3 pr-1 py-1 space-y-1 mt-1 border-l-2 border-[#00B9AD]/30 ml-4"
                                    >
                                        <!-- 1. Penerimaan -->
                                        <Link
                                            v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_penerimaan_stok"
                                            :href="route('penerimaan-stok.index')"
                                            :class="[
                                                'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150',
                                                route().current('penerimaan-stok.*')
                                                    ? 'bg-[#00B9AD] text-white shadow-xs shadow-[#00B9AD]/30 font-bold'
                                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                            ]"
                                        >
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            <span>Penerimaan</span>
                                        </Link>

                                        <!-- 2. Mutasi -->
                                        <Link
                                            :href="route('mutasi-stok.index')"
                                            :class="[
                                                'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150',
                                                route().current('mutasi-stok.*')
                                                    ? 'bg-[#00B9AD] text-white shadow-xs shadow-[#00B9AD]/30 font-bold'
                                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                            ]"
                                        >
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                            </svg>
                                            <span>Mutasi</span>
                                        </Link>

                                    </div>
                                </transition>
                            </div>
                        </div>
                    </nav>
                </div>
            </aside>

            <!-- Main Content Area (On the right of sidebar) -->
            <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
                <!-- Topbar Header (Tinggi Selaras dengan Kotak Logo Sidebar) -->
                <header class="bg-white border-b border-slate-200 sticky top-1 z-20 shadow-2xs">
                    <div class="h-16 sm:h-[72px] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <!-- Mobile Sidebar Toggle -->
                            <button
                                @click="sidebarOpen = true"
                                class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none shrink-0"
                            >
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>

                            <!-- Title Slot or Header Slot -->
                            <div class="min-w-0 flex-1">
                                <slot name="header" />
                            </div>
                        </div>

                        <!-- Top Right: Tampilan Profil Petugas dengan Dropdown Update Foto & Tombol Keluar -->
                        <div ref="profileContainerRef" class="relative shrink-0">
                            <!-- Profile Trigger Card -->
                            <button
                                @click="toggleProfileDropdown"
                                type="button"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-2xl bg-slate-50 hover:bg-slate-100/90 border border-slate-200/90 transition shadow-2xs group text-left focus:outline-none"
                                title="Klik untuk menu profil"
                            >
                                <!-- Avatar Foto Profil atau Inisial Huruf -->
                                <div class="relative w-8 h-8 rounded-full overflow-hidden shrink-0 border border-[#00B9AD]/30 bg-[#00B9AD]/15 flex items-center justify-center shadow-2xs">
                                    <img
                                        v-if="$page.props.auth.user.foto_url"
                                        :src="$page.props.auth.user.foto_url"
                                        :alt="$page.props.auth.user.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else class="text-[#00B9AD] font-black text-xs">
                                        {{ ($page.props.auth.user.name || 'U').charAt(0).toUpperCase() }}
                                    </span>
                                </div>

                                <!-- Info Nama, NIP, Unit Kerja -->
                                <div class="min-w-0 max-w-[170px] sm:max-w-[240px]">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-xs font-bold text-slate-800 truncate leading-tight group-hover:text-[#00B9AD] transition">
                                            {{ $page.props.auth.user.name }}
                                        </p>
                                        <span
                                            v-if="$page.props.auth.user.is_superadmin"
                                            class="text-[9px] font-black px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-tight shrink-0"
                                        >
                                            SUPERADMIN
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 font-mono truncate leading-tight mt-0.5">
                                        NIP: {{ $page.props.auth.user.nip || $page.props.auth.user.username }}
                                    </p>
                                </div>

                                <!-- Dropdown Chevron Indicator -->
                                <svg
                                    :class="['w-4 h-4 text-slate-400 group-hover:text-slate-600 transition-transform duration-200 shrink-0 ml-0.5', profileDropdownOpen ? 'rotate-180' : '']"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- Dropdown Menu Box -->
                            <div
                                v-if="profileDropdownOpen"
                                class="absolute right-0 top-full mt-2 w-52 rounded-2xl bg-white border border-slate-100 shadow-xl py-2 z-50 animate-in fade-in slide-in-from-top-2 duration-150"
                            >
                                <!-- Action: Update Foto Profil -->
                                <div class="px-2 py-1.5">
                                    <button
                                        @click="openFotoModal"
                                        type="button"
                                        class="w-full flex items-center gap-2.5 px-3 py-1 rounded-xl text-xs font-bold text-slate-700 hover:bg-teal-50 hover:text-[#008a82] transition group text-left"
                                    >
                                        <div class="w-7 h-7 rounded-lg bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0 group-hover:bg-[#00B9AD] group-hover:text-white transition">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </div>
                                        <span>Update Foto Profil</span>
                                    </button>
                                </div>

                                <div class="border-t border-slate-100 my-1"></div>

                                <!-- Action: Keluar (ke Halaman Login) -->
                                <div class="px-2 py-1">
                                    <Link
                                        :href="route('logout')"
                                        method="post"
                                        as="button"
                                        class="w-full flex items-center gap-2.5 px-3 py-1 rounded-xl text-xs font-bold text-red-600 hover:bg-red-50 hover:text-red-700 transition group text-left"
                                    >
                                        <div class="w-7 h-7 rounded-lg bg-red-50 text-red-600 flex items-center justify-center shrink-0 group-hover:bg-red-600 group-hover:text-white transition">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>
                                        </div>
                                        <span>Keluar</span>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Global Alert Banners -->
                <div v-if="showRekonsiliasiAlert" class="px-4 sm:px-6 lg:px-8 pt-4">
                    <div class="bg-rose-50 border border-rose-200 rounded-xl p-3 sm:p-4 shadow-sm flex items-start sm:items-center gap-3 animate-in fade-in slide-in-from-top-2 duration-300">
                        <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-xs sm:text-sm font-bold text-rose-800">Pengingat Rekonsiliasi Stok Vaksin</h4>
                            <p class="text-[11px] sm:text-xs text-rose-700 mt-0.5 leading-relaxed">
                                Harap segera mengisi formulir <strong>Rekonsiliasi Pengeluaran</strong> hari ini. Jangan dikosongkan walaupun tidak ada pelayanan keluar.
                            </p>
                        </div>
                        <Link :href="route('rekonsiliasi.index')" class="hidden sm:inline-flex items-center justify-center px-4 py-2 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition shrink-0">
                            Isi Sekarang
                        </Link>
                    </div>
                </div>

                <!-- Page Content Slot -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8" :class="showRekonsiliasiAlert ? 'pt-4' : ''">
                    <slot />
                </main>

                <!-- Footer -->
                <footer class="w-full py-4 px-6 border-t border-slate-200 bg-white text-xs text-slate-500 mt-auto">
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
                        <p class="font-medium">
                            Copyright &copy; {{ currentYear }} IT BKK Kelas I Bandung
                        </p>
                        <p class="text-[11px] text-slate-400">
                            SISOVI - Sistem Informasi Screening Online Vaksinasi Internasional
                        </p>
                    </div>
                </footer>
            </div>
        </div>

        <!-- Modal Dialog: Update Foto Profil Petugas -->
        <div
            v-if="showFotoModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs animate-in fade-in duration-200"
        >
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl border border-slate-100 overflow-hidden transform transition-all p-6 space-y-6">
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-teal-50 text-[#00B9AD] flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">
                                Update Foto Profil
                            </h3>
                            <p class="text-[11px] text-slate-500 font-medium">
                                Simpan foto profil petugas ke database SISOVI
                            </p>
                        </div>
                    </div>
                    <button
                        @click="closeFotoModal"
                        type="button"
                        class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-slate-600 hover:bg-slate-200 flex items-center justify-center transition"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Avatar Preview & Upload Action -->
                <div class="flex flex-col items-center justify-center space-y-4 py-2">
                    <!-- Circle Preview -->
                    <div class="relative w-28 h-28 rounded-full overflow-hidden border-4 border-teal-100 shadow-md bg-teal-50 flex items-center justify-center group">
                        <img
                            v-if="fotoPreview"
                            :src="fotoPreview"
                            alt="Preview Foto"
                            class="w-full h-full object-cover"
                        />
                        <span v-else class="text-[#00B9AD] font-black text-3xl">
                            {{ ($page.props.auth.user.name || 'U').charAt(0).toUpperCase() }}
                        </span>

                        <!-- Overlay click to change -->
                        <div
                            @click="triggerFileInput"
                            class="absolute inset-0 bg-slate-900/40 text-white flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition cursor-pointer"
                        >
                            <svg class="w-6 h-6 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="text-[10px] font-bold">Ganti</span>
                        </div>
                    </div>

                    <!-- Hidden File Input -->
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        class="hidden"
                        @change="onFileChange"
                    />

                    <!-- Buttons to trigger file select -->
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="triggerFileInput"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-[#008a82] bg-teal-50 hover:bg-teal-100 border border-teal-200 transition shadow-2xs"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Pilih Foto Baru</span>
                        </button>

                        <button
                            v-if="$page.props.auth.user.foto_url"
                            type="button"
                            @click="hapusFoto"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 transition shadow-2xs"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus Foto</span>
                        </button>
                    </div>

                    <p class="text-[11px] text-slate-400 text-center">
                        Format yang didukung: JPG, PNG, WEBP. Maksimal ukuran 2MB.
                    </p>
                </div>

                <!-- Modal Actions -->
                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        @click="closeFotoModal"
                        :disabled="isUploading"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitFoto"
                        :disabled="isUploading || !fileInput?.files?.length"
                        class="inline-flex items-center gap-2 px-5 py-2 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#00a399] active:scale-95 shadow-md shadow-[#00B9AD]/20 transition disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg v-if="isUploading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ isUploading ? 'Mengunggah...' : 'Simpan Foto' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
