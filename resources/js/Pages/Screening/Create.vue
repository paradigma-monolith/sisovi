<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

const props = defineProps({
    unitKerjaList: {
        type: Array,
        default: () => [],
    },
    pelayananUnitKerja: {
        type: Array,
        default: () => [],
    },
    pertanyaanList: {
        type: Array,
        default: () => [],
    },
});

const currentYear = computed(() => new Date().getFullYear());

// Form state
const form = useForm({
    id_unit_kerja: '',
    pelayanan_ids: [],
    nama: '',
    nama_passport: '',
    no_passport: '',
    tanggal_lahir: '',
    usia: '',
    jenis_kelamin: '',
    no_hp: '',
    email: '',
    tinggi_badan: '',
    berat_badan: '',
    negara_tujuan: '',
    tanggal_berangkat: '',
    jawaban: {},
    keterangan: {},
    pernyataan: false,
});

// Inisialisasi default jawaban ke 0 (Tidak) untuk semua pertanyaan kecuali WUS
props.pertanyaanList.forEach((q) => {
    if ((q.kategori || '').toLowerCase() !== 'wus') {
        form.jawaban[q.id_pertanyaan_screening] = 0;
    }
});

// Daftar Lengkap Negara Tujuan (ISO & Bahasa Indonesia)
const countryList = [
    'Afganistan', 'Afrika Selatan', 'Afrika Tengah', 'Albania', 'Aljazair', 'Amerika Serikat',
    'Andorra', 'Angola', 'Antigua dan Barbuda', 'Arab Saudi', 'Argentina', 'Armenia',
    'Australia', 'Austria', 'Azerbaijan', 'Bahama', 'Bahrain', 'Bangladesh', 'Barbados',
    'Belarus', 'Belgia', 'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia dan Herzegovina',
    'Botswana', 'Brasil', 'Britania Raya (Inggris)', 'Brunei Darussalam', 'Bulgaria',
    'Burkina Faso', 'Burundi', 'Ceko', 'Chad', 'Chili', 'Denmark', 'Djibouti', 'Dominika',
    'Ekuador', 'El Salvador', 'Eritrea', 'Estonia', 'Eswatini', 'Etiopia', 'Fiji',
    'Filipina', 'Finlandia', 'Gabon', 'Gambia', 'Georgia', 'Ghana', 'Grenada', 'Guatemala',
    'Guinea', 'Guinea-Bissau', 'Guinea Khatulistiwa', 'Guyana', 'Haiti', 'Honduras',
    'Hongaria', 'India', 'Indonesia', 'Irak', 'Iran', 'Irlandia', 'Islandia', 'Israel',
    'Italia', 'Jamaika', 'Jepang', 'Jerman', 'Kamboja', 'Kamerun', 'Kanada', 'Kazakhstan',
    'Kenya', 'Kirgizstan', 'Kiribati', 'Kolombia', 'Komoro', 'Kongo', 'Korea Selatan',
    'Korea Utara', 'Kosta Rika', 'Kroasia', 'Kuba', 'Kuwait', 'Laos', 'Latvia', 'Lebanon',
    'Lesotho', 'Liberia', 'Libya', 'Liechtenstein', 'Lituania', 'Luksemburg', 'Madagaskar',
    'Maladewa', 'Malawi', 'Malaysia', 'Mali', 'Malta', 'Maroko', 'Marshall', 'Mauritania',
    'Mauritius', 'Meksiko', 'Mesir', 'Mikronesia', 'Moldova', 'Monako', 'Mongolia',
    'Montenegro', 'Mozambik', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Niger', 'Nigeria',
    'Nikaragua', 'Norwegia', 'Oman', 'Pakistan', 'Palau', 'Palestina', 'Panama',
    'Pantai Gading', 'Papua Nugini', 'Paraguay', 'Peru', 'Polandia', 'Portugal', 'Prancis',
    'Qatar', 'Republik Afrika Tengah', 'Republik Demokratik Kongo', 'Republik Dominika',
    'Rumania', 'Rusia', 'Rwanda', 'Saint Kitts dan Nevis', 'Saint Lucia',
    'Saint Vincent dan Grenadines', 'Samoa', 'San Marino', 'Sao Tome dan Principe',
    'Selandia Baru', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone', 'Singapura',
    'Siprus', 'Slowakia', 'Slovenia', 'Solomon', 'Somalia', 'Spanyol', 'Sri Lanka',
    'Sudan', 'Sudan Selatan', 'Suriah', 'Suriname', 'Swedia', 'Swiss', 'Tajikistan',
    'Tanjung Verde', 'Tanzania', 'Thailand', 'Timor Leste', 'Togo', 'Tonga',
    'Trinidad dan Tobago', 'Tunisia', 'Turki', 'Turkmenistan', 'Tuvalu', 'Uganda',
    'Ukraina', 'Uni Emirat Arab', 'Uruguay', 'Uzbekistan', 'Vanuatu', 'Vatikan',
    'Venezuela', 'Vietnam', 'Yaman', 'Yordania', 'Yunani', 'Zambia', 'Zimbabwe'
];

