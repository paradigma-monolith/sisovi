<script setup>
import { ref, computed, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const props = defineProps({
    unitKerjaList: {
        type: Array,
        default: () => [],
    },
    defaultUnitKerjaId: {
        type: [Number, String],
        default: null,
    },
    officerUnitKerja: {
        type: Object,
        default: null,
    },
    pelayananUnitKerja: {
        type: Array,
        default: () => [],
    },
    pertanyaanList: {
        type: Array,
        default: () => [],
    },
    todayDate: {
        type: String,
        default: '',
    },
    nextAntrianNumber: {
        type: String,
        default: 'A-001',
    },
});

const page = usePage();

// Form state
const form = useForm({
    id_unit_kerja: props.defaultUnitKerjaId || (props.unitKerjaList[0]?.id ?? ''),
    pelayanan_ids: [],
    nama: '',
    nama_passport: '',
    no_passport: '',
    tanggal_lahir: '',
    usia: '',
    jenis_kelamin: 'L',
    no_hp: '',
    email: '',
    tinggi_badan: '',
    berat_badan: '',
    negara_tujuan: 'Arab Saudi',
    tanggal_berangkat: '',
    jawaban: {},
    keterangan: {},
    generate_antrian: true,
    tanggal_pelayanan: props.todayDate || new Date().toISOString().split('T')[0],
});

// Inisialisasi default jawaban ke 0 (Tidak) untuk semua pertanyaan kecuali WUS
const initJawaban = () => {
    props.pertanyaanList.forEach((q) => {
        if ((q.kategori || '').toLowerCase() !== 'wus') {
            form.jawaban[q.id_pertanyaan_screening] = 0;
        } else if (form.jenis_kelamin === 'P') {
            form.jawaban[q.id_pertanyaan_screening] = 0;
        }
    });
};
initJawaban();

// Hitung usia otomatis saat tanggal lahir berubah
watch(() => form.tanggal_lahir, (newVal) => {
    if (newVal) {
        const birthDate = new Date(newVal);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const m = today.getMonth() - birthDate.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        form.usia = age >= 0 ? age : 0;
    }
});

// Saat jenis kelamin berubah, sesuaikan pertanyaan WUS
watch(() => form.jenis_kelamin, (newGender) => {
    props.pertanyaanList.forEach((q) => {
        if ((q.kategori || '').toLowerCase() === 'wus') {
            if (newGender === 'P') {
                if (form.jawaban[q.id_pertanyaan_screening] === undefined) {
                    form.jawaban[q.id_pertanyaan_screening] = 0;
                }
            } else {
                delete form.jawaban[q.id_pertanyaan_screening];
                delete form.keterangan[q.id_pertanyaan_screening];
            }
        }
    });
});

// Daftar Lengkap Negara Tujuan Populer & Dunia
const countryList = [
    'Arab Saudi', 'Malaysia', 'Singapura', 'Thailand', 'Turki', 'Uni Emirat Arab',
    'Jepang', 'Korea Selatan', 'Australia', 'Britania Raya (Inggris)', 'Amerika Serikat',
    'Afganistan', 'Afrika Selatan', 'Afrika Tengah', 'Albania', 'Aljazair', 'Andorra',
    'Angola', 'Antigua dan Barbuda', 'Argentina', 'Armenia', 'Austria', 'Azerbaijan',
    'Bahama', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgia', 'Belize',
    'Benin', 'Bhutan', 'Bolivia', 'Bosnia dan Herzegovina', 'Botswana', 'Brasil',
    'Brunei Darussalam', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Ceko', 'Chad',
    'Chili', 'Denmark', 'Djibouti', 'Dominika', 'Ekuador', 'El Salvador', 'Eritrea',
    'Estonia', 'Eswatini', 'Etiopia', 'Fiji', 'Filipina', 'Finlandia', 'Gabon',
    'Gambia', 'Georgia', 'Ghana', 'Grenada', 'Guatemala', 'Guinea', 'Guinea-Bissau',
    'Guyana', 'Haiti', 'Honduras', 'Hongaria', 'India', 'Indonesia', 'Irak', 'Iran',
    'Irlandia', 'Islandia', 'Israel', 'Italia', 'Jamaika', 'Jerman', 'Kamboja',
    'Kamerun', 'Kanada', 'Kazakhstan', 'Kenya', 'Kirgizstan', 'Kolombia', 'Kongo',
    'Kosta Rika', 'Kroasia', 'Kuba', 'Kuwait', 'Laos', 'Latvia', 'Lebanon', 'Lesotho',
    'Liberia', 'Libya', 'Lituania', 'Luksemburg', 'Madagaskar', 'Maladewa', 'Malawi',
    'Mali', 'Malta', 'Maroko', 'Mauritania', 'Mauritius', 'Meksiko', 'Mesir',
    'Mongolia', 'Mozambik', 'Myanmar', 'Namibia', 'Nepal', 'Niger', 'Nigeria',
    'Norwegia', 'Oman', 'Pakistan', 'Palestina', 'Panama', 'Papua Nugini', 'Paraguay',
    'Peru', 'Polandia', 'Portugal', 'Prancis', 'Qatar', 'Rumania', 'Rusia', 'Rwanda',
    'Selandia Baru', 'Senegal', 'Serbia', 'Seychelles', 'Siprus', 'Slowakia', 'Slovenia',
    'Somalia', 'Spanyol', 'Sri Lanka', 'Sudan', 'Suriah', 'Swedia', 'Swiss', 'Taiwan',
    'Tanzania', 'Timor Leste', 'Tunisia', 'Uganda', 'Ukraina', 'Uruguay', 'Uzbekistan',
    'Vatikan', 'Venezuela', 'Vietnam', 'Yaman', 'Yordania', 'Yunani', 'Zambia', 'Zimbabwe'
];

// Pelayanan yang dibuka pendaftarannya / tersedia pada unit kerja yang dipilih
const filteredPelayanan = computed(() => {
    if (!form.id_unit_kerja) return [];
    // Prioritaskan layanan yang tersedia atau dibuka pendaftarannya
    const activeList = props.pelayananUnitKerja.filter(
        (item) => Number(item.id_unit_kerja) === Number(form.id_unit_kerja) && (item.is_tersedia || item.is_pendaftaran_buka)
    );
    if (activeList.length > 0) {
        return activeList;
    }
    // Fallback: tampilkan seluruh layanan vaksinasi yang terdaftar pada unit tersebut
    return props.pelayananUnitKerja.filter(
        (item) => Number(item.id_unit_kerja) === Number(form.id_unit_kerja)
    );
});

// Reset pilihan pelayanan jika unit kerja berganti
const onUnitKerjaChange = () => {
    form.pelayanan_ids = [];
};

// Toggle pelayanan checkbox
const togglePelayanan = (id) => {
    const index = form.pelayanan_ids.indexOf(id);
    if (index === -1) {
        form.pelayanan_ids.push(id);
    } else {
        form.pelayanan_ids.splice(index, 1);
    }
};

// Format Rupiah
const formatRupiah = (val) => {
    return 'Rp' + new Intl.NumberFormat('id-ID').format(val || 0);
};

// Format Tanggal Indonesia
const formatTanggalIndo = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

const formatWaktu = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
};

