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
    jenisPelayananList: {
        type: Array,
        default: () => [],
    },
    allJenisPelayananList: {
        type: Array,
        default: () => [],
    },
    pelayananUnitKerja: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_disetujui: 0,
            sudah_billing: 0,
            belum_billing: 0,
            total_nominal: 0,
        }),
    },
});

// State filter tanggal & pencarian & status billing
const currentDateFilter = ref(props.tanggal);
const selectedUnitKerjaId = ref(props.selectedUnitKerja?.id || props.selectedUnitKerja?.id_unit_kerja || (props.allUnitKerja[0]?.id ?? props.allUnitKerja[0]?.id_unit_kerja ?? ''));
const searchQuery = ref('');
const statusFilter = ref('semua'); // 'semua', 'belum_dibuat', 'sudah_dibuat'

// Helper cek apakah sudah memiliki nomor kode billing
const hasKodeBilling = (item) => {
    return Boolean(item.billing && item.billing.kode_billing && String(item.billing.kode_billing).trim() !== '');
};

// Hitung jumlah masing-masing status billing
const billingStatusCounts = computed(() => {
    const list = props.pendaftaranList || [];
    return {
        semua: list.length,
        belum_dibuat: list.filter((item) => !hasKodeBilling(item)).length,
        sudah_dibuat: list.filter((item) => hasKodeBilling(item)).length,
    };
});

// Filter dan pengurutan pendaftaran list:
// 1. Belum create nomor billing (paling atas)
// 2. Sudah create nomor billing
// Diurutkan berdasarkan nomor antrian
const filteredList = computed(() => {
    const list = props.pendaftaranList.filter((item) => {
        // Filter tab status billing
        if (statusFilter.value === 'belum_dibuat' && hasKodeBilling(item)) {
            return false;
        }
        if (statusFilter.value === 'sudah_dibuat' && !hasKodeBilling(item)) {
            return false;
        }

        if (!searchQuery.value) return true;
        const q = searchQuery.value.toLowerCase();
        const nama = item.pengguna_jasa?.nama?.toLowerCase() || '';
        const paspor = item.pengguna_jasa?.no_passport?.toLowerCase() || '';
        const noAntrian = item.antrian?.no_antrian?.toLowerCase() || '';
        const kodeBilling = item.billing?.kode_billing?.toLowerCase() || '';
        const regCode = `#reg-${String(item.id_pendaftaran).padStart(6, '0')}`.toLowerCase();
        return (
            nama.includes(q) ||
            paspor.includes(q) ||
            noAntrian.includes(q) ||
            kodeBilling.includes(q) ||
            regCode.includes(q)
        );
    });

    return [...list].sort((a, b) => {
        const aHas = hasKodeBilling(a);
        const bHas = hasKodeBilling(b);

        // 1. Belum create nomor billing di posisi paling atas
        if (!aHas && bHas) return -1;
        if (aHas && !bHas) return 1;

        // 2. Diurutkan berdasarkan nomor antrian
        const noA = a.antrian?.no_antrian || '';
        const noB = b.antrian?.no_antrian || '';
        if (noA || noB) {
            if (!noA && noB) return 1;
            if (noA && !noB) return -1;
            const cmp = noA.localeCompare(noB, undefined, { numeric: true });
            if (cmp !== 0) return cmp;
        }

        return (a.id_pendaftaran || 0) - (b.id_pendaftaran || 0);
    });
});

// Format Helper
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

