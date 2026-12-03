<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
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
        default: 'Kasir',
    },
    stats: {
        type: Object,
        default: () => ({
            total_tagihan: 0,
            sudah_dibayar: 0,
            belum_dibayar: 0,
            total_nominal_tagihan: 0,
            total_nominal_diterima: 0,
        }),
    },
});

const page = usePage();

// Filter & Searching State
const currentDateFilter = ref(props.tanggal);
const selectedUnitKerjaId = ref(props.selectedUnitKerja?.id || props.selectedUnitKerja?.id_unit_kerja || (props.allUnitKerja[0]?.id ?? props.allUnitKerja[0]?.id_unit_kerja ?? ''));
const searchQuery = ref('');
const statusFilter = ref('semua'); // 'semua', 'belum_dibayar', 'sudah_dibayar'

// Date Filtering Handlers
const onDateChange = () => {
    router.get(
        route('pembayaran.index'),
        {
            tanggal: currentDateFilter.value,
            unit_kerja_id: selectedUnitKerjaId.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const onUnitKerjaChange = () => {
    router.get(
        route('pembayaran.index'),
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
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    const todayStr = `${yyyy}-${mm}-${dd}`;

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

// Filtered List computed
const filteredPendaftaranList = computed(() => {
    let list = props.pendaftaranList;

    // Filter by Payment Status
    if (statusFilter.value === 'belum_dibayar') {
        list = list.filter((p) => p.billing?.status_pembayaran === 'belum_dibayar');
    } else if (statusFilter.value === 'sudah_dibayar') {
        list = list.filter((p) => p.billing?.status_pembayaran === 'sudah_dibayar');
    }

    // Filter by Search Query
    if (!searchQuery.value.trim()) return list;

    const q = searchQuery.value.toLowerCase().trim();
    return list.filter((item) => {
        const nama = item.pengguna_jasa?.nama?.toLowerCase() || '';
        const paspor = item.pengguna_jasa?.no_passport?.toLowerCase() || '';
        const nik = item.pengguna_jasa?.nik?.toLowerCase() || '';
        const noAntrian = item.antrian?.no_antrian?.toLowerCase() || '';
        const kodeBilling = item.billing?.kode_billing?.toLowerCase() || '';
        const regCode = `#reg-${String(item.id_pendaftaran).padStart(6, '0')}`.toLowerCase();

        return (
            nama.includes(q) ||
            paspor.includes(q) ||
            nik.includes(q) ||
            noAntrian.includes(q) ||
            kodeBilling.includes(q) ||
            regCode.includes(q)
        );
    });
});

// Format Currency & Dates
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

const formatJamIndo = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
    } catch {
        return dateStr;
    }
};

// State Pemanggilan & Pelayanan Antrian
const panggilAntrian = (item) => {
    if (!item.antrian) return;
    router.post(
        route('pembayaran.panggil', item.antrian.id_antrian),
        {},
        { preserveScroll: true }
    );
};

const layaniAntrian = (item) => {
    if (!item.antrian) return;
    router.post(
        route('pembayaran.layani', item.antrian.id_antrian),
        {},
        { preserveScroll: true }
    );
};

// ==========================================
// STATE MODAL PROSES PEMBAYARAN
// ==========================================
const isBayarModalOpen = ref(false);
const activeBayarItem = ref(null);
const isSubmittingBayar = ref(false);
const autoPrintReceipt = ref(true); // Checkbox otomatis cetak struk

const formBayar = ref({
    metode_pembayaran: 'tunai',
    nominal_bayar: 0,
    catatan: '',
});

const formBayarErrors = ref({});

const openBayarModal = (item) => {
    activeBayarItem.value = item;
    const total = Number(item.billing?.total_biaya || 0);

    formBayar.value = {
        metode_pembayaran: 'tunai',
        nominal_bayar: total,
        catatan: '',
    };
    formBayarErrors.value = {};
    isBayarModalOpen.value = true;
};

const closeBayarModal = () => {
    isBayarModalOpen.value = false;
    activeBayarItem.value = null;
    formBayarErrors.value = {};
};

// Selisih antara uang diterima dan total tagihan (positif = kembalian, negatif = kurang)
const nominalSelisih = computed(() => {
    const total = Number(activeBayarItem.value?.billing?.total_biaya || 0);
    const bayar = Number(formBayar.value.nominal_bayar || 0);
    return bayar - total;
});

// Hitung Kembalian
const calculatedKembalian = computed(() => {
    return Math.max(0, nominalSelisih.value);
});

// Shortcut nominal uang tunai cepat
const setQuickNominal = (amount) => {
    formBayar.value.nominal_bayar = amount;
    if (formBayarErrors.value.nominal_bayar) {
        delete formBayarErrors.value.nominal_bayar;
    }
};

// Opsi nominal uang tunai cepat (uang pas & pecahan terdekat)
const quickNominalOptions = computed(() => {
    const total = Number(activeBayarItem.value?.billing?.total_biaya || 0);
    if (total <= 0) return [];

    const options = [total]; // Uang pas

    const denominations = [50000, 100000, 150000, 200000, 250000, 300000, 350000, 400000, 500000, 1000000];
    for (const d of denominations) {
        if (d > total && !options.includes(d)) {
            options.push(d);
        }
        if (options.length >= 4) break;
    }

    return options;
});

// Pilih metode pembayaran
const setMetodePembayaran = (metode) => {
    formBayar.value.metode_pembayaran = metode;
    if (metode === 'qris') {
        const total = Number(activeBayarItem.value?.billing?.total_biaya || 0);
        formBayar.value.nominal_bayar = total;
    }
};

const submitPembayaran = () => {
    if (!activeBayarItem.value?.billing) return;

    formBayarErrors.value = {};
    const total = Number(activeBayarItem.value.billing.total_biaya || 0);
    const bayar = Number(formBayar.value.nominal_bayar || 0);

    if (bayar < total) {
        formBayarErrors.value.nominal_bayar = `Nominal bayar tidak boleh kurang dari total tagihan (${formatRupiah(total)}).`;
        Swal.fire({
            icon: 'warning',
            title: 'Nominal Bayar Kurang',
            text: `Nominal yang dimasukkan kurang dari total tagihan sebesar ${formatRupiah(total)}.`,
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    isSubmittingBayar.value = true;
    const billingId = activeBayarItem.value.billing.id_billing;
    const currentItem = activeBayarItem.value;
    const shouldPrint = autoPrintReceipt.value;

    router.post(
        route('pembayaran.bayar', billingId),
        formBayar.value,
        {
            preserveScroll: true,
            onSuccess: (page) => {
                closeBayarModal();

                // Cari data pendaftaran yang terupdate
                const updatedItem = page.props.pendaftaranList?.find(
                    (p) => p.billing?.id_billing === billingId
                ) || currentItem;

                if (shouldPrint && updatedItem) {
                    // Otomatis buka modal struk dan jalankan print 2 kali
                    nextTick(() => {
                        openStrukModal(updatedItem, true);
                    });
                }
            },
            onError: (errs) => {
                formBayarErrors.value = errs;
            },
            onFinish: () => {
                isSubmittingBayar.value = false;
            },
        }
    );
};

// Batalkan Pembayaran (Kembali ke Belum Dibayar)
const cancelPembayaran = async (item) => {
    if (!item.billing) return;

    const result = await Swal.fire({
        title: 'Batalkan Pembayaran?',
        text: `Apakah Anda yakin ingin membatalkan status pembayaran untuk pengguna jasa ${item.pengguna_jasa?.nama}? Status akan dikembalikan ke Belum Dibayar.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Batalkan',
        cancelButtonText: 'Tutup',
        customClass: {
            popup: 'rounded-2xl shadow-xl',
            confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
            cancelButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
        },
    });

    if (!result.isConfirmed) return;

    router.post(
        route('pembayaran.batal-bayar', item.billing.id_billing),
        {},
        { preserveScroll: true }
    );
};

// ==========================================
// STATE MODAL CETAK STRUK RESMI (DUA KALI / 2 RANGKAP IDENTIK)
// ==========================================
const isStrukModalOpen = ref(false);
const activeStruk = ref(null);

const openStrukModal = (item, autoTriggerPrint = false) => {
    activeStruk.value = item;
    isStrukModalOpen.value = true;
    document.body.classList.add('struk-open');

    if (autoTriggerPrint) {
        nextTick(() => {
            setTimeout(() => {
                printStruk();
            }, 400);
        });
    }
};

const closeStrukModal = () => {
    isStrukModalOpen.value = false;
    activeStruk.value = null;
    document.body.classList.remove('struk-open');
};

// Eksekusi Print Browser (Memunculkan Print Preview Langsung Tanpa Blank)
const printStruk = () => {
    document.body.classList.add('struk-open');
    nextTick(() => {
        window.print();
    });
};

onUnmounted(() => {
    document.body.classList.remove('struk-open');
});

// Watcher untuk auto-print jika ada flash auto_print_billing_id saat reload
onMounted(() => {
    const autoId = page.props.flash?.auto_print_billing_id;
    if (autoId) {
        const found = props.pendaftaranList.find((p) => p.billing?.id_billing === autoId);
        if (found) {
            openStrukModal(found, true);
        }
    }
});
</script>

<template>
    <Head title="Kasir & Pembayaran - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Kasir & Pembayaran</span>
                    </h1>
                    <p class="text-xs text-slate-500">
                        Proses penerimaan pembayaran kode billing dan cetak struk bukti bayar resmi otomatis 2 rangkap (cetak 2x struk yang sama).
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Filter & Navigation Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <!-- Informasi Unit Kerja Petugas -->
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-[#00B9AD]/10 text-[#00B9AD] flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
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

                    <!-- Right: Date Picker & Quick Date Buttons -->
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Dropdown Unit Kerja jika Admin Pusat -->
                        <div v-if="!isUnitKerjaLocked && allUnitKerja.length > 0" class="w-full sm:w-auto">
                            <select
                                v-model="selectedUnitKerjaId"
                                @change="onDateChange"
                                class="w-full rounded-xl border-slate-300 py-2 pl-3 pr-8 text-xs font-semibold text-slate-700 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                            >
                                <option v-for="uk in allUnitKerja" :key="uk.id || uk.id_unit_kerja" :value="uk.id || uk.id_unit_kerja">
                                    {{ uk.nama_unit_kerja || uk.unit_kerja }}
                                </option>
                            </select>
                        </div>

                        <!-- Date Input -->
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

                        <!-- Quick Date Buttons -->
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

                <!-- Sub Bar: Status Filter Tabs & Search -->
                <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <!-- Status Filter Tabs -->
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1">
                        <button
                            @click="statusFilter = 'semua'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs',
                                statusFilter === 'semua'
                                    ? 'bg-white text-slate-900 shadow-2xs'
                                    : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            Semua ({{ stats.total_tagihan }})
                        </button>
                        <button
                            @click="statusFilter = 'belum_dibayar'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5',
                                statusFilter === 'belum_dibayar'
                                    ? 'bg-amber-500 text-white shadow-2xs'
                                    : 'text-amber-700 hover:bg-amber-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                            Belum Dibayar ({{ stats.belum_dibayar }})
                        </button>
                        <button
                            @click="statusFilter = 'sudah_dibayar'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5',
                                statusFilter === 'sudah_dibayar'
                                    ? 'bg-emerald-600 text-white shadow-2xs'
                                    : 'text-emerald-700 hover:bg-emerald-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                            Sudah Dibayar ({{ stats.sudah_dibayar }})
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div class="relative w-full sm:w-80">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama, paspor, antrian, kode billing..."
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
                <!-- Total Tagihan -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Billing</span>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-slate-900">{{ stats.total_tagihan }}</span>
                        <span class="text-xs text-slate-500">pasien</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                        Nominal: {{ formatRupiah(stats.total_nominal_tagihan) }}
                    </p>
                </div>

                <!-- Belum Dibayar -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Belum Dibayar</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-amber-600">{{ stats.belum_dibayar }}</span>
                        <span class="text-xs text-slate-500">menunggu</span>
                    </div>
                    <p class="text-[11px] text-amber-600/80 mt-0.5">
                        Menunggu transaksi kasir
                    </p>
                </div>

                <!-- Sudah Dibayar (Lunas) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Sudah Dibayar</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-emerald-600">{{ stats.sudah_dibayar }}</span>
                        <span class="text-xs text-slate-500">lunas</span>
                    </div>
                    <p class="text-[11px] text-emerald-600/80 mt-0.5">
                        Struk resmi diterbitkan
                    </p>
                </div>

                <!-- Total Penerimaan Kasir -->
                <div class="bg-gradient-to-br from-[#00B9AD]/10 via-[#00B9AD]/5 to-white rounded-2xl border border-[#00B9AD]/30 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-[#008a82] uppercase tracking-wider">Penerimaan Kasir</span>
                        <div class="w-8 h-8 rounded-xl bg-[#00B9AD] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <span class="text-lg sm:text-xl font-black text-slate-900 block truncate">
                            {{ formatRupiah(stats.total_nominal_diterima) }}
                        </span>
                    </div>
                    <p class="text-[11px] text-[#008a82] font-semibold mt-0.5">
                        Total kas masuk hari ini
                    </p>
                </div>
            </div>

            <!-- Main Table Section -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            Daftar Pembayaran Billing Pasien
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
                                <th class="py-3.5 px-4">No. Antrian</th>
                                <th class="py-3.5 px-4">Pengguna Jasa</th>
                                <th class="py-3.5 px-4">Layanan</th>
                                <th class="py-3.5 px-4">Negara Tujuan</th>
                                <th class="py-3.5 px-4">Kode Billing SIMPONI</th>
                                <th class="py-3.5 px-4 text-right">Total Biaya</th>
                                <th class="py-3.5 px-4 text-center">Status Pembayaran</th>
                                <th class="py-3.5 px-4 text-center w-44">Aksi Kasir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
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

                                <!-- Layanan -->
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
                                    <div v-else-if="item.billing?.items?.length > 0" class="flex flex-wrap gap-1 max-w-[200px]">
                                        <span
                                            v-for="(itm, i) in item.billing.items"
                                            :key="i"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-teal-50 text-[#008a82] border border-teal-200/70"
                                        >
                                            {{ itm.nama_pelayanan }}
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-slate-400 italic">-</span>
                                </td>

                                <!-- Negara Tujuan -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-2 h-2 rounded-full bg-[#00B9AD] shrink-0"></div>
                                        <span class="font-bold text-slate-800 text-xs">
                                            {{ item.pengguna_jasa?.negara_tujuan || '-' }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kode Billing SIMPONI -->
                                <td class="py-3.5 px-4">
                                    <div v-if="item.billing" class="space-y-1">
                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-teal-50 border border-teal-200 text-[#008a82] font-mono font-black text-xs tracking-wider">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                            </svg>
                                            <span>{{ item.billing.kode_billing }}</span>
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            Tgl: {{ formatTanggalIndo(item.billing.tanggal_tagihan) }}
                                        </div>
                                    </div>
                                </td>

                                <!-- Total Biaya & Kembalian -->
                                <td class="py-3.5 px-4 text-right">
                                    <div class="font-black text-slate-900 font-mono text-sm">
                                        {{ formatRupiah(item.billing?.total_biaya) }}
                                    </div>
                                    <div v-if="item.billing?.metode_pembayaran" class="text-[10px] font-bold uppercase tracking-wider text-[#008a82] mt-0.5">
                                        Metode: {{ item.billing.metode_pembayaran }}
                                    </div>
                                    <div v-if="item.billing?.status_pembayaran === 'sudah_dibayar' && item.billing?.kembalian !== null && item.billing?.kembalian !== undefined" class="text-[10px] text-slate-500 font-mono mt-0.5">
                                        Kembalian: <span class="font-bold text-emerald-600">{{ formatRupiah(item.billing.kembalian) }}</span>
                                    </div>
                                </td>

                                <!-- Status Pembayaran -->
                                <td class="py-3.5 px-4 text-center">
                                    <!-- Sudah Dibayar (LUNAS) -->
                                    <div v-if="item.billing?.status_pembayaran === 'sudah_dibayar'" class="space-y-1">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                            </svg>
                                            LUNAS
                                        </span>
                                        <div class="text-[10px] text-slate-400">
                                            {{ formatJamIndo(item.billing.tanggal_bayar) }}
                                        </div>
                                        <div v-if="item.billing.petugas_kasir" class="text-[10px] text-slate-600 font-medium">
                                            Kasir: {{ item.billing.petugas_kasir.nama }}
                                        </div>
                                    </div>

                                    <!-- Belum Dibayar -->
                                    <div v-else class="space-y-1">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            BELUM BAYAR
                                        </span>
                                        <div class="text-[10px] text-amber-700/80">
                                            Menunggu kasir
                                        </div>
                                    </div>
                                </td>

                                <!-- Aksi Kasir -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex flex-col gap-1.5 items-center justify-center">
                                        <!-- Jika BELUM BAYAR -->
                                        <template v-if="item.billing?.status_pembayaran !== 'sudah_dibayar'">
                                            <!-- Tombol Panggil jika ada antrian -->
                                            <div class="flex items-center gap-1 w-full">
                                                <button
                                                    v-if="item.antrian"
                                                    @click="panggilAntrian(item)"
                                                    class="flex-1 px-2.5 py-1.5 rounded-xl text-xs font-bold bg-slate-800 text-white hover:bg-slate-700 shadow-2xs transition flex items-center justify-center gap-1"
                                                    title="Panggil nomor antrian ke loket pembayaran"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                                    </svg>
                                                    <span>Panggil</span>
                                                </button>

                                                <button
                                                    v-if="item.antrian && !item.antrian.dilayani_oleh"
                                                    @click="layaniAntrian(item)"
                                                    class="px-2.5 py-1.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition"
                                                    title="Tandai sedang dilayani kasir"
                                                >
                                                    Layani
                                                </button>
                                            </div>

                                            <!-- Tombol Proses Pembayaran -->
                                            <button
                                                @click="openBayarModal(item)"
                                                class="w-full px-3 py-2 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-xs shadow-[#00B9AD]/30 transition flex items-center justify-center gap-1.5"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                                </svg>
                                                <span>Bayar Sekarang</span>
                                            </button>
                                        </template>

                                        <!-- Jika SUDAH DIBAYAR -->
                                        <template v-else>
                                            <!-- Tombol Cetak Struk Otomatis 2x -->
                                            <button
                                                @click="openStrukModal(item, false)"
                                                class="w-full px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs shadow-emerald-600/30 transition flex items-center justify-center gap-1.5"
                                                title="Cetak struk resmi dua rangkap (Pasien & Kasir)"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                </svg>
                                                <span>Cetak Struk (2x)</span>
                                            </button>

                                            <!-- Tombol Batal Bayar (Rollback jika salah) -->
                                            <button
                                                @click="cancelPembayaran(item)"
                                                class="text-[10px] text-rose-600 hover:text-rose-800 font-semibold underline transition py-0.5"
                                            >
                                                Batal Bayar
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="filteredPendaftaranList.length === 0">
                                <td colspan="9" class="py-12 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="font-bold text-slate-700 text-sm">Tidak ada data pembayaran billing</p>
                                        <p class="text-xs text-slate-400 max-w-sm">
                                            Belum ada pengguna jasa dengan kode billing pada tanggal ini atau filter pencarian tidak sesuai.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL PROSES TRANSAKSI PEMBAYARAN                         -->
        <!-- ======================================================== -->
        <div
            v-if="isBayarModalOpen && activeBayarItem"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
        >
            <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden my-6">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-[#00B9AD] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 font-kemenkes">
                                Transaksi Pembayaran Kasir
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Selesaikan pembayaran billing dan cetak bukti setor/struk
                            </p>
                        </div>
                    </div>
                    <button @click="closeBayarModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                    <!-- Ringkasan Pasien & Tagihan Box -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pengguna Jasa:</span>
                                <span class="text-sm font-bold text-slate-900">{{ activeBayarItem.pengguna_jasa?.nama }}</span>
                                <div class="text-[11px] text-slate-500 font-mono">
                                    {{ activeBayarItem.pengguna_jasa?.no_passport ? 'Paspor: ' + activeBayarItem.pengguna_jasa.no_passport : 'NIK: ' + (activeBayarItem.pengguna_jasa?.nik || '-') }}
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kode Billing:</span>
                                <span class="text-sm font-black font-mono text-[#008a82] bg-teal-50 px-2 py-0.5 rounded border border-teal-200">
                                    {{ activeBayarItem.billing?.kode_billing }}
                                </span>
                            </div>
                        </div>

                        <!-- Rincian Item Tagihan -->
                        <div class="pt-2 border-t border-slate-200/80 space-y-1">
                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Rincian Layanan:</span>
                            <div
                                v-for="(itm, i) in (activeBayarItem.billing?.items || [])"
                                :key="i"
                                class="flex justify-between text-[11px] text-slate-700"
                            >
                                <span>{{ itm.nama_pelayanan }}</span>
                                <span class="font-mono font-bold">{{ formatRupiah(itm.biaya) }}</span>
                            </div>
                        </div>

                        <!-- Total Tagihan Highlight -->
                        <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-slate-900 font-bold">
                            <span class="text-xs uppercase tracking-wide">Total Harus Dibayar:</span>
                            <span class="text-lg font-black font-mono text-[#008a82]">
                                {{ formatRupiah(activeBayarItem.billing?.total_biaya) }}
                            </span>
                        </div>
                    </div>

                    <!-- Pilihan Metode Pembayaran -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            Metode Pembayaran <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="setMetodePembayaran('tunai')"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5',
                                    formBayar.metode_pembayaran === 'tunai'
                                        ? 'bg-[#00B9AD] text-white border-[#00B9AD] shadow-2xs'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                <span>💵 Tunai (Cash)</span>
                            </button>

                            <button
                                type="button"
                                @click="setMetodePembayaran('qris')"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5',
                                    formBayar.metode_pembayaran === 'qris'
                                        ? 'bg-[#00B9AD] text-white border-[#00B9AD] shadow-2xs'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                <span>📱 QRIS</span>
                            </button>
                        </div>
                    </div>

                    <!-- Input Nominal Bayar / Uang Diterima -->
                    <div class="space-y-1.5">
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-bold text-slate-700">
                                Uang Diterima (Nominal Bayar) <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[11px] text-slate-400">Total: {{ formatRupiah(activeBayarItem.billing?.total_biaya) }}</span>
                        </div>
                        <div class="relative">
                            <span class="absolute left-3.5 top-2.5 font-bold text-slate-400 text-xs">Rp</span>
                            <input
                                v-model.number="formBayar.nominal_bayar"
                                type="number"
                                min="0"
                                step="1000"
                                placeholder="0"
                                class="w-full rounded-xl border-slate-300 pl-10 pr-4 py-2 text-sm font-black font-mono text-slate-900 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                            />
                        </div>

                        <!-- Shortcut Pilihan Cepat Uang Tunai -->
                        <div v-if="formBayar.metode_pembayaran === 'tunai' && quickNominalOptions.length > 0" class="flex flex-wrap items-center gap-1.5 pt-1">
                            <span class="text-[10px] text-slate-400 font-semibold">Uang Cepat:</span>
                            <button
                                v-for="(amt, idx) in quickNominalOptions"
                                :key="amt"
                                type="button"
                                @click="setQuickNominal(amt)"
                                class="px-2 py-0.5 rounded-lg text-[11px] font-mono font-bold transition border cursor-pointer"
                                :class="formBayar.nominal_bayar === amt
                                    ? 'bg-[#00B9AD] text-white border-[#00B9AD]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50'"
                            >
                                {{ idx === 0 ? 'Uang Pas (' + formatRupiah(amt) + ')' : formatRupiah(amt) }}
                            </button>
                        </div>

                        <p v-if="formBayarErrors.nominal_bayar" class="text-xs text-rose-600 font-semibold mt-1">
                            {{ formBayarErrors.nominal_bayar }}
                        </p>
                    </div>

                    <!-- Keterangan Kembalian -->
                    <div
                        class="p-3.5 rounded-2xl border transition-all duration-200"
                        :class="[
                            nominalSelisih < 0
                                ? 'bg-rose-50/80 border-rose-200 ring-1 ring-rose-300/40'
                                : nominalSelisih > 0
                                    ? 'bg-emerald-50/90 border-emerald-300 ring-1 ring-emerald-400/40 shadow-2xs'
                                    : 'bg-teal-50/60 border-teal-200/80'
                        ]"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-xs shadow-2xs shrink-0"
                                    :class="[
                                        nominalSelisih < 0
                                            ? 'bg-rose-100 text-rose-700'
                                            : nominalSelisih > 0
                                                ? 'bg-emerald-500 text-white'
                                                : 'bg-[#00B9AD] text-white'
                                    ]"
                                >
                                    <svg v-if="nominalSelisih < 0" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <span
                                        class="text-[10px] font-extrabold uppercase tracking-wider block"
                                        :class="nominalSelisih < 0 ? 'text-rose-600' : 'text-slate-500'"
                                    >
                                        {{ nominalSelisih < 0 ? 'Kekurangan Pembayaran:' : 'Keterangan Kembalian:' }}
                                    </span>
                                    <span
                                        class="text-xs font-bold"
                                        :class="nominalSelisih < 0 ? 'text-rose-700' : nominalSelisih > 0 ? 'text-emerald-800' : 'text-teal-800'"
                                    >
                                        {{ nominalSelisih < 0
                                            ? 'Uang diterima masih kurang dari tagihan'
                                            : nominalSelisih > 0
                                                ? 'Kembalian yang harus diserahkan kepada pengguna jasa'
                                                : (formBayar.metode_pembayaran === 'qris' ? 'Pembayaran QRIS (Uang Pas)' : 'Uang Pas (Tidak ada kembalian)')
                                        }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div
                                    class="text-base sm:text-lg font-black font-mono tracking-tight"
                                    :class="nominalSelisih < 0 ? 'text-rose-600' : nominalSelisih > 0 ? 'text-emerald-700' : 'text-teal-700'"
                                >
                                    {{ nominalSelisih < 0 ? '- ' + formatRupiah(Math.abs(nominalSelisih)) : formatRupiah(nominalSelisih) }}
                                </div>
                                <span
                                    v-if="nominalSelisih === 0 && formBayar.nominal_bayar > 0"
                                    class="inline-block text-[10px] font-bold text-teal-700 bg-teal-100/70 px-2 py-0.5 rounded-full font-sans mt-0.5"
                                >
                                    Uang Pas
                                </span>
                                <span
                                    v-else-if="nominalSelisih > 0"
                                    class="inline-block text-[10px] font-extrabold text-emerald-800 bg-emerald-200/80 px-2 py-0.5 rounded-full font-sans mt-0.5"
                                >
                                    Wajib Kembalikan
                                </span>
                                <span
                                    v-else-if="nominalSelisih < 0"
                                    class="inline-block text-[10px] font-bold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-full font-sans mt-0.5"
                                >
                                    Kurang
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Tambahan (Opsional) -->
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">
                            Catatan Kasir <span class="text-slate-400 font-normal">(opsional)</span>
                        </label>
                        <textarea
                            v-model="formBayar.catatan"
                            rows="2"
                            placeholder="Keterangan tambahan transaksi atau nomor referensi transfer..."
                            class="w-full rounded-xl border-slate-300 p-2.5 text-xs text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        ></textarea>
                    </div>

                    <!-- Checkbox Otomatis Cetak Struk 2 Rangkap -->
                    <div class="pt-2">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
                            <input
                                type="checkbox"
                                v-model="autoPrintReceipt"
                                class="w-4 h-4 text-[#00B9AD] rounded border-slate-300 focus:ring-[#00B9AD]"
                            />
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">
                                    Otomatis cetak struk (2x salinan sama) setelah bayar
                                </span>
                                <span class="text-[10px] text-slate-500">
                                    Sistem akan langsung menampilkan dialog cetak 2 salinan struk yang sama
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center gap-2">
                    <button
                        type="button"
                        @click="closeBayarModal"
                        :disabled="isSubmittingBayar"
                        class="flex-1 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitPembayaran"
                        :disabled="isSubmittingBayar"
                        class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition flex items-center justify-center gap-1.5 disabled:opacity-50"
                    >
                        <svg v-if="isSubmittingBayar" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ isSubmittingBayar ? 'Memproses...' : 'Konfirmasi & Simpan Pembayaran' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL PRATINJAU STRUK DI LAYAR (SEBELUM CETAK)            -->
        <!-- ======================================================== -->
        <div
            v-if="isStrukModalOpen && activeStruk"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
        >
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-sm overflow-hidden flex flex-col my-6">
                <!-- Modal Bar -->
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Pratinjau Struk Pembayaran</span>
                    </span>
                    <button @click="closeStrukModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Pratinjau Struk di Modal Layar -->
                <div class="p-6 text-center font-mono text-slate-800 bg-white select-none max-h-[75vh] overflow-y-auto">
                    <template v-for="copyIndex in 2" :key="'preview-copy-' + copyIndex">
                        <div class="struk-single-slip pb-2 text-center">
                            <!-- Kop BKK & SISOVI -->
                            <div class="border-b-2 border-dashed border-slate-300 pb-2 mb-2">
                                <p class="text-[9px] font-bold tracking-tight text-slate-600 uppercase">
                                    KEMENTERIAN KESEHATAN RI
                                </p>
                                <p class="text-xs font-black uppercase leading-tight text-slate-900">
                                    BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG
                                </p>
                                <p class="text-[9px] text-slate-500 mt-1 uppercase tracking-widest font-sans font-bold">
                                    BUKTI PEMBAYARAN RESMI (STRUK LUNAS)
                                </p>
                            </div>

                            <!-- Kode Billing & Waktu Bayar -->
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 my-2 text-left font-mono">
                                <div class="flex justify-between items-center text-[10px]">
                                    <span class="text-slate-500 font-sans">Kode Billing:</span>
                                    <span class="font-bold text-[#008a82]">{{ activeStruk.billing?.kode_billing || '-' }}</span>
                                </div>
                                <div class="flex justify-between items-center text-[9px] text-slate-500 mt-1 pt-1 border-t border-slate-200 font-sans">
                                    <span>Waktu Bayar:</span>
                                    <span class="font-mono">{{ formatTanggalIndo(activeStruk.billing?.tanggal_bayar) }} {{ formatJamIndo(activeStruk.billing?.tanggal_bayar) }}</span>
                                </div>
                            </div>

                            <!-- Info Pasien & Antrian -->
                            <div class="text-left text-[11px] space-y-0.5 leading-tight text-slate-700 font-sans my-2">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">No. Antrian:</span>
                                    <span class="font-bold font-mono text-slate-900">{{ activeStruk.antrian?.no_antrian || '-' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Nama Pasien:</span>
                                    <span class="font-bold truncate max-w-[190px]">{{ activeStruk.pengguna_jasa?.nama }}</span>
                                </div>
                                <div v-if="activeStruk.pengguna_jasa?.no_passport" class="flex justify-between">
                                    <span class="text-slate-500">No. Paspor:</span>
                                    <span class="font-mono font-bold">{{ activeStruk.pengguna_jasa.no_passport }}</span>
                                </div>
                                <div v-else-if="activeStruk.pengguna_jasa?.nik" class="flex justify-between">
                                    <span class="text-slate-500">NIK:</span>
                                    <span class="font-mono font-bold">{{ activeStruk.pengguna_jasa.nik }}</span>
                                </div>
                            </div>

                            <!-- Rincian Layanan & Biaya -->
                            <div class="border-t border-b border-dashed border-slate-300 py-2 my-2 text-left font-sans text-xs space-y-1">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-slate-500 block">
                                    Rincian Pembayaran:
                                </span>
                                <div
                                    v-for="(item, i) in (activeStruk.billing?.items || [])"
                                    :key="i"
                                    class="flex justify-between items-center text-[10px]"
                                >
                                    <span class="truncate max-w-[180px] text-slate-700">{{ item.nama_pelayanan }}</span>
                                    <span class="font-mono font-bold text-slate-900">{{ formatRupiah(item.biaya) }}</span>
                                </div>
                            </div>

                            <!-- Total & Pembayaran Breakdown -->
                            <div class="text-left font-sans text-[11px] space-y-1 my-2">
                                <div class="flex justify-between items-center font-bold">
                                    <span class="uppercase text-slate-800">Total Biaya:</span>
                                    <span class="text-sm font-black font-mono text-slate-900">{{ formatRupiah(activeStruk.billing?.total_biaya) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600">
                                    <span>Metode Bayar:</span>
                                    <span class="font-bold uppercase text-[#008a82]">{{ activeStruk.billing?.metode_pembayaran || 'Tunai' }}</span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600">
                                    <span>Jumlah Diterima:</span>
                                    <span class="font-mono font-bold">{{ formatRupiah(activeStruk.billing?.nominal_bayar || activeStruk.billing?.total_biaya) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600">
                                    <span>Kembalian:</span>
                                    <span class="font-mono font-bold text-emerald-700">{{ formatRupiah(activeStruk.billing?.kembalian || 0) }}</span>
                                </div>
                            </div>

                            <!-- Status LUNAS Badge -->
                            <div class="my-2 py-1 px-3 bg-emerald-50 border border-emerald-300 rounded-lg text-center">
                                <span class="text-xs font-black text-emerald-800 tracking-widest uppercase">
                                    *** LUNAS / TELAH DIBAYAR ***
                                </span>
                            </div>

                            <!-- Kasir & Tanda Tangan -->
                            <div class="grid grid-cols-2 text-center text-[10px] font-sans pt-2 border-t border-dashed border-slate-200">
                                <div>
                                    <p class="text-slate-400">Pengguna Jasa,</p>
                                    <div class="h-8"></div>
                                    <p class="font-bold text-slate-700">({{ activeStruk.pengguna_jasa?.nama }})</p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Petugas Kasir,</p>
                                    <div class="h-8"></div>
                                    <p class="font-bold text-slate-700">({{ activeStruk.billing?.petugas_kasir?.nama || namaPetugasLogin }})</p>
                                </div>
                            </div>

                            <div class="text-[9px] text-slate-400 font-sans leading-relaxed pt-2 mt-2 border-t border-dashed border-slate-200 text-center">
                                <p>*Simpan struk ini sebagai bukti pembayaran pelayanan yang sah.*</p>
                                <p class="font-mono mt-0.5">SISOVI &bull; IT BKK Kelas I Bandung</p>
                            </div>
                        </div>

                        <!-- Pembatas Pemotong Struk di antara salinan 1 dan 2 -->
                        <div
                            v-if="copyIndex === 1"
                            class="struk-divider my-4 border-t-2 border-dashed border-slate-400 py-3 text-center text-[10px] text-slate-500 font-mono select-none"
                        >
                            - - - - - - - - - - Potong / Sobek di Sini - - - - - - - - - -
                        </div>
                    </template>
                </div>

                <!-- Modal Actions -->
                <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center gap-2">
                    <button
                        @click="closeStrukModal"
                        class="flex-1 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 transition"
                    >
                        Tutup
                    </button>
                    <button
                        @click="printStruk"
                        class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak Struk (2x Salinan)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- DEDICATED PRINT ELEMENT (DITELEPORT KE BODY AGAR 100% BEBAS DARI BLANK)   -->
        <!-- ========================================================================= -->
        <teleport to="body">
            <div
                v-if="isStrukModalOpen && activeStruk"
                id="dedicatedPrintStrukArea"
                class="font-mono text-slate-900 bg-white"
            >
                <template v-for="copyIndex in 2" :key="'print-copy-' + copyIndex">
                    <div class="struk-single-slip pb-2 text-center">
                        <!-- Kop BKK & SISOVI -->
                        <div class="border-b-2 border-dashed border-slate-300 pb-2 mb-2">
                            <p class="text-[9px] font-bold tracking-tight text-slate-600 uppercase">
                                KEMENTERIAN KESEHATAN RI
                            </p>
                            <p class="text-xs font-black uppercase leading-tight text-slate-900">
                                BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG
                            </p>
                            <p class="text-[9px] text-slate-500 mt-1 uppercase tracking-widest font-sans font-bold">
                                BUKTI PEMBAYARAN RESMI (STRUK LUNAS)
                            </p>
                        </div>

                        <!-- Kode Billing & Waktu Bayar -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 my-2 text-left font-mono">
                            <div class="flex justify-between items-center text-[10px]">
                                <span class="text-slate-500 font-sans">Kode Billing:</span>
                                <span class="font-bold text-[#008a82]">{{ activeStruk.billing?.kode_billing || '-' }}</span>
                            </div>
                            <div class="flex justify-between items-center text-[9px] text-slate-500 mt-1 pt-1 border-t border-slate-200 font-sans">
                                <span>Waktu Bayar:</span>
                                <span class="font-mono">{{ formatTanggalIndo(activeStruk.billing?.tanggal_bayar) }} {{ formatJamIndo(activeStruk.billing?.tanggal_bayar) }}</span>
                            </div>
                        </div>

                        <!-- Info Pasien & Antrian -->
                        <div class="text-left text-[11px] space-y-0.5 leading-tight text-slate-700 font-sans my-2">
                            <div class="flex justify-between">
                                <span class="text-slate-500">No. Antrian:</span>
                                <span class="font-bold font-mono text-slate-900">{{ activeStruk.antrian?.no_antrian || '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Nama Pasien:</span>
                                <span class="font-bold truncate max-w-[190px]">{{ activeStruk.pengguna_jasa?.nama }}</span>
                            </div>
                            <div v-if="activeStruk.pengguna_jasa?.no_passport" class="flex justify-between">
                                <span class="text-slate-500">No. Paspor:</span>
                                <span class="font-mono font-bold">{{ activeStruk.pengguna_jasa.no_passport }}</span>
                            </div>
                            <div v-else-if="activeStruk.pengguna_jasa?.nik" class="flex justify-between">
                                <span class="text-slate-500">NIK:</span>
                                <span class="font-mono font-bold">{{ activeStruk.pengguna_jasa.nik }}</span>
                            </div>
                        </div>

                        <!-- Rincian Layanan & Biaya -->
                        <div class="border-t border-b border-dashed border-slate-300 py-2 my-2 text-left font-sans text-xs space-y-1">
                            <span class="text-[9px] font-bold uppercase tracking-wider text-slate-500 block">
                                Rincian Pembayaran:
                            </span>
                            <div
                                v-for="(item, i) in (activeStruk.billing?.items || [])"
                                :key="i"
                                class="flex justify-between items-center text-[10px]"
                            >
                                <span class="truncate max-w-[180px] text-slate-700">{{ item.nama_pelayanan }}</span>
                                <span class="font-mono font-bold text-slate-900">{{ formatRupiah(item.biaya) }}</span>
                            </div>
                        </div>

                        <!-- Total & Pembayaran Breakdown -->
                        <div class="text-left font-sans text-[11px] space-y-1 my-2">
                            <div class="flex justify-between items-center font-bold">
                                <span class="uppercase text-slate-800">Total Biaya:</span>
                                <span class="text-sm font-black font-mono text-slate-900">{{ formatRupiah(activeStruk.billing?.total_biaya) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-600">
                                <span>Metode Bayar:</span>
                                <span class="font-bold uppercase text-[#008a82]">{{ activeStruk.billing?.metode_pembayaran || 'Tunai' }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-600">
                                <span>Jumlah Diterima:</span>
                                <span class="font-mono font-bold">{{ formatRupiah(activeStruk.billing?.nominal_bayar || activeStruk.billing?.total_biaya) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-600">
                                <span>Kembalian:</span>
                                <span class="font-mono font-bold text-emerald-700">{{ formatRupiah(activeStruk.billing?.kembalian || 0) }}</span>
                            </div>
                        </div>

                        <!-- Status LUNAS Badge -->
                        <div class="my-2 py-1 px-3 bg-emerald-50 border border-emerald-300 rounded-lg text-center">
                            <span class="text-xs font-black text-emerald-800 tracking-widest uppercase">
                                *** LUNAS / TELAH DIBAYAR ***
                            </span>
                        </div>

                        <!-- Kasir & Tanda Tangan -->
                        <div class="grid grid-cols-2 text-center text-[10px] font-sans pt-2 border-t border-dashed border-slate-200">
                            <div>
                                <p class="text-slate-400">Pengguna Jasa,</p>
                                <div class="h-8"></div>
                                <p class="font-bold text-slate-700">({{ activeStruk.pengguna_jasa?.nama }})</p>
                            </div>
                            <div>
                                <p class="text-slate-400">Petugas Kasir,</p>
                                <div class="h-8"></div>
                                <p class="font-bold text-slate-700">({{ activeStruk.billing?.petugas_kasir?.nama || namaPetugasLogin }})</p>
                            </div>
                        </div>

                        <div class="text-[9px] text-slate-400 font-sans leading-relaxed pt-2 mt-2 border-t border-dashed border-slate-200 text-center">
                            <p>*Simpan struk ini sebagai bukti pembayaran pelayanan yang sah.*</p>
                            <p class="font-mono mt-0.5">SISOVI &bull; IT BKK Kelas I Bandung</p>
                        </div>
                    </div>

                    <!-- Pembatas Pemotong Struk di antara salinan 1 dan 2 -->
                    <div
                        v-if="copyIndex === 1"
                        class="struk-divider my-4 border-t-2 border-dashed border-slate-400 py-3 text-center text-[10px] text-slate-500 font-mono select-none"
                    >
                        - - - - - - - - - - Potong / Sobek di Sini - - - - - - - - - -
                    </div>
                </template>
            </div>
        </teleport>
    </AuthenticatedLayout>
</template>

<style>
/* Sembunyikan elemen cetak di layar biasa */
#dedicatedPrintStrukArea {
    display: none;
}

@media print {
    @page {
        size: auto;
        margin: 4mm 6mm;
    }

    /* Ketika modal struk aktif dicetak, sembunyikan seluruh kontainer aplikasi #app */
    body.struk-open #app {
        display: none !important;
    }

    body.struk-open {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* Tampilkan HANYA elemen struk yang diteleport langsung ke body */
    body.struk-open #dedicatedPrintStrukArea {
        display: block !important;
        visibility: visible !important;
        position: static !important;
        width: 100% !important;
        max-width: 80mm !important;
        margin: 0 auto !important;
        padding: 0 !important;
        background: #ffffff !important;
        color: #000000 !important;
    }

    body.struk-open #dedicatedPrintStrukArea * {
        visibility: visible !important;
    }

    .struk-divider {
        page-break-after: always;
        break-after: page;
        margin: 15px 0;
    }
}
</style>

