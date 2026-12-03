<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const props = defineProps({
    tanggal: {
        type: String,
        required: true,
    },
    selectedUnitKerja: {
        type: Object,
        default: null,
    },
    isUnitKerjaLocked: {
        type: Boolean,
        default: true,
    },
    allUnitKerja: {
        type: Array,
        default: () => [],
    },
    pendaftaranList: {
        type: Array,
        default: () => [],
    },
    namaPetugasLogin: {
        type: String,
        default: 'Petugas',
    },
    stats: {
        type: Object,
        default: () => ({
            total_lunas: 0,
            belum_icv: 0,
            sudah_icv: 0,
            sudah_diambil: 0,
        }),
    },
});

// Filter State
const currentDateFilter = ref(props.tanggal);
const selectedUnitKerjaId = ref(
    props.selectedUnitKerja?.id ||
        props.selectedUnitKerja?.id_unit_kerja ||
        (props.allUnitKerja[0]?.id ?? props.allUnitKerja[0]?.id_unit_kerja ?? '')
);
const searchQuery = ref('');
const statusFilter = ref('semua'); // 'semua', 'belum_icv', 'sudah_icv'

const onDateChange = () => {
    router.get(
        route('icv.index'),
        {
            tanggal: currentDateFilter.value,
            unit_kerja_id: selectedUnitKerjaId.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const onUnitKerjaChange = () => {
    router.get(
        route('icv.index'),
        {
            tanggal: currentDateFilter.value,
            unit_kerja_id: selectedUnitKerjaId.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const setQuickDate = (mode) => {
    const today = new Date();
    if (mode === 'yesterday') {
        today.setDate(today.getDate() - 1);
    } else if (mode === 'tomorrow') {
        today.setDate(today.getDate() + 1);
    }
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    currentDateFilter.value = `${yyyy}-${mm}-${dd}`;
    onDateChange();
};

const activeDatePreset = computed(() => {
    const today = new Date();
    const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

    const y = new Date();
    y.setDate(y.getDate() - 1);
    const yesterdayStr = `${y.getFullYear()}-${String(y.getMonth() + 1).padStart(2, '0')}-${String(y.getDate()).padStart(2, '0')}`;

    const t = new Date();
    t.setDate(t.getDate() + 1);
    const tomorrowStr = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;

    if (currentDateFilter.value === todayStr) return 'today';
    if (currentDateFilter.value === yesterdayStr) return 'yesterday';
    if (currentDateFilter.value === tomorrowStr) return 'tomorrow';
    return null;
});

// Deteksi kebutuhan jenis ICV otomatis berdasarkan layanan / item billing pasien
const detectJenisIcv = (item) => {
    const billingNames = (item.billing?.items || []).map((it) => (it.nama_pelayanan || '').toLowerCase());
    const pelayananNames = (item.pelayanan || []).map((pel) =>
        (pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan || pel.jenis_pelayanan?.nama_pelayanan || '').toLowerCase()
    );
    const allNames = [...billingNames, ...pelayananNames];

    const hasBukuIcv = allNames.some((n) => n.includes('buku icv'));
    const hasEicv = allNames.some((n) => n.includes('e-icv') || n.includes('eicv'));

    if (hasBukuIcv && hasEicv) return 'Buku ICV & E-ICV';
    if (hasBukuIcv) return 'Buku ICV';
    if (hasEicv) return 'E-ICV';

    const hasYellowFever = allNames.some((n) => n.includes('yellow fever'));
    const hasOtherVaccine = allNames.some(
        (n) =>
            !n.includes('yellow fever') &&
            !n.includes('pemeriksaan') &&
            !n.includes('icv') &&
            n.trim() !== ''
    );

    if (hasYellowFever && hasOtherVaccine) return 'Buku ICV & E-ICV';
    if (hasYellowFever) return 'Buku ICV';
    return 'E-ICV';
};

// Filtered List
const filteredPendaftaranList = computed(() => {
    let list = props.pendaftaranList || [];

    if (statusFilter.value === 'belum_icv') {
        list = list.filter((p) => !p.pengambilan_icv?.nomor_sertifikat_icv);
    } else if (statusFilter.value === 'sudah_icv') {
        list = list.filter((p) => Boolean(p.pengambilan_icv?.nomor_sertifikat_icv));
    }

    if (!searchQuery.value.trim()) return list;

    const q = searchQuery.value.toLowerCase().trim();
    return list.filter((item) => {
        const nama = item.pengguna_jasa?.nama?.toLowerCase() || '';
        const namaPaspor = item.pengguna_jasa?.nama_passport?.toLowerCase() || '';
        const paspor = item.pengguna_jasa?.no_passport?.toLowerCase() || '';
        const nik = item.pengguna_jasa?.nik?.toLowerCase() || '';
        const noAntrian = item.antrian?.no_antrian?.toLowerCase() || '';
        const kodeBilling = item.billing?.kode_billing?.toLowerCase() || '';
        const noIcv = item.pengambilan_icv?.nomor_sertifikat_icv?.toLowerCase() || '';
        const noBukuIcv = item.pengambilan_icv?.nomor_buku_icv?.toLowerCase() || '';
        const regCode = `#reg-${String(item.id_pendaftaran).padStart(6, '0')}`.toLowerCase();

        return (
            nama.includes(q) ||
            namaPaspor.includes(q) ||
            paspor.includes(q) ||
            nik.includes(q) ||
            noAntrian.includes(q) ||
            kodeBilling.includes(q) ||
            noIcv.includes(q) ||
            noBukuIcv.includes(q) ||
            regCode.includes(q)
        );
    });
});

// Format Helpers
const formatRupiah = (val) => {
    const num = Number(val) || 0;
    return 'Rp ' + num.toLocaleString('id-ID');
};

const formatTanggalIndo = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    } catch {
        return dateStr;
    }
};

const formatTanggalSingkat = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    } catch {
        return dateStr;
    }
};

const formatJamIndo = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
    } catch {
        return dateStr;
    }
};