// Kelompok Pertanyaan
const pertanyaanUmum = computed(() => {
    return props.pertanyaanList.filter((q) => (q.kategori || '').toLowerCase() === 'umum');
});

const pertanyaanTBC = computed(() => {
    return props.pertanyaanList.filter((q) => (q.kategori || '').toLowerCase() === 'tbc');
});

const pertanyaanWUS = computed(() => {
    return props.pertanyaanList.filter((q) => (q.kategori || '').toLowerCase() === 'wus');
});

// Cepat set semua jawaban ke 'Tidak' (0)
const setAllTidak = () => {
    props.pertanyaanList.forEach((q) => {
        if ((q.kategori || '').toLowerCase() !== 'wus' || form.jenis_kelamin === 'P') {
            form.jawaban[q.id_pertanyaan_screening] = 0;
            form.keterangan[q.id_pertanyaan_screening] = '';
        }
    });
    Swal.fire({
        icon: 'info',
        title: 'Semua Diatur ke "Tidak"',
        text: 'Semua pertanyaan screening telah diatur ke jawaban "Tidak (0)".',
        timer: 1500,
        showConfirmButton: false,
    });
};

// Modal Pratinjau & Cetak Tiket
const isTicketModalOpen = ref(false);
const activeTicket = ref(null);

