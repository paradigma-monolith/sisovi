<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    items: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            start_date: '',
            end_date: '',
        }),
    },
    statistics: {
        type: Object,
        default: () => ({
            total_transaksi: 0,
            total_dosis: 0,
            transaksi_bulan_ini: 0,
            dosis_bulan_ini: 0,
        }),
    },
    masterPelayanan: {
        type: Array,
        default: () => [],
    },
    indukUnit: {
        type: Object,
        default: null,
    },
});

// Filter State
const search = ref(props.filters.search || '');
const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');

const handleFilter = () => {
    router.get(
        route('penerimaan-stok.index'),
        {
            search: search.value,
            start_date: startDate.value,
            end_date: endDate.value,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilter = () => {
    search.value = '';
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

// Form State
const form = useForm({
    tanggal_penerimaan: new Date().toISOString().split('T')[0],
    no_dokumen: '',
    catatan: '',
    items: [
        { id_biaya: '', qty: 100, keterangan: '' },
    ],
});

// Helper: Master Vaksin Only
const vaccineOptions = computed(() => {
    return props.masterPelayanan.filter((p) => {
        return p.kategori?.toLowerCase() === 'vaksinasi' || p.nama_pelayanan?.toLowerCase().includes('vaksin');
    });
});

// Tambah & Hapus Baris Item Vaksin
const addRow = () => {
    const defaultBiaya = vaccineOptions.value[0]?.id_jenis_pelayanan || props.masterPelayanan[0]?.id_jenis_pelayanan || '';
    form.items.push({
        id_biaya: defaultBiaya,
        qty: 100,
        keterangan: '',
    });
};

const removeRow = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

// Total Kuantitas Dosis di Form
const formTotalQty = computed(() => {
    return form.items.reduce((acc, cur) => acc + (parseInt(cur.qty) || 0), 0);
});

// Open Modal Handlers
const openCreateModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.tanggal_penerimaan = new Date().toISOString().split('T')[0];
    form.items = [
        {
            id_biaya: vaccineOptions.value[0]?.id_jenis_pelayanan || props.masterPelayanan[0]?.id_jenis_pelayanan || '',
            qty: 100,
            keterangan: '',
        },
    ];
    showFormModal.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    editingId.value = item.id_penerimaan_stok;
    form.clearErrors();
    form.tanggal_penerimaan = item.tanggal_penerimaan ? item.tanggal_penerimaan.split('T')[0] : '';
    form.no_dokumen = item.no_dokumen || '';
    form.catatan = item.catatan || '';

    if (item.details && item.details.length > 0) {
        form.items = item.details.map((d) => ({
            id_biaya: d.id_biaya,
            qty: d.qty,
            keterangan: d.keterangan || '',
        }));
    } else {
        form.items = [
            { id_biaya: '', qty: 100, keterangan: '' },
        ];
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
    if (isEditing.value) {
        form.put(route('penerimaan-stok.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('penerimaan-stok.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            },
        });
    }
};

const deleteItem = () => {
    if (!itemToDelete.value) return;

    router.delete(route('penerimaan-stok.destroy', itemToDelete.value.id_penerimaan_stok), {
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
    <Head title="Penerimaan Stok Vaksin dari Pusat - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes">
                        Penerimaan Stok Vaksin dari Pusat
                    </h1>
                    <p class="text-xs text-slate-500">
                        Khusus Induk (Balai Kekarantinaan Kesehatan Kelas I Bandung) - Penerimaan alokasi vaksin resmi dari Kementerian Kesehatan RI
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
                        Alur Tunggal Penerimaan Stok Pusat
                    </p>
                    <p class="text-teal-800 leading-relaxed">
                        Khusus Induk (Balai Kekarantinaan Kesehatan Kelas I Bandung) - Penerimaan alokasi vaksin resmi dari Kementerian Kesehatan RI
                    </p>
                </div>
            </div>

            <!-- KPI & Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Transaksi Penerimaan -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Transaksi Pusat</p>
                        <p class="text-xl font-extrabold text-slate-800 font-mono">
                            {{ formatNumber(statistics.total_transaksi) }} <span class="text-xs font-normal text-slate-500">Penerimaan</span>
                        </p>
                    </div>
                </div>

                <!-- Total Dosis Vaksin Diterima -->
                <div class="bg-white p-4 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Total Dosis di Induk</p>
                        <p class="text-xl font-extrabold text-emerald-800 font-mono">
                            {{ formatNumber(statistics.total_dosis) }} <span class="text-xs font-normal text-emerald-600">Dosis</span>
                        </p>
                    </div>
                </div>

                <!-- Penerimaan Bulan Ini -->
                <div class="bg-white p-4 rounded-2xl border border-sky-200 bg-sky-50/20 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Penerimaan Bulan Ini</p>
                        <p class="text-xl font-extrabold text-sky-800 font-mono">
                            {{ formatNumber(statistics.transaksi_bulan_ini) }} <span class="text-xs font-normal text-sky-600">Dokumen</span>
                        </p>
                    </div>
                </div>

                <!-- Dosis Diterima Bulan Ini -->
                <div class="bg-white p-4 rounded-2xl border border-purple-200 bg-purple-50/20 shadow-2xs flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Dosis Bulan Ini</p>
                        <p class="text-xl font-extrabold text-purple-800 font-mono">
                            {{ formatNumber(statistics.dosis_bulan_ini) }} <span class="text-xs font-normal text-purple-600">Dosis</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Action Bar & Filter -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <!-- Filters Grid -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 max-w-xl">
                        <!-- Search Box -->
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="search"
                                @keyup.enter="handleFilter"
                                type="text"
                                placeholder="Cari no. dokumen, catatan, nama vaksin..."
                                class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                            />
                        </div>

                        <!-- Date Range Filters -->
                        <div class="flex items-center gap-1.5 shrink-0">
                            <input
                                v-model="startDate"
                                @change="handleFilter"
                                type="date"
                                class="text-xs py-1.5 px-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition text-slate-700"
                                title="Dari Tanggal"
                            />
                            <span class="text-slate-400 text-xs">-</span>
                            <input
                                v-model="endDate"
                                @change="handleFilter"
                                type="date"
                                class="text-xs py-1.5 px-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition text-slate-700"
                                title="Sampai Tanggal"
                            />
                        </div>

                        <button
                            v-if="search || startDate || endDate"
                            @click="resetFilter"
                            class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 transition cursor-pointer"
                            title="Reset Filter"
                        >
                            Reset
                        </button>
                    </div>

                    <!-- Main Action Button -->
                    <button
                        type="button"
                        @click="openCreateModal"
                        class="flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition cursor-pointer shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Catat Penerimaan Stok Pusat</span>
                    </button>
                </div>
            </div>

            <!-- Table Data Penerimaan Stok -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4 w-32">Tanggal</th>
                                <th class="py-3 px-4">No. Dokumen / SBBK Pusat</th>
                                <th class="py-3 px-4">Sumber Penerimaan</th>
                                <th class="py-3 px-4">Lokasi Penerima</th>
                                <th class="py-3 px-4 text-center">Total Dosis</th>
                                <th class="py-3 px-4 w-32 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(item, idx) in items.data"
                                :key="item.id_penerimaan_stok"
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
                                        <span>{{ formatDate(item.tanggal_penerimaan) }}</span>
                                    </div>
                                </td>

                                <!-- No Dokumen -->
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-700">
                                        {{ item.no_dokumen }}
                                    </span>
                                </td>

                                <!-- Sumber Penerimaan (Selalu Pusat) -->
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-teal-50 text-[#008a82] border border-[#00B9AD]/20">
                                        <svg class="w-3 h-3 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                        {{ item.sumber_penerimaan }}
                                    </span>
                                </td>

                                <!-- Lokasi Penerima (Selalu Induk) -->
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-slate-800 leading-tight">
                                        {{ item.unit_kerja?.nama_unit_kerja || 'BKK Kelas I Bandung' }}
                                    </div>
                                    <div class="text-[10px] text-teal-700 font-bold uppercase tracking-wider mt-0.5">
                                        Induk Organisasi
                                    </div>
                                </td>

                                <!-- Total Dosis -->
                                <td class="py-3.5 px-4 text-center font-mono font-extrabold text-slate-800 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        {{ formatNumber(item.total_qty) }}
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- Tombol Detail -->
                                        <button
                                            @click="openDetailModal(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition cursor-pointer"
                                            title="Lihat Rincian Penerimaan"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>

                                        <!-- Edit Button -->
                                        <button
                                            @click="openEditModal(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00B9AD] hover:bg-teal-50 transition cursor-pointer"
                                            title="Edit Data Penerimaan"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                        </button>

                                        <!-- Delete Button -->
                                        <button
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                    <p class="font-bold text-slate-600 text-sm">Belum ada data penerimaan stok vaksin dari pusat</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "+ Catat Penerimaan Stok Pusat" untuk mencatat dokumen pengiriman vaksin resmi dari Kemenkes RI.</p>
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
        <!-- MODAL FORM: TAMBAH / EDIT PENERIMAAN STOK DARI PUSAT           -->
        <!-- ============================================================== -->
        <div v-if="showFormModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                                {{ isEditing ? 'Edit Penerimaan Stok Vaksin Pusat' : 'Catat Penerimaan Stok Vaksin dari Pusat' }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Penerimaan langsung dari Kementerian Kesehatan RI ke Induk BKK Kelas I Bandung
                            </p>
                        </div>
                    </div>
                    <button @click="showFormModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <!-- Form Content -->
                <form @submit.prevent="submitForm" class="flex-1 flex flex-col overflow-hidden">
                    <div class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
                        <!-- Section 1: Header Dokumen Penerimaan -->
                        <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200 space-y-3">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                                Informasi Dokumen Penerimaan
                            </h4>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Unit Kerja Penerima (Terkunci ke Induk) -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Unit Kerja Penerima</label>
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 border border-slate-300 text-slate-800 font-semibold select-none">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span class="truncate">{{ indukUnit?.nama_unit_kerja || 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)' }}</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 mt-0.5 block">Alokasi pusat hanya masuk ke Induk</span>
                                </div>

                                <!-- Sumber Penerimaan (Terkunci ke Pusat) -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Sumber Penerimaan</label>
                                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 border border-slate-300 text-slate-800 font-semibold select-none">
                                        <svg class="w-4 h-4 text-teal-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span>Pusat (Kemenkes RI)</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 mt-0.5 block">Penerimaan resmi dari Pusat</span>
                                </div>

                                <!-- Tanggal Penerimaan -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Penerimaan <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="form.tanggal_penerimaan"
                                        type="date"
                                        required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                                    />
                                    <p v-if="form.errors.tanggal_penerimaan" class="text-red-500 text-[11px] mt-1">{{ form.errors.tanggal_penerimaan }}</p>
                                </div>

                                <!-- Nomor Dokumen / SBBK Pusat -->
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">No. Dokumen / SBBK / BAST Pusat <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="form.no_dokumen"
                                        type="text"
                                        required
                                        placeholder="Contoh: SBBK-PST/XI/2026/089"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white font-mono"
                                    />
                                    <p v-if="form.errors.no_dokumen" class="text-red-500 text-[11px] mt-1">{{ form.errors.no_dokumen }}</p>
                                </div>
                            </div>

                            <!-- Catatan -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Catatan / Keterangan Kondisi Penerimaan</label>
                                <textarea
                                    v-model="form.catatan"
                                    rows="2"
                                    placeholder="Contoh: Vaksin diterima dalam kondisi packaging baik, cold box suhu 3°C, indikator VVM kondisi aman."
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Section 2: Detail Item Vaksin -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                                    Daftar Item Vaksin yang Diterima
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

                                    <!-- Pilih Vaksin (id_biaya) -->
                                    <div class="flex-1">
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5 sm:hidden">Jenis Vaksin</label>
                                        <select
                                            v-model="row.id_biaya"
                                            required
                                            class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white text-slate-800"
                                        >
                                            <option value="" disabled>Pilih Jenis Vaksin</option>
                                            <option v-for="p in masterPelayanan" :key="p.id_jenis_pelayanan" :value="p.id_jenis_pelayanan">
                                                {{ p.nama_pelayanan }} ({{ p.kategori }})
                                            </option>
                                        </select>
                                    </div>

                                    <!-- Jumlah Dosis (qty) -->
                                    <div class="w-full sm:w-28 shrink-0">
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5 sm:hidden">Jumlah Dosis</label>
                                        <div class="relative">
                                            <input
                                                v-model="row.qty"
                                                type="number"
                                                min="1"
                                                required
                                                placeholder="Jumlah"
                                                class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white font-mono text-right pr-2"
                                            />
                                        </div>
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
                                    Total Dosis: {{ formatNumber(formTotalQty) }} dosis
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                        <span class="text-xs text-slate-500">
                            Stok otomatis masuk ke inventaris Induk BKK Kelas I Bandung.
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
                                :disabled="form.processing"
                                class="px-4 py-2 rounded-xl text-xs text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50 flex items-center gap-1.5 cursor-pointer"
                            >
                                <svg v-if="form.processing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ form.processing ? 'Menyimpan...' : (isEditing ? 'Perbarui Data' : 'Simpan Penerimaan Stok') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL DETAIL: RINCIAN PENERIMAAN STOK VAKSIN                   -->
        <!-- ============================================================== -->
        <div v-if="showDetailModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                            <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                                Berita Acara / Rincian Penerimaan Stok Vaksin Pusat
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
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Tanggal Penerimaan</span>
                            <span class="font-bold text-slate-800 text-xs">{{ formatDate(selectedItemForDetail?.tanggal_penerimaan) }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Sumber Penerimaan</span>
                            <span class="font-semibold text-[#008a82] text-xs">{{ selectedItemForDetail?.sumber_penerimaan }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Unit Kerja Penerima</span>
                            <span class="font-bold text-slate-800 text-xs">{{ selectedItemForDetail?.unit_kerja?.nama_unit_kerja || 'BKK Kelas I Bandung (Induk)' }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Petugas Pencatat</span>
                            <span class="text-slate-700 text-xs">{{ selectedItemForDetail?.creator?.data_pegawai?.nama_lengkap || selectedItemForDetail?.creator?.name || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Waktu Simpan</span>
                            <span class="font-mono text-slate-600 text-xs">{{ selectedItemForDetail?.created_at ? formatDate(selectedItemForDetail?.created_at) : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Total Dosis Diterima</span>
                            <span class="font-mono font-bold text-emerald-700 text-sm">{{ formatNumber(selectedItemForDetail?.total_qty) }} Dosis</span>
                        </div>
                    </div>

                    <!-- Catatan jika ada -->
                    <div v-if="selectedItemForDetail?.catatan" class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-slate-700">
                        <span class="font-bold text-amber-800 block mb-0.5 text-[11px]">Catatan Kondisi Barang:</span>
                        <p class="text-xs leading-relaxed">{{ selectedItemForDetail.catatan }}</p>
                    </div>

                    <!-- Tabel Item Vaksin -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Daftar Vaksin yang Diterima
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
                                        :key="d.id_penerimaan_stok_detail"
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
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-[#008a82]">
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
                        <span>Cetak Bukti Penerimaan</span>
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
                <h3 class="text-sm font-bold text-slate-800 mb-1 font-kemenkes">Hapus Data Penerimaan Stok?</h3>
                <p class="text-xs text-slate-500 mb-6">
                    Apakah Anda yakin ingin menghapus data penerimaan no. dokumen <span class="font-bold text-slate-700">"{{ itemToDelete?.no_dokumen }}"</span>? Seluruh rincian item vaksin terkait juga akan terhapus.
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
