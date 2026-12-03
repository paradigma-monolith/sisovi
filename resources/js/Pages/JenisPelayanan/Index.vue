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
        default: () => ({ search: '', kategori: '', tab: 'pelayanan' }),
    },
    kategoriList: {
        type: Array,
        default: () => [],
    },
    unitKerjaList: {
        type: Array,
        default: () => [],
    },
    allPelayananList: {
        type: Array,
        default: () => [],
    },
});

// Active Tab: 'pelayanan' | 'unit_kerja'
const activeTab = ref(props.filters.tab || 'pelayanan');

const switchTab = (tab) => {
    activeTab.value = tab;
};

// Search & Filter State for Pelayanan
const search = ref(props.filters.search || '');
const selectedKategori = ref(props.filters.kategori || '');

const handleFilter = () => {
    router.get(
        route('jenis-pelayanan.index'),
        { search: search.value, kategori: selectedKategori.value, tab: activeTab.value },
        { preserveState: true, replace: true }
    );
};

const resetFilter = () => {
    search.value = '';
    selectedKategori.value = '';
    handleFilter();
};

// Search & Filter State for Unit Kerja
const unitSearch = ref('');
const unitStatusFilter = ref('all'); // 'all' | 'vaksinasi' | 'non_vaksinasi'

const filteredUnitKerjaList = computed(() => {
    return props.unitKerjaList.filter((uk) => {
        const query = unitSearch.value.toLowerCase().trim();
        const matchesSearch = !query ||
            (uk.nama_unit_kerja && uk.nama_unit_kerja.toLowerCase().includes(query)) ||
            (uk.kode && uk.kode.toLowerCase().includes(query)) ||
            (uk.lokasi && uk.lokasi.toLowerCase().includes(query));

        let matchesStatus = true;
        if (unitStatusFilter.value === 'vaksinasi') {
            matchesStatus = uk.is_vaksinasi === true;
        } else if (unitStatusFilter.value === 'non_vaksinasi') {
            matchesStatus = uk.is_vaksinasi === false;
        }

        return matchesSearch && matchesStatus;
    });
});

// KPI Counts
const activeVaksinasiCount = computed(() => {
    return props.unitKerjaList.filter((u) => u.is_vaksinasi).length;
});

const inactiveVaksinasiCount = computed(() => {
    return props.unitKerjaList.filter((u) => !u.is_vaksinasi).length;
});

// Modals State
const showSingleModal = ref(false);
const showMultipleModal = ref(false);
const showDeleteModal = ref(false);
const showUnitKerjaModal = ref(false);
const showUnitServicesModal = ref(false);
const isEditing = ref(false);
const itemToDelete = ref(null);
const selectedService = ref(null);
const selectedUnitForServices = ref(null);

// Single Item Form
const singleForm = useForm({
    id_jenis_pelayanan: null,
    nama_pelayanan: '',
    kategori: '',
    biaya_pelayanan: '',
});

// Multiple Items Form
const multipleForm = useForm({
    items: [
        { nama_pelayanan: '', kategori: '', biaya_pelayanan: '' },
    ],
});

// Unit Kerja Setting Form (Per Layanan)
const unitKerjaForm = useForm({
    unit_kerja: [],
});

// Services per Unit Kerja Form (Per Unit Kerja)
const unitServicesForm = useForm({
    pelayanan: [],
});

const addMultipleRow = () => {
    multipleForm.items.push({ nama_pelayanan: '', kategori: '', biaya_pelayanan: '' });
};

const removeMultipleRow = (index) => {
    if (multipleForm.items.length > 1) {
        multipleForm.items.splice(index, 1);
    }
};

// Open Modals
const openCreateModal = () => {
    isEditing.value = false;
    singleForm.reset();
    singleForm.clearErrors();
    showSingleModal.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    singleForm.clearErrors();
    singleForm.id_jenis_pelayanan = item.id_jenis_pelayanan;
    singleForm.nama_pelayanan = item.nama_pelayanan;
    singleForm.kategori = item.kategori;
    singleForm.biaya_pelayanan = item.biaya_pelayanan;
    showSingleModal.value = true;
};

const openMultipleModal = () => {
    multipleForm.reset();
    multipleForm.clearErrors();
    multipleForm.items = [
        { nama_pelayanan: '', kategori: '', biaya_pelayanan: '' },
        { nama_pelayanan: '', kategori: '', biaya_pelayanan: '' },
    ];
    showMultipleModal.value = true;
};

// Modal: Atur Ketersediaan Unit Kerja untuk Suatu Pelayanan
const openUnitKerjaModal = (item) => {
    selectedService.value = item;

    const existingMap = new Map();
    if (item.unit_kerja_pelayanan) {
        item.unit_kerja_pelayanan.forEach(ukp => {
            existingMap.set(ukp.id_unit_kerja, {
                is_tersedia: Boolean(ukp.is_tersedia),
                is_pendaftaran_buka: Boolean(ukp.is_pendaftaran_buka),
                updated_by_name: ukp.updater ? ukp.updater.name : null,
            });
        });
    }

    unitKerjaForm.unit_kerja = props.unitKerjaList.map(uk => {
        const idUk = uk.id ?? uk.id_unit_kerja;
        const existing = existingMap.get(idUk);
        return {
            id_unit_kerja: idUk,
            nama_unit_kerja: uk.nama_unit_kerja ?? uk.unit_kerja,
            lokasi: uk.lokasi,
            kode: uk.kode,
            is_vaksinasi: uk.is_vaksinasi,
            is_tersedia: existing ? existing.is_tersedia : false,
            is_pendaftaran_buka: existing ? existing.is_pendaftaran_buka : false,
            updated_by_name: existing ? existing.updated_by_name : null,
        };
    });

    unitKerjaForm.clearErrors();
    showUnitKerjaModal.value = true;
};

