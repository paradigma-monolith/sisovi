<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    activeTab: {
        type: String,
        default: 'vaksinasi',
    },
    tanggalMulai: {
        type: String,
        required: true,
    },
    tanggalSelesai: {
        type: String,
        required: true,
    },
    selectedUnitKerja: {
        type: Object,
        default: null,
    },
    selectedUnitKerjaId: {
        type: [String, Number],
        default: null,
    },
    isUnitKerjaLocked: {
        type: Boolean,
        default: false,
    },
    allUnitKerja: {
        type: Array,
        default: () => [],
    },
    statusVaksinasi: {
        type: String,
        default: 'semua',
    },
    statusPembayaran: {
        type: String,
        default: 'semua',
    },
    search: {
        type: String,
        default: '',
    },
    laporanVaksinasi: {
        type: Array,
        default: () => [],
    },
    laporanBilling: {
        type: Array,
        default: () => [],
    },
    statsVaksinasi: {
        type: Object,
        default: () => ({
            total_pasien: 0,
            disetujui: 0,
            ditunda: 0,
            ditolak: 0,
            belum_diperiksa: 0,
        }),
    },
    statsBilling: {
        type: Object,
        default: () => ({
            total_billing: 0,
            total_nominal: 0,
            total_lunas: 0,
            total_belum_lunas: 0,
            jumlah_lunas: 0,
            jumlah_belum_lunas: 0,
        }),
    },
});

// State Tab & Filter
const currentTab = ref(props.activeTab);
const filterTanggalMulai = ref(props.tanggalMulai);
const filterTanggalSelesai = ref(props.tanggalSelesai);
const filterUnitKerjaId = ref(props.selectedUnitKerjaId || '');
const filterStatusVaksinasi = ref(props.statusVaksinasi);
const filterStatusPembayaran = ref(props.statusPembayaran);
const searchQuery = ref(props.search);

// Ganti tab (vaksinasi / billing)
const switchTab = (tab) => {
    currentTab.value = tab;
    applyFilter();
};

// Eksekusi filter ke backend
const applyFilter = () => {
    router.get(
        route('laporan.index'),
        {
            tab: currentTab.value,
            tanggal_mulai: filterTanggalMulai.value,
            tanggal_selesai: filterTanggalSelesai.value,
            unit_kerja_id: filterUnitKerjaId.value || undefined,
            status_vaksinasi: filterStatusVaksinasi.value,
            status_pembayaran: filterStatusPembayaran.value,
            search: searchQuery.value || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// Tombol shortcut tanggal
const setQuickDate = (preset) => {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    const todayStr = `${yyyy}-${mm}-${dd}`;

    if (preset === 'today') {
        filterTanggalMulai.value = todayStr;
        filterTanggalSelesai.value = todayStr;
    } else if (preset === 'last7') {
        const d = new Date();
        d.setDate(d.getDate() - 7);
        const y7 = d.getFullYear();
        const m7 = String(d.getMonth() + 1).padStart(2, '0');
        const d7 = String(d.getDate()).padStart(2, '0');
        filterTanggalMulai.value = `${y7}-${m7}-${d7}`;
        filterTanggalSelesai.value = todayStr;
    } else if (preset === 'thisMonth') {
        filterTanggalMulai.value = `${yyyy}-${mm}-01`;
        filterTanggalSelesai.value = todayStr;
    } else if (preset === 'thisYear') {
        filterTanggalMulai.value = `${yyyy}-01-01`;
        filterTanggalSelesai.value = todayStr;
    }
    applyFilter();
};

// Deteksi preset aktif berdasarkan filter tanggal
const activePreset = computed(() => {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    const todayStr = `${yyyy}-${mm}-${dd}`;

    const d = new Date();
    d.setDate(d.getDate() - 7);
    const y7 = d.getFullYear();
    const m7 = String(d.getMonth() + 1).padStart(2, '0');
    const d7 = String(d.getDate()).padStart(2, '0');
    const last7Str = `${y7}-${m7}-${d7}`;

    const thisMonthStart = `${yyyy}-${mm}-01`;
    const thisYearStart = `${yyyy}-01-01`;

    const m = filterTanggalMulai.value;
    const s = filterTanggalSelesai.value;

    if (m === todayStr && s === todayStr) return 'today';
    if (m === last7Str && s === todayStr) return 'last7';
    if (m === thisMonthStart && s === todayStr) return 'thisMonth';
    if (m === thisYearStart && s === todayStr) return 'thisYear';
    return null;
});

// URL Export Excel
const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (filterTanggalMulai.value) params.append('tanggal_mulai', filterTanggalMulai.value);
    if (filterTanggalSelesai.value) params.append('tanggal_selesai', filterTanggalSelesai.value);
    if (filterUnitKerjaId.value) params.append('unit_kerja_id', filterUnitKerjaId.value);
    if (searchQuery.value) params.append('search', searchQuery.value);

    if (currentTab.value === 'vaksinasi') {
        if (filterStatusVaksinasi.value) params.append('status_vaksinasi', filterStatusVaksinasi.value);
        return route('laporan.export-vaksinasi') + '?' + params.toString();
    } else {
        if (filterStatusPembayaran.value) params.append('status_pembayaran', filterStatusPembayaran.value);
        return route('laporan.export-billing') + '?' + params.toString();
    }
});

// Helper formatting
const formatRupiah = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(num);
};

