<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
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
    layananList: {
        type: Array,
        default: () => [],
    },
    pendaftaranList: {
        type: Array,
        default: () => [],
    },
    pasienDitundaList: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_pendaftar: 0,
            total_tercetak: 0,
            menunggu: 0,
            dipanggil: 0,
            sedang_dilayani: 0,
            selesai: 0,
        }),
    },
});

// State filter tanggal & pencarian
const currentDateFilter = ref(props.tanggal);
const selectedUnitKerjaId = ref(props.selectedUnitKerja?.id || props.selectedUnitKerja?.id_unit_kerja || '');
const searchQuery = ref('');

// Filter daftar berdasarkan query pencarian dan urutkan:
// 1. Yang belum generate nomor antrian diletakkan di paling atas
// 2. Yang sudah generate nomor antrian diurutkan berdasarkan no_antrian
const filteredList = computed(() => {
    const list = props.pendaftaranList.filter((item) => {
        if (!searchQuery.value) return true;
        const q = searchQuery.value.toLowerCase();
        const nama = item.pengguna_jasa?.nama?.toLowerCase() || '';
        const paspor = item.pengguna_jasa?.no_passport?.toLowerCase() || '';
        const namaPaspor = item.pengguna_jasa?.nama_passport?.toLowerCase() || '';
        const noAntrian = item.antrian?.no_antrian?.toLowerCase() || '';
        const regCode = `#reg-${String(item.id_pendaftaran).padStart(6, '0')}`.toLowerCase();
        return (
            nama.includes(q) ||
            paspor.includes(q) ||
            namaPaspor.includes(q) ||
            noAntrian.includes(q) ||
            regCode.includes(q)
        );
    });

    return [...list].sort((a, b) => {
        const aHasAntrian = Boolean(a.antrian && a.antrian.no_antrian);
        const bHasAntrian = Boolean(b.antrian && b.antrian.no_antrian);

        // Yang belum generate nomor antrian diletakkan di paling atas
        if (!aHasAntrian && bHasAntrian) return -1;
        if (aHasAntrian && !bHasAntrian) return 1;

        // Jika sama-sama sudah punya antrian, urutkan berdasarkan no_antrian
        if (aHasAntrian && bHasAntrian) {
            const cmp = (a.antrian.no_antrian || '').localeCompare(
                b.antrian.no_antrian || '',
                undefined,
                { numeric: true }
            );
            if (cmp !== 0) return cmp;
        }

        // Jika sama-sama belum ada antrian (atau no_antrian sama), urutkan tanggal & id pendaftaran
        const aTime = new Date(a.tanggal_pendaftaran || 0).getTime();
        const bTime = new Date(b.tanggal_pendaftaran || 0).getTime();
        if (aTime !== bTime) return aTime - bTime;
        return (a.id_pendaftaran || 0) - (b.id_pendaftaran || 0);
    });
});

// Format tanggal & waktu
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

const formatWaktu = (dateStr) => {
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

const formatRupiah = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(num);
};

