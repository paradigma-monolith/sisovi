<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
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
            unit_kerja_tujuan: '',
            status: '',
            start_date: '',
            end_date: '',
        }),
    },
    statistics: {
        type: Object,
        default: () => ({
            total_mutasi: 0,
            total_dosis: 0,
            total_diterima: 0,
            total_dikirim: 0,
        }),
    },
    indukUnit: {
        type: Object,
        default: null,
    },
    unitKerjaTujuanList: {
        type: Array,
        default: () => [],
    },
    masterPelayanan: {
        type: Array,
        default: () => [],
    },
    stokVaksinInduk: {
        type: Array,
        default: () => [],
    },
    vaksinTersediaInduk: {
        type: Array,
        default: () => [],
    },
    officerUnitKerjaId: {
        type: String,
        default: null,
    },
    isIndukOfficer: {
        type: Boolean,
        default: true,
    },
});

// Filter State
const search = ref(props.filters.search || '');
const selectedUnitTujuan = ref(props.filters.unit_kerja_tujuan || '');
const selectedStatus = ref(props.filters.status || '');
const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');

const handleFilter = () => {
    router.get(
        route('mutasi-stok.index'),
        {
            search: search.value,
            unit_kerja_tujuan: selectedUnitTujuan.value,
            status: selectedStatus.value,
            start_date: startDate.value,
            end_date: endDate.value,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilter = () => {
    search.value = '';
    selectedUnitTujuan.value = '';
    selectedStatus.value = '';
    startDate.value = '';
    endDate.value = '';
    handleFilter();
};

// Modals State
const showFormModal = ref(false);
const showDetailModal = ref(false);
const showDeleteModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);
const selectedItemForDetail = ref(null);
const itemToDelete = ref(null);

// Simpan kuantitas awal item saat mode edit agar tidak terhitung ganda
const originalItemQuantities = ref({});

// Map Sisa Stok di Induk berdasarkan id_jenis_pelayanan
const stokMap = computed(() => {
    const map = {};
    (props.stokVaksinInduk || []).forEach((v) => {
        map[v.id_jenis_pelayanan] = v.sisa_stok || 0;
    });
    return map;
});

// Hitung stok yang tersedia di Induk untuk jenis vaksin tertentu (memperhitungkan qty saat edit)
const getAvailableStock = (idBiaya) => {
    if (!idBiaya) return 0;
    const base = stokMap.value[idBiaya] ?? 0;
    const original = (isEditing.value && originalItemQuantities.value[idBiaya]) ? originalItemQuantities.value[idBiaya] : 0;
    return base + original;
};

// Daftar pilihan vaksin: HANYA tampilkan vaksin yang stoknya ada di Induk (> 0)
const getSelectableVaccines = (currentIdBiaya = null) => {
    return (props.masterPelayanan || []).filter((p) => {
        const isVaccine = p.kategori?.toLowerCase() === 'vaksinasi' || p.nama_pelayanan?.toLowerCase().includes('vaksin');
        if (!isVaccine) return false;
        const available = getAvailableStock(p.id_jenis_pelayanan);
        return available > 0 || (currentIdBiaya && p.id_jenis_pelayanan == currentIdBiaya);
    });
};

// Form State
const form = useForm({
    tanggal_mutasi: new Date().toISOString().split('T')[0],
    id_unit_kerja_tujuan: props.unitKerjaTujuanList[0]?.id ? String(props.unitKerjaTujuanList[0].id) : '',
    no_dokumen: '',
    status_penerimaan: 'Diterima',
    catatan: '',
    items: [
        { id_biaya: '', qty: 10, keterangan: '' },
    ],
});

// Dynamic Rows Handlers
const addRow = () => {
    const available = getSelectableVaccines();
    const defaultBiaya = available[0]?.id_jenis_pelayanan || '';
    const maxStock = getAvailableStock(defaultBiaya);
    const defaultQty = maxStock > 0 ? Math.min(10, maxStock) : 1;

    form.items.push({
        id_biaya: defaultBiaya,
        qty: defaultQty,
        keterangan: '',
    });
};

const removeRow = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const formTotalQty = computed(() => {
    return form.items.reduce((acc, cur) => acc + (parseInt(cur.qty) || 0), 0);
});

// Event saat user mengubah jenis vaksin
const onVaksinChange = (row) => {
    const maxStock = getAvailableStock(row.id_biaya);
    if (maxStock > 0 && (row.qty > maxStock || !row.qty)) {
        row.qty = Math.min(row.qty || 10, maxStock);
    }
};

// Event saat user mengetik jumlah kuantitas
const onQtyInput = (row) => {
    const maxStock = getAvailableStock(row.id_biaya);
    if (maxStock > 0 && row.qty > maxStock) {
        row.qty = maxStock;
    } else if (row.qty < 1) {
        row.qty = 1;
    }
};

// Modal Open Handlers
const openCreateModal = () => {
    isEditing.value = false;
    editingId.value = null;
    originalItemQuantities.value = {};
    form.reset();
    form.clearErrors();
    form.tanggal_mutasi = new Date().toISOString().split('T')[0];
    form.id_unit_kerja_tujuan = props.unitKerjaTujuanList[0]?.id ? String(props.unitKerjaTujuanList[0].id) : '';
    form.status_penerimaan = 'Diterima';

    const available = getSelectableVaccines();
    const defaultBiaya = available[0]?.id_jenis_pelayanan || '';
    const maxStock = getAvailableStock(defaultBiaya);
    const defaultQty = maxStock > 0 ? Math.min(10, maxStock) : 1;

    form.items = [
        {
            id_biaya: defaultBiaya,
            qty: defaultQty,
            keterangan: '',
        },
    ];
    showFormModal.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    editingId.value = item.id_mutasi_stok;
    form.clearErrors();
    form.tanggal_mutasi = item.tanggal_mutasi ? item.tanggal_mutasi.split('T')[0] : '';
    form.id_unit_kerja_tujuan = item.id_unit_kerja_tujuan ? String(item.id_unit_kerja_tujuan) : '';
    form.no_dokumen = item.no_dokumen || '';
    form.status_penerimaan = item.status_penerimaan || 'Diterima';
    form.catatan = item.catatan || '';

    originalItemQuantities.value = {};
    if (item.details && item.details.length > 0) {
        form.items = item.details.map((d) => {
            originalItemQuantities.value[d.id_biaya] = (originalItemQuantities.value[d.id_biaya] || 0) + (d.qty || 0);
            return {
                id_biaya: d.id_biaya,
                qty: d.qty,
                keterangan: d.keterangan || '',
            };
        });
    } else {
        addRow();
    }

    showFormModal.value = true;
};

const openDetailModal = (item) => {
    selectedItemForDetail.value = item;
    showDetailModal.value = true;
};

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

// Submit Handlers
const submitForm = () => {
    // 1. Cek ketersediaan vaksin di Induk
    const available = getSelectableVaccines();
    if (!isEditing.value && available.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Stok Induk Kosong',
            text: 'Tidak ada stok vaksin yang tersedia di Induk untuk dimutasikan.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    // 2. Cek validasi kuantitas tidak boleh melebihi stok yang ada di Induk
    const sumPerBiaya = {};
    for (const r of form.items) {
        if (!r.id_biaya) {
            Swal.fire({
                icon: 'warning',
                title: 'Data Belum Lengkap',
                text: 'Pastikan seluruh baris telah memilih jenis vaksin.',
                confirmButtonColor: '#00B9AD',
            });
            return;
        }
        sumPerBiaya[r.id_biaya] = (sumPerBiaya[r.id_biaya] || 0) + (parseInt(r.qty) || 0);
    }

    for (const [idBiaya, totalQty] of Object.entries(sumPerBiaya)) {
        const maxStock = getAvailableStock(idBiaya);
        if (totalQty > maxStock) {
            const v = (props.masterPelayanan || []).find((p) => p.id_jenis_pelayanan == idBiaya);
            const namaVaksin = v ? v.nama_pelayanan : `Vaksin #${idBiaya}`;
            Swal.fire({
                icon: 'warning',
                title: 'Kuantitas Melebihi Stok Induk',
                text: `Kuantitas mutasi vaksin ${namaVaksin} (${totalQty} dosis) tidak boleh melebihi sisa stok yang ada di Induk (${maxStock} dosis).`,
                confirmButtonColor: '#00B9AD',
            });
            return;
        }
    }

    // Pastikan id_unit_kerja_tujuan adalah string
    form.id_unit_kerja_tujuan = String(form.id_unit_kerja_tujuan || '');

    if (isEditing.value) {
        form.put(route('mutasi-stok.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('mutasi-stok.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            },
        });
    }
};

const confirmTerima = (item) => {
    Swal.fire({
        title: 'Konfirmasi Penerimaan Mutasi?',
        text: `Konfirmasi vaksin No. Dokumen '${item.no_dokumen}' telah sampai dan diterima di unit tujuan?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#00B9AD',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Konfirmasi Diterima',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route('mutasi-stok.terima', item.id_mutasi_stok), {}, {
                preserveScroll: true,
            });
        }
    });
};

const deleteItem = () => {
    if (!itemToDelete.value) return;

    router.delete(route('mutasi-stok.destroy', itemToDelete.value.id_mutasi_stok), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            itemToDelete.value = null;
        },
    });
};

// Print Handler
const printDetail = () => {
    window.print();
};

// Format Helpers
const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(d);
    } catch {
        return dateStr;
    }
};

const formatNumber = (num) => {
    return new Intl.NumberFormat('id-ID').format(num || 0);
};
</script>

<template>
    <Head title="Mutasi Stok Vaksin Antar Unit Kerja - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes">
                        Mutasi Stok Vaksin Antar Unit Kerja
                    </h1>
                    <p class="text-xs text-slate-500">
                        Distribusi dan transfer alokasi stok vaksin dari Induk (BKK Kelas I Bandung) ke Wilayah Kerja & Bandara
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Status Alert Banner -->
            <div
                class="rounded-2xl border border-teal-200 bg-teal-50/70 p-4 text-xs text-teal-900 flex items-start gap-3 print:hidden"
            >
                <div class="w-6 h-6 rounded-lg bg-teal-100 text-[#008a82] flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <p class="font-bold text-teal-950">
                        Distribusi Alokasi Vaksin dari Induk
                    </p>
                    <p class="text-teal-800 leading-relaxed">
                        Distribusi stok vaksin dari Induk ke Wilayah Kerja & Bandara
                    </p>
                </div>
            </div>

            <!-- KPI & Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Dokumen Mutasi -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Transaksi Mutasi</p>
                        <p class="text-xl font-extrabold text-slate-800 font-mono">
                            {{ formatNumber(statistics.total_mutasi) }} <span class="text-xs font-normal text-slate-500">Mutasi</span>
                        </p>
                    </div>
                </div>

                <!-- Total Dosis Dimutasi -->
                <div class="bg-white p-4 rounded-2xl border border-sky-200 bg-sky-50/20 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Total Dosis Dimutasi</p>
                        <p class="text-xl font-extrabold text-sky-800 font-mono">
                            {{ formatNumber(statistics.total_dosis) }} <span class="text-xs font-normal text-sky-600">Dosis</span>
                        </p>
                    </div>
                </div>

                <!-- Mutasi Diterima -->
                <div class="bg-white p-4 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Mutasi Diterima</p>
                        <p class="text-xl font-extrabold text-emerald-800 font-mono">
                            {{ formatNumber(statistics.total_diterima) }} <span class="text-xs font-normal text-emerald-600">Dokumen</span>
                        </p>
                    </div>
                </div>

                <!-- Mutasi Dalam Pengiriman -->
                <div class="bg-white p-4 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Dalam Pengiriman</p>
                        <p class="text-xl font-extrabold text-amber-800 font-mono">
                            {{ formatNumber(statistics.total_dikirim) }} <span class="text-xs font-normal text-amber-600">Dokumen</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Ketersediaan Stok Vaksin di Balai Induk (Siap Dimutasi) -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD] animate-pulse"></span>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                            Ketersediaan Stok Vaksin di Balai Induk (Siap Dimutasi)
                        </h3>
                    </div>
                    <span class="text-[11px] text-slate-400 font-medium">
                        Sumber data: Total Penerimaan Pusat dikurangi Mutasi Keluar
                    </span>
                </div>

                <div v-if="vaksinTersediaInduk && vaksinTersediaInduk.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div
                        v-for="v in vaksinTersediaInduk"
                        :key="v.id_jenis_pelayanan"
                        class="p-3 rounded-xl bg-teal-50/60 border border-[#00B9AD]/20 flex flex-col justify-between"
                    >
                        <p class="text-xs font-bold text-slate-800 truncate" :title="v.nama_pelayanan">
                            {{ v.nama_pelayanan }}
                        </p>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span class="text-[10px] text-slate-500 font-medium">Stok Induk</span>
                            <span class="text-sm font-black font-mono text-[#008a82]">
                                {{ formatNumber(v.sisa_stok) }} <span class="text-[10px] font-normal">dosis</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-4 px-3 rounded-xl bg-amber-50/70 border border-amber-200 text-amber-800 text-xs flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Belum ada stok vaksin yang tersedia di Induk. Silakan lakukan pencatatan <strong>Penerimaan Stok dari Pusat</strong> terlebih dahulu.</span>
                </div>
            </div>

            <!-- Action Bar & Filter -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <!-- Filters Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 flex-1">
                        <!-- Search Box -->
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="search"
                                @keyup.enter="handleFilter"
                                type="text"
                                placeholder="Cari no. dokumen, tujuan, catatan..."
                                class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                            />
                        </div>

                        <!-- Unit Kerja Tujuan Filter -->
                        <select
                            v-model="selectedUnitTujuan"
                            @change="handleFilter"
                            class="text-xs py-2 px-3 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white text-slate-700"
                        >
                            <option value="">Semua Unit Kerja Tujuan</option>
                            <option v-for="uk in unitKerjaTujuanList" :key="uk.id" :value="uk.id">
                                {{ uk.nama_unit_kerja }} ({{ uk.lokasi }})
                            </option>
                        </select>

                        <!-- Status Filter -->
                        <select
                            v-model="selectedStatus"
                            @change="handleFilter"
                            class="text-xs py-2 px-3 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white text-slate-700"
                        >
                            <option value="">Semua Status Penerimaan</option>
                            <option value="Diterima">Diterima</option>
                            <option value="Dikirim">Dikirim (Menunggu)</option>
                        </select>

                        <!-- Date Range Filters -->
                        <div class="flex items-center gap-1.5">
                            <input
                                v-model="startDate"
                                @change="handleFilter"
                                type="date"
                                class="w-1/2 text-xs py-1.5 px-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition text-slate-700"
                                title="Dari Tanggal"
                            />
                            <span class="text-slate-400 text-xs">-</span>
                            <input
                                v-model="endDate"
                                @change="handleFilter"
                                type="date"
                                class="w-1/2 text-xs py-1.5 px-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition text-slate-700"
                                title="Sampai Tanggal"
                            />
                        </div>
                    </div>
                </div>
                <!-- Action Buttons -->
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="openCreateModal"
                            class="flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Catat Mutasi Baru</span>
                        </button>
                    </div>
            </div>

            <!-- Table Data Mutasi Stok -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4 w-28">Tanggal</th>
                                <th class="py-3 px-4">No. Dokumen BAST</th>
                                <th class="py-3 px-4">Alur Distribusi</th>
                                <th class="py-3 px-4">Rincian Vaksin & Kuantitas</th>
                                <th class="py-3 px-4 text-center">Total Dosis</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 w-36 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(item, idx) in items.data"
                                :key="item.id_mutasi_stok"
                                class="hover:bg-slate-50/70 transition"
                            >
                                <td class="py-3.5 px-4 text-center font-mono text-slate-400">
                                    {{ (items.current_page - 1) * items.per_page + idx + 1 }}
                                </td>

                                <!-- Tanggal -->
                                <td class="py-3.5 px-4 font-semibold text-slate-700 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ formatDate(item.tanggal_mutasi) }}</span>
                                    </div>
                                </td>

                                <!-- No Dokumen -->
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-700">
                                        {{ item.no_dokumen }}
                                    </span>
                                </td>

                                <!-- Alur Distribusi (Asal -> Tujuan) -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-slate-500 font-medium">Induk</span>
                                        <svg class="w-3.5 h-3.5 text-teal-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                        <div>
                                            <p class="font-bold text-slate-800 leading-tight">
                                                {{ item.unit_kerja_tujuan?.nama_unit_kerja || ('Unit #' + item.id_unit_kerja_tujuan) }}
                                            </p>
                                            <p class="text-[10px] text-slate-400 mt-0.5">{{ item.unit_kerja_tujuan?.lokasi || '-' }}</p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Rincian Item Vaksin -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-1 max-w-xs">
                                        <div
                                            v-for="d in item.details"
                                            :key="d.id_mutasi_stok_detail"
                                            class="flex items-center justify-between gap-2 text-[11px] bg-slate-50 px-2 py-0.5 rounded border border-slate-100"
                                        >
                                            <span class="font-medium text-slate-700 truncate">
                                                {{ d.jenis_pelayanan?.nama_pelayanan || ('ID ' + d.id_biaya) }}
                                            </span>
                                            <span class="font-mono font-bold text-sky-700 shrink-0">
                                                {{ formatNumber(d.qty) }} dosis
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Total Dosis -->
                                <td class="py-3.5 px-4 text-center font-mono font-extrabold text-slate-800 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-800 border border-sky-200">
                                        {{ formatNumber(item.total_qty) }}
                                    </span>
                                </td>

                                <!-- Status Penerimaan -->
                                <td class="py-3.5 px-4 text-center">
                                    <span
                                        v-if="item.status_penerimaan === 'Diterima'"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Diterima
                                    </span>
                                    <div v-else class="flex flex-col items-center gap-1">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Dikirim
                                        </span>
                                        <button
                                            type="button"
                                            @click="confirmTerima(item)"
                                            class="text-[10px] text-teal-700 hover:text-teal-900 underline font-bold cursor-pointer"
                                            title="Konfirmasi barang sudah sampai & diterima di unit kerja tujuan"
                                        >
                                            Konfirmasi Terima
                                        </button>
                                    </div>
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- Tombol Detail BAST -->
                                        <button
                                            @click="openDetailModal(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition cursor-pointer"
                                            title="Lihat Berita Acara Serah Terima (BAST)"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>

                                        <!-- Edit Button (Only if not Diterima OR if Superadmin) -->
                                        <button
                                            v-if="item.status_penerimaan !== 'Diterima' || $page.props.auth.user?.is_superadmin"
                                            @click="openEditModal(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00B9AD] hover:bg-teal-50 transition cursor-pointer"
                                            title="Edit Data Mutasi"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                        </button>

                                        <!-- Delete Button (Only if not Diterima OR if Superadmin) -->
                                        <button
                                            v-if="item.status_penerimaan !== 'Diterima' || $page.props.auth.user?.is_superadmin"
                                            @click="confirmDelete(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition cursor-pointer"
                                            title="Hapus Data"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="items.data.length === 0">
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                    </svg>
                                    <p class="font-bold text-slate-600 text-sm">Belum ada data mutasi stok vaksin</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "+ Catat Mutasi Baru" untuk mendistribusikan alokasi vaksin dari Induk ke unit kerja.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="items.links && items.links.length > 3" class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs bg-slate-50/50">
                    <span class="text-slate-500">
                        Menampilkan {{ items.from || 0 }} - {{ items.to || 0 }} dari {{ items.total }} data
                    </span>
                    <div class="flex items-center gap-1">
                        <component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, i) in items.links"
                            :key="i"
                            :href="link.url"
                            v-html="link.label"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-medium text-xs transition',
                                link.active ? 'bg-[#00B9AD] text-white font-bold' : link.url ? 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 cursor-pointer' : 'text-slate-300 cursor-not-allowed'
                            ]"
                        />
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================================== -->
        <!-- MODAL FORM: TAMBAH / EDIT MUTASI STOK VAKSIN                  -->
        <!-- ============================================================== -->
        <div v-if="showFormModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                                {{ isEditing ? 'Edit Mutasi Stok Vaksin' : 'Catat Mutasi Stok Vaksin dari Induk' }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Transfer alokasi stok vaksin dari Induk ke Wilayah Kerja / Pos Pelayanan Bandara
                            </p>
                        </div>
                    </div>
                    <button @click="showFormModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <!-- Form Content -->
                <form @submit.prevent="submitForm" class="flex-1 flex flex-col overflow-hidden">
                    <div class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
                        <!-- Section 1: Header Dokumen Mutasi -->
                        <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200 space-y-3">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                                Informasi Alur Distribusi & Dokumen BAST
                            </h4>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Unit Kerja Asal (Terkunci ke Induk) -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Unit Kerja Pengirim (Asal)</label>
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 border border-slate-300 text-slate-800 font-semibold select-none">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span class="truncate">{{ indukUnit?.nama_unit_kerja || 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)' }}</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 mt-0.5 block">Sumber alokasi resmi dari Induk</span>
                                </div>

                                <!-- Unit Kerja Tujuan -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Unit Kerja Penerima (Tujuan) <span class="text-red-500">*</span></label>
                                    <select
                                        v-model="form.id_unit_kerja_tujuan"
                                        required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                                    >
                                        <option value="" disabled>Pilih Unit Kerja Tujuan</option>
                                        <option v-for="uk in unitKerjaTujuanList" :key="uk.id" :value="uk.id">
                                            {{ uk.nama_unit_kerja }} ({{ uk.lokasi }})
                                        </option>
                                    </select>
                                    <p v-if="form.errors.id_unit_kerja_tujuan" class="text-red-500 text-[11px] mt-1">{{ form.errors.id_unit_kerja_tujuan }}</p>
                                </div>

                                <!-- Tanggal Mutasi -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Mutasi <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="form.tanggal_mutasi"
                                        type="date"
                                        required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                                    />
                                    <p v-if="form.errors.tanggal_mutasi" class="text-red-500 text-[11px] mt-1">{{ form.errors.tanggal_mutasi }}</p>
                                </div>

                                <!-- Nomor Dokumen BAST -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">No. Dokumen BAST Mutasi <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="form.no_dokumen"
                                        type="text"
                                        required
                                        placeholder="Contoh: BAST-MUT/XI/2026/012"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white font-mono"
                                    />
                                    <p v-if="form.errors.no_dokumen" class="text-red-500 text-[11px] mt-1">{{ form.errors.no_dokumen }}</p>
                                </div>

                                <!-- Status Penerimaan Awal -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Status Penerimaan Awal <span class="text-red-500">*</span></label>
                                    <select
                                        v-model="form.status_penerimaan"
                                        required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                                    >
                                        <option value="Diterima">Langsung Diterima (Diserahkan Langsung)</option>
                                        <option value="Dikirim">Dikirim (Menunggu Konfirmasi Unit Tujuan)</option>
                                    </select>
                                </div>

                                <!-- Catatan Pengiriman -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Catatan Pengiriman / Petugas Pembawa</label>
                                    <input
                                        v-model="form.catatan"
                                        type="text"
                                        placeholder="Contoh: Dikirim via kurir internal / dibawa langsung petugas, kondisi suhu 3°C"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Detail Item Vaksin Dimutasi -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                                    Daftar Item Vaksin yang Dimutasi
                                </h4>

                                <button
                                    type="button"
                                    @click="addRow"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#008a82] bg-teal-50 hover:bg-teal-100 border border-[#00B9AD]/30 transition cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Tambah Baris Vaksin</span>
                                </button>
                            </div>

                            <p v-if="form.errors.items" class="text-red-500 text-[11px]">{{ form.errors.items }}</p>

                            <!-- Alert Peringatan Jika Tidak Ada Stok Vaksin di Induk -->
                            <div v-if="!isEditing && getSelectableVaccines().length === 0" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-start gap-3">
                                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div>
                                    <p class="font-bold">Tidak Ada Stok Vaksin Tersedia di Induk</p>
                                    <p class="mt-0.5 text-amber-700">
                                        Saat ini belum ada vaksin dengan stok fisik yang tersedia di Balai Induk. Silakan lakukan pencatatan
                                        <Link :href="route('penerimaan-stok.index')" class="font-bold underline text-teal-700 hover:text-teal-900">
                                            Penerimaan Stok dari Pusat
                                        </Link>
                                        terlebih dahulu sebelum melakukan mutasi.
                                    </p>
                                </div>
                            </div>

                            <!-- Items Table -->
                            <div class="border border-slate-200 rounded-xl overflow-hidden divide-y divide-slate-100">
                                <div
                                    v-for="(row, idx) in form.items"
                                    :key="idx"
                                    class="p-3 bg-white hover:bg-slate-50/50 transition flex flex-col sm:flex-row items-stretch sm:items-center gap-3"
                                >
                                    <div class="w-6 text-center font-bold text-slate-400 text-xs shrink-0">
                                        #{{ idx + 1 }}
                                    </div>

                                    <!-- Pilih Vaksin (id_biaya) - HANYA VAKSIN YANG STOKNYA ADA DI INDUK -->
                                    <div class="flex-1">
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5 sm:hidden">Jenis Vaksin (Stok Induk)</label>
                                        <select
                                            v-model="row.id_biaya"
                                            @change="onVaksinChange(row)"
                                            required
                                            class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white text-slate-800"
                                        >
                                            <option value="" disabled>Pilih Vaksin yang Tersedia di Induk</option>
                                            <option
                                                v-for="v in getSelectableVaccines(row.id_biaya)"
                                                :key="v.id_jenis_pelayanan"
                                                :value="v.id_jenis_pelayanan"
                                            >
                                                {{ v.nama_pelayanan }} (Stok Induk: {{ formatNumber(getAvailableStock(v.id_jenis_pelayanan)) }} dosis)
                                            </option>
                                        </select>
                                        <!-- Badge Stok Induk Tersedia -->
                                        <div v-if="row.id_biaya" class="mt-1 flex items-center gap-1.5 text-[11px]">
                                            <span class="text-slate-500">Stok Induk Tersedia:</span>
                                            <span class="font-bold font-mono text-[#008a82] bg-teal-50 px-1.5 py-0.2 rounded border border-[#00B9AD]/30">
                                                {{ formatNumber(getAvailableStock(row.id_biaya)) }} dosis
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Jumlah Dosis (qty) - TIDAK BISA LEBIH DARI STOK INDUK -->
                                    <div class="w-full sm:w-36 shrink-0">
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5 sm:hidden">Jumlah Dosis</label>
                                        <input
                                            v-model.number="row.qty"
                                            type="number"
                                            min="1"
                                            :max="getAvailableStock(row.id_biaya)"
                                            @input="onQtyInput(row)"
                                            required
                                            placeholder="Jumlah"
                                            class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white font-mono text-right pr-2"
                                        />
                                        <!-- Peringatan Batas Maksimal -->
                                        <div v-if="row.id_biaya" class="mt-1 flex items-center justify-between text-[10px]">
                                            <span class="text-slate-400">Batas Maks:</span>
                                            <span
                                                :class="[
                                                    'font-bold font-mono px-1 rounded',
                                                    row.qty > getAvailableStock(row.id_biaya)
                                                        ? 'text-red-700 bg-red-50 border border-red-200'
                                                        : 'text-slate-600 bg-slate-100'
                                                ]"
                                            >
                                                {{ formatNumber(getAvailableStock(row.id_biaya)) }} dosis
                                            </span>
                                        </div>
                                        <p v-if="row.qty > getAvailableStock(row.id_biaya)" class="text-[10px] text-red-600 font-bold mt-0.5">
                                            Melebihi stok Induk!
                                        </p>
                                    </div>

                                    <!-- Keterangan / Batch / Expired -->
                                    <div class="flex-1">
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5 sm:hidden">Keterangan / No. Batch / Expired</label>
                                        <input
                                            v-model="row.keterangan"
                                            type="text"
                                            placeholder="Contoh: Batch: VAX-098, Exp: 12/2027"
                                            class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white"
                                        />
                                    </div>

                                    <!-- Hapus Baris -->
                                    <div class="text-right sm:text-center shrink-0">
                                        <button
                                            type="button"
                                            @click="removeRow(idx)"
                                            :disabled="form.items.length <= 1"
                                            class="p-1.5 text-slate-400 hover:text-red-600 rounded disabled:opacity-20 cursor-pointer"
                                            title="Hapus baris ini"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Summary Ringkasan Input -->
                            <div class="bg-teal-50/60 p-3 rounded-xl border border-[#00B9AD]/20 flex items-center justify-between text-xs">
                                <span class="text-slate-600 font-medium">
                                    Total Jenis Vaksin: <strong>{{ form.items.length }}</strong> item
                                </span>
                                <span class="font-mono font-bold text-[#008a82] text-sm">
                                    Total Dosis Dimutasi: {{ formatNumber(formTotalQty) }} dosis
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                        <span class="text-xs text-slate-500">
                            Stok akan dialihkan ke unit kerja penerima.
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showFormModal = false"
                                class="px-4 py-2 rounded-xl text-xs text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 transition font-semibold cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing || (!isEditing && getSelectableVaccines().length === 0)"
                                class="px-4 py-2 rounded-xl text-xs text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50 flex items-center gap-1.5 cursor-pointer"
                            >
                                <svg v-if="form.processing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ form.processing ? 'Menyimpan...' : (isEditing ? 'Perbarui Data' : 'Simpan Mutasi Stok') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL DETAIL: BERITA ACARA SERAH TERIMA (BAST) MUTASI STOK     -->
        <!-- ============================================================== -->
        <div v-if="showDetailModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                            <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                                Berita Acara Serah Terima (BAST) Mutasi Vaksin
                            </h3>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            No. Dokumen: <span class="font-mono font-bold text-slate-800">{{ selectedItemForDetail?.no_dokumen }}</span>
                        </p>
                    </div>
                    <button @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <!-- Modal Body -->
                <div class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
                    <!-- Info Grid -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Tanggal Mutasi</span>
                            <span class="font-bold text-slate-800 text-xs">{{ formatDate(selectedItemForDetail?.tanggal_mutasi) }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Unit Kerja Asal</span>
                            <span class="font-bold text-slate-800 text-xs">{{ selectedItemForDetail?.unit_kerja_asal?.nama_unit_kerja || 'BKK Kelas I Bandung (Induk)' }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Unit Kerja Tujuan</span>
                            <span class="font-bold text-[#008a82] text-xs">{{ selectedItemForDetail?.unit_kerja_tujuan?.nama_unit_kerja || ('Unit #' + selectedItemForDetail?.id_unit_kerja_tujuan) }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Status Penerimaan</span>
                            <span
                                class="inline-flex items-center gap-1 font-bold text-xs"
                                :class="selectedItemForDetail?.status_penerimaan === 'Diterima' ? 'text-emerald-700' : 'text-amber-700'"
                            >
                                {{ selectedItemForDetail?.status_penerimaan }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Petugas Pengirim</span>
                            <span class="text-slate-700 text-xs">{{ selectedItemForDetail?.creator?.data_pegawai?.nama_lengkap || selectedItemForDetail?.creator?.name || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Petugas Penerima</span>
                            <span class="text-slate-700 text-xs">{{ selectedItemForDetail?.penerima?.data_pegawai?.nama_lengkap || selectedItemForDetail?.penerima?.name || (selectedItemForDetail?.status_penerimaan === 'Diterima' ? 'Petugas Unit' : '-') }}</span>
                        </div>
                    </div>

                    <!-- Catatan jika ada -->
                    <div v-if="selectedItemForDetail?.catatan" class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-slate-700">
                        <span class="font-bold text-amber-800 block mb-0.5 text-[11px]">Catatan Pengiriman:</span>
                        <p class="text-xs leading-relaxed">{{ selectedItemForDetail.catatan }}</p>
                    </div>

                    <!-- Tabel Item Vaksin -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Daftar Vaksin yang Dimutasi
                        </h4>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-600 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">No</th>
                                        <th class="py-2.5 px-3">Nama Vaksin</th>
                                        <th class="py-2.5 px-3">Kategori</th>
                                        <th class="py-2.5 px-3 text-right">Jumlah (Dosis)</th>
                                        <th class="py-2.5 px-3">Keterangan / No. Batch / Exp</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="(d, i) in selectedItemForDetail?.details"
                                        :key="d.id_mutasi_stok_detail"
                                        class="hover:bg-slate-50/50"
                                    >
                                        <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ i + 1 }}</td>
                                        <td class="py-2.5 px-3 font-bold text-slate-800">
                                            {{ d.jenis_pelayanan?.nama_pelayanan || ('ID ' + d.id_biaya) }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                                {{ d.jenis_pelayanan?.kategori || 'Vaksinasi' }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-sky-700">
                                            {{ formatNumber(d.qty) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600">
                                            {{ d.keterangan || '-' }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                                    <tr>
                                        <td colspan="3" class="py-2.5 px-3 text-right text-slate-600">Total Keseluruhan:</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-extrabold text-[#008a82] text-sm">
                                            {{ formatNumber(selectedItemForDetail?.total_qty) }} Dosis
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                    <button
                        type="button"
                        @click="printDetail"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 transition flex items-center gap-1.5 cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak Dokumen BAST</span>
                    </button>

                    <button
                        type="button"
                        @click="showDetailModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#00B9AD] hover:bg-[#009b91] transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL DELETE CONFIRMATION                                      -->
        <!-- ============================================================== -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-sm p-6 text-center">
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1 font-kemenkes">Hapus Data Mutasi Stok?</h3>
                <p class="text-xs text-slate-500 mb-6">
                    Apakah Anda yakin ingin menghapus mutasi stok no. dokumen <span class="font-bold text-slate-700">"{{ itemToDelete?.no_dokumen }}"</span>? Seluruh rincian item vaksin terkait juga akan terhapus.
                </p>
                <div class="flex items-center justify-center gap-2">
                    <button
                        @click="showDeleteModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        @click="deleteItem"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-red-600 hover:bg-red-700 transition cursor-pointer"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