// Date Navigation
const onDateChange = () => {
    router.get(
        route('billing.index'),
        {
            tanggal: currentDateFilter.value,
            unit_kerja_id: selectedUnitKerjaId.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const setQuickDate = (type) => {
    const today = new Date();
    if (type === 'yesterday') {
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

// ================= MODAL PEMBUATAN / EDIT KODE BILLING =================
const isBillingModalOpen = ref(false);
const isSubmittingBilling = ref(false);
const activePendaftaran = ref(null);
const formErrors = ref({});

// Dropdown Searchable State for Pelayanan
const isPelayananDropdownOpen = ref(false);
const searchPelayananQuery = ref('');
const searchPelayananInputRef = ref(null);

const focusPelayananSearch = () => {
    isPelayananDropdownOpen.value = true;
    if (searchPelayananInputRef.value) {
        searchPelayananInputRef.value.focus();
    }
};

const onSearchBackspace = () => {
    if (searchPelayananQuery.value === '' && formBilling.value.selectedServiceIds.length > 0) {
        formBilling.value.selectedServiceIds.pop();
        calculateTotalBiaya();
    }
};

// Tutup dropdown jika klik di luar
const handleClickOutsideDropdown = (e) => {
    const isClickInside = e.target.closest('.dropdown-container');
    if (!isClickInside) {
        isPelayananDropdownOpen.value = false;
    }
};

import { onMounted, onUnmounted } from 'vue';
onMounted(() => {
    document.addEventListener('click', handleClickOutsideDropdown);
});
onUnmounted(() => {
    document.removeEventListener('click', handleClickOutsideDropdown);
});

const formBilling = ref({
    kode_billing: '',
    catatan: '',
    selectedServiceIds: [], // array id_jenis_pelayanan yang diceklis
});

// Buka Modal Pembuatan / Edit Kode Billing
const openBillingModal = (item) => {
    if (item.billing && item.billing.status_pembayaran === 'sudah_dibayar') {
        Swal.fire({
            icon: 'warning',
            title: 'Billing Terkunci',
            text: 'Tagihan ini sudah dibayar (Lunas). Untuk mengedit billing, pembayaran harus dibatalkan terlebih dahulu di kasir.',
            confirmButtonColor: '#00B9AD',
            customClass: {
                popup: 'rounded-2xl shadow-xl',
                confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
            },
        });
        return;
    }

    activePendaftaran.value = item;
    formErrors.value = {};

    const existingBilling = item.billing;

    if (existingBilling) {
        // Mode Edit Billing yang sudah ada
        const existingIds = (existingBilling.items || []).map((it) => it.id_jenis_pelayanan);
        formBilling.value = {
            kode_billing: existingBilling.kode_billing || '',
            catatan: existingBilling.catatan || '',
            selectedServiceIds: existingIds.length > 0 ? existingIds : getDefaultServiceIds(item),
        };
    } else {
        // Mode Baru: Default ceklis Pemeriksaan Kesehatan & E-ICV + vaksinasi yang dipilih pasien
        formBilling.value = {
            kode_billing: '',
            catatan: '',
            selectedServiceIds: getDefaultServiceIds(item),
        };
    }

    isBillingModalOpen.value = true;
};

// Fungsi untuk menentukan default ceklis jenis pelayanan di modal billing
// Menyesuaikan dari yang sudah disimpan di pemeriksaan kesehatan
// Aturan fallback ICV:
// - yellow fever -> buku icv
// - yang lainnya -> e-icv
// - yang lainnya & ada yellow fever -> buku icv & e-icv
const getDefaultServiceIds = (pendaftaran) => {
    const pendaftarServices = pendaftaran?.pelayanan || [];

    // Ambil seluruh id_jenis_pelayanan yang tersimpan di pendaftaran
    const savedJpIds = pendaftarServices
        .map((pel) => pel.jenis_pelayanan_unit_kerja?.id_jenis_pelayanan)
        .filter((id) => id !== null && id !== undefined && id > 0);

    // Cek apakah pendaftaran ini sudah memiliki layanan non-vaksin (seperti pemeriksaan kesehatan atau sertifikat/icv)
    // yang berarti sudah disesuaikan dan disimpan melalui modal Pemeriksaan Kesehatan
    const hasExaminationServices = pendaftarServices.some((pel) => {
        const jp = pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan;
        const cat = (jp?.kategori || '').toLowerCase();
        const name = (jp?.nama_pelayanan || '').toLowerCase();
        return cat === 'umum' || cat === 'sertifikat' || name.includes('pemeriksaan') || name.includes('icv');
    });

    if (hasExaminationServices && savedJpIds.length > 0) {
        // Menyesuaikan dari yang sudah disimpan di pemeriksaan kesehatan
        return [...new Set(savedJpIds)];
    }

    // Jika belum tersimpan di pemeriksaan kesehatan (fallback aturan ICV)
    const ids = [];

    // 1. Selalu sertakan Pemeriksaan Kesehatan
    const pemeriksaanJp = props.jenisPelayananList.find((jp) => {
        const name = (jp.nama_pelayanan || '').toLowerCase();
        const cat = (jp.kategori || '').toLowerCase();
        return cat === 'umum' || name.includes('pemeriksaan kesehatan');
    });
    if (pemeriksaanJp) {
        ids.push(pemeriksaanJp.id_jenis_pelayanan);
    }

    // 2. Masukkan semua vaksin yang ada di pendaftaran
    let hasYellowFever = false;
    let hasOtherVaccines = false;

    pendaftarServices.forEach((pel) => {
        const jp = pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan;
        const jpId = pel.jenis_pelayanan_unit_kerja?.id_jenis_pelayanan;
        const name = (jp?.nama_pelayanan || '').toLowerCase();
        const cat = (jp?.kategori || '').toLowerCase();

        if (jpId && !ids.includes(jpId)) {
            ids.push(jpId);
        }

        if (name.includes('yellow fever') || jpId === 6) {
            hasYellowFever = true;
        } else if (cat === 'vaksinasi' || name.includes('meningitis') || name.includes('polio') || name.includes('influenza')) {
            hasOtherVaccines = true;
        }
    });

    // 3. Aturan ICV:
    // yellow fever -> buku icv
    // yang lainnya -> e-icv
    // yang lainnya & ada yellow fever -> buku icv & e-icv
    const bukuIcvJp = props.jenisPelayananList.find((jp) => {
        const name = (jp.nama_pelayanan || '').toLowerCase();
        return name.includes('buku icv') || jp.id_jenis_pelayanan === 8;
    });

    const eIcvJp = props.jenisPelayananList.find((jp) => {
        const name = (jp.nama_pelayanan || '').toLowerCase();
        return (name.includes('e-icv') || name === 'icv') || jp.id_jenis_pelayanan === 4;
    });

    if (hasYellowFever && hasOtherVaccines) {
        if (bukuIcvJp && !ids.includes(bukuIcvJp.id_jenis_pelayanan)) ids.push(bukuIcvJp.id_jenis_pelayanan);
        if (eIcvJp && !ids.includes(eIcvJp.id_jenis_pelayanan)) ids.push(eIcvJp.id_jenis_pelayanan);
    } else if (hasYellowFever) {
        if (bukuIcvJp && !ids.includes(bukuIcvJp.id_jenis_pelayanan)) ids.push(bukuIcvJp.id_jenis_pelayanan);
    } else if (hasOtherVaccines) {
        if (eIcvJp && !ids.includes(eIcvJp.id_jenis_pelayanan)) ids.push(eIcvJp.id_jenis_pelayanan);
    } else {
        if (eIcvJp && !ids.includes(eIcvJp.id_jenis_pelayanan)) ids.push(eIcvJp.id_jenis_pelayanan);
    }

    return ids;
};

// Reset pilihan pelayanan ke hasil pemeriksaan kesehatan
const resetToPemeriksaanServices = () => {
    if (activePendaftaran.value) {
        formBilling.value.selectedServiceIds = getDefaultServiceIds(activePendaftaran.value);
    }
};

const closeBillingModal = () => {
    if (isSubmittingBilling.value) return;
    isBillingModalOpen.value = false;
    activePendaftaran.value = null;
    formErrors.value = {};
};

// Toggle checklist pelayanan
const toggleService = (id) => {
    const index = formBilling.value.selectedServiceIds.indexOf(id);
    if (index === -1) {
        formBilling.value.selectedServiceIds.push(id);
    } else {
        formBilling.value.selectedServiceIds.splice(index, 1);
    }
    calculateTotalBiaya();
    searchPelayananQuery.value = ''; // Reset pencarian setelah memilih
};

// Computed: Filtered list based on search query
const filteredUnitPelayanan = computed(() => {
    const q = (searchPelayananQuery.value || '').trim().toLowerCase();
    if (!q) return availableJenisPelayananList.value;
    return availableJenisPelayananList.value.filter((p) => {
        const name = (p.nama_pelayanan || '').toLowerCase();
        const cat = (p.kategori || '').toLowerCase();
        return name.includes(q) || cat.includes(q);
    });
});

const filteredPelayananUmum = computed(() => {
    return filteredUnitPelayanan.value.filter((p) => p.kategori === 'Umum');
});

const filteredPelayananVaksinasi = computed(() => {
    return filteredUnitPelayanan.value.filter((p) => p.kategori === 'Vaksinasi');
});

const filteredPelayananSertifikat = computed(() => {
    return filteredUnitPelayanan.value.filter((p) => p.kategori === 'Sertifikat');
});

// Daftar object pelayanan yang sedang dipilih
const selectedServicesList = computed(() => {
    const ids = formBilling.value.selectedServiceIds || [];
    return availableJenisPelayananList.value.filter((p) => ids.includes(p.id_jenis_pelayanan));
});

const removePelayanan = (id_jenis_pelayanan) => {
    const index = formBilling.value.selectedServiceIds.indexOf(id_jenis_pelayanan);
    if (index !== -1) {
        formBilling.value.selectedServiceIds.splice(index, 1);
        calculateTotalBiaya();
    }
};

// Daftar jenis pelayanan yang hanya tersedia (is_tersedia = 1) untuk pendaftaran aktif
const availableJenisPelayananList = computed(() => {
    const pendaftaran = activePendaftaran.value;
    const ukId = Number(pendaftaran?.id_unit_kerja || selectedUnitKerjaId.value || 0);

    // Ambil jenis pelayanan yang tersedia (is_tersedia = true) di unit kerja terkait
    let available = [];
    if (props.pelayananUnitKerja && props.pelayananUnitKerja.length > 0) {
        available = props.pelayananUnitKerja
            .filter((p) => (!ukId || Number(p.id_unit_kerja) === ukId) && Boolean(p.is_tersedia))
            .map((p) => p.jenis_pelayanan)
            .filter(Boolean);
    } else {
        available = [...props.jenisPelayananList];
    }

    // Pastikan jika ada layanan yang sudah tersimpan pada pendaftaran (misal dari pemeriksaan)
    // atau sudah ada pada billing yang sedang diedit, tetap dimasukkan agar tidak hilang dari checklist
    const existingIds = [
        ...formBilling.value.selectedServiceIds,
        ...(pendaftaran?.pelayanan || []).map((pel) => pel.jenis_pelayanan_unit_kerja?.id_jenis_pelayanan),
        ...((pendaftaran?.billing?.items || []).map((it) => it.id_jenis_pelayanan)),
    ].filter(Boolean);

    const allSource = props.allJenisPelayananList?.length > 0 ? props.allJenisPelayananList : props.jenisPelayananList;
    const result = [];
    const seenIds = new Set();

    for (const item of available) {
        if (!seenIds.has(item.id_jenis_pelayanan)) {
            seenIds.add(item.id_jenis_pelayanan);
            result.push(item);
        }
    }

    for (const id of existingIds) {
        if (!seenIds.has(id)) {
            const found = allSource.find((s) => s.id_jenis_pelayanan === id);
            if (found) {
                seenIds.add(id);
                result.push(found);
            }
        }
    }

    return result.sort((a, b) => {
        if (a.kategori !== b.kategori) {
            return (a.kategori || '').localeCompare(b.kategori || '');
        }
        return (a.id_jenis_pelayanan || 0) - (b.id_jenis_pelayanan || 0);
    });
});

// Hitung item terpilih & Total Pembayaran secara realtime
const selectedItemsDetail = computed(() => {
    const allSource = props.allJenisPelayananList?.length > 0 ? props.allJenisPelayananList : props.jenisPelayananList;
    return allSource
        .filter((jp) => formBilling.value.selectedServiceIds.includes(jp.id_jenis_pelayanan))
        .map((jp) => ({
            id_jenis_pelayanan: jp.id_jenis_pelayanan,
            nama_pelayanan: jp.nama_pelayanan,
            kategori: jp.kategori,
            biaya: Number(jp.biaya_pelayanan) || 0,
        }));
});

const calculatedTotalBiaya = computed(() => {
    return selectedItemsDetail.value.reduce((acc, curr) => acc + curr.biaya, 0);
});

// Submit Form Billing
const submitBilling = () => {
    if (!activePendaftaran.value) return;

    formErrors.value = {};
    const errors = {};

    if (!formBilling.value.kode_billing?.trim()) {
        errors.kode_billing = 'Kode billing wajib diisi.';
    }

    if (formBilling.value.selectedServiceIds.length === 0) {
        errors.items = 'Minimal satu jenis pelayanan wajib diceklis untuk ditagihkan.';
    }

    if (Object.keys(errors).length > 0) {
        formErrors.value = errors;
        return;
    }

    isSubmittingBilling.value = true;

    const payload = {
        kode_billing: formBilling.value.kode_billing.trim(),
        total_biaya: calculatedTotalBiaya.value,
        items: selectedItemsDetail.value,
        catatan: formBilling.value.catatan,
    };

    router.post(
        route('billing.store', activePendaftaran.value.id_pendaftaran),
        payload,
        {
            preserveScroll: true,
            onSuccess: () => {
                isBillingModalOpen.value = false;
                activePendaftaran.value = null;
                formErrors.value = {};
            },
            onError: (errs) => {
                formErrors.value = errs;
            },
            onFinish: () => {
                isSubmittingBilling.value = false;
            },
        }
    );
};

// ================= MODAL CETAK SLIP BILLING =================
const isSlipModalOpen = ref(false);
const activeSlip = ref(null);

const openSlipModal = (item) => {
    activeSlip.value = item;
    isSlipModalOpen.value = true;
};

const closeSlipModal = () => {
    isSlipModalOpen.value = false;
    activeSlip.value = null;
};

const printSlip = () => {
    window.print();
};

// Hapus Billing jika salah input
const deleteBilling = async (item) => {
    if (!item.billing) return;

    if (item.billing.status_pembayaran === 'sudah_dibayar') {
        Swal.fire({
            icon: 'warning',
            title: 'Tidak Dapat Dihapus',
            text: 'Kode billing yang sudah dibayar tidak dapat dihapus. Batalkan pembayaran terlebih dahulu di kasir.',
            confirmButtonColor: '#00B9AD',
            customClass: {
                popup: 'rounded-2xl shadow-xl',
                confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
            },
        });
        return;
    }

    const result = await Swal.fire({
        title: 'Hapus Kode Billing?',
        text: `Hapus kode billing "${item.billing.kode_billing}" untuk pengguna jasa ${item.pengguna_jasa?.nama}?`,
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

    router.delete(route('billing.destroy', item.billing.id_billing), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Pembuatan Kode Billing - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Pembuatan Kode Billing</span>
                    </h1>
                    <p class="text-xs text-slate-500">
                        Penerbitan kode billing pembayaran PNBP untuk pengguna jasa yang telah disetujui hasil pemeriksaan kesehatannya.
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">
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
                            Semua ({{ billingStatusCounts.semua }})
                        </button>
                        <button
                            @click="statusFilter = 'belum_dibuat'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'belum_dibuat'
                                    ? 'bg-amber-500 text-white shadow-2xs'
                                    : 'text-amber-700 hover:bg-amber-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'belum_dibuat' ? 'bg-amber-200' : 'bg-amber-400'"></span>
                            Belum Dibuat ({{ billingStatusCounts.belum_dibuat }})
                        </button>
                        <button
                            @click="statusFilter = 'sudah_dibuat'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'sudah_dibuat'
                                    ? 'bg-emerald-600 text-white shadow-2xs'
                                    : 'text-emerald-700 hover:bg-emerald-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'sudah_dibuat' ? 'bg-emerald-200' : 'bg-emerald-400'"></span>
                            Sudah Dibuat ({{ billingStatusCounts.sudah_dibuat }})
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
                <!-- Total Pasien Disetujui -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pasien Disetujui</span>
                        <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-slate-800 mt-2">
                        {{ stats.total_disetujui }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">Lolos pemeriksaan medis</span>
                </div>

                <!-- Belum Dibuat Billing -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Belum Dibuat</span>
                        <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-amber-700 mt-2">
                        {{ stats.belum_billing }}
                    </div>
                    <span class="text-[11px] text-amber-600 font-medium mt-0.5 block">Menunggu kode billing</span>
                </div>

                <!-- Sudah Ada Billing -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-sky-700 uppercase tracking-wider">Sudah Dibuat</span>
                        <span class="w-8 h-8 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-sky-800 mt-2">
                        {{ stats.sudah_billing }}
                    </div>
                    <span class="text-[11px] text-sky-600 font-medium mt-0.5 block">Kode billing diterbitkan</span>
                </div>

                <!-- Total Nominal Tagihan -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-teal-700 uppercase tracking-wider">Total Nominal</span>
                        <span class="w-8 h-8 rounded-xl bg-[#00B9AD]/15 text-[#008a82] flex items-center justify-center font-bold text-xs font-mono">
                            Rp
                        </span>
                    </div>
                    <div class="text-lg sm:text-xl font-black text-slate-800 mt-2 truncate">
                        {{ formatRupiah(stats.total_nominal) }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">Estimasi PNBP hari ini</span>
                </div>
            </div>

            <!-- Tabel Pengguna Jasa Disetujui & Pembuatan Billing -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            Daftar Pasien Disetujui & Kode Billing
                        </h3>
                        <span class="text-xs text-slate-400">({{ filteredList.length }} data)</span>
                    </div>

                    <span class="text-xs text-slate-500 font-medium">
                        Unit: <strong>{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</strong> &bull; {{ formatTanggalIndo(currentDateFilter) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-4 text-center w-12">No</th>
                                <th class="py-3 px-4 w-28">No. Antrian</th>
                                <th class="py-3 px-4 min-w-[200px]">Pengguna Jasa</th>
                                <th class="py-3 px-4 min-w-[150px]">Layanan</th>
                                <th class="py-3 px-4 min-w-[130px]">Negara Tujuan</th>
                                <th class="py-3 px-4 w-44">Kode Billing SIMPONI</th>
                                <th class="py-3 px-4 w-36">Total Biaya</th>
                                <th class="py-3 px-4 text-center w-36">Status Pembayaran</th>
                                <th class="py-3 px-4 text-center w-40">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Empty State -->
                            <tr v-if="filteredList.length === 0">
                                <td colspan="9" class="text-center py-12 text-slate-400">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="font-semibold text-sm text-slate-500">
                                        Tidak ada data pengguna jasa yang berstatus disetujui pada tanggal ini.
                                    </p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Pastikan pengguna jasa telah selesai diperiksa di meja Pemeriksaan Kesehatan dan keputusannya "Disetujui".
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
                                    <div v-else class="text-xs text-slate-400 italic">
                                        Belum dibuat
                                    </div>
                                </td>

                                <!-- Total Biaya -->
                                <td class="py-3.5 px-4">
                                    <div v-if="item.billing">
                                        <div class="font-extrabold text-xs text-slate-900 font-mono">
                                            {{ formatRupiah(item.billing.total_biaya) }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            {{ item.billing.items?.length || 0 }} item tagihan
                                        </div>
                                    </div>
                                    <span v-else class="text-xs text-slate-400 italic">-</span>
                                </td>

                                <!-- Status Pembayaran -->
                                <td class="py-3.5 px-4 text-center">
                                    <div v-if="item.billing">
                                        <span
                                            v-if="item.billing.status_pembayaran === 'sudah_dibayar'"
                                            class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"
                                        >
                                            Lunas
                                        </span>
                                        <span
                                            v-else-if="item.billing.status_pembayaran === 'pengembalian_dana'"
                                            class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200"
                                        >
                                            Pengembalian
                                        </span>
                                        <span
                                            v-else
                                            class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                        >
                                            Belum Bayar
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-slate-400 italic">-</span>
                                </td>

                                <!-- Aksi Billing -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        <!-- Tombol Buat Kode Billing (Jika Belum Ada) -->
                                        <button
                                            v-if="!item.billing"
                                            @click="openBillingModal(item)"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-2xs transition"
                                            title="Buat kode billing untuk pembayaran pengguna jasa"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                            </svg>
                                            <span>Buat Billing</span>
                                        </button>

                                        <!-- Tombol Aksi Jika Sudah Ada Billing -->
                                        <template v-else>
                                            <!-- Jika Sudah Dibayar: Terkunci (Tidak Bisa Edit / Hapus) -->
                                            <template v-if="item.billing.status_pembayaran === 'sudah_dibayar'">
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-semibold text-slate-500 bg-slate-100 border border-slate-200 cursor-not-allowed select-none"
                                                    title="Sudah dibayar (Lunas). Pembayaran harus dibatalkan terlebih dahulu di kasir untuk mengubah billing."
                                                >
                                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                    </svg>
                                                    <span>Terkunci</span>
                                                </span>
                                            </template>

                                            <!-- Jika Belum Dibayar: Masih Bisa Edit & Hapus Billing -->
                                            <template v-else>
                                                <!-- Tombol Edit Billing -->
                                                <button
                                                    @click="openBillingModal(item)"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 shadow-2xs transition"
                                                    title="Edit Kode Billing / Ubah Layanan yang Ditagihkan"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                    <span>Edit</span>
                                                </button>

                                                <!-- Tombol Hapus Billing jika salah -->
                                                <button
                                                    @click="deleteBilling(item)"
                                                    class="p-1.5 rounded-xl text-slate-400 hover:text-red-600 hover:bg-red-50 transition"
                                                    title="Hapus Billing"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </template>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================= MODAL PEMBUATAN / EDIT KODE BILLING ================= -->
        <div
            v-if="isBillingModalOpen && activePendaftaran"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click.self="closeBillingModal"
        >
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-teal-50 via-sky-50 to-white">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#00B9AD] text-white flex items-center justify-center font-bold shadow-sm shadow-[#00B9AD]/30">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-extrabold text-slate-800">
                                {{ activePendaftaran.billing ? 'Edit Kode Billing' : 'Pembuatan Kode Billing Baru' }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                Pasien: <strong class="text-slate-700">{{ activePendaftaran.pengguna_jasa?.nama }}</strong>
                            </p>
                        </div>
                    </div>
                    <button @click="closeBillingModal" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-200 transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body: Scrollable -->
                <div class="p-6 overflow-y-auto space-y-5 text-xs text-slate-700">
                    <!-- Ringkasan Pasien -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">No. Antrian</span>
                            <span class="font-mono font-bold text-sm text-[#008a82]">
                                {{ activePendaftaran.antrian?.no_antrian || '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">No. Paspor / NIK</span>
                            <span class="font-mono font-bold text-slate-800">
                                {{ activePendaftaran.pengguna_jasa?.no_passport || '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Negara Tujuan</span>
                            <span class="font-bold text-slate-800">
                                {{ activePendaftaran.pengguna_jasa?.negara_tujuan || '-' }}
                            </span>
                        </div>
                    </div>

                    <!-- Input 1: Kode Billing -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-800">
                            Nomor Kode Billing <span class="text-rose-500 font-bold">*</span>
                        </label>
                        <div class="relative">
                            <input
                                v-model="formBilling.kode_billing"
                                type="text"
                                placeholder="Masukkan nomor kode billing (contoh: 8202611090001)..."
                                class="w-full rounded-xl py-2 pl-3 pr-10 text-sm font-mono font-bold text-slate-900 border transition"
                                :class="formErrors.kode_billing ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-1 focus:ring-rose-500' : 'border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]'"
                                @input="delete formErrors.kode_billing"
                            />
                            <span class="absolute right-3 top-2.5 text-slate-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                </svg>
                            </span>
                        </div>
                        <p v-if="formErrors.kode_billing" class="text-[11px] text-rose-600 font-semibold mt-1">
                            {{ formErrors.kode_billing }}
                        </p>
                        <p class="text-[11px] text-slate-500">
                            Masukkan kode billing PNBP resmi (SIMPONI / MPN) yang akan dibayarkan oleh pengguna jasa.
                        </p>
                    </div>

                    <!-- Input 2: Checklist Jenis Pelayanan yang Ditagihkan -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-800">
                                    Item Pelayanan yang Ditagihkan <span class="text-rose-500 font-bold">*</span>
                                </label>
                                <p class="text-[11px] text-slate-500">
                                    Centang atau uncentang jenis pelayanan.
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="resetToPemeriksaanServices"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-[#008a82] bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg transition"
                                    title="Sesuaikan kembali dengan jenis pelayanan yang disimpan di pemeriksaan kesehatan"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Sesuaikan dari Pemeriksaan</span>
                                </button>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                    {{ formBilling.selectedServiceIds.length }} item dipilih
                                </span>
                            </div>
                        </div>

                        <p v-if="formErrors.items" class="text-[11px] text-rose-600 font-semibold">
                            {{ formErrors.items }}
                        </p>

                        <!-- List Checklist (Grouped like Pemeriksaan) -->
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
                                    :key="srv.id_jenis_pelayanan"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200 shadow-2xs shrink-0 select-none hover:bg-slate-200/70 transition"
                                >
                                    <span>{{ srv.nama_pelayanan }}</span>
                                    <span class="text-[10px] text-slate-500 font-mono">({{ formatRupiah(srv.biaya_pelayanan) }})</span>
                                    <button
                                        type="button"
                                        @click.stop="removePelayanan(srv.id_jenis_pelayanan)"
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
                                    :placeholder="formBilling.selectedServiceIds.length === 0 ? 'Klik untuk memilih atau ketik nama pelayanan...' : 'Ketik untuk mencari...'"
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
                                    v-if="filteredUnitPelayanan.length === 0"
                                    class="p-3 text-center text-xs text-slate-400 italic"
                                >
                                    Tidak ada pelayanan yang cocok.
                                </div>

                                <template v-else>
                                    <!-- Kelompok Layanan Umum -->
                                    <div v-if="filteredPelayananUmum.length > 0" class="py-1">
                                        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                            📋 Layanan Umum
                                        </div>
                                        <div
                                            v-for="service in filteredPelayananUmum"
                                            :key="service.id_jenis_pelayanan"
                                            @click="toggleService(service.id_jenis_pelayanan)"
                                            class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                            :class="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                        >
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-4 h-4 rounded border flex items-center justify-center transition shrink-0"
                                                    :class="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                >
                                                    <svg v-if="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </div>
                                                <span>{{ service.nama_pelayanan }}</span>
                                            </div>
                                            <span class="text-[11px] font-semibold text-[#008a82] font-mono">
                                                {{ formatRupiah(service.biaya_pelayanan) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Kelompok Layanan Vaksinasi -->
                                    <div v-if="filteredPelayananVaksinasi.length > 0" class="py-1">
                                        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                            💉 Layanan Vaksinasi
                                        </div>
                                        <div
                                            v-for="service in filteredPelayananVaksinasi"
                                            :key="service.id_jenis_pelayanan"
                                            @click="toggleService(service.id_jenis_pelayanan)"
                                            class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                            :class="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                        >
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-4 h-4 rounded border flex items-center justify-center transition shrink-0"
                                                    :class="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                >
                                                    <svg v-if="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </div>
                                                <span>{{ service.nama_pelayanan }}</span>
                                            </div>
                                            <span class="text-[11px] font-semibold text-[#008a82] font-mono">
                                                {{ formatRupiah(service.biaya_pelayanan) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Kelompok Sertifikat / Dokumen ICV -->
                                    <div v-if="filteredPelayananSertifikat.length > 0" class="py-1">
                                        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                            📑 Sertifikat & Dokumen ICV
                                        </div>
                                        <div
                                            v-for="service in filteredPelayananSertifikat"
                                            :key="service.id_jenis_pelayanan"
                                            @click="toggleService(service.id_jenis_pelayanan)"
                                            class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                            :class="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                        >
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-4 h-4 rounded border flex items-center justify-center transition shrink-0"
                                                    :class="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                >
                                                    <svg v-if="formBilling.selectedServiceIds.includes(service.id_jenis_pelayanan)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </div>
                                                <span>{{ service.nama_pelayanan }}</span>
                                            </div>
                                            <span class="text-[11px] font-semibold text-[#008a82] font-mono">
                                                {{ formatRupiah(service.biaya_pelayanan) }}
                                            </span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Realtime Total Pembayaran Highlight Box -->
                    <div class="p-4 rounded-2xl bg-gradient-to-r from-emerald-500/10 via-[#00B9AD]/15 to-teal-50 border border-[#00B9AD]/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-[12px] font-bold text-[#008a82] uppercase tracking-wider block">
                                Total Pembayaran PNBP:
                            </span>
                        </div>
                        <div class="sm:text-right">
                            <span class="text-2xl sm:text-3xl font-black font-mono text-[#008a82] tracking-tight">
                                {{ formatRupiah(calculatedTotalBiaya) }}
                            </span>
                        </div>
                    </div>

                    <!-- Input 3: Catatan (Opsional) -->
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-800">
                            Catatan / Keterangan Tagihan <span class="text-slate-400 font-normal">(opsional)</span>
                        </label>
                        <textarea
                            v-model="formBilling.catatan"
                            rows="2"
                            placeholder="Catatan tambahan untuk transaksi billing ini..."
                            class="w-full rounded-xl border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        ></textarea>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-3 shrink-0">
                    <button
                        type="button"
                        @click="closeBillingModal"
                        :disabled="isSubmittingBilling"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 transition"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        @click="submitBilling"
                        :disabled="isSubmittingBilling"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-md shadow-[#00B9AD]/30 transition flex items-center gap-2 disabled:opacity-50"
                    >
                        <svg v-if="!isSubmittingBilling" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ isSubmittingBilling ? 'Menyimpan...' : 'Simpan Kode Billing' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

