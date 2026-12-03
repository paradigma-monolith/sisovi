<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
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
    antrianList: {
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
            total: 0,
            menunggu: 0,
            dipanggil: 0,
            sedang_dilayani: 0,
            selesai: 0,
        }),
    },
    namaPetugasLogin: {
        type: String,
        default: 'Petugas',
    },
});

// Filter State
const currentDateFilter = ref(props.tanggal);
const selectedUnitKerjaId = ref(props.selectedUnitKerja?.id || props.selectedUnitKerja?.id_unit_kerja || (props.allUnitKerja[0]?.id ?? props.allUnitKerja[0]?.id_unit_kerja ?? ''));
const searchQuery = ref('');
const statusFilter = ref('semua');

// Hitung jumlah masing-masing status pelayanan pemeriksaan
const statusCounts = computed(() => {
    const list = props.antrianList || [];
    return {
        semua: list.length,
        menunggu: list.filter((a) => (a.status || '').toLowerCase() === 'menunggu').length,
        dipanggil: list.filter((a) => (a.status || '').toLowerCase() === 'dipanggil').length,
        sedang_dilayani: list.filter((a) => (a.status || '').toLowerCase().includes('dilayani')).length,
        selesai: list.filter((a) => (a.status || '').toLowerCase() === 'selesai').length,
    };
});

// Helper pengurutan data tabel pemeriksaan kesehatan:
// 1. Pertama: Belum ada dilayani_oleh (belum ada petugas yang menangani)
// 2. Kedua: Belum diperiksa (sudah ada dilayani_oleh / sedang dilayani tapi belum selesai pemeriksaan)
// 3. Ketiga: Yang sudah selesai dilayani
const getPemeriksaanRank = (item) => {
    const isSelesai =
        (item.status || '').toLowerCase() === 'selesai' ||
        Boolean(item.pendaftaran?.pemeriksaan_kesehatan?.hasil_pemeriksaan);
    if (isSelesai) {
        return 3; // Ketiga: yang sudah selesai dilayani
    }

    const dilayaniEmpty = !item.dilayani_oleh || String(item.dilayani_oleh).trim() === '';
    if (dilayaniEmpty) {
        return 1; // Pertama: belum ada dilayani_oleh
    }

    return 2; // Kedua: belum diperiksa (sudah ada dilayani_oleh tapi belum selesai)
};

// Filter Antrian berdasarkan pencarian dan status serta diurutkan:
// 1. Belum ada dilayani_oleh (diurutkan no_antrian)
// 2. Belum diperiksa (diurutkan no_antrian)
// 3. Sudah selesai dilayani (diurutkan no_antrian)
const filteredAntrian = computed(() => {
    return props.antrianList
        .filter((item) => {
            // Filter status
            if (statusFilter.value !== 'semua') {
                const st = (item.status || '').toLowerCase();
                if (statusFilter.value === 'menunggu' && st !== 'menunggu') return false;
                if (statusFilter.value === 'dipanggil' && st !== 'dipanggil') return false;
                if (statusFilter.value === 'sedang_dilayani' && !st.includes('dilayani')) return false;
                if (statusFilter.value === 'selesai' && st !== 'selesai') return false;
            }

            // Filter query
            if (!searchQuery.value) return true;
            const q = searchQuery.value.toLowerCase();
            const no = item.no_antrian?.toLowerCase() || '';
            const reg = item.id_pendaftaran ? String(item.id_pendaftaran) : '';
            const regFormatted = `#reg-${reg.padStart(6, '0')}`.toLowerCase();
            const nama = item.pendaftaran?.pengguna_jasa?.nama?.toLowerCase() || '';
            const paspor = item.pendaftaran?.pengguna_jasa?.no_passport?.toLowerCase() || '';
            const loket = item.loket?.toLowerCase() || '';
            const dilayani = item.dilayani_oleh?.toLowerCase() || '';
            const status = item.status?.toLowerCase() || '';
            return (
                no.includes(q) ||
                reg.includes(q) ||
                regFormatted.includes(q) ||
                nama.includes(q) ||
                paspor.includes(q) ||
                loket.includes(q) ||
                dilayani.includes(q) ||
                status.includes(q)
            );
        })
        .sort((a, b) => {
            const rankA = getPemeriksaanRank(a);
            const rankB = getPemeriksaanRank(b);
            if (rankA !== rankB) {
                return rankA - rankB;
            }
            return (a.no_antrian || '').localeCompare(b.no_antrian || '', undefined, { numeric: true });
        });
});

// Format Tanggal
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

// Ganti Tanggal
const onDateChange = () => {
    router.get(
        route('pemeriksaan.index'),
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

// 1. Tombol Pemanggilan (Hanya insert ke tabel panggilan saja, tanpa TTS)
const panggilAntrian = (item) => {
    router.post(
        route('pemeriksaan.panggil', item.id_antrian),
        {},
        { preserveScroll: true }
    );
};

// 2. Tombol Layani (Saat diklik tampilkan nama petugas di status dan loket)
const layaniAntrian = (item) => {
    router.post(
        route('pemeriksaan.layani', item.id_antrian),
        {},
        { preserveScroll: true }
    );
};

// Helper format mata uang Rupiah
const formatRupiah = (val) => {
    if (!val) return 'Rp 0';
    return 'Rp ' + Number(val).toLocaleString('id-ID');
};

// State Modal Pemeriksaan Kesehatan & Konfirmasi Ulang Screening
const isPemeriksaanModalOpen = ref(false);
const activeAntrian = ref(null);
const isSubmittingPemeriksaan = ref(false);
const modalBodyRef = ref(null);
const formErrors = ref({});

const formPemeriksaan = ref({
    sistol: '',
    diastol: '',
    suhu: '',
    heartrate: '',
    catatan_petugas: '',
    hasil_pemeriksaan: '',
    pelayanan_ids: [],
    screening_details: [],
});

// Dropdown State untuk Multiple Search Selection
const isPelayananDropdownOpen = ref(false);
const searchPelayananQuery = ref('');
const pelayananDropdownRef = ref(null);
const searchPelayananInputRef = ref(null);

// Click outside handler untuk menutup dropdown
const handleClickOutsidePelayanan = (e) => {
    if (pelayananDropdownRef.value && !pelayananDropdownRef.value.contains(e.target)) {
        isPelayananDropdownOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutsidePelayanan);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutsidePelayanan);
});

const focusPelayananSearch = () => {
    isPelayananDropdownOpen.value = true;
    nextTick(() => {
        searchPelayananInputRef.value?.focus();
    });
};