// Panggil Antrian ke Loket Pengambilan ICV
const panggilAntrian = (item) => {
    if (!item.antrian) return;
    router.post(
        route('icv.panggil', item.antrian.id_antrian),
        {},
        { preserveScroll: true }
    );
};

// ==========================================
// STATE MODAL INPUT / EDIT DATA ICV
// ==========================================
const isIcvModalOpen = ref(false);
const activeItem = ref(null);
const isSubmittingIcv = ref(false);
const formErrors = ref({});

const formIcv = ref({
    jenis_icv: 'E-ICV',
    nomor_sertifikat_icv: '',
    nomor_buku_icv: '',
    status_ambil: 'sudah_diambil',
    catatan: '',
});

const openIcvModal = (item) => {
    if (!item.billing || item.billing.status_pembayaran !== 'sudah_dibayar') {
        Swal.fire({
            icon: 'warning',
            title: 'Pembayaran Belum Lunas',
            text: 'Input ICV hanya dapat dilakukan bagi pengguna jasa yang telah melunasi pembayaran billing.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    activeItem.value = item;
    formErrors.value = {};

    const existing = item.pengambilan_icv;
    if (existing) {
        formIcv.value = {
            jenis_icv: existing.jenis_icv || detectJenisIcv(item),
            nomor_sertifikat_icv: existing.nomor_sertifikat_icv || '',
            nomor_buku_icv: existing.nomor_buku_icv || '',
            status_ambil: existing.status_ambil || 'sudah_diambil',
            catatan: existing.catatan || '',
        };
    } else {
        formIcv.value = {
            jenis_icv: detectJenisIcv(item),
            nomor_sertifikat_icv: '',
            nomor_buku_icv: '',
            status_ambil: 'sudah_diambil',
            catatan: '',
        };
    }

    isIcvModalOpen.value = true;
};

const closeIcvModal = () => {
    isIcvModalOpen.value = false;
    activeItem.value = null;
    formErrors.value = {};
};

const submitIcv = () => {
    if (!activeItem.value) return;

    formErrors.value = {};
    const errors = {};

    if (!formIcv.value.nomor_sertifikat_icv?.trim()) {
        errors.nomor_sertifikat_icv = 'Nomor sertifikat / buku ICV wajib diisi.';
    }

    if (Object.keys(errors).length > 0) {
        formErrors.value = errors;
        return;
    }

    isSubmittingIcv.value = true;

    const payload = {
        jenis_icv: formIcv.value.jenis_icv,
        nomor_sertifikat_icv: formIcv.value.nomor_sertifikat_icv.trim(),
        nomor_buku_icv: formIcv.value.jenis_icv === 'Buku ICV & E-ICV' ? (formIcv.value.nomor_buku_icv?.trim() || null) : null,
        status_ambil: formIcv.value.status_ambil,
        catatan: formIcv.value.catatan,
    };

    router.post(
        route('icv.store', activeItem.value.id_pendaftaran),
        payload,
        {
            preserveScroll: true,
            onSuccess: () => {
                closeIcvModal();
            },
            onError: (errs) => {
                formErrors.value = errs;
            },
            onFinish: () => {
                isSubmittingIcv.value = false;
            },
        }
    );
};

// Hapus Data Input ICV jika salah input
const deleteIcv = async (item) => {
    if (!item.pengambilan_icv) return;

    const result = await Swal.fire({
        title: 'Hapus Data ICV?',
        text: `Hapus nomor ICV "${item.pengambilan_icv.nomor_sertifikat_icv}" untuk pengguna jasa ${item.pengguna_jasa?.nama}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'rounded-2xl shadow-xl',
            confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
            cancelButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
        },
    });

    if (!result.isConfirmed) return;

    router.delete(route('icv.destroy', item.pengambilan_icv.id_pengambilan_icv), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Input ICV (Pengambilan Sertifikat) - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Penerbitan ICV</span>
                    </h1>
                    <p class="text-xs text-slate-500">
                        Penginputan nomor sertifikat E-ICV / Buku ICV bagi pengguna jasa.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Filter & Navigation Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <!-- Informasi Unit Kerja -->
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-[#00B9AD]/10 text-[#00B9AD] flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold text-slate-800">
                                {{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja || 'Belum Terhubung Unit Kerja' }}
                            </h2>
                            <p v-if="selectedUnitKerja?.lokasi" class="text-xs text-slate-500 font-medium">
                                Wilayah / Lokasi: {{ selectedUnitKerja.lokasi }}
                            </p>
                        </div>
                    </div>

                    <!-- Date & Unit Kerja Filters -->
                    <div class="flex flex-wrap items-center gap-2">
                        <div v-if="!isUnitKerjaLocked && allUnitKerja.length > 0" class="w-full sm:w-auto">
                            <select
                                v-model="selectedUnitKerjaId"
                                @change="onUnitKerjaChange"
                                class="w-full rounded-xl border-slate-300 py-2 pl-3 pr-8 text-xs font-semibold text-slate-700 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                            >
                                <option v-for="uk in allUnitKerja" :key="uk.id || uk.id_unit_kerja" :value="uk.id || uk.id_unit_kerja">
                                    {{ uk.nama_unit_kerja || uk.unit_kerja }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5">
                            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <input
                                type="date"
                                v-model="currentDateFilter"
                                @change="onDateChange"
                                class="bg-transparent border-none p-0 text-xs font-bold text-slate-800 focus:ring-0 cursor-pointer"
                            />
                        </div>

                        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-xs">
                            <button
                                type="button"
                                @click="setQuickDate('yesterday')"
                                :class="[
                                    'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                    activeDatePreset === 'yesterday'
                                        ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                                ]"
                            >
                                Kemarin
                            </button>
                            <button
                                type="button"
                                @click="setQuickDate('today')"
                                :class="[
                                    'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                    activeDatePreset === 'today'
                                        ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                                ]"
                            >
                                Hari Ini
                            </button>
                            <button
                                type="button"
                                @click="setQuickDate('tomorrow')"
                                :class="[
                                    'px-2.5 py-1 rounded-lg font-semibold transition cursor-pointer',
                                    activeDatePreset === 'tomorrow'
                                        ? 'bg-[#00B9AD] text-white font-bold shadow-2xs'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'
                                ]"
                            >
                                Besok
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub Bar: Status Tabs & Search -->
                <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 overflow-x-auto max-w-full">
                        <button
                            @click="statusFilter = 'semua'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs whitespace-nowrap',
                                statusFilter === 'semua'
                                    ? 'bg-white text-slate-900 shadow-2xs'
                                    : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Semua ({{ stats.total_lunas }})
                        </button>
                        <button
                            @click="statusFilter = 'belum_icv'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'belum_icv'
                                    ? 'bg-amber-500 text-white shadow-2xs'
                                    : 'text-amber-700 hover:bg-amber-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'belum_icv' ? 'bg-amber-200' : 'bg-amber-400'"></span>
                            Belum Input ICV ({{ stats.belum_icv }})
                        </button>
                        <button
                            @click="statusFilter = 'sudah_icv'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'sudah_icv'
                                    ? 'bg-emerald-600 text-white shadow-2xs'
                                    : 'text-emerald-700 hover:bg-emerald-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'sudah_icv' ? 'bg-emerald-200' : 'bg-emerald-400'"></span>
                            Sudah Input ICV ({{ stats.sudah_icv }})
                        </button>
                    </div>

                    <div class="relative w-full sm:w-80">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama, paspor, antrian, billing, no. ICV..."
                            class="w-full rounded-xl border-slate-300 py-1.5 pl-8 pr-3 text-xs text-slate-800 placeholder-slate-400 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Total Lunas -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pembayaran Lunas</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-slate-900">{{ stats.total_lunas }}</span>
                        <span class="text-xs text-slate-500">pasien</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Siap diterbitkan ICV</p>
                </div>

                <!-- Belum Input ICV -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Belum Input ICV</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-amber-600">{{ stats.belum_icv }}</span>
                        <span class="text-xs text-slate-500">menunggu</span>
                    </div>
                    <p class="text-[11px] text-amber-600/80 mt-0.5">Perlu penginputan nomor ICV</p>
                </div>

                <!-- Sudah Input ICV -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-sky-700 uppercase tracking-wider">Sudah Input ICV</span>
                        <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-sky-700">{{ stats.sudah_icv }}</span>
                        <span class="text-xs text-slate-500">tercatat</span>
                    </div>
                    <p class="text-[11px] text-sky-600/80 mt-0.5">Nomor sertifikat tersimpan</p>
                </div>

                <!-- Sudah Diambil Pasien -->
                <div class="bg-gradient-to-br from-[#00B9AD]/10 via-[#00B9AD]/5 to-white rounded-2xl border border-[#00B9AD]/30 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-[#008a82] uppercase tracking-wider">Sudah Diambil</span>
                        <div class="w-8 h-8 rounded-xl bg-[#00B9AD] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-slate-900">{{ stats.sudah_diambil }}</span>
                        <span class="text-xs text-slate-500">selesai</span>
                    </div>
                    <p class="text-[11px] text-[#008a82] font-semibold mt-0.5">Sertifikat diterima pengguna jasa</p>
                </div>
            </div>

            <!-- Main Table Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            Daftar Pengguna Jasa Pembayaran Lunas
                        </h3>
                        <span class="text-xs text-slate-400">({{ filteredPendaftaranList.length }} data)</span>
                    </div>

                    <span class="text-xs text-slate-500 font-medium">
                        Unit: <strong>{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</strong> &bull; {{ formatTanggalIndo(currentDateFilter) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-4 w-12 text-center">No</th>
                                <th class="py-3.5 px-4 w-28">No. Antrian</th>
                                <th class="py-3.5 px-4 min-w-[200px]">Pengguna Jasa</th>
                                <th class="py-3.5 px-4 min-w-[180px]">Layanan & Jenis ICV</th>
                                <th class="py-3.5 px-4 min-w-[170px]">Pembayaran (Lunas)</th>
                                <th class="py-3.5 px-4 min-w-[200px]">Nomor & Status ICV</th>
                                <th class="py-3.5 px-4 text-center w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Empty State -->
                            <tr v-if="filteredPendaftaranList.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="font-bold text-slate-700 text-sm">Belum ada data pengguna jasa berstatus Lunas</p>
                                        <p class="text-xs text-slate-400 max-w-md">
                                            Halaman ini hanya menampilkan pengguna jasa yang pembayaran billing-nya sudah berstatus Lunas pada tanggal terpilih.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                            <!-- Data Rows -->
                            <tr
                                v-for="(item, idx) in filteredPendaftaranList"
                                :key="item.id_pendaftaran"
                                class="hover:bg-slate-50/80 transition-colors"
                            >
                                <!-- No -->
                                <td class="py-3.5 px-4 text-center text-slate-400 font-mono text-xs">
                                    {{ idx + 1 }}
                                </td>

                                <!-- No Antrian -->
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-col gap-1">
                                        <div
                                            v-if="item.antrian"
                                            class="px-2.5 py-1 rounded-xl bg-slate-900 text-white font-mono font-black text-xs tracking-wider shadow-2xs w-fit"
                                        >
                                            {{ item.antrian.no_antrian }}
                                        </div>
                                        <span v-else class="text-xs text-slate-400 italic">Tanpa Antrian</span>
                                    </div>
                                </td>

                                <!-- Pengguna Jasa -->
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm">
                                        {{ item.pengguna_jasa?.nama || '-' }}
                                    </div>
                                    <div v-if="item.pengguna_jasa?.nama_passport" class="text-[11px] text-slate-500 font-medium">
                                        Paspor Nama: {{ item.pengguna_jasa.nama_passport }}
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium mt-1 flex-wrap">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                            {{ item.pengguna_jasa?.jenis_kelamin === 'L' ? 'Laki-laki' : (item.pengguna_jasa?.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                                        </span>
                                        <span>&bull;</span>
                                        <span class="font-mono text-slate-700 font-semibold">
                                            Paspor: {{ item.pengguna_jasa?.no_passport || '-' }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-[#008a82] font-semibold mt-0.5">
                                        Tujuan: {{ item.pengguna_jasa?.negara_tujuan || '-' }}
                                    </div>
                                </td>

                                <!-- Layanan & Jenis ICV -->
                                <td class="py-3.5 px-4">
                                    <div class="mb-1.5">
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold border"
                                            :class="detectJenisIcv(item).includes('Buku ICV') ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200'"
                                        >
                                            Kebutuhan: {{ item.pengambilan_icv?.jenis_icv || detectJenisIcv(item) }}
                                        </span>
                                    </div>
                                    <div v-if="item.billing?.items?.length > 0" class="flex flex-wrap gap-1 max-w-[220px]">
                                        <span
                                            v-for="(itm, i) in item.billing.items"
                                            :key="i"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-teal-50 text-[#008a82] border border-teal-200/70"
                                        >
                                            {{ itm.nama_pelayanan }}
                                        </span>
                                    </div>
                                    <div v-else-if="item.pelayanan?.length > 0" class="flex flex-wrap gap-1 max-w-[220px]">
                                        <span
                                            v-for="pel in item.pelayanan"
                                            :key="pel.id_pengguna_jasa_pelayanan || pel.id_pelayanan_unit_kerja"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-teal-50 text-[#008a82] border border-teal-200/70"
                                        >
                                            {{ pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan || 'Pelayanan' }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Pembayaran Lunas -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <svg class="w-3 h-3 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                </svg>
                                                LUNAS
                                            </span>
                                            <span class="text-[10px] font-bold uppercase text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded">
                                                {{ item.billing?.metode_pembayaran || 'Tunai' }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] font-mono font-bold text-[#008a82]">
                                            Billing: {{ item.billing?.kode_billing || '-' }}
                                        </div>
                                        <div class="text-[10px] text-slate-500">
                                            Bayar: {{ formatTanggalSingkat(item.billing?.tanggal_bayar) }} &bull; {{ formatJamIndo(item.billing?.tanggal_bayar) }}
                                        </div>
                                    </div>
                                </td>

                                <!-- Nomor & Status ICV -->
                                <td class="py-3.5 px-4">
                                    <div v-if="item.pengambilan_icv?.nomor_sertifikat_icv" class="space-y-1">
                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 font-mono font-black text-xs tracking-wider">
                                            <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>{{ item.pengambilan_icv.nomor_sertifikat_icv }}</span>
                                        </div>
                                        <div v-if="item.pengambilan_icv.nomor_buku_icv" class="text-[11px] font-mono text-amber-800 font-bold">
                                            No. Buku ICV: {{ item.pengambilan_icv.nomor_buku_icv }}
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span
                                                v-if="item.pengambilan_icv.status_ambil === 'sudah_diambil'"
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"
                                            >
                                                Sudah Diambil
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                            >
                                                Belum Diambil
                                            </span>
                                            <span class="text-[10px] text-slate-500">
                                                ({{ item.pengambilan_icv.jenis_icv || 'E-ICV' }})
                                            </span>
                                        </div>
                                        <div v-if="item.pengambilan_icv.petugas" class="text-[10px] text-slate-500">
                                            Oleh: {{ item.pengambilan_icv.petugas.nama }}
                                        </div>
                                    </div>
                                    <div v-else class="space-y-1">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Belum Input ICV
                                        </span>
                                    </div>
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex flex-col gap-1.5 items-center justify-center">
                                        <!-- Tombol Panggil Antrian jika belum diambil -->
                                        <button
                                            v-if="item.antrian && item.pengambilan_icv?.status_ambil !== 'sudah_diambil'"
                                            @click="panggilAntrian(item)"
                                            class="w-full px-2.5 py-1.5 rounded-xl text-xs font-bold bg-slate-800 text-white hover:bg-slate-700 shadow-2xs transition flex items-center justify-center gap-1"
                                            title="Panggil nomor antrian ke loket pengambilan ICV"
                                        >
                                            <svg class="w-3.5 h-3.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                            </svg>
                                            <span>Panggil</span>
                                        </button>

                                        <!-- Jika Belum Input ICV -->
                                        <button
                                            v-if="!item.pengambilan_icv?.nomor_sertifikat_icv"
                                            @click="openIcvModal(item)"
                                            class="w-full inline-flex items-center justify-center gap-1 px-3 py-2 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-xs shadow-[#00B9AD]/30 transition"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                            </svg>
                                            <span>Input ICV</span>
                                        </button>

                                        <!-- Jika Sudah Input ICV -->
                                        <div v-else class="flex items-center justify-center gap-1.5 w-full">
                                            <button
                                                @click="openIcvModal(item)"
                                                class="flex-1 inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 shadow-2xs transition"
                                                title="Edit Nomor atau Status ICV"
                                            >
                                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                <span>Edit ICV</span>
                                            </button>

                                            <button
                                                @click="deleteIcv(item)"
                                                class="p-1.5 rounded-xl text-slate-400 hover:text-red-600 hover:bg-red-50 border border-transparent hover:border-red-200 transition"
                                                title="Hapus Data ICV"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL INPUT / EDIT DATA ICV                              -->
        <!-- ======================================================== -->
        <div
            v-if="isIcvModalOpen && activeItem"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
            @click.self="closeIcvModal"
        >
            <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden my-6">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-teal-50 via-sky-50 to-white">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#00B9AD] text-white flex items-center justify-center shadow-sm shadow-[#00B9AD]/30">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 font-kemenkes">
                                {{ activeItem.pengambilan_icv?.nomor_sertifikat_icv ? 'Edit Data Sertifikat ICV' : 'Input Nomor Sertifikat ICV' }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Catat nomor E-ICV / Buku ICV untuk pengguna jasa
                            </p>
                        </div>
                    </div>
                    <button @click="closeIcvModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                    <!-- Ringkasan Pasien & Pembayaran -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pengguna Jasa:</span>
                                <span class="text-sm font-bold text-slate-900">{{ activeItem.pengguna_jasa?.nama }}</span>
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                    Paspor: {{ activeItem.pengguna_jasa?.no_passport || '-' }}
                                </div>
                                <div class="text-[11px] text-[#008a82] font-semibold">
                                    Tujuan: {{ activeItem.pengguna_jasa?.negara_tujuan || '-' }}
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200 mb-1">
                                    LUNAS
                                </span>
                                <div class="text-[11px] font-mono font-bold text-slate-700">
                                    {{ activeItem.billing?.kode_billing }}
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    {{ formatTanggalSingkat(activeItem.billing?.tanggal_bayar) }}
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200/80">
                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Layanan Vaksinasi & Sertifikat:</span>
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="(itm, i) in (activeItem.billing?.items || [])"
                                    :key="i"
                                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-[#008a82] border border-teal-200"
                                >
                                    {{ itm.nama_pelayanan }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Pilih Jenis ICV -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            Jenis Sertifikat ICV <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                v-for="opt in ['E-ICV', 'Buku ICV', 'Buku ICV & E-ICV']"
                                :key="opt"
                                type="button"
                                @click="formIcv.jenis_icv = opt"
                                :class="[
                                    'py-2 px-2.5 rounded-xl border text-xs font-bold transition text-center',
                                    formIcv.jenis_icv === opt
                                        ? 'bg-[#00B9AD] text-white border-[#00B9AD] shadow-2xs'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                {{ opt }}
                            </button>
                        </div>
                        <p v-if="formErrors.jenis_icv" class="text-xs text-rose-600 font-semibold">
                            {{ formErrors.jenis_icv }}
                        </p>
                    </div>

                    <!-- Input Nomor Sertifikat ICV -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            {{ formIcv.jenis_icv === 'Buku ICV' ? 'Nomor Seri Buku ICV' : 'Nomor Sertifikat E-ICV' }}
                            <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="formIcv.nomor_sertifikat_icv"
                            type="text"
                            :placeholder="formIcv.jenis_icv === 'Buku ICV' ? 'Contoh: ID-12345678' : 'Contoh: EICV-2026-000123'"
                            class="w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm font-black font-mono text-slate-900 placeholder-slate-400 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                        <p v-if="formErrors.nomor_sertifikat_icv" class="text-xs text-rose-600 font-semibold">
                            {{ formErrors.nomor_sertifikat_icv }}
                        </p>
                    </div>

                    <!-- Input Nomor Buku ICV (khusus jika Buku ICV & E-ICV) -->
                    <div v-if="formIcv.jenis_icv === 'Buku ICV & E-ICV'" class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            Nomor Seri Buku ICV (Fisik Yellow Fever) <span class="text-slate-400 font-normal">(opsional)</span>
                        </label>
                        <input
                            v-model="formIcv.nomor_buku_icv"
                            type="text"
                            placeholder="Contoh: YF-12345678"
                            class="w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm font-bold font-mono text-slate-900 placeholder-slate-400 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                        <p v-if="formErrors.nomor_buku_icv" class="text-xs text-rose-600 font-semibold">
                            {{ formErrors.nomor_buku_icv }}
                        </p>
                    </div>

                    <!-- Status Pengambilan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            Status Penyerahan ICV <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label
                                class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                :class="formIcv.status_ambil === 'sudah_diambil' ? 'bg-emerald-50 border-emerald-400 text-emerald-900' : 'bg-white border-slate-200 hover:bg-slate-50'"
                            >
                                <input
                                    type="radio"
                                    value="sudah_diambil"
                                    v-model="formIcv.status_ambil"
                                    class="text-[#00B9AD] focus:ring-[#00B9AD]"
                                />
                                <div>
                                    <span class="font-bold text-xs block">Sudah Diambil</span>
                                    <span class="text-[10px] text-slate-500">Sudah diserahkan ke pasien</span>
                                </div>
                            </label>

                            <label
                                class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                :class="formIcv.status_ambil === 'belum_diambil' ? 'bg-amber-50 border-amber-400 text-amber-900' : 'bg-white border-slate-200 hover:bg-slate-50'"
                            >
                                <input
                                    type="radio"
                                    value="belum_diambil"
                                    v-model="formIcv.status_ambil"
                                    class="text-amber-500 focus:ring-amber-500"
                                />
                                <div>
                                    <span class="font-bold text-xs block">Belum Diambil</span>
                                    <span class="text-[10px] text-slate-500">Nomor dicatat, belum diserahkan</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Catatan -->
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">
                            Catatan Petugas <span class="text-slate-400 font-normal">(opsional)</span>
                        </label>
                        <textarea
                            v-model="formIcv.catatan"
                            rows="2"
                            placeholder="Catatan tambahan penerbitan atau penyerahan ICV..."
                            class="w-full rounded-xl border-slate-300 p-2.5 text-xs text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        ></textarea>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center gap-2">
                    <button
                        type="button"
                        @click="closeIcvModal"
                        :disabled="isSubmittingIcv"
                        class="flex-1 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitIcv"
                        :disabled="isSubmittingIcv"
                        class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition flex items-center justify-center gap-1.5 disabled:opacity-50"
                    >
                        <svg v-if="isSubmittingIcv" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ isSubmittingIcv ? 'Menyimpan...' : 'Simpan Data ICV' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
