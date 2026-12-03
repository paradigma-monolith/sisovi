<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const page = usePage();

const hasAnyOperationalAccess = computed(() => {
    const user = page.props.auth.user;
    if (user?.is_superadmin || user?.role === 'Administrator') return true;
    const hak = user?.hak_akses;
    if (!hak) return false;
    return Boolean(
        hak.akses_antrian ||
        hak.akses_pemeriksaan ||
        hak.akses_billing ||
        hak.akses_pembayaran ||
        hak.akses_icv ||
        hak.akses_rekonsiliasi ||
        hak.akses_master_pelayanan ||
        hak.akses_master_screening
    );
});
</script>

<template>
    <Head title="Dashboard - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes">
                    Dashboard Utama
                </h1>
                <p class="text-xs text-slate-500">
                    Sistem Informasi Screening Online Vaksinasi Internasional - Balai Kekarantinaan Kesehatan Kelas I Bandung
                </p>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Main Greeting & Pegawai Highlight Card -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                <!-- Subtle Accent Background -->
                <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-[#00B9AD]/10 blur-2xl pointer-events-none"></div>
                <div class="absolute right-32 -bottom-16 w-48 h-48 rounded-full bg-[#60C0D0]/10 blur-2xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-start gap-4">
                        <!-- Avatar Icon -->
                        <div class="shrink-0 w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-tr from-[#00B9AD] to-[#60C0D0] text-white flex items-center justify-center font-extrabold text-xl sm:text-2xl shadow-md shadow-[#00B9AD]/20">
                            {{ ($page.props.auth.user.name || 'U').charAt(0).toUpperCase() }}
                        </div>

                        <!-- Display NIP | Nama and Unit Kerja -->
                        <div>
                            <div class="inline-block px-2.5 py-0.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#00B9AD] bg-[#00B9AD]/10 rounded-md">
                                Pegawai BKK Kelas I Bandung
                            </div>

                            <!-- Requested: data_pegawai.nip | nama -->
                            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 leading-snug">
                                <span v-if="$page.props.auth.user.nip" class="text-slate-900 font-mono tracking-tight">
                                    {{ $page.props.auth.user.nip }}
                                </span>
                                <span v-if="$page.props.auth.user.nip" class="text-slate-400 mx-2 font-normal">|</span>
                                <span class="text-slate-800">
                                    {{ $page.props.auth.user.name }}
                                </span>
                            </h1>

                            <!-- Requested: unit_kerja (data_pegawai.id_unit_kerja = unit_kerja.id_unit_kerja) -->
                            <div class="mt-2 flex items-center flex-wrap gap-2 text-sm text-slate-600">
                                <div class="flex items-center gap-1.5 font-semibold text-[#008a82]">
                                    <svg class="w-4 h-4 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    <span>{{ $page.props.auth.user.nama_unit_kerja || $page.props.auth.user.unit_kerja || 'Unit Kerja Belum Terhubung' }}</span>
                                </div>
                                <span
                                    v-if="$page.props.auth.user.pegawai?.unit_kerja?.lokasi"
                                    class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium"
                                >
                                    Lokasi: {{ $page.props.auth.user.pegawai.unit_kerja.lokasi }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info Banner untuk Pegawai yang Belum Memiliki Hak Akses Modul -->
            <div v-if="!hasAnyOperationalAccess" class="p-6 rounded-2xl bg-amber-50/90 border border-amber-200/90 text-amber-900 shadow-2xs flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-amber-950 uppercase tracking-wide">
                        Hak Akses Modul Belum Dikonfigurasi
                    </h3>
                    <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                        Akun Anda terdaftar sebagai pegawai BKK Kelas I Bandung, namun data Anda belum dikonfigurasikan di tabel hak akses SISOVI. Saat ini Anda hanya memiliki izin untuk melihat <b>Halaman Menu Utama</b>. Silakan hubungi Administrator atau Superadmin untuk mengaktifkan peran dan izin akses modul Anda.
                    </p>
                </div>
            </div>

            <!-- Quick Action Cards (Pelayanan & Antrian) -->
            <div v-if="hasAnyOperationalAccess">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 mb-3">
                    Menu Pelayanan & Operasional
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Pendaftaran Screening Langsung di Tempat Link Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_antrian || $page.props.auth.user?.hak_akses?.akses_pemeriksaan"
                        :href="route('pendaftaran-screening.create')"
                        class="group p-5 bg-gradient-to-br from-white to-teal-500/5 rounded-xl border border-slate-200 shadow-2xs hover:border-[#00B9AD] hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-teal-600 text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-[#00B9AD] transition">
                                    Pendaftaran Screening
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Registrasi pasien walk-in langsung
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-[#008a82] pt-2 border-t border-slate-100">
                            <span>Form Registrasi</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Antrian & Cetak Tiket Link Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_antrian"
                        :href="route('antrian.index')"
                        class="group p-5 bg-gradient-to-br from-white to-[#00B9AD]/5 rounded-xl border border-slate-200 shadow-2xs hover:border-[#00B9AD] hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-[#00B9AD] text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-[#00B9AD] transition">
                                    Antrian Pelayanan
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Cetak nomor antrian & tiket
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-[#008a82] pt-2 border-t border-slate-100">
                            <span>Buka Antrian</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Pemeriksaan Kesehatan Link Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_pemeriksaan"
                        :href="route('pemeriksaan.index')"
                        class="group p-5 bg-gradient-to-br from-white to-[#60C0D0]/10 rounded-xl border border-slate-200 shadow-2xs hover:border-[#60C0D0] hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-[#60C0D0] text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-[#008a82] transition">
                                    Pemeriksaan Kesehatan
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Panggil & layani pemeriksaan
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-[#008a82] pt-2 border-t border-slate-100">
                            <span>Buka Pemeriksaan</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Pembuatan Kode Billing Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_billing"
                        :href="route('billing.index')"
                        class="group p-5 bg-gradient-to-br from-white to-amber-500/5 rounded-xl border border-slate-200 shadow-2xs hover:border-amber-400 hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-amber-600 transition">
                                    Kode Billing
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Tagihan pasien disetujui
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-amber-600 pt-2 border-t border-slate-100">
                            <span>Buat Billing</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Kasir & Pembayaran Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_pembayaran"
                        :href="route('pembayaran.index')"
                        class="group p-5 bg-gradient-to-br from-white to-emerald-500/5 rounded-xl border border-slate-200 shadow-2xs hover:border-emerald-400 hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-emerald-700 transition">
                                    Pembayaran & Struk
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Kasir & cetak struk 2x
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-emerald-700 pt-2 border-t border-slate-100">
                            <span>Kasir Pembayaran</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Input ICV Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_icv"
                        :href="route('icv.index')"
                        class="group p-5 bg-gradient-to-br from-white to-sky-500/5 rounded-xl border border-slate-200 shadow-2xs hover:border-sky-500 hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-sky-600 text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-sky-700 transition">
                                    Input ICV
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Nomor E-ICV / Buku ICV (Lunas)
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-sky-700 pt-2 border-t border-slate-100">
                            <span>Buka Input ICV</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Rekonsiliasi Pengeluaran Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_rekonsiliasi"
                        :href="route('rekonsiliasi.index')"
                        class="group p-5 bg-gradient-to-br from-white to-[#008a82]/5 rounded-xl border border-slate-200 shadow-2xs hover:border-[#008a82] hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-[#008a82] text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-[#008a82] transition">
                                    Rekonsiliasi Pengeluaran
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Cocokkan SISOVI vs Fisik
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-[#008a82] pt-2 border-t border-slate-100">
                            <span>Rekonsiliasi Harian</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Laporan Pelayanan & Billing Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_antrian || $page.props.auth.user?.hak_akses?.akses_pemeriksaan || $page.props.auth.user?.hak_akses?.akses_billing || $page.props.auth.user?.hak_akses?.akses_pembayaran"
                        :href="route('laporan.index')"
                        class="group p-5 bg-gradient-to-br from-white to-blue-500/5 rounded-xl border border-slate-200 shadow-2xs hover:border-blue-500 hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-blue-600 transition">
                                    Laporan Pelayanan
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Laporan Vaksinasi & Billing (Excel)
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-blue-600 pt-2 border-t border-slate-100">
                            <span>Buka Laporan</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Jenis Pelayanan Link Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_master_pelayanan"
                        :href="route('jenis-pelayanan.index')"
                        class="group p-5 bg-white rounded-xl border border-slate-200 shadow-2xs hover:border-[#00B9AD] hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-[#00B9AD]/10 text-[#00B9AD] flex items-center justify-center group-hover:bg-[#00B9AD] group-hover:text-white transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-[#00B9AD] transition">
                                    Pelayanan
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Master tarif & unit kerja
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-500 group-hover:text-[#00B9AD] pt-2 border-t border-slate-100">
                            <span>Kelola Layanan</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>

                    <!-- Pertanyaan Screening Link Card -->
                    <Link
                        v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator' || $page.props.auth.user?.hak_akses?.akses_master_screening"
                        :href="route('pertanyaan-screening.index')"
                        class="group p-5 bg-white rounded-xl border border-slate-200 shadow-2xs hover:border-[#00B9AD] hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div class="flex items-center gap-3.5 mb-3">
                            <div class="w-11 h-11 rounded-xl bg-[#60C0D0]/15 text-[#008a82] flex items-center justify-center group-hover:bg-[#60C0D0] group-hover:text-white transition shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 group-hover:text-[#00B9AD] transition">
                                    Screening
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Urutan pertanyaan
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-500 group-hover:text-[#00B9AD] pt-2 border-t border-slate-100">
                            <span>Kelola Pertanyaan</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