const onSearchBackspace = () => {
    if (searchPelayananQuery.value === '' && formPemeriksaan.value.pelayanan_ids.length > 0) {
        formPemeriksaan.value.pelayanan_ids.pop();
    }
};

// Toggle pilihan pelayanan satu per satu saat diklik di dropdown
const togglePelayananSelection = (id) => {
    const list = [...formPemeriksaan.value.pelayanan_ids];
    const idx = list.indexOf(id);
    if (idx > -1) {
        list.splice(idx, 1);
    } else {
        list.push(id);
    }
    formPemeriksaan.value.pelayanan_ids = list;
    searchPelayananQuery.value = '';
    if (formErrors.value.pelayanan_ids) {
        delete formErrors.value.pelayanan_ids;
    }
    nextTick(() => {
        searchPelayananInputRef.value?.focus();
    });
};

// Daftar jenis pelayanan yang tersedia pada unit kerja pasien aktif
const unitPelayananList = computed(() => {
    if (!activeAntrian.value?.pendaftaran?.id_unit_kerja) return props.pelayananUnitKerja;
    const ukId = Number(activeAntrian.value.pendaftaran.id_unit_kerja);
    const list = props.pelayananUnitKerja.filter((p) => Number(p.id_unit_kerja) === ukId);
    return list.length > 0 ? list : props.pelayananUnitKerja;
});

// Filtered list berdasarkan search query
const filteredUnitPelayanan = computed(() => {
    const q = (searchPelayananQuery.value || '').trim().toLowerCase();
    if (!q) return unitPelayananList.value;
    return unitPelayananList.value.filter((p) => {
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        return name.includes(q) || cat.includes(q);
    });
});

// Pengelompokan jenis pelayanan berdasarkan kategori (dengan filter pencarian)
const filteredPelayananUmum = computed(() => {
    return filteredUnitPelayanan.value.filter((p) => {
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return cat === 'umum' || name.includes('pemeriksaan');
    });
});

const filteredPelayananVaksinasi = computed(() => {
    return filteredUnitPelayanan.value.filter((p) => {
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return cat === 'vaksinasi' && !name.includes('icv') && !name.includes('pemeriksaan');
    });
});

const filteredPelayananSertifikat = computed(() => {
    return filteredUnitPelayanan.value.filter((p) => {
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return cat === 'sertifikat' || name.includes('icv');
    });
});

// Daftar object pelayanan yang sedang dipilih
const selectedServicesList = computed(() => {
    const ids = formPemeriksaan.value.pelayanan_ids || [];
    return unitPelayananList.value.filter((p) => ids.includes(p.id_jenis_pelayanan_unit_kerja));
});

// Total biaya pelayanan terpilih
const selectedServicesTotalBiaya = computed(() => {
    return selectedServicesList.value.reduce((acc, curr) => {
        return acc + (Number(curr.jenis_pelayanan?.biaya_pelayanan) || 0);
    }, 0);
});

// Hapus layanan dari pilihan
const removePelayanan = (id) => {
    formPemeriksaan.value.pelayanan_ids = formPemeriksaan.value.pelayanan_ids.filter((item) => item !== id);
};

// Hitung default pilihan pelayanan sesuai aturan ICV:
// - Pemeriksaan Kesehatan selalu ada
// - Vaksinasi yang didaftarkan pengguna jasa
// - Aturan ICV:
//   * yellow fever -> buku icv
//   * yang lainnya -> e-icv
//   * yang lainnya & ada yellow fever -> buku icv & e-icv
const calculateDefaultPelayananIds = (item) => {
    const ukId = Number(item?.pendaftaran?.id_unit_kerja || 0);
    const availableServices = props.pelayananUnitKerja.filter((p) => !ukId || Number(p.id_unit_kerja) === ukId);

    const findUnitPelayanan = (predicate) => availableServices.find(predicate);

    // 1. Pemeriksaan Kesehatan
    const pemeriksaanSrv = findUnitPelayanan((p) => {
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return cat === 'umum' || name.includes('pemeriksaan kesehatan');
    });

    // 2. Vaksinasi dari pendaftaran
    const pendaftarPelayanan = item?.pendaftaran?.pelayanan || [];
    const registeredVaccineUnitIds = [];
    let hasYellowFever = false;
    let hasOtherVaccines = false;

    pendaftarPelayanan.forEach((pel) => {
        const unitService = availableServices.find((s) => Number(s.id_jenis_pelayanan_unit_kerja) === Number(pel.id_jenis_pelayanan_unit_kerja))
            || pel.jenis_pelayanan_unit_kerja;
        const jp = unitService?.jenis_pelayanan;
        const jpName = (jp?.nama_pelayanan || '').toLowerCase();
        const jpKategori = (jp?.kategori || '').toLowerCase();
        const jpId = Number(jp?.id_jenis_pelayanan || 0);

        if (jpKategori === 'vaksinasi' || jpName.includes('vaksin') || jpName.includes('meningitis') || jpName.includes('yellow') || jpName.includes('polio') || jpName.includes('influenza')) {
            if (pel.id_jenis_pelayanan_unit_kerja) {
                registeredVaccineUnitIds.push(Number(pel.id_jenis_pelayanan_unit_kerja));
            }
            if (jpName.includes('yellow fever') || jpId === 6) {
                hasYellowFever = true;
            } else {
                hasOtherVaccines = true;
            }
        }
    });

    // 3. Sertifikat ICV
    const bukuIcvSrv = findUnitPelayanan((p) => {
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return name.includes('buku icv') || Number(p.jenis_pelayanan?.id_jenis_pelayanan) === 8;
    });

    const eIcvSrv = findUnitPelayanan((p) => {
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return (name.includes('e-icv') || name === 'icv') || Number(p.jenis_pelayanan?.id_jenis_pelayanan) === 4;
    });

    const selected = [];
    if (pemeriksaanSrv) {
        selected.push(pemeriksaanSrv.id_jenis_pelayanan_unit_kerja);
    }
    registeredVaccineUnitIds.forEach((vId) => {
        if (!selected.includes(vId)) {
            selected.push(vId);
        }
    });

    // Aturan ICV
    if (hasYellowFever && hasOtherVaccines) {
        if (bukuIcvSrv && !selected.includes(bukuIcvSrv.id_jenis_pelayanan_unit_kerja)) selected.push(bukuIcvSrv.id_jenis_pelayanan_unit_kerja);
        if (eIcvSrv && !selected.includes(eIcvSrv.id_jenis_pelayanan_unit_kerja)) selected.push(eIcvSrv.id_jenis_pelayanan_unit_kerja);
    } else if (hasYellowFever) {
        if (bukuIcvSrv && !selected.includes(bukuIcvSrv.id_jenis_pelayanan_unit_kerja)) selected.push(bukuIcvSrv.id_jenis_pelayanan_unit_kerja);
    } else if (hasOtherVaccines) {
        if (eIcvSrv && !selected.includes(eIcvSrv.id_jenis_pelayanan_unit_kerja)) selected.push(eIcvSrv.id_jenis_pelayanan_unit_kerja);
    } else {
        if (eIcvSrv && !selected.includes(eIcvSrv.id_jenis_pelayanan_unit_kerja)) selected.push(eIcvSrv.id_jenis_pelayanan_unit_kerja);
    }

    return selected;
};