const formatTanggalIndo = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });
    } catch {
        return dateStr;
    }
};

const formatWaktuIndo = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
        }) + ' WIB';
    } catch {
        return dateStr;
    }
};
</script>

<template>
    <Head title="Laporan Operasional & Keuangan - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-xl font-black text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Laporan Operasional & Keuangan</span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-100 text-[#008a82] font-bold border border-teal-200">
                            SISOVI
                        </span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Rekapitulasi data pelayanan vaksinasi internasional dan penerbitan kode billing SIMPONI BKK Kelas I Bandung.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Filter Bar Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                <!-- Row 1: Tab Switcher & Export -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <!-- Tab Pills -->
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1">
                        <button
                            @click="switchTab('vaksinasi')"
                            :class="[
                                'px-4 py-2 rounded-lg font-bold text-xs transition flex items-center gap-2',
                                currentTab === 'vaksinasi'
                                    ? 'bg-[#00B9AD] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60'
                            ]"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Laporan Vaksinasi ({{ statsVaksinasi.total_pasien }})</span>
                        </button>
                        <button
                            @click="switchTab('billing')"
                            :class="[
                                'px-4 py-2 rounded-lg font-bold text-xs transition flex items-center gap-2',
                                currentTab === 'billing'
                                    ? 'bg-[#00B9AD] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60'
                            ]"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                            </svg>
                            <span>Laporan Billing & PNBP ({{ statsBilling.total_billing }})</span>
                        </button>
                    </div>

                    <!-- Quick Date Shortcut Buttons -->
                    <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-xs">
                        <button
                            type="button"
                            @click="setQuickDate('today')"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                activePreset === 'today'
                                    ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                            ]"
                        >
                            Hari Ini
                        </button>
                        <button
                            type="button"
                            @click="setQuickDate('last7')"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                activePreset === 'last7'
                                    ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                            ]"
                        >
                            7 Hari
                        </button>
                        <button
                            type="button"
                            @click="setQuickDate('thisMonth')"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                activePreset === 'thisMonth'
                                    ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                            ]"
                        >
                            Bulan Ini
                        </button>
                        <button
                            type="button"
                            @click="setQuickDate('thisYear')"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                activePreset === 'thisYear'
                                    ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                            ]"
                        >
                            Tahun Ini
                        </button>
                    </div>
                </div>

                <!-- Row 2: Date Range, Unit Kerja & Search -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 text-xs">
                    <!-- Tanggal Mulai -->
                    <div class="lg:col-span-3">
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                        <input
                            type="date"
                            v-model="filterTanggalMulai"
                            @change="applyFilter"
                            class="w-full rounded-xl border-slate-300 py-1.5 px-3 text-xs font-semibold text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                    </div>

                    <!-- Tanggal Selesai -->
                    <div class="lg:col-span-3">
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                        <input
                            type="date"
                            v-model="filterTanggalSelesai"
                            @change="applyFilter"
                            class="w-full rounded-xl border-slate-300 py-1.5 px-3 text-xs font-semibold text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                    </div>

                    <!-- Unit Kerja -->
                    <div class="lg:col-span-3">
                        <label class="block font-bold text-slate-700 mb-1">Unit Kerja</label>
                        <select
                            v-model="filterUnitKerjaId"
                            @change="applyFilter"
                            :disabled="isUnitKerjaLocked && !$page.props.auth.user?.is_superadmin && !$page.props.auth.user?.is_protected_superadmin && $page.props.auth.user?.role !== 'Administrator' && $page.props.auth.user?.role !== 'Superadmin'"
                            class="w-full rounded-xl border-slate-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">Semua Unit Kerja</option>
                            <option
                                v-for="uk in allUnitKerja"
                                :key="uk.id || uk.id_unit_kerja"
                                :value="uk.id || uk.id_unit_kerja"
                            >
                                {{ uk.nama_unit_kerja || uk.unit_kerja }}
                            </option>
                        </select>
                    </div>

                    <!-- Sub-Filter per Tab -->
                    <div class="lg:col-span-3">
                        <template v-if="currentTab === 'vaksinasi'">
                            <label class="block font-bold text-slate-700 mb-1">Status Keputusan</label>
                            <select
                                v-model="filterStatusVaksinasi"
                                @change="applyFilter"
                                class="w-full rounded-xl border-slate-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                            >
                                <option value="semua">Semua Status</option>
                                <option value="disetujui">Disetujui (Lolos)</option>
                                <option value="ditunda">Ditunda</option>
                                <option value="ditolak">Ditolak</option>
                                <option value="belum_diperiksa">Belum Diperiksa</option>
                            </select>
                        </template>
                        <template v-else>
                            <label class="block font-bold text-slate-700 mb-1">Status Pembayaran</label>
                            <select
                                v-model="filterStatusPembayaran"
                                @change="applyFilter"
                                class="w-full rounded-xl border-slate-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                            >
                                <option value="semua">Semua Status</option>
                                <option value="sudah_dibayar">Lunas (Sudah Dibayar)</option>
                                <option value="belum_dibayar">Belum Dibayar</option>
                            </select>
                        </template>
                    </div>
                </div>

                <!-- Row 3: Live Search & Export Button -->
                <div class="pt-2 flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="relative w-full flex-1">
                        <input
                            v-model="searchQuery"
                            @keyup.enter="applyFilter"
                            type="text"
                            :placeholder="currentTab === 'vaksinasi' ? 'Cari nama pasien, NIK, paspor, no antrian... (tekan enter)' : 'Cari kode billing, no struk, nama pasien, paspor... (tekan enter)'"
                            class="w-full rounded-xl border-slate-300 py-2 pl-9 pr-24 text-xs text-slate-800 placeholder-slate-400 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <button
                            @click="applyFilter"
                            type="button"
                            class="absolute right-1.5 top-1 px-3 py-1 bg-slate-800 text-white rounded-lg text-xs font-bold hover:bg-slate-700 transition"
                        >
                            Cari
                        </button>
                    </div>

                    <!-- Tombol Export Excel Utama -->
                    <div class="flex items-center justify-end w-full sm:w-auto shrink-0">
                        <a
                            :href="exportUrl"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 w-full sm:w-auto rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/30 transition cursor-pointer"
                            :title="`Unduh file Excel untuk ${currentTab === 'vaksinasi' ? 'Laporan Vaksinasi' : 'Laporan Billing'}`"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Export Excel .xlsx ({{ currentTab === 'vaksinasi' ? 'Vaksinasi' : 'Billing' }})</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- KPI Summary Cards: Vaksinasi -->
            <div v-if="currentTab === 'vaksinasi'" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Terdaftar</span>
                        <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-slate-800 mt-2">
                        {{ statsVaksinasi.total_pasien }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">Pengguna jasa terdaftar</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Disetujui / Lolos</span>
                        <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-emerald-700 mt-2">
                        {{ statsVaksinasi.disetujui }}
                    </div>
                    <span class="text-[11px] text-emerald-600 font-medium mt-0.5 block">Lolos pemeriksaan kesehatan</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Ditunda</span>
                        <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-amber-700 mt-2">
                        {{ statsVaksinasi.ditunda }}
                    </div>
                    <span class="text-[11px] text-amber-600 font-medium mt-0.5 block">Pemeriksaan ditunda medis</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-rose-700 uppercase tracking-wider">Ditolak / Belum</span>
                        <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-rose-700 mt-2">
                        {{ statsVaksinasi.ditolak + statsVaksinasi.belum_diperiksa }}
                    </div>
                    <span class="text-[11px] text-rose-600 font-medium mt-0.5 block">{{ statsVaksinasi.ditolak }} ditolak, {{ statsVaksinasi.belum_diperiksa }} antri</span>
                </div>
            </div>

            <!-- KPI Summary Cards: Billing -->
            <div v-else class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Billing</span>
                        <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-slate-800 mt-2">
                        {{ statsBilling.total_billing }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">Kode billing diterbitkan</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Penerimaan Lunas</span>
                        <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs font-mono">
                            Rp
                        </span>
                    </div>
                    <div class="text-xl sm:text-2xl font-black text-emerald-700 mt-2 truncate">
                        {{ formatRupiah(statsBilling.total_lunas) }}
                    </div>
                    <span class="text-[11px] text-emerald-600 font-medium mt-0.5 block">{{ statsBilling.jumlah_lunas }} transaksi lunas</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Belum Terbayar</span>
                        <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-xs font-mono">
                            Rp
                        </span>
                    </div>
                    <div class="text-xl sm:text-2xl font-black text-amber-700 mt-2 truncate">
                        {{ formatRupiah(statsBilling.total_belum_lunas) }}
                    </div>
                    <span class="text-[11px] text-amber-600 font-medium mt-0.5 block">{{ statsBilling.jumlah_belum_lunas }} billing tertunda</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-[#008a82] uppercase tracking-wider">Total Estimasi PNBP</span>
                        <span class="w-8 h-8 rounded-xl bg-teal-100 text-[#008a82] flex items-center justify-center font-bold text-xs font-mono">
                            Rp
                        </span>
                    </div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800 mt-2 truncate">
                        {{ formatRupiah(statsBilling.total_nominal) }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">Total keseluruhan tagihan</span>
                </div>
            </div>

            <!-- Main Data Table Container -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <!-- Table Header Bar -->
                <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            {{ currentTab === 'vaksinasi' ? 'Daftar Laporan Pelayanan Vaksinasi' : 'Daftar Laporan Penerbitan Kode Billing & PNBP' }}
                        </h3>
                        <span class="text-xs text-slate-400">
                            ({{ currentTab === 'vaksinasi' ? laporanVaksinasi.length : laporanBilling.length }} data)
                        </span>
                    </div>

                    <div class="flex items-center gap-3 text-xs text-slate-500 font-medium">
                        <span>Periode: <strong>{{ formatTanggalIndo(filterTanggalMulai) }}</strong> s/d <strong>{{ formatTanggalIndo(filterTanggalSelesai) }}</strong></span>
                    </div>
                </div>

                <!-- TABLE: LAPORAN VAKSINASI -->
                <div v-if="currentTab === 'vaksinasi'" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-4 text-center w-12">No</th>
                                <th class="py-3 px-4 w-28">No. Antrian</th>
                                <th class="py-3 px-4 min-w-[200px]">Pengguna Jasa</th>
                                <th class="py-3 px-4 min-w-[150px]">Layanan / Vaksin</th>
                                <th class="py-3 px-4 min-w-[120px]">Negara</th>
                                <th class="py-3 px-4 min-w-[160px]">Unit Kerja</th>
                                <th class="py-3 px-4 w-36">Status Medis</th>
                                <th class="py-3 px-4 min-w-[160px]">Tanda Vital & Petugas</th>
                                <th class="py-3 px-4 w-28 text-center">Tgl Layanan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Empty State -->
                            <tr v-if="laporanVaksinasi.length === 0">
                                <td colspan="9" class="text-center py-12 text-slate-400">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="font-semibold text-sm text-slate-500">
                                        Tidak ada data pelayanan vaksinasi pada periode filter ini.
                                    </p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Silakan ubah rentang tanggal atau pilihan unit kerja.
                                    </p>
                                </td>
                            </tr>

                            <!-- Data Rows -->
                            <tr
                                v-for="(item, idx) in laporanVaksinasi"
                                :key="item.id_pendaftaran"
                                class="hover:bg-slate-50/80 transition-colors"
                            >
                                <td class="py-3.5 px-4 text-center text-slate-400 font-mono text-xs">
                                    {{ idx + 1 }}
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="px-2.5 py-1 rounded-xl bg-slate-900 text-white font-mono font-black text-xs tracking-wider shadow-2xs w-fit">
                                        {{ item.antrian?.no_antrian || '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm">
                                        {{ item.pengguna_jasa?.nama || '-' }}
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium mt-1 flex-wrap">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                            {{ item.pengguna_jasa?.jenis_kelamin === 'L' ? 'Laki-laki' : (item.pengguna_jasa?.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                                        </span>
                                        <span>&bull;</span>
                                        <span>{{ item.pengguna_jasa?.usia ? item.pengguna_jasa.usia + ' Thn' : '-' }}</span>
                                        <span>&bull;</span>
                                        <span class="font-mono text-slate-700 font-semibold">
                                            Paspor: {{ item.pengguna_jasa?.no_passport || '-' }}
                                        </span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div v-if="item.pelayanan?.length > 0" class="flex flex-wrap gap-1 max-w-[200px]">
                                        <span
                                            v-for="pel in item.pelayanan"
                                            :key="pel.id_pengguna_jasa_pelayanan || pel.id_pelayanan_unit_kerja"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-teal-50 text-[#008a82] border border-teal-200/70"
                                        >
                                            {{ pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan || pel.jenis_pelayanan?.nama_pelayanan || 'Pelayanan' }}
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-slate-400 italic">-</span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800 text-xs">
                                        {{ item.pengguna_jasa?.negara_tujuan || '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="text-xs font-semibold text-slate-700">
                                        {{ item.unit_kerja?.nama_unit_kerja || item.unit_kerja?.unit_kerja || '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <span
                                        v-if="item.pemeriksaan_kesehatan?.hasil_pemeriksaan === 'disetujui'"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300"
                                    >
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Disetujui</span>
                                    </span>
                                    <span
                                        v-else-if="item.pemeriksaan_kesehatan?.hasil_pemeriksaan === 'ditunda'"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300"
                                    >
                                        <svg class="w-3 h-3 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Ditunda</span>
                                    </span>
                                    <span
                                        v-else-if="item.pemeriksaan_kesehatan?.hasil_pemeriksaan === 'ditolak'"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300"
                                    >
                                        <svg class="w-3 h-3 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        <span>Ditolak</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600"
                                    >
                                        Belum Diperiksa
                                    </span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="space-y-0.5 text-[11px]">
                                        <div v-if="item.pemeriksaan_kesehatan?.sistol" class="text-slate-600">
                                            TD: <strong class="font-mono text-slate-800">{{ item.pemeriksaan_kesehatan.sistol }}/{{ item.pemeriksaan_kesehatan.diastol }}</strong> mmHg
                                        </div>
                                        <div v-if="item.pemeriksaan_kesehatan?.suhu" class="text-slate-600">
                                            Suhu: <strong class="font-mono text-slate-800">{{ item.pemeriksaan_kesehatan.suhu }}°C</strong>
                                        </div>
                                        <div class="text-[10px] text-slate-500 font-medium">
                                            Petugas: <span class="text-slate-800 font-bold">{{ item.pemeriksaan_kesehatan?.nama_dokter || item.antrian?.dilayani_oleh || '-' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <div class="font-bold text-slate-800 text-xs">
                                        {{ formatTanggalIndo(item.tanggal_pendaftaran) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ formatWaktuIndo(item.tanggal_pendaftaran) }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- TABLE: LAPORAN BILLING -->
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-4 text-center w-12">No</th>
                                <th class="py-3 px-4 w-40">Kode Billing SIMPONI</th>
                                <th class="py-3 px-4 w-36">No. Struk</th>
                                <th class="py-3 px-4 min-w-[200px]">Pengguna Jasa</th>
                                <th class="py-3 px-4 min-w-[150px]">Layanan / Item</th>
                                <th class="py-3 px-4 min-w-[160px]">Unit Kerja</th>
                                <th class="py-3 px-4 w-36 text-right">Total Tagihan</th>
                                <th class="py-3 px-4 text-center w-32">Status Bayar</th>
                                <th class="py-3 px-4 w-32 text-center">Tgl Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Empty State -->
                            <tr v-if="laporanBilling.length === 0">
                                <td colspan="9" class="text-center py-12 text-slate-400">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="font-semibold text-sm text-slate-500">
                                        Tidak ada data tagihan billing pada periode filter ini.
                                    </p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Silakan ubah rentang tanggal atau pilihan unit kerja.
                                    </p>
                                </td>
                            </tr>

                            <!-- Data Rows -->
                            <tr
                                v-for="(item, idx) in laporanBilling"
                                :key="item.id_billing"
                                class="hover:bg-slate-50/80 transition-colors"
                            >
                                <td class="py-3.5 px-4 text-center text-slate-400 font-mono text-xs">
                                    {{ idx + 1 }}
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-teal-50 border border-teal-200 text-[#008a82] font-mono font-black text-xs tracking-wider">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                        </svg>
                                        <span>{{ item.kode_billing }}</span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <span v-if="item.nomor_struk" class="font-mono text-xs font-bold text-slate-700">
                                        {{ item.nomor_struk }}
                                    </span>
                                    <span v-else class="text-slate-400 italic text-[11px]">-</span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm">
                                        {{ item.pendaftaran?.pengguna_jasa?.nama || '-' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                        Paspor: {{ item.pendaftaran?.pengguna_jasa?.no_passport || '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div v-if="item.pendaftaran?.pelayanan?.length > 0" class="flex flex-wrap gap-1 max-w-[200px]">
                                        <span
                                            v-for="pel in item.pendaftaran.pelayanan"
                                            :key="pel.id_pengguna_jasa_pelayanan || pel.id_pelayanan_unit_kerja"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700"
                                        >
                                            {{ pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan || pel.jenis_pelayanan?.nama_pelayanan || 'Pelayanan' }}
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-slate-400 italic">-</span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="text-xs font-semibold text-slate-700">
                                        {{ item.pendaftaran?.unit_kerja?.nama_unit_kerja || item.pendaftaran?.unit_kerja?.unit_kerja || '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-right">
                                    <div class="font-black font-mono text-xs text-slate-900">
                                        {{ formatRupiah(item.total_biaya) }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <span
                                        v-if="item.status_pembayaran === 'sudah_dibayar'"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"
                                    >
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Lunas</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Belum Bayar</span>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <div class="font-bold text-slate-800 text-xs">
                                        {{ formatTanggalIndo(item.tanggal_tagihan || item.created_at) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ formatWaktuIndo(item.tanggal_tagihan || item.created_at) }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>

                        <!-- Table Footer: Total Nominal -->
                        <tfoot v-if="laporanBilling.length > 0" class="border-t-2 border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">
                            <tr>
                                <td colspan="6" class="py-3 px-4 text-right uppercase tracking-wider text-[11px] text-slate-600">
                                    Total Penerimaan Tagihan:
                                </td>
                                <td class="py-3 px-4 text-right font-black font-mono text-sm text-[#008a82]">
                                    {{ formatRupiah(statsBilling.total_nominal) }}
                                </td>
                                <td colspan="2" class="py-3 px-4 text-slate-500 text-[11px]">
                                    (Lunas: {{ formatRupiah(statsBilling.total_lunas) }})
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