// Ganti tanggal filter
const onDateChange = () => {
    router.get(
        route('antrian.index'),
        {
            tanggal: currentDateFilter.value,
            unit_kerja_id: selectedUnitKerjaId.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// Quick Date buttons
const setQuickDate = (type) => {
    const today = new Date();
    if (type === 'today') {
        // Today
    } else if (type === 'yesterday') {
        today.setDate(today.getDate() - 1);
    } else if (type === 'tomorrow') {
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

// Generate Antrian Satuan
const generateAntrian = (pendaftaran) => {
    router.post(
        route('antrian.generate', pendaftaran.id_pendaftaran),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                // Setelah generate, cari data yang terupdate lalu buka tiket print
                const updated = props.pendaftaranList.find(p => p.id_pendaftaran === pendaftaran.id_pendaftaran);
                if (updated) {
                    openTicketModal(updated);
                }
            },
        }
    );
};

// Generate Semua Antrian Hari Ini
const generateAllAntrian = async () => {
    if (!confirm(`Generate nomor antrian untuk semua pendaftar pada tanggal ${currentDateFilter.value}?`)) {
        return;
    }

    router.post(
        route('antrian.generate-all'),
        {
            tanggal: currentDateFilter.value,
            unit_kerja_id: selectedUnitKerjaId.value,
        },
        { preserveScroll: true }
    );
};

// Update Status Antrian
const updateStatus = (antrian, newStatus) => {
    router.patch(
        route('antrian.update-status', antrian.id_antrian),
        { status: newStatus },
        { preserveScroll: true }
    );
};

// State Modal Tiket Antrian
const isTicketModalOpen = ref(false);
const activeTicket = ref(null);

const openTicketModal = (item) => {
    activeTicket.value = item;
    isTicketModalOpen.value = true;
};

const closeTicketModal = () => {
    isTicketModalOpen.value = false;
    activeTicket.value = null;
};

const printTicket = () => {
    window.print();
};

// State Modal Detail Pengguna Jasa
const isDetailModalOpen = ref(false);
const activeDetail = ref(null);

const openDetailModal = (item) => {
    activeDetail.value = item;
    isDetailModalOpen.value = true;
};

const closeDetailModal = () => {
    isDetailModalOpen.value = false;
    activeDetail.value = null;
};
// State Modal Edit Pengguna Jasa
const isEditModalOpen = ref(false);
const activeEdit = ref(null);
const formEdit = useForm({
    id_pendaftaran: '',
    no_paspor: '',
    nama: '',
    jenis_kelamin: '',
    tanggal_lahir: '',
    no_hp: '',
    email: '',
    negara_tujuan: '',
    kewarganegaraan: '',
    pekerjaan: '',
    alamat: '',
    tinggi_badan: '',
    berat_badan: '',
    pelayanan: []
});

// Computed untuk layanan list sesuai unit kerja dari pendaftaran yang diedit
const filteredLayananList = computed(() => {
    if (!activeEdit.value?.id_unit_kerja) return [];
    const ukId = Number(activeEdit.value.id_unit_kerja);
    return props.layananList.filter(p => Number(p.id_unit_kerja) === ukId);
});

// Dropdown State untuk Edit Pelayanan
const isPelayananDropdownOpen = ref(false);
const searchPelayananQuery = ref('');
const searchPelayananInputRef = ref(null);

const focusPelayananSearch = () => {
    isPelayananDropdownOpen.value = true;
    if (searchPelayananInputRef.value) {
        searchPelayananInputRef.value.focus();
    }
};

const togglePelayananSelection = (id) => {
    const idx = formEdit.pelayanan.indexOf(id);
    if (idx === -1) {
        formEdit.pelayanan.push(id);
    } else {
        formEdit.pelayanan.splice(idx, 1);
    }
    searchPelayananQuery.value = ''; // Reset pencarian setelah memilih
};

const removePelayanan = (id) => {
    const idx = formEdit.pelayanan.indexOf(id);
    if (idx !== -1) {
        formEdit.pelayanan.splice(idx, 1);
    }
};

const onSearchBackspace = () => {
    if (searchPelayananQuery.value === '' && formEdit.pelayanan.length > 0) {
        formEdit.pelayanan.pop();
    }
};

// Filtered list berdasarkan search query (hanya vaksinasi)
const filteredPelayananVaksinasi = computed(() => {
    const q = (searchPelayananQuery.value || '').trim().toLowerCase();
    let list = filteredLayananList.value.filter((p) => {
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return cat === 'vaksinasi' && !name.includes('icv') && !name.includes('pemeriksaan');
    });

    if (q) {
        list = list.filter((p) => {
            const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
            return name.includes(q);
        });
    }
    return list;
});

// Daftar object pelayanan yang sedang dipilih
const selectedServicesList = computed(() => {
    const ids = formEdit.pelayanan || [];
    return filteredLayananList.value.filter((p) => ids.includes(p.id_jenis_pelayanan_unit_kerja));
});

// Tutup dropdown jika klik di luar elemen
const handleClickOutsideDropdown = (e) => {
    const isClickInsideDropdown = e.target.closest('.dropdown-container');
    if (!isClickInsideDropdown) {
        isPelayananDropdownOpen.value = false;
    }
};

// Tambahkan event listener saat komponen di-mount
onMounted(() => {
    document.addEventListener('click', handleClickOutsideDropdown);
});
onUnmounted(() => {
    document.removeEventListener('click', handleClickOutsideDropdown);
});

const openEditModal = (item) => {
    activeEdit.value = item;
    const pj = item.pengguna_jasa;
    formEdit.id_pendaftaran = item.id_pendaftaran;
    formEdit.no_paspor = pj?.no_paspor || pj?.no_passport || '';
    formEdit.nama = pj?.nama || '';
    formEdit.jenis_kelamin = pj?.jenis_kelamin || '';
    
    // Perbaiki timezone issue saat parsing tanggal lahir
    if (pj?.tanggal_lahir) {
        const d = new Date(pj.tanggal_lahir);
        // Format manual agar tidak terkena offset timezone (mendapatkan YYYY-MM-DD lokal)
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        formEdit.tanggal_lahir = `${year}-${month}-${day}`;
    } else {
        formEdit.tanggal_lahir = '';
    }
    
    formEdit.no_hp = pj?.no_hp || '';
    formEdit.email = pj?.email || '';
    formEdit.negara_tujuan = pj?.negara_tujuan || '';
    formEdit.kewarganegaraan = pj?.kewarganegaraan || '';
    formEdit.pekerjaan = pj?.pekerjaan || '';
    formEdit.alamat = pj?.alamat || '';
    formEdit.tinggi_badan = pj?.tinggi_badan || '';
    formEdit.berat_badan = pj?.berat_badan || '';
    
    // Set selected services
    if (item.pelayanan && item.pelayanan.length > 0) {
        formEdit.pelayanan = item.pelayanan.map(p => p.id_jenis_pelayanan_unit_kerja);
    } else {
        formEdit.pelayanan = [];
    }

    isEditModalOpen.value = true;
};

const closeEditModal = () => {
    isEditModalOpen.value = false;
    activeEdit.value = null;
    formEdit.reset();
    formEdit.clearErrors();
};

const submitEdit = () => {
    formEdit.put(route('antrian.update-pengguna-jasa', activeEdit.value.id_pengguna_jasa), {
        preserveScroll: true,
        onSuccess: () => {
            closeEditModal();
        }
    });
};
</script>

<template>
    <Head title="Antrian Pelayanan & Cetak Tiket - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes">
                        Antrian Pelayanan & Cetak Tiket
                    </h1>
                    <p class="text-xs text-slate-500">
                        Kelola data pendaftaran antrian pengguna jasa per unit kerja dan tanggal pelayanan.
                    </p>
                </div>

                <div v-if="stats.total_pendaftar > stats.total_tercetak" class="flex items-center gap-2">
                    <!-- Tombol Generate Semua Antrian -->
                    <button
                        @click="generateAllAntrian"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-sm shadow-[#00B9AD]/30 transition"
                        title="Generate otomatis nomor antrian untuk semua pendaftar yang belum memiliki nomor antrian"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        <span>Generate Semua Antrian ({{ stats.total_pendaftar - stats.total_tercetak }})</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Card Info Unit Kerja Petugas & Filter Tanggal -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    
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

                    <!-- Filter Tanggal & Switch Unit Kerja (jika bukan locked) -->
                    <div class="flex flex-wrap items-center gap-2.5">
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

                        <!-- Date Picker Input -->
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

                <!-- Info Banner Tanggal Terpilih -->
                <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between text-xs text-slate-600 gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Menampilkan pelayanan untuk: <strong>{{ formatTanggalIndo(currentDateFilter) }}</strong></span>
                    </div>

                    <!-- Search Input -->
                    <div class="relative w-full sm:w-64">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama, paspor, antrian..."
                            class="w-full rounded-lg border-slate-300 py-1.5 pl-8 pr-3 text-xs text-slate-800 placeholder-slate-400 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Main Data Table -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            Daftar Pengguna Jasa & Antrian
                        </h3>
                        <span class="text-xs text-slate-400">({{ filteredList.length }} data)</span>
                    </div>

                    <span class="text-xs text-slate-500 font-medium">
                        Unit: <strong>{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</strong> &bull; {{ formatTanggalIndo(currentDateFilter) }}
                    </span>
                </div>

                <!-- Table Content -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-4 text-center w-12">No</th>
                                <th class="py-3 px-4 w-28">No. Antrian</th>
                                <th class="py-3 px-4 min-w-[200px]">Pengguna Jasa</th>
                                <th class="py-3 px-4 min-w-[150px]">Layanan</th>
                                <th class="py-3 px-4 min-w-[130px]">Negara Tujuan</th>
                                <th class="py-3 px-4 w-36">Waktu Daftar / Status</th>
                                <th class="py-3 px-4 text-center w-36">Aksi / Cetak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Empty State -->
                            <tr v-if="filteredList.length === 0">
                                <td colspan="7" class="text-center py-12 text-slate-400">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    <p class="font-semibold text-sm text-slate-500">
                                        Tidak ada pendaftaran pengguna jasa pada tanggal ini.
                                    </p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Pilih tanggal lain atau pastikan pengguna jasa mendaftar di unit kerja ini.
                                    </p>
                                </td>
                            </tr>

                            <!-- Data Rows -->
                            <tr
                                v-for="(item, idx) in filteredList"
                                :key="item.id_pendaftaran"
                                class="hover:bg-slate-50/80 transition-colors"
                            >
                                <!-- No -->
                                <td class="py-3.5 px-4 text-center text-slate-400 font-mono text-xs">
                                    {{ idx + 1 }}
                                </td>

                                <!-- No Antrian -->
                                <td class="py-3.5 px-4">
                                    <div v-if="item.antrian" class="flex flex-col gap-1">
                                        <div class="px-2.5 py-1 rounded-xl bg-slate-900 text-white font-mono font-black text-xs tracking-wider shadow-2xs w-fit">
                                            {{ item.antrian.no_antrian }}
                                        </div>
                                    </div>
                                    <div v-else>
                                        <span class="text-xs text-slate-400 font-semibold italic">Belum Antri</span>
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

                                <!-- Waktu Daftar / Status -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-1">
                                        <span class="font-bold text-slate-800 block text-xs">
                                            {{ formatWaktu(item.tanggal_pendaftaran) }}
                                        </span>
                                        <span
                                            v-if="item.pemeriksaan_kesehatan?.hasil_pemeriksaan === 'disetujui'"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"
                                        >
                                            Disetujui
                                        </span>
                                        <span
                                            v-else-if="item.pemeriksaan_kesehatan?.hasil_pemeriksaan === 'ditunda'"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                        >
                                            Ditunda
                                        </span>
                                        <span
                                            v-else-if="item.pemeriksaan_kesehatan?.hasil_pemeriksaan === 'ditolak'"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200"
                                        >
                                            Ditolak
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600"
                                        >
                                            Menunggu
                                        </span>
                                    </div>
                                </td>

                                <!-- Aksi / Cetak -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        <!-- Tombol Cetak Tiket (Jika sudah ada nomor) -->
                                        <button
                                            v-if="item.antrian"
                                            @click="openTicketModal(item)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-2xs transition"
                                            title="Cetak Tiket Antrian"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                            <span>Cetak</span>
                                        </button>

                                        <!-- Tombol Generate lalu Cetak (Jika belum ada nomor) -->
                                        <button
                                            v-else
                                            @click="generateAntrian(item)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition"
                                            title="Buat nomor antrian dan cetak"
                                        >
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                            <span>Cetak No. Antrian</span>
                                        </button>

                                        <!-- Tombol Edit Pengguna Jasa -->
                                        <button
                                            @click="openEditModal(item)"
                                            class="p-1.5 rounded-xl text-amber-500 hover:text-amber-700 hover:bg-amber-50 transition"
                                            title="Edit Data Pengguna Jasa"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <!-- Tombol Detail Pengguna Jasa -->
                                        <button
                                            @click="openDetailModal(item)"
                                            class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
                                            title="Lihat Detail Biodata"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================= MODAL CETAK TIKET ANTRIAN ================= -->
        <div
            v-if="isTicketModalOpen && activeTicket"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click.self="closeTicketModal"
        >
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-sm overflow-hidden flex flex-col">
                <!-- Modal Header (Hidden on Print) -->
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 print:hidden">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Pratinjau Tiket Antrian</span>
                    </span>
                    <button @click="closeTicketModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Ticket Body (Optimized for 80mm / 58mm Thermal Printer & Standard Paper) -->
                <div id="printableTicketArea" class="p-6 text-center font-mono text-slate-800 bg-white select-none">
                    <!-- Ticket Header -->
                    <div class="border-b-2 border-dashed border-slate-300 pb-3 mb-4">
                        <p class="text-[10px] font-bold tracking-tight text-slate-600 uppercase">
                            KEMENTERIAN KESEHATAN RI
                        </p>
                        <p class="text-xs font-black uppercase leading-tight text-slate-900">
                            BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG
                        </p>
                    </div>

                    <!-- Nomor Antrian Section -->
                    <div class="py-2 my-2">
                        <span class="text-[10px] font-bold tracking-widest uppercase text-slate-500 block mb-1">
                            NOMOR ANTRIAN
                        </span>
                        <div class="text-4xl sm:text-5xl font-black tracking-wider text-slate-900 my-1 font-mono">
                            {{ activeTicket.antrian?.no_antrian || 'A-001' }}
                        </div>
                    </div>

                    <!-- Detail Section -->
                    <div class="border-t border-b border-dashed border-slate-300 py-3 my-3 text-left text-[11px] space-y-1 leading-tight text-slate-700 font-sans">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tanggal:</span>
                            <span class="font-bold">{{ formatTanggalIndo(activeTicket.tanggal_pendaftaran) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Waktu:</span>
                            <span class="font-bold">{{ formatWaktu(activeTicket.tanggal_pendaftaran) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama:</span>
                            <span class="font-bold truncate max-w-[170px]">{{ activeTicket.pengguna_jasa?.nama }}</span>
                        </div>
                        <div v-if="activeTicket.pengguna_jasa?.no_passport" class="flex justify-between">
                            <span class="text-slate-500">Paspor:</span>
                            <span class="font-bold font-mono">{{ activeTicket.pengguna_jasa.no_passport }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Vaksin:</span>
                            <span class="font-bold text-right truncate max-w-[170px]">
                                {{ activeTicket.pelayanan?.map(p => p.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan).join(', ') || 'Vaksinasi' }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Negara Tujuan:</span>
                            <span class="font-bold">{{ activeTicket.pengguna_jasa?.negara_tujuan }}</span>
                        </div>
                    </div>

                    <!-- Ticket Footer Message -->
                    <div class="text-[10px] text-slate-500 font-sans leading-relaxed pt-1">
                        <p class="font-bold text-slate-700">Harap menunggu nomor antrian Anda dipanggil.</p>
                    </div>

                    <!-- Area Paraf Vaksinator -->
                    <div class="mt-4 pt-3 border-t border-dashed border-slate-300 text-center font-sans">
                        <p class="text-xs font-bold text-slate-800">Paraf Vaksinator</p>
                        <div class="h-12 flex items-end justify-center">
                            <div class="w-36 border-b border-slate-400"></div>
                        </div>
                    </div>

                    <p class="text-[9px] text-slate-400 mt-3 font-mono">SISOVI &bull; IT BKK Kelas I Bandung</p>
                </div>

                <!-- Modal Actions (Hidden on Print) -->
                <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center gap-2 print:hidden">
                    <button
                        @click="closeTicketModal"
                        class="flex-1 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 transition"
                    >
                        Tutup
                    </button>
                    <button
                        @click="printTicket"
                        class="flex-1 py-2 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-md shadow-[#00B9AD]/20 transition flex items-center justify-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak Tiket</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= MODAL DETAIL PENGGUNA JASA ================= -->
        <div
            v-if="isDetailModalOpen && activeDetail"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click.self="closeDetailModal"
        >
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Detail Data Pengguna Jasa & Pendaftaran
                        </h3>
                        <p class="text-xs text-slate-500 font-mono">
                            {{ formatTanggalIndo(activeDetail.tanggal_pendaftaran) }}
                        </p>
                    </div>
                    <button @click="closeDetailModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto space-y-5 text-xs">
                    <!-- Status Antrian Banner -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nomor Antrian:</span>
                            <span class="text-2xl font-black text-[#00B9AD] font-mono">
                                {{ activeDetail.antrian?.no_antrian || 'Belum Dicetak' }}
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-slate-500 block text-[11px]">Status Pelayanan:</span>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-slate-200 text-slate-800 mt-0.5">
                                {{ activeDetail.antrian?.status || 'Belum Antri' }}
                            </span>
                        </div>
                    </div>

                    <!-- Biodata Lengkap -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2 pb-1 border-b border-slate-100">
                            Biodata Calon Penerima Vaksin
                        </h4>
                        <div class="grid grid-cols-2 gap-3 text-slate-700">
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nama Lengkap (KTP):</span>
                                <span class="font-bold text-slate-800">{{ activeDetail.pengguna_jasa?.nama }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nama Sesuai Paspor:</span>
                                <span class="font-bold text-slate-800">{{ activeDetail.pengguna_jasa?.nama_passport || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nomor Paspor:</span>
                                <span class="font-bold font-mono">{{ activeDetail.pengguna_jasa?.no_passport || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Jenis Kelamin / Usia:</span>
                                <span class="font-bold">
                                    {{ activeDetail.pengguna_jasa?.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} 
                                    ({{ activeDetail.pengguna_jasa?.usia ? `${activeDetail.pengguna_jasa.usia} Tahun` : '-' }})
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nomor HP / WhatsApp:</span>
                                <span class="font-bold">{{ activeDetail.pengguna_jasa?.no_hp }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Email:</span>
                                <span class="font-bold">{{ activeDetail.pengguna_jasa?.email || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Tinggi / Berat Badan:</span>
                                <span class="font-bold">
                                    {{ activeDetail.pengguna_jasa?.tinggi_badan ? `${activeDetail.pengguna_jasa.tinggi_badan} cm` : '-' }} / 
                                    {{ activeDetail.pengguna_jasa?.berat_badan ? `${activeDetail.pengguna_jasa.berat_badan} kg` : '-' }}
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[11px]">Negara Tujuan:</span>
                                <span class="font-bold text-[#00B9AD]">{{ activeDetail.pengguna_jasa?.negara_tujuan }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Layanan yang Dipilih -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2 pb-1 border-b border-slate-100">
                            Pilihan Vaksinasi
                        </h4>
                        <div class="grid grid-cols-2 gap-2">
                            <div
                                v-for="pel in activeDetail.pelayanan"
                                :key="pel.id_pengguna_jasa_pelayanan"
                                class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-between"
                            >
                                <span class="font-bold text-slate-800">
                                    {{ pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan }}
                                </span>
                                <span class="font-bold text-[#00B9AD]">
                                    {{ formatRupiah(pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.biaya_pelayanan) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-3 border-t border-slate-100 bg-slate-50 flex justify-end">
                    <button
                        @click="closeDetailModal"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
        <!-- ================= MODAL EDIT PENGGUNA JASA ================= -->
        <div
            v-if="isEditModalOpen && activeEdit"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click.self="closeEditModal"
        >
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Edit Data Pengguna Jasa
                        </h3>
                    </div>
                    <button @click="closeEditModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto">
                    <form @submit.prevent="submitEdit" class="space-y-4">
                        <!-- Edit Pelayanan Vaksinasi -->
                        <div v-if="filteredLayananList.length > 0" class="pt-4 mt-2 border-t border-slate-100">
                            <label class="block text-xs font-bold text-slate-700 mb-2">Pelayanan Vaksinasi yang Dipilih <span class="text-red-500">*</span></label>
                            
                            <!-- Custom Searchable Dropdown for Vaksinasi -->
                            <div class="relative dropdown-container">
                                <!-- Selection Box with Chips and Search Input -->
                                <div
                                    @click="focusPelayananSearch"
                                    class="min-h-[46px] w-full p-2 flex flex-wrap items-center gap-1.5 bg-white border rounded-xl cursor-text transition shadow-2xs"
                                    :class="[
                                        isPelayananDropdownOpen
                                            ? 'border-[#00B9AD] ring-2 ring-[#00B9AD]/20'
                                            : 'border-slate-300 hover:border-slate-400'
                                    ]"
                                >
                                    <!-- Selected Items Chips -->
                                    <span
                                        v-for="srv in selectedServicesList"
                                        :key="srv.id_jenis_pelayanan_unit_kerja"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200 shadow-2xs shrink-0 select-none hover:bg-slate-200/70 transition"
                                    >
                                        <span>{{ srv.jenis_pelayanan?.nama_pelayanan }}</span>
                                        <span class="text-[10px] text-slate-500 font-mono">({{ formatRupiah(srv.jenis_pelayanan?.biaya_pelayanan) }})</span>
                                        <button
                                            type="button"
                                            @click.stop="removePelayanan(srv.id_jenis_pelayanan_unit_kerja)"
                                            class="w-4 h-4 rounded-full flex items-center justify-center text-slate-400 hover:text-red-600 hover:bg-red-50 transition ml-0.5 font-bold"
                                            title="Hapus layanan ini"
                                        >
                                            &times;
                                        </button>
                                    </span>

                                    <!-- Inline Search Input -->
                                    <input
                                        ref="searchPelayananInputRef"
                                        v-model="searchPelayananQuery"
                                        type="text"
                                        @focus="isPelayananDropdownOpen = true"
                                        @click.stop="isPelayananDropdownOpen = true"
                                        @keydown.esc="isPelayananDropdownOpen = false"
                                        @keydown.backspace="onSearchBackspace"
                                        :placeholder="formEdit.pelayanan.length === 0 ? 'Klik untuk memilih atau ketik nama pelayanan...' : 'Ketik untuk mencari...'"
                                        class="flex-1 min-w-[140px] border-none outline-none focus:outline-none focus:ring-0 p-1 text-xs text-slate-800 placeholder-slate-400 bg-transparent"
                                    />

                                    <!-- Dropdown Chevron Arrow Button -->
                                    <button
                                        type="button"
                                        @click.stop="isPelayananDropdownOpen = !isPelayananDropdownOpen"
                                        class="p-1.5 text-slate-400 hover:text-slate-600 ml-auto shrink-0 transition"
                                        title="Buka / Tutup Pilihan"
                                    >
                                        <svg
                                            class="w-4 h-4 transition-transform duration-200"
                                            :class="{ 'rotate-180': isPelayananDropdownOpen }"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Dropdown Menu List -->
                                <div
                                    v-show="isPelayananDropdownOpen"
                                    class="absolute top-full left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-50 py-1 divide-y divide-slate-100"
                                >
                                    <!-- State jika pencarian tidak menemukan hasil -->
                                    <div
                                        v-if="filteredPelayananVaksinasi.length === 0"
                                        class="p-3 text-center text-xs text-slate-400 italic"
                                    >
                                        Tidak ada pelayanan vaksinasi yang cocok.
                                    </div>

                                    <template v-else>
                                        <!-- Kelompok Layanan Vaksinasi -->
                                        <div class="py-1">
                                            <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                                💉 Layanan Vaksinasi
                                            </div>
                                            <div
                                                v-for="item in filteredPelayananVaksinasi"
                                                :key="item.id_jenis_pelayanan_unit_kerja"
                                                @click="togglePelayananSelection(item.id_jenis_pelayanan_unit_kerja)"
                                                class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                                :class="formEdit.pelayanan.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                            >
                                                <div class="flex items-center gap-2">
                                                    <div
                                                        class="w-4 h-4 rounded border flex items-center justify-center transition"
                                                        :class="formEdit.pelayanan.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                    >
                                                        <svg v-if="formEdit.pelayanan.includes(item.id_jenis_pelayanan_unit_kerja)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    </div>
                                                    <span>{{ item.jenis_pelayanan?.nama_pelayanan }}</span>
                                                </div>
                                                <span class="text-[11px] font-semibold text-[#008a82] font-mono">
                                                    {{ formatRupiah(item.jenis_pelayanan?.biaya_pelayanan) }}
                                                </span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            
                            <p v-if="formEdit.pelayanan.length === 0" class="text-[10px] text-red-500 mt-2 font-semibold">
                                Minimal pilih satu pelayanan vaksinasi.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- No Paspor -->
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Paspor</label>
                                <input v-model="formEdit.no_paspor" type="text" class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                            </div>
                            <!-- Nama Lengkap -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input v-model="formEdit.nama" type="text" required class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                                <div v-if="formEdit.errors.nama" class="text-red-500 text-[10px] mt-1">{{ formEdit.errors.nama }}</div>
                            </div>
                            <!-- Jenis Kelamin -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                                <select v-model="formEdit.jenis_kelamin" required class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]">
                                    <option value="L">Laki-Laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                                <div v-if="formEdit.errors.jenis_kelamin" class="text-red-500 text-[10px] mt-1">{{ formEdit.errors.jenis_kelamin }}</div>
                            </div>
                            <!-- Tanggal Lahir -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lahir <span class="text-red-500">*</span></label>
                                <input v-model="formEdit.tanggal_lahir" type="date" required class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                                <div v-if="formEdit.errors.tanggal_lahir" class="text-red-500 text-[10px] mt-1">{{ formEdit.errors.tanggal_lahir }}</div>
                            </div>
                            <!-- No HP -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp</label>
                                <input v-model="formEdit.no_hp" type="text" class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                            </div>
                            <!-- Email -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                                <input v-model="formEdit.email" type="email" class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                            </div>
                            <!-- Negara Tujuan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Negara Tujuan</label>
                                <input v-model="formEdit.negara_tujuan" type="text" class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                            </div>
                            <!-- Tinggi / Berat Badan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tinggi Badan (cm)</label>
                                <input v-model="formEdit.tinggi_badan" type="number" class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Berat Badan (kg)</label>
                                <input v-model="formEdit.berat_badan" type="number" class="w-full rounded-xl border-slate-300 py-2 px-3 text-sm focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]" />
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2 mt-4">
                            <button type="button" @click="closeEditModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                                Batal
                            </button>
                            <button type="submit" :disabled="formEdit.processing" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] transition shadow-sm disabled:opacity-75">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
@media print {
    /* Hide everything on page except ticket */
    body * {
        visibility: hidden;
    }
    #printableTicketArea, #printableTicketArea * {
        visibility: visible;
    }
    #printableTicketArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        max-width: 80mm;
        margin: 0 auto;
        padding: 10px;
        box-shadow: none !important;
        border: none !important;
    }
}
</style>

