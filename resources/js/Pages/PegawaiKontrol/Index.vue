<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const props = defineProps({
    items: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            unit_kerja_id: '',
            role: '',
            status_akses: '',
        }),
    },
    statistics: {
        type: Object,
        default: () => ({
            total_pegawai_aktif: 0,
            total_superadmin: 0,
            total_admin: 0,
            total_pelayanan: 0,
            total_kasir: 0,
            total_belum_diatur: 0,
            total_nonaktif_akses: 0,
        }),
    },
    unitKerjaList: {
        type: Array,
        default: () => [],
    },
    rolePresets: {
        type: Object,
        default: () => ({}),
    },
});

// Filter Reactive States
const search = ref(props.filters.search || '');
const selectedUnitKerja = ref(props.filters.unit_kerja_id || '');
const selectedRole = ref(props.filters.role || '');
const selectedStatusAkses = ref(props.filters.status_akses || '');

const handleFilter = () => {
    router.get(
        route('kontrol-pegawai.index'),
        {
            search: search.value,
            unit_kerja_id: selectedUnitKerja.value,
            role: selectedRole.value,
            status_akses: selectedStatusAkses.value,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilter = () => {
    search.value = '';
    selectedUnitKerja.value = '';
    selectedRole.value = '';
    selectedStatusAkses.value = '';
    handleFilter();
};

// Modal State Edit Hak Akses
const showModal = ref(false);
const selectedPegawai = ref(null);

const form = useForm({
    role: 'Petugas Pelayanan',
    is_aktif: true,
    akses_antrian: true,
    akses_pemeriksaan: true,
    akses_billing: true,
    akses_pembayaran: true,
    akses_icv: true,
    akses_rekonsiliasi: true,
    akses_master_pelayanan: false,
    akses_master_screening: false,
    akses_penerimaan_stok: false,
    akses_mutasi_stok: false,
    akses_laporan_stok: true,
    akses_kontrol_pegawai: false,
    catatan: '',
});

const openEditModal = (item) => {
    if (item.is_protected_superadmin) {
        Swal.fire({
            icon: 'info',
            title: 'Superadmin Utama',
            text: 'Akun Superadmin Utama (Eka Rahayu) memiliki hak akses penuh permanen dan tidak dapat diubah.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    selectedPegawai.value = item;
    const initialRole = (item.role && item.role !== 'Belum Diatur') ? item.role : 'Petugas Pelayanan';
    form.role = initialRole;
    form.is_aktif = item.role === 'Belum Diatur' ? true : (item.is_aktif !== false);
    form.catatan = item.catatan || '';

    // Isi nilai masing-masing modul
    if (item.role === 'Belum Diatur' && props.rolePresets[initialRole]) {
        const preset = props.rolePresets[initialRole].permissions || {};
        form.akses_antrian = Boolean(preset.akses_antrian);
        form.akses_pemeriksaan = Boolean(preset.akses_pemeriksaan);
        form.akses_billing = Boolean(preset.akses_billing);
        form.akses_pembayaran = Boolean(preset.akses_pembayaran);
        form.akses_icv = Boolean(preset.akses_icv);
        form.akses_rekonsiliasi = Boolean(preset.akses_rekonsiliasi);
        form.akses_master_pelayanan = Boolean(preset.akses_master_pelayanan);
        form.akses_master_screening = Boolean(preset.akses_master_screening);
        form.akses_penerimaan_stok = Boolean(preset.akses_penerimaan_stok);
        form.akses_mutasi_stok = Boolean(preset.akses_mutasi_stok);
        form.akses_laporan_stok = Boolean(preset.akses_laporan_stok);
        form.akses_kontrol_pegawai = Boolean(preset.akses_kontrol_pegawai);
    } else {
        const p = item.permissions || {};
        form.akses_antrian = Boolean(p.akses_antrian);
        form.akses_pemeriksaan = Boolean(p.akses_pemeriksaan);
        form.akses_billing = Boolean(p.akses_billing);
        form.akses_pembayaran = Boolean(p.akses_pembayaran);
        form.akses_icv = Boolean(p.akses_icv);
        form.akses_rekonsiliasi = Boolean(p.akses_rekonsiliasi);
        form.akses_master_pelayanan = Boolean(p.akses_master_pelayanan);
        form.akses_master_screening = Boolean(p.akses_master_screening);
        form.akses_penerimaan_stok = Boolean(p.akses_penerimaan_stok);
        form.akses_mutasi_stok = Boolean(p.akses_mutasi_stok);
        form.akses_laporan_stok = Boolean(p.akses_laporan_stok);
        form.akses_kontrol_pegawai = Boolean(p.akses_kontrol_pegawai);
    }

    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    selectedPegawai.value = null;
    form.reset();
};

// Saat role preset diubah pada modal, sinkronkan permissions otomatis
const onRoleChange = () => {
    const roleKey = form.role;
    if (roleKey && props.rolePresets[roleKey]) {
        const preset = props.rolePresets[roleKey].permissions;
        form.akses_antrian = Boolean(preset.akses_antrian);
        form.akses_pemeriksaan = Boolean(preset.akses_pemeriksaan);
        form.akses_billing = Boolean(preset.akses_billing);
        form.akses_pembayaran = Boolean(preset.akses_pembayaran);
        form.akses_icv = Boolean(preset.akses_icv);
        form.akses_rekonsiliasi = Boolean(preset.akses_rekonsiliasi);
        form.akses_master_pelayanan = Boolean(preset.akses_master_pelayanan);
        form.akses_master_screening = Boolean(preset.akses_master_screening);
        form.akses_penerimaan_stok = Boolean(preset.akses_penerimaan_stok);
        form.akses_mutasi_stok = Boolean(preset.akses_mutasi_stok);
        form.akses_laporan_stok = Boolean(preset.akses_laporan_stok);
        form.akses_kontrol_pegawai = Boolean(preset.akses_kontrol_pegawai);
    }
};

const submitHakAkses = () => {
    if (!selectedPegawai.value) return;

    form.put(route('kontrol-pegawai.update', selectedPegawai.value.user_id), {
        preserveScroll: true,
        onSuccess: () => {
            closeModal();
            Swal.fire({
                icon: 'success',
                title: 'Berhasil Disimpan',
                text: 'Hak akses pegawai berhasil diperbarui.',
                timer: 2000,
                showConfirmButton: false,
            });
        },
        onError: (errors) => {
            const msg = Object.values(errors).flat().join('<br>');
            Swal.fire({
                icon: 'error',
                title: 'Gagal Menyimpan',
                html: msg || 'Terjadi kesalahan saat menyimpan hak akses.',
                confirmButtonColor: '#00B9AD',
            });
        },
    });
};

const toggleStatus = (item) => {
    if (item.is_protected_superadmin) {
        Swal.fire({
            icon: 'warning',
            title: 'Tidak Diizinkan',
            text: 'Status akun Superadmin Utama tidak dapat dinonaktifkan.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    if (!item.has_hak_akses || item.role === 'Belum Diatur') {
        Swal.fire({
            icon: 'info',
            title: 'Hak Akses Belum Diatur',
            text: 'Pegawai ini belum memiliki peran di SISOVI. Silakan klik tombol "Atur Hak Akses" (ikon pensil) terlebih dahulu untuk menentukan peran pegawai.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    const actionText = item.is_aktif ? 'Menonaktifkan' : 'Mengaktifkan';
    const confirmBtnColor = item.is_aktif ? '#e11d48' : '#00B9AD';

    Swal.fire({
        title: `${actionText} Akses?`,
        html: `Apakah Anda yakin ingin ${actionText.toLowerCase()} akses SISOVI untuk <b>${item.nama_lengkap_gelar}</b>?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: confirmBtnColor,
        cancelButtonColor: '#94a3b8',
        confirmButtonText: `Ya, ${actionText}`,
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(
                route('kontrol-pegawai.toggle-status', item.user_id),
                {},
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Diperbarui',
                            text: `Akses pegawai berhasil diubah.`,
                            timer: 1800,
                            showConfirmButton: false,
                        });
                    },
                }
            );
        }
    });
};

// Helper Format Role Badge (4 Role: Superadmin, Administrator, Petugas Pelayanan, Kasir, Belum Diatur)
const getRoleBadgeClass = (role, isSuper) => {
    if (isSuper || role === 'Superadmin') {
        return 'bg-amber-100 text-amber-800 border-amber-300 font-black';
    }
    switch (role) {
        case 'Administrator':
        case 'Admin':
            return 'bg-purple-100 text-purple-800 border-purple-200 font-bold';
        case 'Petugas Pelayanan':
            return 'bg-teal-100 text-teal-800 border-teal-200 font-bold';
        case 'Kasir':
            return 'bg-emerald-100 text-emerald-800 border-emerald-200 font-bold';
        case 'Belum Diatur':
            return 'bg-slate-100 text-slate-500 border-slate-300 font-semibold';
        default:
            return 'bg-slate-100 text-slate-700 border-slate-200 font-semibold';
    }
};

const moduleList = [
    { key: 'akses_antrian', label: 'Antrian & Tiket', icon: 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z', category: 'Pelayanan' },
    { key: 'akses_pemeriksaan', label: 'Screening & Medis', icon: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', category: 'Pelayanan' },
    { key: 'akses_billing', label: 'Kode Billing', icon: 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z', category: 'Pelayanan' },
    { key: 'akses_pembayaran', label: 'Kasir & Pembayaran', icon: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', category: 'Pelayanan' },
    { key: 'akses_rekonsiliasi', label: 'Rekonsiliasi Harian', icon: 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z', category: 'Pelayanan' },
    { key: 'akses_penerimaan_stok', label: 'Penerimaan Stok Pusat', icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', category: 'Logistik' },
    { key: 'akses_mutasi_stok', label: 'Mutasi Stok Antar Unit', icon: 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4', category: 'Logistik' },
    { key: 'akses_master_pelayanan', label: 'Master Pelayanan & Unit', icon: 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', category: 'Master' },
    { key: 'akses_master_screening', label: 'Master Soal Screening', icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', category: 'Master' },
    { key: 'akses_kontrol_pegawai', label: 'Kontrol Pegawai & Akses', icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', category: 'Master' },
];
</script>

<template>
    <Head title="Kontrol Pegawai & Hak Akses - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-black text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Kontrol Data Pegawai & Hak Akses</span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-100 text-[#008a82] font-bold border border-teal-200">
                            SISOVI
                        </span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kelola data pegawai aktif dan hak otorisasi modul operasional BKK Kelas I Bandung
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-5 max-w-7xl mx-auto">
            <!-- ============================================================== -->
            <!-- 1. KPI SUMMARY CARDS (4 ROLE UTAMA SISOVI + BELUM DIATUR)      -->
            <!-- ============================================================== -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <!-- Total Pegawai Aktif -->
                <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-teal-50 text-[#00B9AD] border border-teal-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider truncate">Pegawai Aktif</p>
                        <p class="text-lg font-black text-slate-800 font-mono">{{ statistics.total_pegawai_aktif }}</p>
                    </div>
                </div>

                <!-- Superadmin (Eka Rahayu) -->
                <div class="bg-white p-3.5 rounded-2xl border border-amber-200/90 bg-amber-50/20 shadow-2xs flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-amber-700 tracking-wider truncate">Superadmin</p>
                        <p class="text-lg font-black text-amber-900 font-mono">{{ statistics.total_superadmin }}</p>
                    </div>
                </div>

                <!-- Administrator -->
                <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-700 border border-purple-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider truncate">Administrator</p>
                        <p class="text-lg font-black text-slate-800 font-mono">{{ statistics.total_admin }}</p>
                    </div>
                </div>

                <!-- Petugas Pelayanan -->
                <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 border border-teal-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider truncate">Pelayanan</p>
                        <p class="text-lg font-black text-slate-800 font-mono">{{ statistics.total_pelayanan }}</p>
                    </div>
                </div>

                <!-- Kasir / Bendahara -->
                <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider truncate">Kasir</p>
                        <p class="text-lg font-black text-slate-800 font-mono">{{ statistics.total_kasir }}</p>
                    </div>
                </div>

                <!-- Belum Diatur -->
                <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 border border-slate-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider truncate">Belum Diatur</p>
                        <p class="text-lg font-black text-slate-800 font-mono">{{ statistics.total_belum_diatur }}</p>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- 2. FILTER & PENCARIAN                                          -->
            <!-- ============================================================== -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-2xs space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                    <!-- Search Input -->
                    <div class="lg:col-span-2 relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input
                            v-model="search"
                            @keyup.enter="handleFilter"
                            type="text"
                            placeholder="Cari nama pegawai, NIP, atau username..."
                            class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition placeholder-slate-400"
                        />
                    </div>

                    <!-- Filter Unit Kerja -->
                    <div>
                        <select
                            v-model="selectedUnitKerja"
                            @change="handleFilter"
                            class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition bg-white text-slate-700"
                        >
                            <option value="">Semua Unit Kerja</option>
                            <option v-for="uk in unitKerjaList" :key="uk.id" :value="uk.id">
                                {{ uk.nama_unit_kerja }}
                            </option>
                        </select>
                    </div>

                    <!-- Filter Role (4 Role Utama + Belum Diatur) -->
                    <div>
                        <select
                            v-model="selectedRole"
                            @change="handleFilter"
                            class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition bg-white text-slate-700"
                        >
                            <option value="">Semua Peran (Role)</option>
                            <option value="Superadmin">Superadmin</option>
                            <option value="Administrator">Administrator</option>
                            <option value="Petugas Pelayanan">Petugas Pelayanan</option>
                            <option value="Kasir">Kasir</option>
                            <option value="Belum Diatur">Belum Diatur (Menu Utama)</option>
                        </select>
                    </div>

                    <!-- Filter Status Akses & Tombol Reset -->
                    <div class="flex items-center gap-2">
                        <select
                            v-model="selectedStatusAkses"
                            @change="handleFilter"
                            class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition bg-white text-slate-700"
                        >
                            <option value="">Semua Status Akses</option>
                            <option value="aktif">Akses Diizinkan</option>
                            <option value="nonaktif">Akses Dinonaktifkan</option>
                            <option value="belum_diatur">Belum Diatur</option>
                        </select>

                        <button
                            @click="resetFilter"
                            type="button"
                            title="Reset Filter"
                            class="p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-xl border border-slate-300 shrink-0 transition"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- 3. TABEL DATA PEGAWAI AKTIF & HAK AKSES                        -->
            <!-- ============================================================== -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-700">
                            Daftar Pegawai Aktif BKK Kelas I Bandung ({{ items.total }} Data)
                        </h2>
                    </div>
                    <div class="text-[11px] text-slate-500 font-medium">
                        Halaman {{ items.current_page }} dari {{ items.last_page }}
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100/80 text-slate-700 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4 min-w-[220px]">Pegawai & Identitas</th>
                                <th class="py-3 px-4 min-w-[200px]">Unit Kerja & Jabatan</th>
                                <th class="py-3 px-4 min-w-[140px] text-center">Peran (Role) SISOVI</th>
                                <th class="py-3 px-4 min-w-[220px]">Ringkasan Izin Modul</th>
                                <th class="py-3 px-4 w-28 text-center">Status Akses</th>
                                <th class="py-3 px-4 w-32 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(item, idx) in items.data"
                                :key="item.id"
                                :class="[
                                    item.is_protected_superadmin ? 'bg-amber-50/40 hover:bg-amber-50/60' : 'hover:bg-slate-50/80',
                                    !item.is_aktif ? 'opacity-70 bg-slate-50/50' : ''
                                ]"
                                class="transition duration-100"
                            >
                                <!-- No -->
                                <td class="py-3 px-4 text-center text-slate-500 font-mono text-[11px]">
                                    {{ (items.current_page - 1) * items.per_page + idx + 1 }}
                                </td>

                                <!-- Pegawai & Identitas -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <!-- Avatar / Foto Profil -->
                                        <div class="relative w-9 h-9 rounded-full overflow-hidden shrink-0 border border-slate-200 bg-teal-50 text-[#00B9AD] flex items-center justify-center font-black text-xs shadow-2xs">
                                            <img
                                                v-if="item.foto_url"
                                                :src="item.foto_url"
                                                :alt="item.nama_lengkap"
                                                class="w-full h-full object-cover"
                                            />
                                            <span v-else>
                                                {{ (item.nama_lengkap || 'P').charAt(0).toUpperCase() }}
                                            </span>
                                        </div>

                                        <!-- Nama & NIP -->
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-800 text-xs">
                                                    {{ item.nama_lengkap_gelar }}
                                                </span>
                                                <!-- Superadmin Crown Tag -->
                                                <span
                                                    v-if="item.is_protected_superadmin"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded-md bg-amber-100 text-amber-900 border border-amber-300 text-[9px] font-black tracking-tight"
                                                    title="Superadmin Utama Permanen (Tidak dapat diganti)"
                                                >
                                                    🔒 UTAMA
                                                </span>
                                            </div>
                                            <p class="text-[10px] text-slate-500 font-mono mt-0.5">
                                                NIP: {{ item.nip || '-' }} &bull; User: {{ item.username || '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Unit Kerja & Jabatan -->
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-slate-800 text-[11px] leading-tight">
                                        {{ item.nama_unit_kerja }}
                                    </p>
                                    <p class="text-[10px] text-slate-500 mt-0.5 line-clamp-1" :title="item.jabatan">
                                        {{ item.jabatan }}
                                    </p>
                                </td>

                                <!-- Role SISOVI -->
                                <td class="py-3 px-4 text-center">
                                    <span
                                        :class="getRoleBadgeClass(item.role, item.is_protected_superadmin)"
                                        class="inline-block px-2.5 py-1 rounded-lg text-[10px] border tracking-wide uppercase shadow-2xs"
                                    >
                                        {{ item.role }}
                                    </span>
                                </td>

                                <!-- Ringkasan Izin Modul -->
                                <td class="py-3 px-4">
                                    <div v-if="item.is_protected_superadmin || item.role === 'Superadmin'" class="text-[11px] font-bold text-amber-800 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Seluruh Modul & Konfigurasi Sistem</span>
                                    </div>
                                    <div v-else-if="item.role === 'Belum Diatur' || !item.has_hak_akses" class="text-[11px] text-slate-500 font-medium italic flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                        <span>Hanya Halaman Menu Utama (Dashboard)</span>
                                    </div>
                                    <div v-else class="flex flex-wrap gap-1">
                                        <template v-for="m in moduleList" :key="m.key">
                                            <span
                                                v-if="item.permissions?.[m.key]"
                                                class="px-1.5 py-0.5 rounded text-[9px] font-medium bg-slate-100 text-slate-700 border border-slate-200"
                                            >
                                                {{ m.label }}
                                            </span>
                                        </template>
                                    </div>
                                </td>

                                <!-- Status Akses -->
                                <td class="py-3 px-4 text-center">
                                    <span
                                        v-if="item.role === 'Belum Diatur' || !item.has_hak_akses"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-300"
                                        title="Belum diatur di SISOVI"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Belum Diatur</span>
                                    </span>
                                    <span
                                        v-else-if="item.is_aktif"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Aktif</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="py-3 px-4 text-center">
                                    <!-- Jika Protected Superadmin (Eka Rahayu): Terkunci Permanen -->
                                    <div v-if="item.is_protected_superadmin" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-amber-100/70 text-amber-900 border border-amber-300 text-[10px] font-black cursor-not-allowed">
                                        <svg class="w-3.5 h-3.5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span>Terkunci</span>
                                    </div>

                                    <!-- Pegawai Lainnya: Tombol Edit & Toggle Status -->
                                    <div v-else class="flex items-center justify-center gap-1.5">
                                        <button
                                            @click="openEditModal(item)"
                                            type="button"
                                            class="p-1.5 rounded-lg text-teal-700 hover:bg-teal-50 border border-teal-200 transition"
                                            title="Ubah Hak Akses"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <button
                                            @click="toggleStatus(item)"
                                            type="button"
                                            :class="item.is_aktif ? 'text-rose-600 hover:bg-rose-50 border-rose-200' : 'text-emerald-600 hover:bg-emerald-50 border-emerald-200'"
                                            class="p-1.5 rounded-lg border transition"
                                            :title="item.is_aktif ? 'Nonaktifkan Akses' : 'Aktifkan Akses'"
                                        >
                                            <svg v-if="item.is_aktif" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                            <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="items.data.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <svg class="w-10 h-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <span class="text-xs font-semibold">Tidak ada data pegawai yang sesuai filter.</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div v-if="items.total > items.per_page" class="px-5 py-3 border-t border-slate-100 flex items-center justify-between gap-3 bg-slate-50/50">
                    <p class="text-xs text-slate-500 font-medium">
                        Menampilkan <span class="font-bold text-slate-800">{{ (items.current_page - 1) * items.per_page + 1 }}</span> s/d <span class="font-bold text-slate-800">{{ Math.min(items.current_page * items.per_page, items.total) }}</span> dari <span class="font-bold text-slate-800">{{ items.total }}</span> pegawai
                    </p>
                    <div class="flex items-center gap-1">
                        <template v-for="(link, lIdx) in items.links" :key="lIdx">
                            <button
                                v-if="link.url"
                                @click="router.get(link.url, {}, { preserveState: true, replace: true })"
                                :class="[
                                    link.active ? 'bg-[#00B9AD] text-white font-bold' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200',
                                    'px-3 py-1.5 rounded-xl text-xs transition'
                                ]"
                                v-html="link.label"
                            ></button>
                            <span
                                v-else
                                class="px-3 py-1.5 rounded-xl text-xs text-slate-400 border border-slate-100"
                                v-html="link.label"
                            ></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- 4. MODAL EDIT HAK AKSES PEGAWAI                                -->
        <!-- ============================================================== -->
        <div
            v-if="showModal && selectedPegawai"
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
                <!-- Modal Header -->
                <div class="px-6 py-4.5 bg-gradient-to-r from-teal-600 to-[#00B9AD] text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-white shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-black tracking-tight uppercase">Atur Hak Akses Pegawai SISOVI</h3>
                            <p class="text-xs text-teal-100 mt-0.5">{{ selectedPegawai.nama_lengkap_gelar }} &bull; NIP: {{ selectedPegawai.nip }}</p>
                        </div>
                    </div>
                    <button
                        @click="closeModal"
                        type="button"
                        class="p-1 rounded-xl text-white/80 hover:text-white hover:bg-white/20 transition"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body Form -->
                <form @submit.prevent="submitHakAkses" class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <!-- Info Pegawai Box -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <span class="text-slate-400 font-semibold block text-[10px] uppercase">Unit Kerja SIMPLY2:</span>
                            <span class="font-bold text-slate-800">{{ selectedPegawai.nama_unit_kerja }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-slate-400 font-semibold block text-[10px] uppercase">Jabatan:</span>
                            <span class="font-bold text-slate-800">{{ selectedPegawai.jabatan }}</span>
                        </div>
                    </div>

                    <!-- Role Preset Selector (4 Role) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Pilih Peran Utama (Role) <span class="text-rose-500">*</span>
                        </label>
                        <select
                            v-model="form.role"
                            @change="onRoleChange"
                            class="w-full py-2.5 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition bg-white text-slate-800 font-semibold"
                        >
                            <option value="Petugas Pelayanan">Petugas Pelayanan / Medis (Antrian, Screening, Billing, Kasir, Rekonsiliasi, Laporan Stok)</option>
                            <option value="Kasir">Kasir / Bendahara (Antrian, Billing, Kasir/Pembayaran, Rekonsiliasi, Laporan Stok)</option>
                            <option value="Administrator">Administrator (Akses Penuh Seluruh Modul Operasional & Master Data)</option>
                            <option value="Superadmin">Superadmin (Akses Penuh Sistem)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">
                            Pilihan peran akan otomatis mengatur izin modul di bawah ini sesuai standar operasional yang dipilih.
                        </p>
                    </div>

                    <!-- Status Akses SISOVI (Aktif / Nonaktif) -->
                    <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50/50 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-800 block">Izin Akses Masuk SISOVI</span>
                            <span class="text-[11px] text-slate-500">Jika dinonaktifkan, pegawai ini tidak dapat membuka fitur di sistem SISOVI</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" v-model="form.is_aktif" class="sr-only peer" />
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#00B9AD]"></div>
                        </label>
                    </div>

                    <!-- Granular Permission Toggles (Modul-modul SISOVI) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-xs font-black text-slate-800 uppercase tracking-wider">
                                Rincian Hak Akses Modul SISOVI
                            </label>
                            <span class="text-[10px] font-bold text-teal-600 bg-teal-50 px-2 py-0.5 rounded-md border border-teal-200">
                                Mengikuti Preset [{{ form.role }}]
                            </span>
                        </div>

                        <!-- 3 Kelompok Modul -->
                        <div class="space-y-4">
                            <!-- Kelompok 1: Pelayanan & Kasir -->
                            <div class="border border-slate-200 rounded-2xl p-3 bg-white">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 bg-teal-50 px-2 py-0.5 rounded-md inline-block mb-2.5">
                                    1. Pelayanan, Pemeriksaan & Kasir
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_antrian" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Antrian & Tiket</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_pemeriksaan" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Pemeriksaan & Screening</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_billing" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Kode Billing</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_pembayaran" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Kasir & Pembayaran</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_icv" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Input & Pengambilan ICV</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_rekonsiliasi" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Rekonsiliasi Pengeluaran Harian</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Kelompok 2: Logistik & Stok Vaksin -->
                            <div class="border border-slate-200 rounded-2xl p-3 bg-white">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md inline-block mb-2.5">
                                    2. Logistik & Distribusi Vaksin
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_penerimaan_stok" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Penerimaan dari Pusat</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_mutasi_stok" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Mutasi Stok Antar Unit</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer sm:col-span-2">
                                        <input type="checkbox" v-model="form.akses_laporan_stok" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Dashboard & Laporan Stok Vaksin</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Kelompok 3: Master Data & Konfigurasi -->
                            <div class="border border-slate-200 rounded-2xl p-3 bg-white">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md inline-block mb-2.5">
                                    3. Master Data & Otorisasi
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_master_pelayanan" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Master Pelayanan & Unit</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer">
                                        <input type="checkbox" v-model="form.akses_master_screening" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Master Pertanyaan Screening</span>
                                    </label>
                                    <label class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-slate-50 border border-slate-100 cursor-pointer sm:col-span-2">
                                        <input type="checkbox" v-model="form.akses_kontrol_pegawai" class="rounded text-[#00B9AD] focus:ring-[#00B9AD]" />
                                        <span class="font-medium text-slate-700">Kontrol Pegawai & Hak Akses</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan / Keterangan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Catatan Khusus (Opsional)
                        </label>
                        <input
                            v-model="form.catatan"
                            type="text"
                            placeholder="Contoh: Petugas kasir shift pagi Wilker Cirebon..."
                            class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                        />
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button
                            @click="closeModal"
                            type="button"
                            class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#008a82] rounded-xl shadow-xs transition disabled:opacity-50 flex items-center gap-1.5"
                        >
                            <svg v-if="form.processing" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Simpan Hak Akses</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