const setAllAvailable = (val) => {
    unitKerjaForm.unit_kerja.forEach(row => {
        row.is_tersedia = val;
        if (!val) {
            row.is_pendaftaran_buka = false;
        }
    });
};

const setAllOpen = (val) => {
    unitKerjaForm.unit_kerja.forEach(row => {
        if (row.is_tersedia) {
            row.is_pendaftaran_buka = val;
        }
    });
};

// Modal: Atur Ketersediaan Pelayanan untuk Suatu Unit Kerja Tertentu
const openUnitServicesModal = (unit) => {
    selectedUnitForServices.value = unit;

    const servicesMap = unit.services_map || {};

    unitServicesForm.pelayanan = (props.allPelayananList || []).map(p => {
        const existing = servicesMap[p.id_jenis_pelayanan];
        return {
            id_jenis_pelayanan: p.id_jenis_pelayanan,
            nama_pelayanan: p.nama_pelayanan,
            kategori: p.kategori,
            biaya_pelayanan: p.biaya_pelayanan,
            is_tersedia: existing ? existing.is_tersedia : false,
            is_pendaftaran_buka: existing ? existing.is_pendaftaran_buka : false,
            updated_by_name: existing ? existing.updated_by_name : null,
        };
    });

    unitServicesForm.clearErrors();
    showUnitServicesModal.value = true;
};

const setAllUnitServicesAvailable = (val) => {
    unitServicesForm.pelayanan.forEach(row => {
        row.is_tersedia = val;
        if (!val) {
            row.is_pendaftaran_buka = false;
        }
    });
};

const setAllUnitServicesOpen = (val) => {
    unitServicesForm.pelayanan.forEach(row => {
        if (row.is_tersedia) {
            row.is_pendaftaran_buka = val;
        }
    });
};

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

// Submit Handlers
const submitSingle = () => {
    if (isEditing.value) {
        singleForm.put(route('jenis-pelayanan.update', singleForm.id_jenis_pelayanan), {
            onSuccess: () => {
                showSingleModal.value = false;
                singleForm.reset();
            },
        });
    } else {
        singleForm.post(route('jenis-pelayanan.store'), {
            onSuccess: () => {
                showSingleModal.value = false;
                singleForm.reset();
            },
        });
    }
};

const submitMultiple = () => {
    multipleForm.post(route('jenis-pelayanan.store'), {
        onSuccess: () => {
            showMultipleModal.value = false;
            multipleForm.reset();
        },
    });
};

const submitUnitKerja = () => {
    if (!selectedService.value) return;

    unitKerjaForm.post(route('jenis-pelayanan.unit-kerja.update', selectedService.value.id_jenis_pelayanan), {
        preserveScroll: true,
        onSuccess: () => {
            showUnitKerjaModal.value = false;
            selectedService.value = null;
        },
    });
};

const submitUnitServices = () => {
    if (!selectedUnitForServices.value) return;

    unitServicesForm.post(route('jenis-pelayanan.unit-kerja.pelayanan.update', selectedUnitForServices.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showUnitServicesModal.value = false;
            selectedUnitForServices.value = null;
        },
    });
};

const deleteItem = () => {
    if (itemToDelete.value) {
        router.delete(route('jenis-pelayanan.destroy', itemToDelete.value.id_jenis_pelayanan), {
            onSuccess: () => {
                showDeleteModal.value = false;
                itemToDelete.value = null;
            },
        });
    }
};

// Fungsi Helper untuk mengecek status spesifik di Unit Kerja petugas biasa
const isLayananTersediaDiUnit = (item) => {
    if (!item.unit_kerja_pelayanan || item.unit_kerja_pelayanan.length === 0) return false;
    // Mengingat data sudah difilter di backend (hanya berisi unit kerja miliknya),
    // kita bisa mengambil dari index pertama.
    return item.unit_kerja_pelayanan[0]?.is_tersedia == 1;
};

const isPendaftaranBukaDiUnit = (item) => {
    if (!item.unit_kerja_pelayanan || item.unit_kerja_pelayanan.length === 0) return false;
    return item.unit_kerja_pelayanan[0]?.is_pendaftaran_buka == 1;
};

// Toggle Kontrol Unit Kerja Vaksinasi Langsung
const toggleUnitVaksinasi = (unit) => {
    const nextStatus = !unit.is_vaksinasi;
    router.post(
        route('jenis-pelayanan.unit-kerja.vaksinasi'),
        {
            id_unit_kerja: unit.id,
            is_vaksinasi: nextStatus,
        },
        {
            preserveScroll: true,
            preserveState: true,
        }
    );
};