// Terapkan aturan ICV pada vaksin yang sedang dipilih petugas di form
const applyIcvRuleToCurrentSelection = () => {
    const list = unitPelayananList.value;
    const currentIds = formPemeriksaan.value.pelayanan_ids || [];

    const pemeriksaanSrv = list.find((p) => {
        const cat = (p.jenis_pelayanan?.kategori || '').toLowerCase();
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return cat === 'umum' || name.includes('pemeriksaan kesehatan');
    });

    const bukuIcvSrv = list.find((p) => {
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return name.includes('buku icv') || Number(p.jenis_pelayanan?.id_jenis_pelayanan) === 8;
    });

    const eIcvSrv = list.find((p) => {
        const name = (p.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
        return (name.includes('e-icv') || name === 'icv') || Number(p.jenis_pelayanan?.id_jenis_pelayanan) === 4;
    });

    let hasYellowFever = false;
    let hasOtherVaccines = false;

    currentIds.forEach((id) => {
        const srv = list.find((p) => p.id_jenis_pelayanan_unit_kerja === id);
        if (srv) {
            const cat = (srv.jenis_pelayanan?.kategori || '').toLowerCase();
            const name = (srv.jenis_pelayanan?.nama_pelayanan || '').toLowerCase();
            const jpId = Number(srv.jenis_pelayanan?.id_jenis_pelayanan || 0);

            if (cat === 'vaksinasi' || name.includes('meningitis') || name.includes('yellow') || name.includes('polio') || name.includes('influenza')) {
                if (name.includes('yellow fever') || jpId === 6) {
                    hasYellowFever = true;
                } else {
                    hasOtherVaccines = true;
                }
            }
        }
    });

    const icvIdsToRemove = [bukuIcvSrv?.id_jenis_pelayanan_unit_kerja, eIcvSrv?.id_jenis_pelayanan_unit_kerja].filter(Boolean);
    const updatedIds = currentIds.filter((id) => !icvIdsToRemove.includes(id));

    if (pemeriksaanSrv && !updatedIds.includes(pemeriksaanSrv.id_jenis_pelayanan_unit_kerja)) {
        updatedIds.unshift(pemeriksaanSrv.id_jenis_pelayanan_unit_kerja);
    }

    if (hasYellowFever && hasOtherVaccines) {
        if (bukuIcvSrv && !updatedIds.includes(bukuIcvSrv.id_jenis_pelayanan_unit_kerja)) updatedIds.push(bukuIcvSrv.id_jenis_pelayanan_unit_kerja);
        if (eIcvSrv && !updatedIds.includes(eIcvSrv.id_jenis_pelayanan_unit_kerja)) updatedIds.push(eIcvSrv.id_jenis_pelayanan_unit_kerja);
    } else if (hasYellowFever) {
        if (bukuIcvSrv && !updatedIds.includes(bukuIcvSrv.id_jenis_pelayanan_unit_kerja)) updatedIds.push(bukuIcvSrv.id_jenis_pelayanan_unit_kerja);
    } else if (hasOtherVaccines) {
        if (eIcvSrv && !updatedIds.includes(eIcvSrv.id_jenis_pelayanan_unit_kerja)) updatedIds.push(eIcvSrv.id_jenis_pelayanan_unit_kerja);
    } else {
        if (eIcvSrv && !updatedIds.includes(eIcvSrv.id_jenis_pelayanan_unit_kerja)) updatedIds.push(eIcvSrv.id_jenis_pelayanan_unit_kerja);
    }

    formPemeriksaan.value.pelayanan_ids = updatedIds;
};

const openPemeriksaanModal = (item) => {
    activeAntrian.value = item;
    formErrors.value = {};
    const pk = item.pendaftaran?.pemeriksaan_kesehatan;

    const details = item.pendaftaran?.screening_kesehatan?.details || [];
    const mappedDetails = details.map((d) => ({
        id_screening_kesehatan_detail: d.id_screening_kesehatan_detail,
        id_pertanyaan_screening: d.id_pertanyaan_screening,
        no_urut: d.pertanyaan_screening?.no_urut || 0,
        pertanyaan: d.pertanyaan_screening?.pertanyaan || 'Pertanyaan Screening',
        kategori: d.pertanyaan_screening?.kategori || 'Umum',
        jawaban: d.jawaban !== undefined && d.jawaban !== null ? Number(d.jawaban) : 0,
        keterangan_tambahan: d.keterangan_tambahan || '',
    })).sort((a, b) => {
        const catOrder = { umum: 1, tbc: 2, wus: 3 };
        const catA = catOrder[(a.kategori || '').toLowerCase()] || 4;
        const catB = catOrder[(b.kategori || '').toLowerCase()] || 4;
        if (catA !== catB) return catA - catB;
        return (a.no_urut || 0) - (b.no_urut || 0);
    });

    // Ambil jenis pelayanan yang tersimpan di pendaftaran
    const existingPelayanan = item.pendaftaran?.pelayanan || [];
    const existingPelayananIds = existingPelayanan
        .map((p) => Number(p.id_jenis_pelayanan_unit_kerja))
        .filter((id) => !isNaN(id) && id > 0);

    // Cek apakah sudah pernah disimpan dengan layanan pemeriksaan atau sertifikat
    const hasSavedExamServices = existingPelayanan.some((pel) => {
        const jp = pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan;
        const cat = (jp?.kategori || '').toLowerCase();
        const name = (jp?.nama_pelayanan || '').toLowerCase();
        return cat === 'umum' || cat === 'sertifikat' || name.includes('pemeriksaan') || name.includes('icv');
    });

    const initialPelayananIds = (hasSavedExamServices && existingPelayananIds.length > 0)
        ? existingPelayananIds
        : calculateDefaultPelayananIds(item);

    formPemeriksaan.value = {
        sistol: pk?.sistol ?? '',
        diastol: pk?.diastol ?? '',
        suhu: pk?.suhu ?? '',
        heartrate: pk?.heartrate ?? '',
        catatan_petugas: pk?.catatan_petugas ?? '',
        hasil_pemeriksaan: pk?.hasil_pemeriksaan ?? '',
        pelayanan_ids: initialPelayananIds,
        screening_details: mappedDetails,
    };

    isPelayananDropdownOpen.value = false;
    searchPelayananQuery.value = '';
    isPemeriksaanModalOpen.value = true;
};

const closePemeriksaanModal = () => {
    if (isSubmittingPemeriksaan.value) return;
    isPemeriksaanModalOpen.value = false;
    isPelayananDropdownOpen.value = false;
    searchPelayananQuery.value = '';
    activeAntrian.value = null;
    formErrors.value = {};
};

// Select All Tidak (0) atau Ya (1) di modal konfirmasi screening
const setAllModalScreening = (val) => {
    if (!formPemeriksaan.value.screening_details) return;
    formPemeriksaan.value.screening_details.forEach((d) => {
        d.jawaban = val;
    });
};

// Submit Keputusan Pemeriksaan: Disetujui, Ditunda, atau Ditolak
const submitPemeriksaan = async (keputusan) => {
    if (!activeAntrian.value) return;

    // Validasi Tanda-Tanda Vital & Pelayanan Wajib Diisi
    formErrors.value = {};
    const errors = {};

    if (keputusan === 'disetujui' && (!formPemeriksaan.value.pelayanan_ids || formPemeriksaan.value.pelayanan_ids.length === 0)) {
        errors.pelayanan_ids = 'Pilih minimal satu jenis pelayanan vaksinasi yang disetujui.';
    }

    const sistolVal = formPemeriksaan.value.sistol;
    if (sistolVal === '' || sistolVal === null || sistolVal === undefined) {
        errors.sistol = 'Tekanan darah sistol wajib diisi.';
    } else if (Number(sistolVal) < 30 || Number(sistolVal) > 300) {
        errors.sistol = 'Sistol harus antara 30 - 300 mmHg.';
    }

    const diastolVal = formPemeriksaan.value.diastol;
    if (diastolVal === '' || diastolVal === null || diastolVal === undefined) {
        errors.diastol = 'Tekanan darah diastol wajib diisi.';
    } else if (Number(diastolVal) < 20 || Number(diastolVal) > 200) {
        errors.diastol = 'Diastol harus antara 20 - 200 mmHg.';
    }

    const suhuVal = formPemeriksaan.value.suhu;
    if (suhuVal === '' || suhuVal === null || suhuVal === undefined) {
        errors.suhu = 'Suhu tubuh wajib diisi.';
    } else if (Number(suhuVal) < 30 || Number(suhuVal) > 45) {
        errors.suhu = 'Suhu tubuh harus antara 30 - 45 °C.';
    }

    const hrVal = formPemeriksaan.value.heartrate;
    if (hrVal === '' || hrVal === null || hrVal === undefined) {
        errors.heartrate = 'Heart rate / nadi wajib diisi.';
    } else if (Number(hrVal) < 30 || Number(hrVal) > 250) {
        errors.heartrate = 'Heart rate harus antara 30 - 250 bpm.';
    }

    if (Object.keys(errors).length > 0) {
        formErrors.value = errors;
        modalBodyRef.value?.scrollTo({ top: 0, behavior: 'smooth' });
        Swal.fire({
            icon: 'warning',
            title: 'Data Belum Lengkap',
            text: errors.pelayanan_ids || 'Mohon lengkapi dan periksa kembali sistol, diastol, suhu, dan heart rate sebelum memproses keputusan.',
            confirmButtonColor: '#00B9AD',
            customClass: {
                popup: 'rounded-2xl shadow-xl',
                confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
            },
        });
        return;
    }

    if ((keputusan === 'ditunda' || keputusan === 'ditolak') && !formPemeriksaan.value.catatan_petugas?.trim()) {
        const confirmResult = await Swal.fire({
            title: 'Catatan Petugas Kosong',
            text: `Anda memilih keputusan '${keputusan.toUpperCase()}'. Sangat disarankan untuk mengisi alasan/keterangan catatan petugas. Apakah Anda ingin tetap melanjutkan?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#00B9AD',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Tetap Lanjutkan',
            cancelButtonText: 'Batal & Isi Catatan',
            customClass: {
                popup: 'rounded-2xl shadow-xl',
                confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
                cancelButton: 'px-5 py-2.5 rounded-xl font-bold text-sm',
            },
        });
        if (!confirmResult.isConfirmed) return;
    }

    formPemeriksaan.value.hasil_pemeriksaan = keputusan;
    isSubmittingPemeriksaan.value = true;

    router.post(
        route('pemeriksaan.selesai', activeAntrian.value.id_antrian),
        formPemeriksaan.value,
        {
            preserveScroll: true,
            onSuccess: () => {
                isPemeriksaanModalOpen.value = false;
                activeAntrian.value = null;
                formErrors.value = {};
            },
            onError: (errs) => {
                formErrors.value = errs;
                modalBodyRef.value?.scrollTo({ top: 0, behavior: 'smooth' });
            },
            onFinish: () => {
                isSubmittingPemeriksaan.value = false;
            },
        }
    );
};
</script>

<template>
    <Head title="Pemeriksaan Kesehatan - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Pemeriksaan Kesehatan</span>
                    </h1>
                    <p class="text-xs text-slate-500">
                        Panggil antrian pengguna jasa, catat pelayanan petugas, dan tinjau riwayat screening.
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
                            Semua ({{ statusCounts.semua }})
                        </button>
                        <button
                            @click="statusFilter = 'menunggu'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'menunggu'
                                    ? 'bg-amber-500 text-white shadow-2xs'
                                    : 'text-amber-700 hover:bg-amber-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'menunggu' ? 'bg-amber-200' : 'bg-amber-400'"></span>
                            Menunggu ({{ statusCounts.menunggu }})
                        </button>
                        <button
                            @click="statusFilter = 'dipanggil'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'dipanggil'
                                    ? 'bg-sky-500 text-white shadow-2xs'
                                    : 'text-sky-700 hover:bg-sky-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'dipanggil' ? 'bg-sky-200' : 'bg-sky-400'"></span>
                            Dipanggil ({{ statusCounts.dipanggil }})
                        </button>
                        <button
                            @click="statusFilter = 'sedang_dilayani'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'sedang_dilayani'
                                    ? 'bg-purple-600 text-white shadow-2xs'
                                    : 'text-purple-700 hover:bg-purple-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'sedang_dilayani' ? 'bg-purple-200' : 'bg-purple-400'"></span>
                            Sedang Dilayani ({{ statusCounts.sedang_dilayani }})
                        </button>
                        <button
                            @click="statusFilter = 'selesai'"
                            :class="[
                                'px-3 py-1 rounded-lg font-bold transition text-xs flex items-center gap-1.5 whitespace-nowrap',
                                statusFilter === 'selesai'
                                    ? 'bg-emerald-600 text-white shadow-2xs'
                                    : 'text-emerald-700 hover:bg-emerald-50'
                            ]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statusFilter === 'selesai' ? 'bg-emerald-200' : 'bg-emerald-400'"></span>
                            Selesai ({{ statusCounts.selesai }})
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

            <!-- Table of Antrian for Examination -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            Daftar Pasien Pemeriksaan Kesehatan
                        </h3>
                        <span class="text-xs text-slate-400">({{ filteredAntrian.length }} antrian)</span>
                    </div>

                    <span class="text-xs text-slate-500 font-medium">
                        Unit: <strong>{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</strong> &bull; {{ formatTanggalIndo(currentDateFilter) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-4 text-center w-12">No</th>
                                <th class="py-3 px-4 w-28">No. Antrian</th>
                                <th class="py-3 px-4 min-w-[200px]">Pengguna Jasa</th>
                                <th class="py-3 px-4 min-w-[150px]">Layanan</th>
                                <th class="py-3 px-4 min-w-[130px]">Negara Tujuan</th>
                                <th class="py-3 px-4 w-36">Petugas & Status</th>
                                <th class="py-3 px-4 min-w-[180px]">Pemeriksaan & Vital</th>
                                <th class="py-3 px-4 text-center min-w-[180px]">Aksi Pelayanan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Empty State -->
                            <tr v-if="filteredAntrian.length === 0">
                                <td colspan="8" class="text-center py-12 text-slate-400">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="font-semibold text-sm text-slate-500">
                                        Tidak ada antrian pada filter ini.
                                    </p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Pastikan pengguna jasa telah mengambil nomor antrian di menu Antrian.
                                    </p>
                                </td>
                            </tr>

                            <!-- Rows -->
                            <tr
                                v-for="(item, idx) in filteredAntrian"
                                :key="item.id_antrian"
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
                                            class="px-2.5 py-1 rounded-xl bg-slate-900 text-white font-mono font-black text-xs tracking-wider shadow-2xs w-fit"
                                        >
                                            {{ item.no_antrian }}
                                        </div>
                                    </div>
                                </td>

                                <!-- Pengguna Jasa -->
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm">
                                        {{ item.pendaftaran?.pengguna_jasa?.nama || '-' }}
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium mt-1 flex-wrap">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                            {{ item.pendaftaran?.pengguna_jasa?.jenis_kelamin === 'L' ? 'Laki-laki' : (item.pendaftaran?.pengguna_jasa?.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                                        </span>
                                        <span>&bull;</span>
                                        <span>{{ item.pendaftaran?.pengguna_jasa?.usia ? item.pendaftaran.pengguna_jasa.usia + ' Thn' : '-' }}</span>
                                        <span>&bull;</span>
                                        <span class="font-mono text-slate-700 font-semibold">
                                            Paspor: {{ item.pendaftaran?.pengguna_jasa?.no_passport || '-' }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Layanan -->
                                <td class="py-3.5 px-4">
                                    <div v-if="item.pendaftaran?.pelayanan?.length > 0" class="flex flex-wrap gap-1 max-w-[200px]">
                                        <span
                                            v-for="pel in item.pendaftaran.pelayanan"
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
                                            {{ item.pendaftaran?.pengguna_jasa?.negara_tujuan || '-' }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Petugas & Status -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-1">
                                        <div v-if="item.dilayani_oleh" class="flex items-center gap-1.5">
                                            <div class="w-4 h-4 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center text-[9px] font-bold shrink-0">
                                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                            </div>
                                            <span class="font-bold text-slate-800 text-xs">
                                                {{ item.dilayani_oleh }}
                                            </span>
                                        </div>
                                        <span v-else class="text-slate-400 italic text-[11px] block">-</span>

                                        <span
                                            class="px-2 py-0.5 rounded text-[10px] font-bold inline-block capitalize"
                                            :class="{
                                                'bg-amber-100 text-amber-800': item.status === 'menunggu',
                                                'bg-sky-100 text-sky-800': item.status === 'dipanggil',
                                                'bg-purple-100 text-purple-900 border border-purple-200': (item.status || '').toLowerCase().includes('dilayani'),
                                                'bg-emerald-100 text-emerald-800': item.status === 'selesai'
                                            }"
                                        >
                                            {{ item.status?.replace('_', ' ') }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Pemeriksaan & Vital -->
                                <td class="py-3.5 px-4">
                                    <div v-if="item.pendaftaran?.pemeriksaan_kesehatan" class="space-y-1">
                                        <div>
                                            <span
                                                v-if="item.pendaftaran.pemeriksaan_kesehatan.hasil_pemeriksaan === 'disetujui'"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300"
                                            >
                                                <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <span>Disetujui</span>
                                            </span>
                                            <span
                                                v-else-if="item.pendaftaran.pemeriksaan_kesehatan.hasil_pemeriksaan === 'ditunda'"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300"
                                            >
                                                <svg class="w-3 h-3 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Ditunda</span>
                                            </span>
                                            <span
                                                v-else-if="item.pendaftaran.pemeriksaan_kesehatan.hasil_pemeriksaan === 'ditolak'"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300"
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
                                        </div>

                                        <div
                                            v-if="item.pendaftaran.pemeriksaan_kesehatan.sistol || item.pendaftaran.pemeriksaan_kesehatan.suhu"
                                            class="text-[10px] text-slate-500 font-medium flex flex-wrap items-center gap-x-2 gap-y-0.5"
                                        >
                                            <span v-if="item.pendaftaran.pemeriksaan_kesehatan.sistol && item.pendaftaran.pemeriksaan_kesehatan.diastol">
                                                TD: <strong class="text-slate-700 font-mono">{{ item.pendaftaran.pemeriksaan_kesehatan.sistol }}/{{ item.pendaftaran.pemeriksaan_kesehatan.diastol }}</strong>
                                            </span>
                                            <span v-if="item.pendaftaran.pemeriksaan_kesehatan.suhu">
                                                S: <strong class="text-slate-700 font-mono">{{ item.pendaftaran.pemeriksaan_kesehatan.suhu }}°C</strong>
                                            </span>
                                            <span v-if="item.pendaftaran.pemeriksaan_kesehatan.heartrate">
                                                HR: <strong class="text-slate-700 font-mono">{{ item.pendaftaran.pemeriksaan_kesehatan.heartrate }}</strong>
                                            </span>
                                        </div>

                                        <p v-if="item.pendaftaran.pemeriksaan_kesehatan.catatan_petugas" class="text-[10px] text-slate-600 italic line-clamp-1">
                                            "{{ item.pendaftaran.pemeriksaan_kesehatan.catatan_petugas }}"
                                        </p>
                                    </div>
                                    <span v-else class="text-xs text-slate-400 italic">Belum diperiksa</span>
                                </td>

                                <!-- Aksi Pelayanan: Panggil, Layani, Selesai (Buka Modal) -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        <!-- 1. Tombol Pemanggilan (Selalu Tampil, Termasuk Saat Sudah Selesai Pemeriksaan) -->
                                        <button
                                            @click="panggilAntrian(item)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-2xs transition"
                                            title="Panggil nomor antrian"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                            </svg>
                                            <span>Panggil</span>
                                        </button>

                                        <!-- Jika Belum Selesai -->
                                        <template v-if="item.status !== 'selesai'">
                                            <!-- 2. Tombol Layani -->
                                            <button
                                                v-if="!item.dilayani_oleh"
                                                @click="layaniAntrian(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 shadow-2xs transition"
                                                :title="`Tandai sedang dilayani oleh ${namaPetugasLogin}`"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                                <span>Layani</span>
                                            </button>

                                            <!-- 3. Tombol Pemeriksaan Kesehatan (Hanya Muncul Setelah Klik Layani) -->
                                            <button
                                                v-else
                                                @click="openPemeriksaanModal(item)"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-2xs transition"
                                                title="Input tanda vital, sesuaikan jenis pelayanan, konfirmasi screening, dan selesaikan pelayanan"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Pemeriksaan Kesehatan</span>
                                            </button>
                                        </template>

                                        <!-- Jika Sudah Selesai: Tombol Lihat / Edit Hasil Pemeriksaan -->
                                        <template v-else>
                                            <button
                                                @click="openPemeriksaanModal(item)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 shadow-2xs transition"
                                                title="Lihat atau perbarui hasil pemeriksaan kesehatan & screening"
                                            >
                                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                <span>Edit Hasil</span>
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================= MODAL SELESAI: PEMERIKSAAN KESEHATAN & KONFIRMASI SCREENING ================= -->
        <div
            v-if="isPemeriksaanModalOpen && activeAntrian"
            class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click.self="closePemeriksaanModal"
        >
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] overflow-hidden flex flex-col animate-in fade-in zoom-in-95 duration-150">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/90 shrink-0">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-extrabold text-slate-800 font-kemenkes">
                                Pemeriksaan Kesehatan & Keputusan Vaksinasi
                            </h3>
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-mono font-black bg-[#00B9AD] text-white shadow-2xs">
                                {{ activeAntrian.no_antrian }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 font-medium mt-0.5">
                            Pasien: <strong class="text-slate-800">{{ activeAntrian.pendaftaran?.pengguna_jasa?.nama }}</strong> &bull;
                            {{ activeAntrian.pendaftaran?.pengguna_jasa?.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}, {{ activeAntrian.pendaftaran?.pengguna_jasa?.usia }} Thn &bull;
                            Paspor: <span class="font-mono text-slate-700">{{ activeAntrian.pendaftaran?.pengguna_jasa?.no_passport || '-' }}</span>
                        </p>
                    </div>
                    <button
                        @click="closePemeriksaanModal"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-200 transition"
                        title="Tutup"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body: Scrollable -->
                <div ref="modalBodyRef" class="p-6 overflow-y-auto space-y-6 text-xs text-slate-700">
                    <!-- Ringkasan Layanan Vaksin -->
                    <div class="p-3.5 rounded-xl bg-gradient-to-r from-[#00B9AD]/10 via-sky-50 to-transparent border border-[#00B9AD]/20 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Layanan Permintaan Vaksinasi:</span>
                            <span class="text-xs font-bold text-slate-800">
                                {{ activeAntrian.pendaftaran?.pelayanan?.map(p => p.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan).join(', ') || 'Vaksinasi' }}
                            </span>
                        </div>
                        <div class="sm:text-right">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Negara Tujuan:</span>
                            <span class="text-xs font-semibold text-slate-700">
                                {{ activeAntrian.pendaftaran?.pengguna_jasa?.negara_tujuan || '-' }}
                            </span>
                        </div>
                    </div>

                    <!-- BAGIAN 1: PILIHAN JENIS PELAYANAN (SELECT MULTIPLE) -->
                    <div
                        class="bg-white rounded-2xl border p-4 shadow-2xs space-y-3 transition"
                        :class="formErrors.pelayanan_ids ? 'border-red-300 ring-2 ring-red-400/30' : 'border-slate-200'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-lg bg-teal-100 text-[#00B9AD] flex items-center justify-center font-black text-xs">
                                    1
                                </div>
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800">
                                        Pilihan Jenis Pelayanan
                                    </h4>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="applyIcvRuleToCurrentSelection"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold text-[#008a82] bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg transition"
                                    title="Sesuaikan otomatis sertifikat ICV berdasarkan vaksin yang dipilih"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    <span>Sesuaikan Aturan ICV</span>
                                </button>
                                <span class="text-[11px] font-bold text-[#00B9AD] bg-teal-50 border border-teal-200 px-2.5 py-0.5 rounded-full">
                                    {{ formPemeriksaan.pelayanan_ids.length }} Dipilih ({{ formatRupiah(selectedServicesTotalBiaya) }})
                                </span>
                            </div>
                        </div>

                        <!-- Alert jika belum ada pelayanan yang dipilih -->
                        <div
                            v-if="formErrors.pelayanan_ids"
                            class="p-2.5 bg-red-50 border border-red-200 rounded-xl text-xs text-red-700 flex items-center gap-2"
                        >
                            <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{{ formErrors.pelayanan_ids }}</span>
                        </div>

                        <!-- Input Multiple Search Selection (Mirip Semantic UI) -->
                        <div class="relative" ref="pelayananDropdownRef">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Daftar Pelayanan <span class="text-[11px] font-normal text-slate-500">(Pilih satu per satu atau ketik untuk mencari):</span>
                            </label>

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
                                    :placeholder="formPemeriksaan.pelayanan_ids.length === 0 ? 'Klik untuk memilih atau ketik nama pelayanan...' : 'Ketik untuk mencari...'"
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
                                    Tidak ada pelayanan yang cocok dengan "{{ searchPelayananQuery }}".
                                </div>

                                <template v-else>
                                    <!-- Kelompok Layanan Umum -->
                                    <div v-if="filteredPelayananUmum.length > 0" class="py-1">
                                        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                            📋 Layanan Umum
                                        </div>
                                        <div
                                            v-for="item in filteredPelayananUmum"
                                            :key="item.id_jenis_pelayanan_unit_kerja"
                                            @click="togglePelayananSelection(item.id_jenis_pelayanan_unit_kerja)"
                                            class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                            :class="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                        >
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-4 h-4 rounded border flex items-center justify-center transition"
                                                    :class="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                >
                                                    <svg v-if="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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

                                    <!-- Kelompok Layanan Vaksinasi -->
                                    <div v-if="filteredPelayananVaksinasi.length > 0" class="py-1">
                                        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                            💉 Layanan Vaksinasi
                                        </div>
                                        <div
                                            v-for="item in filteredPelayananVaksinasi"
                                            :key="item.id_jenis_pelayanan_unit_kerja"
                                            @click="togglePelayananSelection(item.id_jenis_pelayanan_unit_kerja)"
                                            class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                            :class="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                        >
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-4 h-4 rounded border flex items-center justify-center transition"
                                                    :class="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                >
                                                    <svg v-if="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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

                                    <!-- Kelompok Sertifikat / Dokumen ICV -->
                                    <div v-if="filteredPelayananSertifikat.length > 0" class="py-1">
                                        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/70">
                                            📑 Sertifikat & Dokumen ICV
                                        </div>
                                        <div
                                            v-for="item in filteredPelayananSertifikat"
                                            :key="item.id_jenis_pelayanan_unit_kerja"
                                            @click="togglePelayananSelection(item.id_jenis_pelayanan_unit_kerja)"
                                            class="px-3 py-2 text-xs cursor-pointer flex items-center justify-between transition hover:bg-teal-50/50"
                                            :class="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-teal-50/80 text-teal-900 font-bold' : 'text-slate-700'"
                                        >
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="w-4 h-4 rounded border flex items-center justify-center transition"
                                                    :class="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja) ? 'bg-[#00B9AD] border-[#00B9AD] text-white' : 'border-slate-300 bg-white'"
                                                >
                                                    <svg v-if="formPemeriksaan.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                    </div>

                    <!-- BAGIAN 2: INPUT TANDA-TANDA VITAL (Sistol, Diastol, Suhu, Heart Rate) -->
                    <div
                        class="bg-white rounded-2xl border p-4 shadow-2xs space-y-3 transition"
                        :class="Object.keys(formErrors).length > 0 ? 'border-red-300 ring-2 ring-red-400/30' : 'border-slate-200'"
                    >
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-black text-xs">
                                    2
                                </div>
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800">
                                        Pemeriksaan Fisik & Tanda Vital
                                    </h4>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-rose-600 bg-rose-50 border border-rose-200 px-2.5 py-0.5 rounded-full">
                                * Wajib Diisi
                            </span>
                        </div>

                        <!-- Alert Box Keterangan Jika Ada Tanda Vital yang Masih Kosong -->
                        <div
                            v-if="Object.keys(formErrors).length > 0"
                            class="p-3 bg-red-50 border border-red-200 rounded-xl flex items-start gap-2.5 text-xs text-red-700"
                        >
                            <svg class="w-4 h-4 text-red-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <p class="font-bold">Tanda-tanda vital belum lengkap!</p>
                                <p class="text-[11px] text-red-600 mt-0.5">
                                    Mohon lengkapi parameter yang ditandai merah di bawah ini sebelum memproses pemeriksaan.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <!-- Sistol -->
                            <div>
                                <label class="block text-slate-700 font-bold text-xs mb-1">
                                    Tekanan Darah Sistol <span class="text-rose-500 font-bold">*</span> <span class="text-[10px] text-slate-400 font-normal">(mmHg)</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="formPemeriksaan.sistol"
                                        type="number"
                                        min="30"
                                        max="300"
                                        placeholder="Contoh: 120"
                                        @input="delete formErrors.sistol"
                                        class="w-full rounded-xl py-2 pl-3 pr-10 text-xs font-bold text-slate-800 transition"
                                        :class="formErrors.sistol
                                            ? 'border-red-400 bg-red-50/20 focus:border-red-500 focus:ring-1 focus:ring-red-500'
                                            : 'border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]'"
                                    />
                                    <span class="absolute right-3 top-2.5 text-[11px] font-semibold text-slate-400 pointer-events-none">mmHg</span>
                                </div>
                                <p v-if="formErrors.sistol" class="text-[11px] text-red-600 font-semibold mt-1 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    <span>{{ formErrors.sistol }}</span>
                                </p>
                            </div>

                            <!-- Diastol -->
                            <div>
                                <label class="block text-slate-700 font-bold text-xs mb-1">
                                    Tekanan Darah Diastol <span class="text-rose-500 font-bold">*</span> <span class="text-[10px] text-slate-400 font-normal">(mmHg)</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="formPemeriksaan.diastol"
                                        type="number"
                                        min="20"
                                        max="200"
                                        placeholder="Contoh: 80"
                                        @input="delete formErrors.diastol"
                                        class="w-full rounded-xl py-2 pl-3 pr-10 text-xs font-bold text-slate-800 transition"
                                        :class="formErrors.diastol
                                            ? 'border-red-400 bg-red-50/20 focus:border-red-500 focus:ring-1 focus:ring-red-500'
                                            : 'border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]'"
                                    />
                                    <span class="absolute right-3 top-2.5 text-[11px] font-semibold text-slate-400 pointer-events-none">mmHg</span>
                                </div>
                                <p v-if="formErrors.diastol" class="text-[11px] text-red-600 font-semibold mt-1 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    <span>{{ formErrors.diastol }}</span>
                                </p>
                            </div>

                            <!-- Suhu -->
                            <div>
                                <label class="block text-slate-700 font-bold text-xs mb-1">
                                    Suhu Tubuh <span class="text-rose-500 font-bold">*</span> <span class="text-[10px] text-slate-400 font-normal">(°C)</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="formPemeriksaan.suhu"
                                        type="number"
                                        step="0.1"
                                        min="30"
                                        max="45"
                                        placeholder="Contoh: 36.5"
                                        @input="delete formErrors.suhu"
                                        class="w-full rounded-xl py-2 pl-3 pr-8 text-xs font-bold text-slate-800 transition"
                                        :class="formErrors.suhu
                                            ? 'border-red-400 bg-red-50/20 focus:border-red-500 focus:ring-1 focus:ring-red-500'
                                            : 'border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]'"
                                    />
                                    <span class="absolute right-3 top-2.5 text-[11px] font-semibold text-slate-400 pointer-events-none">°C</span>
                                </div>
                                <p v-if="formErrors.suhu" class="text-[11px] text-red-600 font-semibold mt-1 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    <span>{{ formErrors.suhu }}</span>
                                </p>
                            </div>

                            <!-- Heart Rate -->
                            <div>
                                <label class="block text-slate-700 font-bold text-xs mb-1">
                                    Heart Rate / Nadi <span class="text-rose-500 font-bold">*</span> <span class="text-[10px] text-slate-400 font-normal">(bpm)</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="formPemeriksaan.heartrate"
                                        type="number"
                                        min="30"
                                        max="250"
                                        placeholder="Contoh: 80"
                                        @input="delete formErrors.heartrate"
                                        class="w-full rounded-xl py-2 pl-3 pr-10 text-xs font-bold text-slate-800 transition"
                                        :class="formErrors.heartrate
                                            ? 'border-red-400 bg-red-50/20 focus:border-red-500 focus:ring-1 focus:ring-red-500'
                                            : 'border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]'"
                                    />
                                    <span class="absolute right-3 top-2.5 text-[11px] font-semibold text-slate-400 pointer-events-none">bpm</span>
                                </div>
                                <p v-if="formErrors.heartrate" class="text-[11px] text-red-600 font-semibold mt-1 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    <span>{{ formErrors.heartrate }}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- BAGIAN 3: KONFIRMASI ULANG JAWABAN SCREENING (DAPAT DIEDIT PETUGAS) -->
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs space-y-4">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-black text-xs">
                                    3
                                </div>
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800">
                                        Konfirmasi Ulang Riwayat Screening Kesehatan
                                    </h4>
                                </div>
                            </div>

                            <!-- Quick Action Buttons -->
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="setAllModalScreening(0)"
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 transition"
                                >
                                    Semua Tidak
                                </button>
                                <button
                                    type="button"
                                    @click="setAllModalScreening(1)"
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 transition"
                                >
                                    Semua Ya
                                </button>
                            </div>
                        </div>

                        <!-- Daftar Pertanyaan Screening Kesehatan (Flat tanpa kategori) -->
                        <div class="p-4 space-y-3.5 divide-y divide-slate-100">
                            <div
                                v-for="(detail, idx) in formPemeriksaan.screening_details"
                                :key="detail.id_screening_kesehatan_detail"
                                class="pt-3.5 first:pt-0"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="flex items-start gap-2.5 flex-1">
                                        <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 border border-slate-200 shadow-2xs">
                                            {{ idx + 1 }}
                                        </span>
                                        <p class="font-medium text-slate-800 text-xs sm:text-sm leading-relaxed">
                                            {{ detail.pertanyaan }}
                                        </p>
                                    </div>

                                    <!-- Toggle Ya / Tidak (Bisa Diedit Petugas) -->
                                    <div class="flex items-center gap-1.5 shrink-0 pl-8 sm:pl-0">
                                        <!-- Pilihan Tidak (0) -->
                                        <button
                                            type="button"
                                            @click="detail.jawaban = 0"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1"
                                            :class="detail.jawaban === 0
                                                ? 'bg-slate-700 text-white shadow-2xs'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                        >
                                            <svg v-if="detail.jawaban === 0" class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Tidak</span>
                                        </button>

                                        <!-- Pilihan Ya (1) -->
                                        <button
                                            type="button"
                                            @click="detail.jawaban = 1"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1"
                                            :class="detail.jawaban === 1
                                                ? 'bg-red-600 text-white shadow-2xs ring-2 ring-red-300'
                                                : 'bg-slate-100 text-slate-600 hover:bg-red-50 hover:text-red-700'"
                                        >
                                            <svg v-if="detail.jawaban === 1" class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                            <span>Ya</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Input Keterangan Tambahan (Konfirmasi dan update keterangan) -->
                                <div class="mt-2.5 pl-8">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-semibold text-slate-500 shrink-0">
                                            Keterangan:
                                        </span>
                                        <input
                                            v-model="detail.keterangan_tambahan"
                                            type="text"
                                            placeholder="Keterangan tambahan / klarifikasi kondisi pasien (opsional)..."
                                            class="w-full rounded-lg border border-slate-200 bg-slate-50/70 py-1.5 px-3 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                                            :class="{ 'border-amber-300 bg-amber-50/40 text-amber-900': detail.jawaban === 1 }"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div v-if="!formPemeriksaan.screening_details?.length" class="text-center py-6 text-slate-400 text-xs">
                                Tidak ada data pertanyaan screening untuk antrian ini.
                            </div>
                        </div>
                    </div>

                    <!-- BAGIAN 4: CATATAN PETUGAS (ALASAN JIKA DITUNDA / DITOLAK) -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-800">
                                Catatan / Alasan Petugas Pemeriksa
                            </label>
                            <span class="text-[10px] text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">
                                Disarankan diisi terutama bila status Ditunda / Ditolak
                            </span>
                        </div>
                        <textarea
                            v-model="formPemeriksaan.catatan_petugas"
                            rows="2"
                            placeholder="Tuliskan catatan medis atau alasan penundaan/penolakan tindakan vaksinasi..."
                            class="w-full rounded-xl border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                        ></textarea>
                    </div>
                </div>

                <!-- Modal Footer: 3 Decision Buttons (Disetujui, Ditunda, Ditolak) -->
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="closePemeriksaanModal"
                            :disabled="isSubmittingPemeriksaan"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-300 transition"
                        >
                            Batal
                        </button>
                        <span v-if="Object.keys(formErrors).length > 0" class="text-xs text-rose-600 font-bold flex items-center gap-1.5 animate-pulse">
                            <svg class="w-4 h-4 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            <span>Lengkapi tanda vital yang masih kosong!</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                        <!-- 1. Tombol Disetujui -->
                        <button
                            type="button"
                            @click="submitPemeriksaan('disetujui')"
                            :disabled="isSubmittingPemeriksaan"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition flex items-center gap-1.5 disabled:opacity-50"
                            title="Setujui dan lanjutkan untuk tindakan vaksinasi"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Disetujui</span>
                        </button>

                        <!-- 2. Tombol Ditunda -->
                        <button
                            type="button"
                            @click="submitPemeriksaan('ditunda')"
                            :disabled="isSubmittingPemeriksaan"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-amber-500 hover:bg-amber-600 shadow-md shadow-amber-500/20 transition flex items-center gap-1.5 disabled:opacity-50"
                            title="Tindakan vaksinasi ditunda sementara karena kondisi kesehatan"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Ditunda</span>
                        </button>

                        <!-- 3. Tombol Ditolak -->
                        <button
                            type="button"
                            @click="submitPemeriksaan('ditolak')"
                            :disabled="isSubmittingPemeriksaan"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20 transition flex items-center gap-1.5 disabled:opacity-50"
                            title="Tindakan vaksinasi ditolak / kontraindikasi"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Ditolak</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