// Daftar pelayanan yang pendaftarannya dibuka sesuai unit kerja yang dipilih
const filteredPelayanan = computed(() => {
    if (!form.id_unit_kerja) return [];
    return props.pelayananUnitKerja.filter(
        (item) => Number(item.id_unit_kerja) === Number(form.id_unit_kerja) && item.is_pendaftaran_buka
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

// Hitung usia otomatis dari tanggal lahir
watch(
    () => form.tanggal_lahir,
    (newDate) => {
        if (!newDate) return;
        const birthDate = new Date(newDate);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const m = today.getMonth() - birthDate.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        if (age >= 0 && age <= 150) {
            form.usia = age;
        }
    }
);

// Format Rupiah helper
const formatRupiah = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(num);
};

// Daftar pertanyaan yang tampil berurutan (tanpa kategori):
// Khusus WUS hanya ditampilkan jika jenis kelamin perempuan (P)
const visiblePertanyaanList = computed(() => {
    return props.pertanyaanList.filter((q) => {
        const cat = (q.kategori || '').toLowerCase();
        if (cat === 'wus') {
            return form.jenis_kelamin === 'P';
        }
        return true;
    });
});

// Set jawaban pertanyaan screening dan otomatis set keterangan untuk WUS
const setJawaban = (pertanyaan, val) => {
    form.jawaban[pertanyaan.id_pertanyaan_screening] = val;
    if ((pertanyaan.kategori || '').toLowerCase() === 'wus') {
        if (val === 1) {
            form.keterangan[pertanyaan.id_pertanyaan_screening] = 'Harap membawa hasil pemeriksaan.';
        } else {
            form.keterangan[pertanyaan.id_pertanyaan_screening] = 'Akan dilakukan pemeriksaan kehamilan di tempat pelayanan (tidak dipungut biaya pemeriksaan).';
        }
    }
};

// Select All Ya / Select All Tidak
const selectAllYa = () => {
    visiblePertanyaanList.value.forEach((q) => {
        setJawaban(q, 1);
    });
};

const selectAllTidak = () => {
    visiblePertanyaanList.value.forEach((q) => {
        setJawaban(q, 0);
    });
};

// Pantau perubahan jenis kelamin:
// Jika Perempuan (P), tampilkan WUS (tanpa set default jawaban)
// Jika Laki-laki (L), sembunyikan WUS dan bersihkan jawaban/keterangan WUS
watch(
    () => form.jenis_kelamin,
    (newVal) => {
        props.pertanyaanList.forEach((q) => {
            if ((q.kategori || '').toLowerCase() === 'wus') {
                if (newVal !== 'P') {
                    delete form.jawaban[q.id_pertanyaan_screening];
                    delete form.keterangan[q.id_pertanyaan_screening];
                }
            }
        });
    }
);

// Hitung progres pertanyaan terjawab
const answeredCount = computed(() => {
    return visiblePertanyaanList.value.filter(
        (q) => form.jawaban[q.id_pertanyaan_screening] !== undefined && form.jawaban[q.id_pertanyaan_screening] !== null
    ).length;
});

// Submit form
const submit = () => {
    form.post(route('screening.store'), {
        preserveScroll: true,
        onError: () => {
            // Scroll ke elemen error pertama
            setTimeout(() => {
                const firstError = document.querySelector('.border-red-400, .text-red-600');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        },
    });
};
</script>

<template>
    <Head title="Screening Kesehatan Pengguna Jasa - SISOVI BKK Kelas I Bandung" />

    <div class="min-h-screen bg-slate-50 font-sans text-slate-800 flex flex-col justify-between selection:bg-[#00B9AD] selection:text-white">
        <!-- Top Accent 4-Color Strip -->
        <div class="w-full h-2 flex">
            <div class="flex-1 bg-[#00B9AD]"></div>
            <div class="flex-1 bg-[#CDDC29]"></div>
            <div class="flex-1 bg-[#60C0D0]"></div>
            <div class="flex-1 bg-[#D88D2B]"></div>
        </div>

        <!-- Header Bar -->
        <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30 shadow-sm">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <ApplicationLogo class="w-10 h-10 shrink-0" />
                    <div class="border-l border-slate-300 pl-3">
                        <div class="flex items-center gap-2">
                            <span class="text-lg sm:text-xl font-black text-slate-800 tracking-tight">
                                <span class="text-[#00B9AD]">SI</span>SOVI
                            </span>
                            <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase bg-[#00B9AD]/10 text-[#00B9AD]">
                                Tahap I
                            </span>
                        </div>
                        <p class="text-[11px] sm:text-xs text-slate-500 font-medium line-clamp-1">
                            Screening Online Vaksinasi Internasional &bull; BKK Kelas I Bandung
                        </p>
                    </div>
                </div>

                <Link
                    :href="route('login')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-[#00B9AD] hover:text-white transition duration-150 border border-slate-200 shadow-xs"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Login Petugas</span>
                </Link>
            </div>
        </header>

        <!-- Main Form Container -->
        <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
            
            <!-- Hero Title & Instructions Banner -->
            <div class="mb-8 rounded-2xl bg-gradient-to-br from-[#00B9AD] via-[#009b91] to-[#008a82] text-white p-6 sm:p-8 shadow-lg shadow-[#00B9AD]/20 relative overflow-hidden">
                <div class="pointer-events-none absolute -right-12 -bottom-12 w-64 h-64 rounded-full bg-white/10 blur-2xl"></div>
                <div class="pointer-events-none absolute top-0 right-1/4 w-32 h-32 rounded-full bg-[#CDDC29]/20 blur-xl"></div>
                
                <div class="relative z-10">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 backdrop-blur-xs text-xs font-semibold text-white mb-3">
                        <svg class="w-4 h-4 text-[#CDDC29]" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <span>Formulir Screening Mandiri Calon Penerima Vaksinasi</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Screening Kesehatan Online (TAHAP I)
                    </h1>
                    <p class="mt-2 text-xs sm:text-sm text-emerald-50 max-w-2xl leading-relaxed">
                        Silakan lengkapi formulir riwayat kesehatan ini dengan jujur dan teliti sebelum melaksanakan tindakan vaksinasi internasional. Seluruh data yang diisi terjamin kerahasiaannya.
                    </p>
                </div>
            </div>

            <!-- Error Banner Summary if any errors -->
            <div
                v-if="Object.keys(form.errors).length > 0"
                class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm flex items-start gap-3 shadow-xs"
            >
                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="font-bold">Mohon periksa kembali isian formulir Anda:</p>
                    <ul class="list-disc list-inside text-xs mt-1 space-y-0.5">
                        <li v-for="(errMsg, errKey) in form.errors" :key="errKey">
                            {{ errMsg }}
                        </li>
                    </ul>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-8">

                <!-- ================= BAGIAN 1: UNIT KERJA & JENIS PELAYANAN ================= -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-[#00B9AD] text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                1
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-800">
                                    Lokasi Unit Kerja & Pilihan Vaksinasi
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Pilih lokasi pelayanan BKK Kelas I Bandung dan jenis vaksinasi yang dituju
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 space-y-6">
                        <!-- Dropdown Unit Kerja (Paling Awal Diisi) -->
                        <div>
                            <label for="id_unit_kerja" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Unit Kerja Pelayanan <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <select
                                    id="id_unit_kerja"
                                    v-model="form.id_unit_kerja"
                                    @change="onUnitKerjaChange"
                                    required
                                    class="block w-full rounded-xl border-slate-300 py-3 pl-4 pr-10 text-sm text-slate-800 font-medium focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.id_unit_kerja }"
                                >
                                    <option value="" disabled>-- Pilih Unit Kerja BKK Kelas I Bandung --</option>
                                    <option
                                        v-for="uk in unitKerjaList"
                                        :key="uk.id || uk.id_unit_kerja"
                                        :value="uk.id || uk.id_unit_kerja"
                                    >
                                        {{ uk.nama_unit_kerja || uk.unit_kerja }} {{ uk.lokasi ? `(${uk.lokasi})` : '' }}
                                    </option>
                                </select>
                            </div>
                            <p v-if="form.errors.id_unit_kerja" class="mt-1.5 text-xs text-red-600">
                                {{ form.errors.id_unit_kerja }}
                            </p>
                        </div>

                        <!-- Jenis Pelayanan Vaksinasi (Berdasarkan Unit Kerja Terpilih) -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Jenis Pelayanan Vaksinasi <span class="text-red-500">*</span>
                                </label>
                                <span v-if="form.id_unit_kerja && filteredPelayanan.length > 0" class="text-xs text-slate-500">
                                    Pilih satu atau lebih vaksin yang dibutuhkan
                                </span>
                            </div>

                            <!-- State 1: Belum pilih Unit Kerja -->
                            <div
                                v-if="!form.id_unit_kerja"
                                class="p-5 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 text-center"
                            >
                                <svg class="w-8 h-8 text-slate-400 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <p class="text-xs font-medium text-slate-500">
                                    Silakan pilih <strong>Unit Kerja</strong> terlebih dahulu untuk melihat daftar pelayanan vaksinasi yang tersedia.
                                </p>
                            </div>

                            <!-- State 2: Unit Kerja dipilih tapi tidak ada layanan vaksinasi aktif -->
                            <div
                                v-else-if="filteredPelayanan.length === 0"
                                class="p-5 rounded-xl border border-amber-200 bg-amber-50/60 text-center"
                            >
                                <svg class="w-8 h-8 text-amber-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <p class="text-xs font-semibold text-amber-800">
                                    Saat ini belum ada pelayanan vaksinasi yang aktif di unit kerja yang Anda pilih.
                                </p>
                                <p class="text-xs text-amber-600 mt-0.5">
                                    Silakan pilih unit kerja lain atau hubungi petugas BKK Bandung.
                                </p>
                            </div>

                            <!-- State 3: Tampil daftar vaksinasi yang tersedia -->
                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <div
                                    v-for="item in filteredPelayanan"
                                    :key="item.id_jenis_pelayanan_unit_kerja"
                                    @click="togglePelayanan(item.id_jenis_pelayanan_unit_kerja)"
                                    class="relative p-4 rounded-xl border-2 cursor-pointer transition-all duration-150 select-none flex flex-col justify-between"
                                    :class="[
                                        form.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)
                                            ? 'border-[#00B9AD] bg-[#00B9AD]/5 shadow-sm ring-1 ring-[#00B9AD]'
                                            : 'border-slate-200 hover:border-slate-300 bg-white hover:bg-slate-50/80'
                                    ]"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="w-5 h-5 rounded-md flex items-center justify-center border transition"
                                                :class="[
                                                    form.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)
                                                        ? 'bg-[#00B9AD] border-[#00B9AD] text-white'
                                                        : 'border-slate-300 bg-white'
                                                ]"
                                            >
                                                <svg
                                                    v-if="form.pelayanan_ids.includes(item.id_jenis_pelayanan_unit_kerja)"
                                                    class="w-3.5 h-3.5"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                >
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </div>
                                            <span class="font-bold text-sm text-slate-800">
                                                {{ item.jenis_pelayanan?.nama_pelayanan }}
                                            </span>
                                        </div>

                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-[#60C0D0]/20 text-[#008a82]">
                                            Vaksin
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <p v-if="form.errors.pelayanan_ids" class="mt-1.5 text-xs text-red-600">
                                {{ form.errors.pelayanan_ids }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- ================= BAGIAN 2: DATA PENGGUNA JASA ================= -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-[#00B9AD] text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                2
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-800">
                                    Identitas Calon Penerima Vaksinasi
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Masukkan biodata pendaftar sesuai dokumen resmi (KTP / Passport)
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <!-- Nama Lengkap Sesuai KTP -->
                        <div class="sm:col-span-2 lg:col-span-1">
                            <label for="nama" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Lengkap (KTP) <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="nama"
                                v-model="form.nama"
                                @input="form.nama = form.nama.toUpperCase()"
                                type="text"
                                required
                                placeholder="NAMA LENGKAP SESUAI KTP"
                                class="uppercase font-semibold block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.nama }"
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-red-600">
                                {{ form.errors.nama }}
                            </p>
                        </div>

                        <!-- Nama Sesuai Passport -->
                        <div>
                            <label for="nama_passport" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Sesuai Paspor
                            </label>
                            <input
                                id="nama_passport"
                                v-model="form.nama_passport"
                                @input="form.nama_passport = form.nama_passport.toUpperCase()"
                                type="text"
                                placeholder="CONTOH: AHMAD SUBAGJA"
                                class="uppercase font-semibold block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                            />
                            <span class="text-[11px] text-slate-400 mt-0.5 block">Boleh dikosongkan jika belum memiliki paspor</span>
                        </div>

                        <!-- Nomor Passport -->
                        <div>
                            <label for="no_passport" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nomor Paspor
                            </label>
                            <input
                                id="no_passport"
                                v-model="form.no_passport"
                                @input="form.no_passport = form.no_passport.toUpperCase()"
                                type="text"
                                placeholder="CONTOH: X1234567"
                                class="uppercase font-mono font-semibold block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                            />
                            <span class="text-[11px] text-slate-400 mt-0.5 block">Dapat disiapkan pada Tahap II</span>
                        </div>

                        <!-- Tanggal Lahir -->
                        <div>
                            <label for="tanggal_lahir" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Tanggal Lahir <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="tanggal_lahir"
                                v-model="form.tanggal_lahir"
                                type="date"
                                required
                                class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.tanggal_lahir }"
                            />
                            <p v-if="form.errors.tanggal_lahir" class="mt-1 text-xs text-red-600">
                                {{ form.errors.tanggal_lahir }}
                            </p>
                        </div>

                        <!-- Usia (Tahun) -->
                        <div>
                            <label for="usia" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Usia (Tahun)
                            </label>
                            <div class="relative">
                                <input
                                    id="usia"
                                    v-model="form.usia"
                                    type="number"
                                    min="0"
                                    max="150"
                                    placeholder="Terhitung otomatis"
                                    class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                />
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 pointer-events-none">
                                    Tahun
                                </span>
                            </div>
                        </div>

                        <!-- Jenis Kelamin -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Jenis Kelamin <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <label
                                    class="flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer transition select-none text-sm font-semibold"
                                    :class="[
                                        form.jenis_kelamin === 'L'
                                            ? 'border-[#00B9AD] bg-[#00B9AD]/10 text-[#009b91]'
                                            : 'border-slate-300 text-slate-700 hover:bg-slate-50'
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        v-model="form.jenis_kelamin"
                                        value="L"
                                        class="sr-only"
                                    />
                                    <span>Laki-laki</span>
                                </label>
                                <label
                                    class="flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer transition select-none text-sm font-semibold"
                                    :class="[
                                        form.jenis_kelamin === 'P'
                                            ? 'border-[#00B9AD] bg-[#00B9AD]/10 text-[#009b91]'
                                            : 'border-slate-300 text-slate-700 hover:bg-slate-50'
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        v-model="form.jenis_kelamin"
                                        value="P"
                                        class="sr-only"
                                    />
                                    <span>Perempuan</span>
                                </label>
                            </div>
                            <p v-if="form.errors.jenis_kelamin" class="mt-1 text-xs text-red-600">
                                {{ form.errors.jenis_kelamin }}
                            </p>
                        </div>

                        <!-- Nomor HP / WhatsApp -->
                        <div>
                            <label for="no_hp" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nomor HP / WhatsApp <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="no_hp"
                                v-model="form.no_hp"
                                type="tel"
                                required
                                placeholder="08xxxxxxxxxx"
                                class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.no_hp }"
                            />
                            <p v-if="form.errors.no_hp" class="mt-1 text-xs text-red-600">
                                {{ form.errors.no_hp }}
                            </p>
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Alamat Email
                            </label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                placeholder="nama@email.com"
                                class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.email }"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Negara Tujuan -->
                        <div>
                            <label for="negara_tujuan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Negara Tujuan <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="negara_tujuan"
                                v-model="form.negara_tujuan"
                                required
                                class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs cursor-pointer font-medium"
                                :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-200': form.errors.negara_tujuan }"
                            >
                                <option value="" disabled>-- Pilih Negara Tujuan --</option>
                                <optgroup label="Tujuan Terpopuler (Vaksinasi / Ibadah)">
                                    <option value="Arab Saudi">Arab Saudi (Umrah / Haji)</option>
                                    <option value="Malaysia">Malaysia</option>
                                    <option value="Singapura">Singapura</option>
                                    <option value="Turki">Turki</option>
                                    <option value="Mesir">Mesir</option>
                                    <option value="Jepang">Jepang</option>
                                    <option value="Korea Selatan">Korea Selatan</option>
                                    <option value="Uni Emirat Arab">Uni Emirat Arab</option>
                                    <option value="Australia">Australia</option>
                                    <option value="Amerika Serikat">Amerika Serikat</option>
                                    <option value="Britania Raya (Inggris)">Britania Raya (Inggris)</option>
                                </optgroup>
                                <optgroup label="Semua Negara (A - Z)">
                                    <option v-for="c in countryList" :key="c" :value="c">
                                        {{ c }}
                                    </option>
                                </optgroup>
                            </select>
                            <p v-if="form.errors.negara_tujuan" class="mt-1 text-xs text-red-600">
                                {{ form.errors.negara_tujuan }}
                            </p>
                        </div>

                        <!-- Tanggal Keberangkatan -->
                        <div>
                            <label for="tanggal_berangkat" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Rencana Tanggal Keberangkatan
                            </label>
                            <input
                                id="tanggal_berangkat"
                                v-model="form.tanggal_berangkat"
                                type="date"
                                class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                            />
                        </div>

                        <!-- Tinggi Badan -->
                        <div>
                            <label for="tinggi_badan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Tinggi Badan (cm)
                            </label>
                            <div class="relative">
                                <input
                                    id="tinggi_badan"
                                    v-model="form.tinggi_badan"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="250"
                                    placeholder="Contoh: 165.7"
                                    class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                />
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 pointer-events-none">
                                    cm
                                </span>
                            </div>
                        </div>

                        <!-- Berat Badan -->
                        <div>
                            <label for="berat_badan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Berat Badan (kg)
                            </label>
                            <div class="relative">
                                <input
                                    id="berat_badan"
                                    v-model="form.berat_badan"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="300"
                                    placeholder="Contoh: 50.6"
                                    class="block w-full rounded-xl border-slate-300 py-2.5 px-3.5 text-sm text-slate-800 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition shadow-xs"
                                />
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 pointer-events-none">
                                    kg
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ================= BAGIAN 3: PERTANYAAN SCREENING KESEHATAN ================= -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-[#00B9AD] text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                3
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-800">
                                    Pertanyaan Screening Kesehatan
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Jawab pertanyaan berikut sesuai kondisi kesehatan saat ini (Ya = 1, Tidak = 0)
                                </p>
                            </div>
                        </div>

                        <!-- Quick Action Buttons: Select All Ya / Select All Tidak -->
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="selectAllTidak"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 shadow-2xs transition flex items-center gap-1.5"
                                title="Pilih 'Tidak' untuk semua pertanyaan screening"
                            >
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Pilih Semua Tidak</span>
                            </button>

                            <button
                                type="button"
                                @click="selectAllYa"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold text-[#009b91] bg-[#00B9AD]/10 hover:bg-[#00B9AD]/20 border border-[#00B9AD]/30 shadow-2xs transition flex items-center gap-1.5"
                                title="Pilih 'Ya' untuk semua pertanyaan screening"
                            >
                                <svg class="w-3.5 h-3.5 text-[#00B9AD]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Pilih Semua Ya</span>
                            </button>
                        </div>
                    </div>

                    <!-- Pertanyaan List (Tanpa Kategori, WUS Otomatis Muncul Hanya Jika Perempuan) -->
                    <div v-if="visiblePertanyaanList.length > 0" class="divide-y divide-slate-100 p-6 space-y-4">
                        <div
                            v-for="(pertanyaan, idx) in visiblePertanyaanList"
                            :key="pertanyaan.id_pertanyaan_screening"
                            class="pt-4 first:pt-0 space-y-2.5"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-3 flex-1">
                                    <span class="shrink-0 w-7 h-7 rounded-full bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center border border-slate-200 shadow-2xs">
                                        {{ idx + 1 }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800 leading-snug">
                                            {{ pertanyaan.pertanyaan }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Radio Buttons: Ya (1) / Tidak (0) -->
                                <div class="shrink-0 flex items-center gap-2 pl-10 sm:pl-0">
                                    <!-- Pilihan Tidak (value 0) -->
                                    <label
                                        @click="setJawaban(pertanyaan, 0)"
                                        class="flex items-center gap-2 px-3.5 py-1.5 rounded-lg border cursor-pointer select-none text-xs font-bold transition"
                                        :class="[
                                            form.jawaban[pertanyaan.id_pertanyaan_screening] === 0
                                                ? 'border-slate-400 bg-slate-200/70 text-slate-800 shadow-2xs ring-1 ring-slate-400'
                                                : 'border-slate-200 text-slate-600 hover:bg-slate-50'
                                        ]"
                                    >
                                        <input
                                            type="radio"
                                            :name="`jawaban_${pertanyaan.id_pertanyaan_screening}`"
                                            :value="0"
                                            :checked="form.jawaban[pertanyaan.id_pertanyaan_screening] === 0"
                                            class="sr-only"
                                        />
                                        <span>Tidak</span>
                                    </label>

                                    <!-- Pilihan Ya (value 1) -->
                                    <label
                                        @click="setJawaban(pertanyaan, 1)"
                                        class="flex items-center gap-2 px-3.5 py-1.5 rounded-lg border cursor-pointer select-none text-xs font-bold transition"
                                        :class="[
                                            form.jawaban[pertanyaan.id_pertanyaan_screening] === 1
                                                ? 'border-[#00B9AD] bg-[#00B9AD] text-white shadow-2xs ring-1 ring-[#00B9AD]'
                                                : 'border-slate-200 text-slate-600 hover:bg-slate-50'
                                        ]"
                                    >
                                        <input
                                            type="radio"
                                            :name="`jawaban_${pertanyaan.id_pertanyaan_screening}`"
                                            :value="1"
                                            :checked="form.jawaban[pertanyaan.id_pertanyaan_screening] === 1"
                                            class="sr-only"
                                        />
                                        <span>Ya</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Keterangan Khusus Screening WUS (Hanya Tampil Jika Perempuan) -->
                            <div
                                v-if="(pertanyaan.kategori || '').toLowerCase() === 'wus'"
                                class="pl-10"
                            >
                                <div
                                    v-if="form.jawaban[pertanyaan.id_pertanyaan_screening] === 1"
                                    class="p-3 rounded-xl bg-teal-50 border border-teal-200/90 text-xs text-[#008a82] flex items-start gap-2.5 shadow-2xs"
                                >
                                    <svg class="w-4 h-4 text-[#00B9AD] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div>
                                        <span class="font-bold block">Keterangan:</span>
                                        <span>Harap membawa hasil pemeriksaan.</span>
                                    </div>
                                </div>
                                <div
                                    v-else-if="form.jawaban[pertanyaan.id_pertanyaan_screening] === 0"
                                    class="p-3 rounded-xl bg-amber-50 border border-amber-200/90 text-xs text-amber-800 flex items-start gap-2.5 shadow-2xs"
                                >
                                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div>
                                        <span class="font-bold block">Keterangan:</span>
                                        <span>Akan dilakukan pemeriksaan kehamilan di tempat pelayanan (tidak dipungut biaya pemeriksaan).</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Input Keterangan bila dijawab Ya untuk Pertanyaan Non-WUS (opsional) -->
                            <div
                                v-else-if="form.jawaban[pertanyaan.id_pertanyaan_screening] === 1"
                                class="mt-2 pl-10"
                            >
                                <input
                                    v-model="form.keterangan[pertanyaan.id_pertanyaan_screening]"
                                    type="text"
                                    placeholder="Jelaskan kondisi atau reaksi yang dialami (opsional)..."
                                    class="w-full rounded-lg border-slate-300 py-1.5 px-3 text-xs text-slate-800 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD]"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Empty state if no questions -->
                    <div v-else class="p-8 text-center text-slate-400 text-xs">
                        Tidak ada pertanyaan screening yang tersedia.
                    </div>
                </div>

                <!-- ================= BAGIAN 4: PERNYATAAN CEKLIS (DI PALING BAWAH) ================= -->
                <div class="bg-white rounded-2xl border-2 border-[#00B9AD]/30 shadow-sm overflow-hidden transition">
                    <div class="p-6 bg-gradient-to-r from-[#00B9AD]/5 to-transparent">
                        <label class="flex items-start gap-3.5 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                v-model="form.pernyataan"
                                required
                                class="mt-1 h-5 w-5 rounded-md border-slate-300 text-[#00B9AD] focus:ring-[#00B9AD] transition shrink-0"
                                :class="{ 'border-red-400 ring-2 ring-red-200': form.errors.pernyataan }"
                            />
                            <div class="text-xs sm:text-sm text-slate-700 leading-relaxed font-medium">
                                <p>
                                    Dengan ini saya menyatakan data yang telah diisi adalah benar sesuai dengan kondisi kesehatan saat ini dan bersedia dilakukan tindakan vaksinasi, dokumen asli yang saya lampirkan, dan saya berkomitmen tidak akan memberikan hadiah, barang, uang, atau gratifikasi yang tidak sesuai dengan peraturan perundang-undangan kepada petugas dalam pelayanan vaksinasi.
                                </p>
                            </div>
                        </label>
                        <p v-if="form.errors.pernyataan" class="mt-2 pl-8 text-xs font-semibold text-red-600">
                            {{ form.errors.pernyataan }}
                        </p>
                    </div>
                </div>

                <!-- ================= BAGIAN 5: KETERANGAN DI BAGIAN PALING AKHIR ================= -->
                <div class="rounded-2xl border border-sky-200 bg-sky-50/70 p-6 shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="p-2 rounded-xl bg-[#00B9AD] text-white shrink-0 mt-0.5 shadow-xs">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="space-y-2 text-xs sm:text-sm text-slate-800">
                            <p class="font-bold text-[#008a82] text-sm sm:text-base">
                                Anda telah selesai di TAHAP I Screening
                            </p>
                            <p class="font-semibold text-slate-700">
                                Pada tahap berikutnya, siapkan:
                            </p>
                            <ul class="list-disc list-inside font-bold text-slate-800 space-y-0.5 pl-1">
                                <li>KTP</li>
                                <li>Nama Sesuai Passport</li>
                                <li>Nomor Passport</li>
                            </ul>
                            <p class="font-medium text-slate-700 pt-1">
                                Pada Isian Formulir Pendaftaran Vaksinasi Internasional TAHAP II (SINKARKES).
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Tombol Submit Form -->
                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full flex justify-center items-center gap-2.5 py-4 px-6 rounded-xl text-base font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] active:bg-[#008a82] shadow-lg shadow-[#00B9AD]/25 transition duration-150 ease-in-out disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-4 focus:ring-[#00B9AD]/30"
                    >
                        <svg
                            v-if="form.processing"
                            class="animate-spin -ml-1 mr-2 h-5 w-5 text-white"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Menyimpan & Memproses Screening...' : 'Kirim Formulir Screening Tahap I' }}</span>
                        <svg v-if="!form.processing" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                    <p class="text-center text-xs text-slate-400 mt-2">
                        Pastikan seluruh data yang dimasukkan telah diperiksa dengan seksama.
                    </p>
                </div>
            </form>
        </main>

        <!-- Footer -->
        <footer class="w-full py-6 px-4 bg-white border-t border-slate-200 text-center mt-12">
            <div class="max-w-5xl mx-auto flex flex-col items-center gap-1.5">
                <div class="flex items-center gap-1.5 mb-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#CDDC29]"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#60C0D0]"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#D88D2B]"></span>
                </div>
                <p class="text-xs text-slate-600 font-semibold">
                    Copyright &copy; {{ currentYear }} IT BKK Kelas I Bandung
                </p>
                <p class="text-[11px] text-slate-400">
                    Sistem Informasi Screening Online Vaksinasi Internasional &bull; Kementerian Kesehatan Republik Indonesia
                </p>
            </div>
        </footer>
    </div>
</template>