const openTicketModal = (pendaftaranData) => {
    activeTicket.value = pendaftaranData;
    isTicketModalOpen.value = true;
};

const closeTicketModal = () => {
    isTicketModalOpen.value = false;
    activeTicket.value = null;
};

const printTicket = () => {
    window.print();
};

const resetFormForNextPatient = () => {
    closeTicketModal();
    form.nama = '';
    form.nama_passport = '';
    form.no_passport = '';
    form.tanggal_lahir = '';
    form.usia = '';
    form.jenis_kelamin = 'L';
    form.no_hp = '';
    form.email = '';
    form.tinggi_badan = '';
    form.berat_badan = '';
    form.tanggal_berangkat = '';
    form.pelayanan_ids = [];
    initJawaban();
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

// Submit Formulir
const submitForm = () => {
    form.post(route('pendaftaran-screening.store'), {
        preserveScroll: true,
        onSuccess: (pageResp) => {
            const ticketData = pageResp.props.flash?.registered_ticket;
            if (ticketData) {
                openTicketModal(ticketData);
            } else {
                Swal.fire({
                    icon: 'success',
                    title: 'Pendaftaran Berhasil',
                    text: 'Data pendaftaran dan screening kesehatan pasien berhasil disimpan.',
                    confirmButtonColor: '#00B9AD',
                });
            }
        },
        onError: (errors) => {
            const msg = Object.values(errors).flat().join('<br>');
            Swal.fire({
                icon: 'error',
                title: 'Data Belum Lengkap',
                html: msg || 'Mohon periksa kembali kolom isian yang bertanda bintang.',
                confirmButtonColor: '#00B9AD',
            });
        },
    });
};
</script>

<template>
    <Head title="Pendaftaran Screening di Tempat - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Pendaftaran Screening di Tempat</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Registrasi data pengguna jasa dan pengisian kuesioner screening kesehatan langsung di tempat pelayanan.
                    </p>
                </div>
            </div>
        </template>

        <div class="max-w-5xl mx-auto space-y-6">
            <form @submit.prevent="submitForm" class="space-y-6">
                <!-- ============================================================== -->
                <!-- 1. PILIHAN UNIT KERJA & LAYANAN VAKSINASI                      -->
                <!-- ============================================================== -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 sm:p-6 space-y-5">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-[#00B9AD] border border-teal-100 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-black uppercase tracking-tight text-slate-800">
                                1. Unit Kerja & Pilihan Vaksinasi
                            </h2>
                            <p class="text-[11px] text-slate-500">
                                Tentukan lokasi pelayanan dan jenis vaksin yang diajukan oleh pengguna jasa
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Pilihan Unit Kerja -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Lokasi Unit Kerja Pelayanan <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.id_unit_kerja"
                                @change="onUnitKerjaChange"
                                class="w-full py-2.5 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition bg-white text-slate-800 font-semibold"
                            >
                                <option value="" disabled>-- Pilih Unit Kerja --</option>
                                <option v-for="uk in unitKerjaList" :key="uk.id" :value="uk.id">
                                    {{ uk.nama_unit_kerja }} {{ uk.lokasi ? '(' + uk.lokasi + ')' : '' }}
                                </option>
                            </select>
                            <p v-if="officerUnitKerja && !unitKerjaList.some(uk => uk.id === officerUnitKerja.id)" class="text-[10px] text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                                Unit penugasan Anda (<strong>{{ officerUnitKerja.nama_unit_kerja }}</strong>) tidak menyediakan vaksinasi, default dialihkan ke <strong>Induk (Balai Kekarantinaan Kesehatan Kelas I Bandung)</strong>.
                            </p>
                            <p v-else-if="officerUnitKerja && form.id_unit_kerja == officerUnitKerja.id" class="text-[10px] text-teal-700 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Unit kerja penugasan Anda (Default)</span>
                            </p>
                            <p v-else-if="officerUnitKerja" class="text-[10px] text-slate-500 font-medium">
                                Penugasan Anda: <span class="font-bold text-slate-700">{{ officerUnitKerja.nama_unit_kerja }}</span>
                            </p>
                            <span v-if="form.errors.id_unit_kerja" class="text-xs text-rose-500 font-medium">
                                {{ form.errors.id_unit_kerja }}
                            </span>
                        </div>

                        <!-- Tanggal Pelayanan & Nomor Antrian Berikutnya -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Tanggal Pelayanan
                            </label>
                            <div class="p-2.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                                <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                                    <svg class="w-4 h-4 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ formatTanggalIndo(form.tanggal_pelayanan) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pilihan Jenis Vaksinasi Tersedia -->
                    <div class="space-y-2 pt-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Pilih Jenis Layanan Vaksinasi <span class="text-rose-500">* (Bisa lebih dari satu)</span>
                        </label>

                        <div v-if="filteredPelayanan.length === 0" class="p-4 rounded-xl border border-dashed border-slate-300 text-center text-xs text-slate-500">
                            Tidak ada layanan vaksinasi yang dibuka pendaftarannya di unit kerja ini. Silakan pilih unit kerja lain.
                        </div>

                        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div
                                v-for="item in filteredPelayanan"
                                :key="item.id_jenis_pelayanan_unit_kerja"
                                @click="togglePelayanan(item.id_jenis_pelayanan_unit_kerja)"
                                :class="[
                                    form.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)
                                        ? 'bg-teal-50/70 border-[#00B9AD] shadow-xs'
                                        : 'bg-white border-slate-200 hover:border-slate-300',
                                    'p-3 rounded-2xl border transition cursor-pointer select-none flex items-start gap-3'
                                ]"
                            >
                                <input
                                    type="checkbox"
                                    :checked="form.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)"
                                    class="mt-0.5 rounded text-[#00B9AD] focus:ring-[#00B9AD]"
                                />
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-800 leading-tight">
                                        {{ item.jenis_pelayanan?.nama_pelayanan }}
                                    </p>
                                    <p class="text-[11px] font-bold text-[#008a82] mt-1 font-mono">
                                        {{ formatRupiah(item.jenis_pelayanan?.biaya_pelayanan) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <span v-if="form.errors.pelayanan_ids" class="text-xs text-rose-500 font-medium block">
                            {{ form.errors.pelayanan_ids }}
                        </span>
                    </div>
                </div>

                <!-- ============================================================== -->
                <!-- 2. IDENTITAS & BIODATA PENGGUNA JASA                           -->
                <!-- ============================================================== -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 sm:p-6 space-y-5">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                        <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-700 border border-purple-100 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-black uppercase tracking-tight text-slate-800">
                                2. Identitas Pengguna Jasa (Pasien Walk-in)
                            </h2>
                            <p class="text-[11px] text-slate-500">
                                Masukkan biodata lengkap sesuai KTP / Paspor pengguna jasa
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- Nama Lengkap Sesuai KTP -->
                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Nama Lengkap Sesuai KTP <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.nama"
                                type="text"
                                placeholder="Contoh: AHMAD SUBARJA"
                                class="w-full py-2 px-3 text-xs uppercase rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition placeholder-slate-400 font-semibold text-slate-800"
                            />
                            <span v-if="form.errors.nama" class="text-xs text-rose-500 font-medium">
                                {{ form.errors.nama }}
                            </span>
                        </div>

                        <!-- No. Paspor -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Nomor Paspor (Opsional)
                            </label>
                            <input
                                v-model="form.no_passport"
                                type="text"
                                placeholder="Contoh: X1234567"
                                class="w-full py-2 px-3 text-xs uppercase font-mono rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition placeholder-slate-400"
                            />
                        </div>

                        <!-- Nama Sesuai Paspor -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Nama Sesuai Paspor (Opsional)
                            </label>
                            <input
                                v-model="form.nama_passport"
                                type="text"
                                placeholder="Diisi jika berbeda dengan KTP"
                                class="w-full py-2 px-3 text-xs uppercase rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition placeholder-slate-400"
                            />
                        </div>

                        <!-- Tanggal Lahir -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Tanggal Lahir <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.tanggal_lahir"
                                type="date"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition text-slate-800 font-medium"
                            />
                            <span v-if="form.errors.tanggal_lahir" class="text-xs text-rose-500 font-medium">
                                {{ form.errors.tanggal_lahir }}
                            </span>
                        </div>

                        <!-- Usia -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Usia (Tahun)
                            </label>
                            <input
                                v-model="form.usia"
                                type="number"
                                min="0"
                                max="130"
                                placeholder="Otomatis terhitung"
                                class="w-full py-2 px-3 text-xs font-mono rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                            />
                        </div>

                        <!-- Jenis Kelamin -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Jenis Kelamin <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <label
                                    :class="form.jenis_kelamin === 'L' ? 'bg-teal-50 border-[#00B9AD] text-[#008a82] font-bold' : 'bg-white border-slate-200 text-slate-700'"
                                    class="flex items-center justify-center gap-2 py-2 px-3 rounded-xl border text-xs cursor-pointer transition select-none"
                                >
                                    <input type="radio" value="L" v-model="form.jenis_kelamin" class="sr-only" />
                                    <span>Laki-Laki</span>
                                </label>
                                <label
                                    :class="form.jenis_kelamin === 'P' ? 'bg-pink-50 border-pink-400 text-pink-700 font-bold' : 'bg-white border-slate-200 text-slate-700'"
                                    class="flex items-center justify-center gap-2 py-2 px-3 rounded-xl border text-xs cursor-pointer transition select-none"
                                >
                                    <input type="radio" value="P" v-model="form.jenis_kelamin" class="sr-only" />
                                    <span>Perempuan</span>
                                </label>
                            </div>
                            <span v-if="form.errors.jenis_kelamin" class="text-xs text-rose-500 font-medium">
                                {{ form.errors.jenis_kelamin }}
                            </span>
                        </div>

                        <!-- No. HP / WhatsApp -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                No. HP / WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.no_hp"
                                type="text"
                                placeholder="Contoh: 08123456789"
                                class="w-full py-2 px-3 text-xs font-mono rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                            />
                            <span v-if="form.errors.no_hp" class="text-xs text-rose-500 font-medium">
                                {{ form.errors.no_hp }}
                            </span>
                        </div>

                        <!-- Email -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Alamat Email (Opsional)
                            </label>
                            <input
                                v-model="form.email"
                                type="email"
                                placeholder="nama@email.com"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                            />
                        </div>

                        <!-- Tinggi & Berat Badan -->
                        <div class="space-y-1.5 sm:col-span-2 lg:col-span-1">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        TB (cm)
                                    </label>
                                    <input
                                        v-model="form.tinggi_badan"
                                        type="number"
                                        step="0.01"
                                        placeholder="165.7"
                                        class="w-full py-2 px-3 text-xs font-mono rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        BB (kg)
                                    </label>
                                    <input
                                        v-model="form.berat_badan"
                                        type="number"
                                        step="0.01"
                                        placeholder="50.6"
                                        class="w-full py-2 px-3 text-xs font-mono rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Negara Tujuan -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Negara Tujuan <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.negara_tujuan"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition bg-white text-slate-800 font-semibold"
                            >
                                <option value="" disabled>-- Pilih Negara Tujuan --</option>
                                <option v-for="c in countryList" :key="c" :value="c">
                                    {{ c }}
                                </option>
                            </select>
                            <span v-if="form.errors.negara_tujuan" class="text-xs text-rose-500 font-medium">
                                {{ form.errors.negara_tujuan }}
                            </span>
                        </div>

                        <!-- Tanggal Berangkat -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Tanggal Berangkat (Opsional)
                            </label>
                            <input
                                v-model="form.tanggal_berangkat"
                                type="date"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition text-slate-800"
                            />
                        </div>
                    </div>
                </div>

                <!-- ============================================================== -->
                <!-- 3. KUESIONER SCREENING KESEHATAN TAHAP I                        -->
                <!-- ============================================================== -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 sm:p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-black uppercase tracking-tight text-slate-800">
                                    3. Kuesioner Screening Kesehatan Tahap I
                                </h2>
                                <p class="text-[11px] text-slate-500">
                                    Tanyakan secara langsung kepada pengguna jasa riwayat kesehatan di bawah ini
                                </p>
                            </div>
                        </div>

                        <button
                            @click="setAllTidak"
                            type="button"
                            class="text-[11px] font-bold text-teal-700 hover:text-teal-800 bg-teal-50 px-2.5 py-1 rounded-lg border border-teal-200 self-start sm:self-auto transition"
                        >
                            Reset Semua Jawaban ke "Tidak"
                        </button>
                    </div>

                    <!-- Kelompok A: Riwayat Kesehatan Umum -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#00B9AD]"></span>
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">
                                A. Riwayat Kesehatan Umum ({{ pertanyaanUmum.length }} Pertanyaan)
                            </h3>
                        </div>

                        <div class="space-y-2.5">
                            <div
                                v-for="(q, idx) in pertanyaanUmum"
                                :key="q.id_pertanyaan_screening"
                                class="p-3.5 rounded-xl border border-slate-200/90 bg-slate-50/50 hover:bg-slate-50 transition space-y-2.5"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                        <span class="w-5 h-5 rounded-md bg-white border border-slate-200 text-slate-600 font-mono font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">
                                            {{ idx + 1 }}
                                        </span>
                                        <p class="text-xs text-slate-800 font-semibold leading-relaxed">
                                            {{ q.pertanyaan }}
                                        </p>
                                    </div>

                                    <!-- Toggle Ya / Tidak -->
                                    <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                        <button
                                            type="button"
                                            @click="form.jawaban[q.id_pertanyaan_screening] = 0; form.keterangan[q.id_pertanyaan_screening] = ''"
                                            :class="form.jawaban[q.id_pertanyaan_screening] === 0
                                                ? 'bg-emerald-600 text-white font-black shadow-2xs'
                                                : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                                            class="px-3 py-1 rounded-lg text-xs transition"
                                        >
                                            Tidak
                                        </button>
                                        <button
                                            type="button"
                                            @click="form.jawaban[q.id_pertanyaan_screening] = 1"
                                            :class="form.jawaban[q.id_pertanyaan_screening] === 1
                                                ? 'bg-amber-600 text-white font-black shadow-2xs'
                                                : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                                            class="px-3 py-1 rounded-lg text-xs transition"
                                        >
                                            Ya
                                        </button>
                                    </div>
                                </div>

                                <!-- Text Input Keterangan Jika "Ya" -->
                                <div v-if="form.jawaban[q.id_pertanyaan_screening] === 1" class="pt-2 border-t border-slate-200">
                                    <input
                                        v-model="form.keterangan[q.id_pertanyaan_screening]"
                                        type="text"
                                        placeholder="Keterangan tambahan / rincian riwayat..."
                                        class="w-full py-1.5 px-3 text-xs rounded-lg border border-amber-300 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 bg-white"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kelompok B: Gejala Tuberkulosis (TBC) -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">
                                B. Skrining Gejala Tuberkulosis / TBC ({{ pertanyaanTBC.length }} Pertanyaan)
                            </h3>
                        </div>

                        <div class="space-y-2.5">
                            <div
                                v-for="(q, idx) in pertanyaanTBC"
                                :key="q.id_pertanyaan_screening"
                                class="p-3.5 rounded-xl border border-slate-200/90 bg-slate-50/50 hover:bg-slate-50 transition space-y-2.5"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                        <span class="w-5 h-5 rounded-md bg-white border border-slate-200 text-slate-600 font-mono font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">
                                            {{ idx + 1 }}
                                        </span>
                                        <p class="text-xs text-slate-800 font-semibold leading-relaxed">
                                            {{ q.pertanyaan }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                        <button
                                            type="button"
                                            @click="form.jawaban[q.id_pertanyaan_screening] = 0; form.keterangan[q.id_pertanyaan_screening] = ''"
                                            :class="form.jawaban[q.id_pertanyaan_screening] === 0
                                                ? 'bg-emerald-600 text-white font-black shadow-2xs'
                                                : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                                            class="px-3 py-1 rounded-lg text-xs transition"
                                        >
                                            Tidak
                                        </button>
                                        <button
                                            type="button"
                                            @click="form.jawaban[q.id_pertanyaan_screening] = 1"
                                            :class="form.jawaban[q.id_pertanyaan_screening] === 1
                                                ? 'bg-amber-600 text-white font-black shadow-2xs'
                                                : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                                            class="px-3 py-1 rounded-lg text-xs transition"
                                        >
                                            Ya
                                        </button>
                                    </div>
                                </div>

                                <div v-if="form.jawaban[q.id_pertanyaan_screening] === 1" class="pt-2 border-t border-slate-200">
                                    <input
                                        v-model="form.keterangan[q.id_pertanyaan_screening]"
                                        type="text"
                                        placeholder="Keterangan gejala TBC..."
                                        class="w-full py-1.5 px-3 text-xs rounded-lg border border-amber-300 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 bg-white"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kelompok C: Khusus Wanita Usia Subur (WUS) -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-pink-500"></span>
                                <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">
                                    C. Khusus Wanita Usia Subur / WUS
                                </h3>
                            </div>
                            <span v-if="form.jenis_kelamin === 'L'" class="text-[10px] text-slate-400 italic">
                                Dilewati (Pasien Laki-laki)
                            </span>
                        </div>

                        <div v-if="form.jenis_kelamin === 'L'" class="p-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400 text-center">
                            Bagian ini otomatis dilewati karena jenis kelamin yang dipilih adalah Laki-laki.
                        </div>

                        <div v-else class="space-y-2.5">
                            <div
                                v-for="(q, idx) in pertanyaanWUS"
                                :key="q.id_pertanyaan_screening"
                                class="p-3.5 rounded-xl border border-pink-200 bg-pink-50/20 hover:bg-pink-50/40 transition space-y-2.5"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                        <span class="w-5 h-5 rounded-md bg-white border border-pink-200 text-pink-700 font-mono font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">
                                            {{ idx + 1 }}
                                        </span>
                                        <p class="text-xs text-slate-800 font-semibold leading-relaxed">
                                            {{ q.pertanyaan }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                        <button
                                            type="button"
                                            @click="form.jawaban[q.id_pertanyaan_screening] = 0; form.keterangan[q.id_pertanyaan_screening] = 'Akan dilakukan tes kehamilan urine di tempat'"
                                            :class="form.jawaban[q.id_pertanyaan_screening] === 0
                                                ? 'bg-emerald-600 text-white font-black shadow-2xs'
                                                : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                                            class="px-3 py-1 rounded-lg text-xs transition"
                                        >
                                            Tidak
                                        </button>
                                        <button
                                            type="button"
                                            @click="form.jawaban[q.id_pertanyaan_screening] = 1; form.keterangan[q.id_pertanyaan_screening] = 'Membawa hasil tes kehamilan'"
                                            :class="form.jawaban[q.id_pertanyaan_screening] === 1
                                                ? 'bg-amber-600 text-white font-black shadow-2xs'
                                                : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                                            class="px-3 py-1 rounded-lg text-xs transition"
                                        >
                                            Ya
                                        </button>
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-pink-100">
                                    <input
                                        v-model="form.keterangan[q.id_pertanyaan_screening]"
                                        type="text"
                                        placeholder="Catatan hasil tes kehamilan..."
                                        class="w-full py-1.5 px-3 text-xs rounded-lg border border-pink-200 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 bg-white"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================================================== -->
                <!-- 4. TOMBOL SIMPAN                                -->
                <!-- ============================================================== -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 sm:p-6 space-y-4">
                    <!-- Action Buttons -->
                    <div class="flex items-center justify-between pt-2">
                        <button
                            type="button"
                            @click="resetFormForNextPatient"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Bersihkan Form
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-2.5 rounded-xl text-xs font-black text-white bg-[#00B9AD] hover:bg-[#008a82] shadow-sm shadow-[#00B9AD]/30 transition disabled:opacity-50 flex items-center gap-2"
                        >
                            <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan & Daftarkan Pengguna Jasa</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL PRATINJAU & CETAK TIKET ANTRIAN PASIEN                   -->
        <!-- ============================================================== -->
        <div
            v-if="isTicketModalOpen && activeTicket"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click.self="closeTicketModal"
        >
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-sm overflow-hidden flex flex-col animate-in fade-in zoom-in-95 duration-150">
                <!-- Modal Header -->
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-teal-50/60 print:hidden">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Pendaftaran Berhasil!</span>
                    </span>
                    <button @click="closeTicketModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Printable Ticket Area -->
                <div id="printableTicketArea" class="p-6 text-center font-mono text-slate-800 bg-white select-none">
                    <!-- Ticket Header -->
                    <div class="border-b-2 border-dashed border-slate-300 pb-3 mb-4">
                        <div class="flex justify-center mb-1.5">
                            <img src="/img/logo.png" alt="Logo" class="h-10 w-auto object-contain mx-auto" />
                        </div>
                        <p class="text-[10px] font-bold tracking-tight text-slate-600 uppercase">
                            KEMENTERIAN KESEHATAN RI
                        </p>
                        <p class="text-xs font-extrabold uppercase leading-tight text-slate-900">
                            BKK KELAS I BANDUNG
                        </p>
                        <p class="text-[10px] font-semibold text-[#008a82] mt-0.5">
                            {{ activeTicket.unit_kerja?.nama_unit_kerja || activeTicket.unitKerja?.nama_unit_kerja || 'Pelayanan Vaksinasi' }}
                        </p>
                    </div>

                    <!-- Nomor Antrian Section -->
                    <div class="py-2 my-2">
                        <span class="text-[10px] font-bold tracking-widest uppercase text-slate-500 block mb-1">
                            NOMOR ANTRIAN
                        </span>
                        <div class="text-5xl font-black tracking-wider text-slate-900 my-1 font-mono">
                            {{ activeTicket.antrian?.no_antrian || 'A-001' }}
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700 tracking-wider">
                            {{ activeTicket.antrian?.loket || 'PEMERIKSAAN KESEHATAN' }}
                        </span>
                    </div>

                    <!-- Detail Pasien -->
                    <div class="border-t border-b border-dashed border-slate-300 py-3 my-3 text-left text-[11px] space-y-1 leading-tight text-slate-700 font-sans">
                        <div class="flex justify-between">
                            <span class="text-slate-500">ID Reg:</span>
                            <span class="font-mono font-bold">#REG-{{ String(activeTicket.id_pendaftaran).padStart(6, '0') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama:</span>
                            <span class="font-bold truncate max-w-[180px]">{{ activeTicket.pengguna_jasa?.nama || activeTicket.penggunaJasa?.nama }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Negara:</span>
                            <span class="font-bold">{{ activeTicket.pengguna_jasa?.negara_tujuan || activeTicket.penggunaJasa?.negara_tujuan }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tanggal:</span>
                            <span class="font-bold">{{ formatTanggalIndo(activeTicket.tanggal_pendaftaran) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Waktu:</span>
                            <span class="font-bold">{{ formatWaktu(activeTicket.tanggal_pendaftaran) }}</span>
                        </div>
                    </div>

                    <p class="text-[10px] text-slate-500 italic">
                        Harap menunggu hingga nomor antrian Anda dipanggil di loket pemeriksaan kesehatan.
                    </p>

                    <!-- Area Paraf Vaksinator -->
                    <div class="mt-4 pt-3 border-t border-dashed border-slate-300 text-center font-sans">
                        <p class="text-xs font-bold text-slate-800">Paraf Vaksinator</p>
                        <div class="h-12 flex items-end justify-center">
                            <div class="w-36 border-b border-slate-400"></div>
                        </div>
                    </div>

                    <p class="text-[9px] text-slate-400 mt-3 font-mono">SISOVI &bull; IT BKK Kelas I Bandung</p>
                </div>

                <!-- Modal Actions -->
                <div class="px-5 py-4 bg-slate-50 border-t border-slate-100 flex flex-col gap-2 print:hidden">
                    <button
                        @click="printTicket"
                        type="button"
                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#008a82] shadow-sm shadow-[#00B9AD]/30 transition flex items-center justify-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak Tiket Antrian</span>
                    </button>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            @click="router.visit(route('antrian.index'))"
                            type="button"
                            class="py-2 px-3 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition text-center"
                        >
                            Buka Antrian
                        </button>
                        <button
                            @click="resetFormForNextPatient"
                            type="button"
                            class="py-2 px-3 rounded-xl border border-teal-200 text-xs font-bold text-teal-700 bg-teal-50 hover:bg-teal-100 transition text-center"
                        >
                            Pasien Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    body * {
        visibility: hidden !important;
    }
    #printableTicketArea,
    #printableTicketArea * {
        visibility: visible !important;
    }
    #printableTicketArea {
        position: fixed !important;
        left: 0 !important;
        top: 0 !important;
        width: 80mm !important;
        margin: 0 !important;
        padding: 5mm !important;
        box-shadow: none !important;
        border: none !important;
    }
}
</style>