// Bulk Toggle Unit Kerja Vaksinasi
const bulkSetVaksinasi = (status) => {
    const actionText = status ? 'mengaktifkan' : 'menonaktifkan';
    if (!confirm(`Apakah Anda yakin ingin ${actionText} pelayanan vaksinasi di SEMUA unit kerja?`)) {
        return;
    }

    router.post(
        route('jenis-pelayanan.unit-kerja.vaksinasi-bulk'),
        {
            is_vaksinasi: status,
        },
        {
            preserveScroll: true,
        }
    );
};

// Helper: Hitung unit kerja yang menyediakan layanan ini
const getAvailableUnitCount = (item) => {
    if (!item.unit_kerja_pelayanan) return 0;
    return item.unit_kerja_pelayanan.filter(u => u.is_tersedia).length;
};

// Currency Formatter
const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(val || 0);
};
</script>

<template>
    <Head title="Jenis Pelayanan & Unit Kerja - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes">
                        Jenis Pelayanan & Kontrol Unit Kerja Vaksinasi
                    </h1>
                    <p class="text-xs text-slate-500">
                        Manajemen tarif pelayanan resmi serta kontrol ketersediaan pelayanan vaksinasi per unit kerja BKK Kelas I Bandung
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Tab Switcher Navigation -->
            <div class="flex items-center gap-2 border-b border-slate-200">
                <!-- Tab 1: Jenis Pelayanan -->
                <button
                    type="button"
                    @click="switchTab('pelayanan')"
                    class="flex items-center gap-2 px-4 py-3 text-xs font-bold border-b-2 transition-all cursor-pointer"
                    :class="activeTab === 'pelayanan'
                        ? 'border-[#00B9AD] text-[#008a82] bg-teal-50/50 rounded-t-xl'
                        : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    <span>Daftar Jenis Pelayanan</span>
                    <span
                        class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold"
                        :class="activeTab === 'pelayanan' ? 'bg-[#00B9AD] text-white' : 'bg-slate-200 text-slate-600'"
                    >
                        {{ items.total }}
                    </span>
                </button>

                <!-- Tab 2: Unit Kerja Penyedia Vaksinasi -->
                <button
                    type="button"
                    @click="switchTab('unit_kerja')"
                    class="flex items-center gap-2 px-4 py-3 text-xs font-bold border-b-2 transition-all cursor-pointer"
                    :class="activeTab === 'unit_kerja'
                        ? 'border-[#00B9AD] text-[#008a82] bg-teal-50/50 rounded-t-xl'
                        : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Kontrol Unit Kerja Vaksinasi</span>
                    <span
                        class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold"
                        :class="activeTab === 'unit_kerja' ? 'bg-[#00B9AD] text-white' : 'bg-emerald-100 text-emerald-800'"
                    >
                        {{ activeVaksinasiCount }} / {{ unitKerjaList.length }} Aktif
                    </span>
                </button>
            </div>

            <!-- ========================================== -->
            <!-- VIEW 1: DAFTAR JENIS PELAYANAN             -->
            <!-- ========================================== -->
            <div v-show="activeTab === 'pelayanan'" class="space-y-6">

                <!-- Action Bar & Filter -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <!-- Search & Filter Controls -->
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
                                    placeholder="Cari pelayanan atau kategori..."
                                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                                />
                            </div>

                            <!-- Kategori Dropdown Filter -->
                            <select
                                v-model="selectedKategori"
                                @change="handleFilter"
                                class="text-xs py-2 px-3 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white text-slate-700"
                            >
                                <option value="">Semua Kategori</option>
                                <option v-for="kat in kategoriList" :key="kat" :value="kat">
                                    {{ kat }}
                                </option>
                            </select>

                            <!-- Reset Button -->
                            <button
                                v-if="search || selectedKategori"
                                @click="resetFilter"
                                class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 transition"
                                title="Reset Filter"
                            >
                                Reset
                            </button>
                        </div>

                        <!-- Create Buttons (Single & Multiple Insert) -->
                        <div v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'" class="flex items-center gap-2">
                            <!-- Multiple Insert Button -->
                            <button
                                @click="openMultipleModal"
                                class="flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#008a82] bg-teal-50 hover:bg-teal-100 border border-[#00B9AD]/30 transition"
                            >
                                <svg class="w-4 h-4 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>+ Input Multiple</span>
                            </button>

                            <!-- Single Insert Button -->
                            <button
                                @click="openCreateModal"
                                class="flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Pelayanan</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Table Data Pelayanan -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4 w-12 text-center">No</th>
                                    <th class="py-3 px-4">Nama Pelayanan</th>
                                    <th class="py-3 px-4">Kategori</th>
                                    <th class="py-3 px-4 text-right">Biaya Pelayanan</th>
                                    <th class="py-3 px-4 text-center" v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'">Unit Kerja Tersedia</th>
                                    <th class="py-3 px-4 text-center" v-else>Status Unit Kerja Anda</th>
                                    <th class="py-3 px-4 w-36 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(item, idx) in items.data"
                                    :key="item.id_jenis_pelayanan"
                                    class="hover:bg-slate-50/70 transition"
                                >
                                    <td class="py-3 px-4 text-center font-mono text-slate-400">
                                        {{ (items.current_page - 1) * items.per_page + idx + 1 }}
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-slate-800">
                                        {{ item.nama_pelayanan }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            {{ item.kategori }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-slate-800">
                                        {{ formatRupiah(item.biaya_pelayanan) }}
                                    </td>

                                    <!-- Status Ketersediaan Unit Kerja -->
                                    <td class="py-3 px-4 text-center" v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'">
                                        <button
                                            @click="openUnitKerjaModal(item)"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition cursor-pointer"
                                            :class="getAvailableUnitCount(item) > 0
                                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100'
                                                : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200'"
                                            title="Klik untuk mengatur unit kerja yang menyediakan layanan ini"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                            <span>{{ getAvailableUnitCount(item) }} / {{ unitKerjaList.length }} Unit Kerja</span>
                                        </button>
                                    </td>
                                    
                                    <!-- Info Status Unit Kerja Petugas Biasa -->
                                    <td class="py-3 px-4 text-center" v-else>
                                        <div class="flex flex-col gap-1 items-center justify-center">
                                            <!-- Status Tersedia -->
                                            <span 
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold"
                                                :class="isLayananTersediaDiUnit(item) ? 'bg-[#00B9AD]/10 text-[#008a82]' : 'bg-slate-100 text-slate-400'"
                                            >
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" v-if="isLayananTersediaDiUnit(item)" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" v-else />
                                                </svg>
                                                {{ isLayananTersediaDiUnit(item) ? 'Tersedia' : 'Tidak Tersedia' }}
                                            </span>
                                            
                                            <!-- Status Pendaftaran Buka -->
                                            <span 
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold"
                                                :class="isPendaftaranBukaDiUnit(item) ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-400'"
                                            >
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" v-if="isPendaftaranBukaDiUnit(item)" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" v-else />
                                                </svg>
                                                {{ isPendaftaranBukaDiUnit(item) ? 'Buka' : 'Tutup' }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Tombol Atur Unit Kerja -->
                                            <button
                                                @click="openUnitKerjaModal(item)"
                                                class="p-1.5 rounded-lg text-[#008a82] hover:bg-teal-50 transition cursor-pointer"
                                                title="Atur Ketersediaan di Unit Kerja"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </button>

                                            <!-- Edit Button -->
                                            <button
                                                v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'"
                                                @click="openEditModal(item)"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-[#00B9AD] hover:bg-teal-50 transition cursor-pointer"
                                                title="Edit Data Pelayanan"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                </svg>
                                            </button>

                                            <!-- Delete Button -->
                                            <button
                                                v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'"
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
                                    <td colspan="6" class="py-12 text-center text-slate-400">
                                        <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                        </svg>
                                        <p class="font-medium text-slate-500">Belum ada data jenis pelayanan</p>
                                        <p class="text-xs text-slate-400 mt-1">Gunakan tombol di atas untuk menambahkan data baru.</p>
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

            <!-- ======================================================== -->
            <!-- VIEW 2: KONTROL UNIT KERJA PENYEDIA PELAYANAN VAKSINASI  -->
            <!-- ======================================================== -->
            <div v-show="activeTab === 'unit_kerja'" class="space-y-6">

                <!-- KPI & Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Total Unit Kerja Master SIMPLY2 -->
                    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Master Unit Kerja (SIMPLY2)</p>
                            <p class="text-xl font-extrabold text-slate-800 font-mono">{{ unitKerjaList.length }} <span class="text-xs font-normal text-slate-500">Unit Aktif</span></p>
                        </div>
                    </div>

                    <!-- Menyediakan Vaksinasi -->
                    <div class="bg-white p-4 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-2xs flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Menyediakan Vaksinasi</p>
                            <p class="text-xl font-extrabold text-emerald-800 font-mono">{{ activeVaksinasiCount }} <span class="text-xs font-normal text-emerald-600">Unit Kerja</span></p>
                        </div>
                    </div>

                    <!-- Tidak Menyediakan Vaksinasi -->
                    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tidak Menyediakan</p>
                            <p class="text-xl font-extrabold text-slate-600 font-mono">{{ inactiveVaksinasiCount }} <span class="text-xs font-normal text-slate-400">Unit Kerja</span></p>
                        </div>
                    </div>
                </div>

                <!-- Info Alert -->
                <div class="bg-sky-50 border border-sky-200 rounded-2xl p-4 flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center shrink-0 text-xs font-bold mt-0.5">
                        i
                    </div>
                    <div class="text-xs text-sky-800 space-y-1">
                        <p class="font-bold">Informasi Kontrol Pelayanan Vaksinasi Unit Kerja</p>
                        <p class="text-sky-700 leading-relaxed">
                            Data unit kerja di bawah ini diambil langsung dari database master <strong>SIMPLY</strong>.
                            Unit kerja yang diset <span class="font-semibold text-emerald-800">"Menyediakan Vaksinasi"</span> akan muncul pada pilihan pendaftaran screening pengguna jasa.
                            Jika dinonaktifkan, unit kerja tersebut tidak akan dapat dipilih oleh pengguna jasa saat mendaftar vaksinasi.
                        </p>
                    </div>
                </div>

                <!-- Toolbar & Bulk Actions -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <!-- Search & Status Filter -->
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 max-w-lg">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                <input
                                    v-model="unitSearch"
                                    type="text"
                                    placeholder="Cari unit kerja, kode, lokasi..."
                                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                                />
                            </div>

                            <select
                                v-model="unitStatusFilter"
                                class="text-xs py-2 px-3 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white text-slate-700"
                            >
                                <option value="all">Semua Status ({{ unitKerjaList.length }})</option>
                                <option value="vaksinasi">Menyediakan Vaksinasi ({{ activeVaksinasiCount }})</option>
                                <option value="non_vaksinasi">Tidak Menyediakan ({{ inactiveVaksinasiCount }})</option>
                            </select>
                        </div>

                        <!-- Bulk Actions -->
                        <div v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'" class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="bulkSetVaksinasi(true)"
                                class="px-3 py-2 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition flex items-center gap-1.5 cursor-pointer"
                                title="Set semua unit kerja menjadi penyedia vaksinasi"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Aktifkan Semua</span>
                            </button>

                            <button
                                type="button"
                                @click="bulkSetVaksinasi(false)"
                                class="px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition flex items-center gap-1.5 cursor-pointer"
                                title="Nonaktifkan semua unit kerja dari penyedia vaksinasi"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Nonaktifkan Semua</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Table Unit Kerja dari SIMPLY2 -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4 w-12 text-center">No</th>
                                    <th class="py-3 px-4 w-28">Kode Unit</th>
                                    <th class="py-3 px-4">Nama Unit Kerja (SIMPLY)</th>
                                    <th class="py-3 px-4">Lokasi</th>
                                    <th class="py-3 px-4 text-center">Pelayanan Vaksinasi</th>
                                    <th class="py-3 px-4 text-center">Layanan Dibuka</th>
                                    <th class="py-3 px-4 w-44 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(unit, idx) in filteredUnitKerjaList"
                                    :key="unit.id"
                                    class="hover:bg-slate-50/70 transition"
                                >
                                    <td class="py-3.5 px-4 text-center font-mono text-slate-400">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-600">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px]">
                                            {{ unit.kode || ('UK-' + unit.id) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">
                                        <div class="flex items-center gap-2">
                                            <div>
                                                <p class="font-bold text-slate-800 leading-tight">{{ unit.nama_unit_kerja }}</p>
                                                <p class="text-[10px] text-slate-400 font-mono mt-0.5">ID SIMPLY: {{ unit.id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        <span class="inline-flex items-center gap-1 text-[11px]">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            {{ unit.lokasi || '-' }}
                                        </span>
                                    </td>

                                    <!-- Switch Toggle Kontrol Vaksinasi -->
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-2.5">
                                            <button
                                                type="button"
                                                v-if="$page.props.auth.user?.is_superadmin || $page.props.auth.user?.role === 'Administrator'"
                                                @click="toggleUnitVaksinasi(unit)"
                                                :class="unit.is_vaksinasi ? 'bg-[#00B9AD]' : 'bg-slate-300'"
                                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-hidden"
                                                :title="unit.is_vaksinasi ? 'Klik untuk menonaktifkan vaksinasi' : 'Klik untuk mengaktifkan vaksinasi'"
                                            >
                                                <span
                                                    :class="unit.is_vaksinasi ? 'translate-x-5' : 'translate-x-0'"
                                                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                                                />
                                            </button>
                                            <div
                                                v-else
                                                :class="unit.is_vaksinasi ? 'bg-[#00B9AD]' : 'bg-slate-300'"
                                                class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent opacity-60 cursor-not-allowed"
                                                title="Hanya Administrator yang dapat mengubah status ini"
                                            >
                                                <span
                                                    :class="unit.is_vaksinasi ? 'translate-x-5' : 'translate-x-0'"
                                                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0"
                                                />
                                            </div>

                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                :class="unit.is_vaksinasi
                                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                    : 'bg-slate-100 text-slate-500 border border-slate-200'"
                                            >
                                                <span class="w-1.5 h-1.5 rounded-full" :class="unit.is_vaksinasi ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                                                {{ unit.is_vaksinasi ? 'Menyediakan' : 'Tidak Menyediakan' }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Ringkasan Layanan yang Dibuka di Unit Ini -->
                                    <td class="py-3.5 px-4 text-center">
                                        <div v-if="unit.is_vaksinasi" class="inline-flex items-center gap-1.5">
                                            <span
                                                class="px-2 py-0.5 rounded-md font-mono text-[11px] font-semibold"
                                                :class="unit.total_buka > 0
                                                    ? 'bg-teal-50 text-[#008a82] border border-[#00B9AD]/20'
                                                    : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                            >
                                                {{ unit.total_buka }} Layanan Buka
                                            </span>
                                            <span class="text-slate-400 text-[10px]">
                                                ({{ unit.total_tersedia }} Tersedia)
                                            </span>
                                        </div>
                                        <div v-else>
                                            <span class="text-[11px] text-slate-400 italic">Vaksinasi Nonaktif</span>
                                        </div>
                                    </td>

                                    <!-- Aksi: Atur Layanan di Unit Ini -->
                                    <td class="py-3.5 px-4 text-center">
                                        <button
                                            type="button"
                                            @click="openUnitServicesModal(unit)"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-[#008a82] bg-teal-50 hover:bg-teal-100 border border-[#00B9AD]/30 transition cursor-pointer"
                                            title="Atur jenis layanan yang tersedia dan buka pendaftaran khusus untuk unit kerja ini"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span>Kelola Layanan</span>
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="filteredUnitKerjaList.length === 0">
                                    <td colspan="7" class="py-12 text-center text-slate-400">
                                        <p class="font-medium text-slate-500">Tidak ada unit kerja yang sesuai filter</p>
                                        <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau status filter.</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

        </div>

        <!-- ============================================================== -->
        <!-- MODAL 1: PENGATURAN UNIT KERJA PER PELAYANAN (Per-Service)     -->
        <!-- ============================================================== -->
        <div v-if="showUnitKerjaModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                            <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                                Pengaturan Ketersediaan Unit Kerja
                            </h3>
                        </div>
                        <p class="text-xs text-slate-600 mt-1 font-semibold">
                            Pelayanan: <span class="text-[#008a82]">{{ selectedService?.nama_pelayanan }}</span>
                            <span class="text-slate-400 font-normal ml-1">({{ formatRupiah(selectedService?.biaya_pelayanan) }})</span>
                        </p>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            Tentukan di unit kerja mana saja pelayanan ini tersedia serta status pembukaan pendaftarannya.
                        </p>
                    </div>
                    <button @click="showUnitKerjaModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <!-- Quick Action Toolbar -->
                <div class="px-6 py-2.5 bg-slate-100/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-500 font-medium">Aksi Cepat:</span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="setAllAvailable(true)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[#008a82] hover:bg-teal-50 font-semibold transition"
                        >
                            Tersedia di Semua
                        </button>
                        <button
                            type="button"
                            @click="setAllOpen(true)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-sky-700 hover:bg-sky-50 font-semibold transition"
                        >
                            Buka Pendaftaran Semua
                        </button>
                        <button
                            type="button"
                            @click="setAllAvailable(false)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-rose-600 hover:bg-rose-50 font-semibold transition"
                        >
                            Nonaktifkan Semua
                        </button>
                    </div>
                </div>

                <!-- Form Content -->
                <form @submit.prevent="submitUnitKerja" class="flex-1 flex flex-col overflow-hidden">
                    <div class="flex-1 overflow-y-auto p-6 divide-y divide-slate-100">
                        <div
                            v-for="(row, idx) in unitKerjaForm.unit_kerja"
                            :key="row.id_unit_kerja"
                            class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 first:pt-0 last:pb-0"
                        >
                            <!-- Unit Kerja Info -->
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <div class="w-8 h-8 rounded-lg bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0 font-bold text-xs">
                                    {{ idx + 1 }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-xs font-bold text-slate-800 leading-tight">
                                            {{ row.nama_unit_kerja }}
                                        </p>
                                        <span
                                            v-if="row.is_vaksinasi === false"
                                            class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-600 border border-rose-200"
                                            title="Unit ini diset tidak menyediakan vaksinasi di kontrol unit kerja"
                                        >
                                            Vaksinasi Nonaktif
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-500">
                                        <span class="flex items-center gap-1">
                                            <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            {{ row.lokasi }}
                                        </span>
                                        <span class="font-mono text-slate-400 text-[10px]">({{ row.kode }})</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Checkbox Controls & Updated By -->
                            <div class="flex flex-col items-end gap-1.5 shrink-0 sm:pl-4">
                                <div class="flex items-center gap-4">
                                    <label class="flex items-center gap-2 cursor-pointer select-none">
                                        <input
                                            type="checkbox"
                                            v-model="row.is_tersedia"
                                            @change="!row.is_tersedia ? row.is_pendaftaran_buka = false : null"
                                            class="w-4 h-4 rounded border-slate-300 text-[#00B9AD] focus:ring-[#00B9AD]"
                                        />
                                        <span class="text-xs font-semibold" :class="row.is_tersedia ? 'text-[#008a82]' : 'text-slate-400'">
                                            Tersedia
                                        </span>
                                    </label>

                                    <label
                                        class="flex items-center gap-2 select-none"
                                        :class="row.is_tersedia ? 'cursor-pointer' : 'opacity-40 cursor-not-allowed'"
                                    >
                                        <input
                                            type="checkbox"
                                            v-model="row.is_pendaftaran_buka"
                                            :disabled="!row.is_tersedia"
                                            class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 disabled:bg-slate-100"
                                        />
                                        <span class="text-xs font-semibold" :class="row.is_pendaftaran_buka ? 'text-sky-700' : 'text-slate-400'">
                                            Pendaftaran Buka
                                        </span>
                                    </label>
                                </div>
                                <span v-if="row.updated_by_name" class="text-[9px] text-slate-400 italic">
                                    Diubah oleh: {{ row.updated_by_name }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                        <span class="text-xs text-slate-500">
                            Unit aktif: <strong>{{ unitKerjaForm.unit_kerja.filter(r => r.is_tersedia).length }}</strong> dari {{ unitKerjaForm.unit_kerja.length }} unit kerja
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showUnitKerjaModal = false"
                                class="px-4 py-2 rounded-xl text-xs text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 transition font-semibold"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="unitKerjaForm.processing"
                                class="px-4 py-2 rounded-xl text-xs text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50 flex items-center gap-1.5"
                            >
                                <svg v-if="unitKerjaForm.processing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ unitKerjaForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan Unit Kerja' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 2: PENGATURAN PELAYANAN PER UNIT KERJA (Per-Unit)        -->
        <!-- ============================================================== -->
        <div v-if="showUnitServicesModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                            <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                                Pengaturan Layanan Unit Kerja
                            </h3>
                        </div>
                        <p class="text-xs text-slate-600 mt-1 font-semibold">
                            Unit Kerja: <span class="text-[#008a82]">{{ selectedUnitForServices?.nama_unit_kerja }}</span>
                            <span class="text-slate-400 font-normal ml-1">({{ selectedUnitForServices?.lokasi }})</span>
                        </p>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            Tentukan pelayanan apa saja yang disediakan dan dibuka pendaftarannya di unit kerja ini.
                        </p>
                    </div>
                    <button @click="showUnitServicesModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <!-- Quick Action Toolbar -->
                <div class="px-6 py-2.5 bg-slate-100/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-500 font-medium">Aksi Cepat:</span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="setAllUnitServicesAvailable(true)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[#008a82] hover:bg-teal-50 font-semibold transition cursor-pointer"
                        >
                            Tersedia Semua
                        </button>
                        <button
                            type="button"
                            @click="setAllUnitServicesOpen(true)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-sky-700 hover:bg-sky-50 font-semibold transition cursor-pointer"
                        >
                            Buka Semua Pendaftaran
                        </button>
                        <button
                            type="button"
                            @click="setAllUnitServicesAvailable(false)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-rose-600 hover:bg-rose-50 font-semibold transition cursor-pointer"
                        >
                            Nonaktifkan Semua
                        </button>
                    </div>
                </div>

                <!-- Form Content -->
                <form @submit.prevent="submitUnitServices" class="flex-1 flex flex-col overflow-hidden">
                    <div class="flex-1 overflow-y-auto p-6 divide-y divide-slate-100">
                        <div
                            v-for="(row, idx) in unitServicesForm.pelayanan"
                            :key="row.id_jenis_pelayanan"
                            class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 first:pt-0 last:pb-0"
                        >
                            <!-- Pelayanan Info -->
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <div class="w-8 h-8 rounded-lg bg-teal-50 text-[#00B9AD] flex items-center justify-center shrink-0 font-bold text-xs">
                                    {{ idx + 1 }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-xs font-bold text-slate-800 leading-tight">
                                            {{ row.nama_pelayanan }}
                                        </p>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            {{ row.kategori }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] font-mono font-semibold text-slate-500 mt-1">
                                        {{ formatRupiah(row.biaya_pelayanan) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Checkbox Controls & Updated By -->
                            <div class="flex flex-col items-end gap-1.5 shrink-0 sm:pl-4">
                                <div class="flex items-center gap-4">
                                    <label class="flex items-center gap-2 cursor-pointer select-none">
                                        <input
                                            type="checkbox"
                                            v-model="row.is_tersedia"
                                            @change="!row.is_tersedia ? row.is_pendaftaran_buka = false : null"
                                            class="w-4 h-4 rounded border-slate-300 text-[#00B9AD] focus:ring-[#00B9AD]"
                                        />
                                        <span class="text-xs font-semibold" :class="row.is_tersedia ? 'text-[#008a82]' : 'text-slate-400'">
                                            Tersedia
                                        </span>
                                    </label>

                                    <label
                                        class="flex items-center gap-2 select-none"
                                        :class="row.is_tersedia ? 'cursor-pointer' : 'opacity-40 cursor-not-allowed'"
                                    >
                                        <input
                                            type="checkbox"
                                            v-model="row.is_pendaftaran_buka"
                                            :disabled="!row.is_tersedia"
                                            class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 disabled:bg-slate-100"
                                        />
                                        <span class="text-xs font-semibold" :class="row.is_pendaftaran_buka ? 'text-sky-700' : 'text-slate-400'">
                                            Pendaftaran Buka
                                        </span>
                                    </label>
                                </div>
                                <span v-if="row.updated_by_name" class="text-[9px] text-slate-400 italic">
                                    Diubah oleh: {{ row.updated_by_name }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                        <span class="text-xs text-slate-500">
                            Layanan aktif: <strong>{{ unitServicesForm.pelayanan.filter(r => r.is_tersedia).length }}</strong> dari {{ unitServicesForm.pelayanan.length }} pelayanan
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showUnitServicesModal = false"
                                class="px-4 py-2 rounded-xl text-xs text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 transition font-semibold cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="unitServicesForm.processing"
                                class="px-4 py-2 rounded-xl text-xs text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50 flex items-center gap-1.5 cursor-pointer"
                            >
                                <svg v-if="unitServicesForm.processing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ unitServicesForm.processing ? 'Menyimpan...' : 'Simpan Layanan Unit' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 3: SINGLE INSERT / EDIT PELAYANAN                         -->
        <!-- ============================================================== -->
        <div v-if="showSingleModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                        {{ isEditing ? 'Edit Jenis Pelayanan' : 'Tambah Jenis Pelayanan' }}
                    </h3>
                    <button @click="showSingleModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitSingle" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Pelayanan</label>
                        <input
                            v-model="singleForm.nama_pelayanan"
                            type="text"
                            required
                            placeholder="Contoh: Vaksinasi Meningitis Meningokokus"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                        />
                        <p v-if="singleForm.errors.nama_pelayanan" class="text-red-500 mt-1">{{ singleForm.errors.nama_pelayanan }}</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kategori Pelayanan</label>
                        <input
                            v-model="singleForm.kategori"
                            list="kategori-options"
                            type="text"
                            required
                            placeholder="Pilih atau ketik kategori (misal: Vaksinasi)"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                        />
                        <datalist id="kategori-options">
                            <option v-for="kat in kategoriList" :key="kat" :value="kat" />
                            <option value="Vaksinasi" />
                            <option value="Pemeriksaan Kesehatan" />
                            <option value="Penerbitan Dokumen ICV" />
                        </datalist>
                        <p v-if="singleForm.errors.kategori" class="text-red-500 mt-1">{{ singleForm.errors.kategori }}</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Biaya Pelayanan (Rp)</label>
                        <input
                            v-model="singleForm.biaya_pelayanan"
                            type="number"
                            step="any"
                            min="0"
                            required
                            placeholder="Contoh: 305000"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition font-mono"
                        />
                        <p v-if="singleForm.errors.biaya_pelayanan" class="text-red-500 mt-1">{{ singleForm.errors.biaya_pelayanan }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showSingleModal = false"
                            class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 transition font-semibold cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="singleForm.processing"
                            class="px-4 py-2 rounded-xl text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50 cursor-pointer"
                        >
                            {{ singleForm.processing ? 'Menyimpan...' : 'Simpan Data' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 4: MULTIPLE INSERT PELAYANAN                             -->
        <!-- ============================================================== -->
        <div v-if="showMultipleModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                            Input Multiple Jenis Pelayanan
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            Tambahkan beberapa baris jenis pelayanan sekaligus ke sistem
                        </p>
                    </div>
                    <button @click="showMultipleModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitMultiple" class="flex-1 flex flex-col overflow-hidden">
                    <div class="flex-1 overflow-y-auto p-6 space-y-3">
                        <div
                            v-for="(row, idx) in multipleForm.items"
                            :key="idx"
                            class="p-3 bg-slate-50 rounded-xl border border-slate-200 grid grid-cols-1 md:grid-cols-12 gap-3 items-center"
                        >
                            <div class="md:col-span-1 text-center font-bold text-slate-400 text-xs">
                                #{{ idx + 1 }}
                            </div>
                            <div class="md:col-span-5">
                                <label class="block text-[10px] font-bold text-slate-600 mb-0.5 md:hidden">Nama Pelayanan</label>
                                <input
                                    v-model="row.nama_pelayanan"
                                    type="text"
                                    required
                                    placeholder="Nama Pelayanan (misal: Vaksin Polio)"
                                    class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white"
                                />
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-[10px] font-bold text-slate-600 mb-0.5 md:hidden">Kategori</label>
                                <input
                                    v-model="row.kategori"
                                    list="kategori-options"
                                    type="text"
                                    required
                                    placeholder="Kategori (misal: Vaksinasi)"
                                    class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white"
                                />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-bold text-slate-600 mb-0.5 md:hidden">Biaya</label>
                                <input
                                    v-model="row.biaya_pelayanan"
                                    type="number"
                                    step="any"
                                    min="0"
                                    required
                                    placeholder="Biaya (Rp)"
                                    class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white font-mono"
                                />
                            </div>
                            <div class="md:col-span-1 text-center">
                                <button
                                    type="button"
                                    @click="removeMultipleRow(idx)"
                                    :disabled="multipleForm.items.length <= 1"
                                    class="text-slate-400 hover:text-red-600 p-1 rounded disabled:opacity-20 cursor-pointer"
                                    title="Hapus baris ini"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Add Row Button -->
                        <div class="pt-2">
                            <button
                                type="button"
                                @click="addMultipleRow"
                                class="w-full py-2 border-2 border-dashed border-[#00B9AD]/40 rounded-xl text-xs font-semibold text-[#008a82] hover:bg-teal-50/50 hover:border-[#00B9AD] transition flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Baris Lainnya</span>
                            </button>
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                        <span class="text-xs text-slate-500 font-medium">
                            Total baris: {{ multipleForm.items.length }}
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showMultipleModal = false"
                                class="px-4 py-2 rounded-xl text-xs text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 transition font-semibold cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="multipleForm.processing"
                                class="px-4 py-2 rounded-xl text-xs text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50 cursor-pointer"
                            >
                                {{ multipleForm.processing ? 'Menyimpan...' : 'Simpan Semua Data' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 5: DELETE CONFIRMATION PELAYANAN                         -->
        <!-- ============================================================== -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-sm p-6 text-center">
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1 font-kemenkes">Hapus Jenis Pelayanan?</h3>
                <p class="text-xs text-slate-500 mb-6">
                    Apakah Anda yakin ingin menghapus pelayanan <span class="font-bold text-slate-700">"{{ itemToDelete?.nama_pelayanan }}"</span>? Pengaturan unit kerja terkait pelayanan ini juga akan dihapus.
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
