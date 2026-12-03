<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import QrcodeVue from 'qrcode.vue';

const props = defineProps({
    pendaftaran: {
        type: Object,
        required: true,
    },
});

const currentYear = computed(() => new Date().getFullYear());

const formatTanggal = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    } catch {
        return dateStr;
    }
};

const formatTanggalWaktu = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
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

const printPage = () => {
    window.print();
};
</script>

<template>
    <Head title="Bukti Screening Selesai - SISOVI BKK Kelas I Bandung" />

    <div class="min-h-screen bg-slate-50 font-sans text-slate-800 flex flex-col justify-between selection:bg-[#00B9AD] selection:text-white print:bg-white print:text-black">
        <!-- Top Accent 4-Color Strip (Hidden on Print) -->
        <div class="w-full h-2 flex print:hidden">
            <div class="flex-1 bg-[#00B9AD]"></div>
            <div class="flex-1 bg-[#CDDC29]"></div>
            <div class="flex-1 bg-[#60C0D0]"></div>
            <div class="flex-1 bg-[#D88D2B]"></div>
        </div>

        <!-- Header Bar -->
        <header class="bg-white border-b border-slate-200/80 sticky top-0 z-20 shadow-xs print:static print:border-b-2 print:border-slate-800">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img
                        src="/img/logo.png"
                        alt="Logo BKK Bandung"
                        class="h-10 sm:h-12 w-auto object-contain"
                    />
                    <div class="border-l border-slate-300 pl-3">
                        <div class="flex items-center gap-2">
                            <span class="text-base sm:text-lg font-black text-slate-800 tracking-tight">
                                <span class="text-[#00B9AD]">SI</span>SOVI
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                Berhasil
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-medium">
                            Balai Kekarantinaan Kesehatan Kelas I Bandung
                        </p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 print:py-2">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-md overflow-hidden print:shadow-none print:border-none">
                
                <!-- Success Header Banner -->
                <div class="bg-gradient-to-r from-emerald-500 to-[#00B9AD] text-white p-6 sm:p-8 text-center relative print:p-4 print:bg-none print:text-slate-800 print:border-b print:border-slate-200">
                    <div class="w-16 h-16 rounded-full bg-white/20 backdrop-blur-xs flex items-center justify-center mx-auto mb-3 shadow-inner print:hidden">
                        <svg class="w-9 h-9 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black tracking-tight print:text-lg">
                        Screening Kesehatan Tahap I Berhasil Disimpan
                    </h1>
                    <p class="text-xs sm:text-sm text-emerald-50 mt-1 max-w-md mx-auto print:text-slate-500 print:text-[10px]">
                        Data identitas dan riwayat kesehatan calon penerima vaksin telah tercatat dalam sistem SISOVI BKK Kelas I Bandung.
                    </p>

                    <!-- Kode Registrasi Badge -->
                    <div class="mt-4 inline-flex flex-col items-center px-4 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/30 text-white shadow-xs print:mt-2 print:border-slate-300 print:text-slate-700 print:bg-slate-50 print:py-1">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-100 print:text-slate-500">Tanggal Registrasi</span>
                        <span class="text-[11px] text-emerald-100 mt-0.5 print:text-slate-800 font-bold">
                            {{ formatTanggalWaktu(pendaftaran.tanggal_pendaftaran) }}
                        </span>
                    </div>
                </div>

                <!-- Registration Detail Summary -->
                <div class="p-6 sm:p-8 space-y-6 print:p-4 print:space-y-4">
                    
                    <!-- KETERANGAN DI BAGIAN PALING AKHIR (SEPERTI YANG DIMINTA) -->
                    <div class="rounded-2xl border-2 border-[#00B9AD] bg-emerald-50/60 p-5 sm:p-6 shadow-sm print:p-3 print:border-slate-300 print:bg-white print:border">
                        <div class="flex items-start gap-4">
                            <div class="p-2.5 rounded-xl bg-[#00B9AD] text-white shrink-0 mt-0.5 shadow-sm print:hidden">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="space-y-2 text-xs sm:text-sm text-slate-800 flex-1">
                                <p class="text-base sm:text-lg font-black text-[#008a82] print:text-sm">
                                    Anda telah selesai di TAHAP I Screening
                                </p>
                                <p class="font-bold text-slate-700 print:text-xs">
                                    Pada tahap berikutnya, silakan mendaftar vaksinasi ke aplikasi SINKARKES melalui link:
                                </p>
                                <p class="font-bold text-blue-600 underline text-xs break-all">
                                    <a href="https://sinkarkes.kemkes.go.id/vaksinasi_int/vaksinasi_int_public/add" target="_blank">
                                        https://sinkarkes.kemkes.go.id/vaksinasi_int/vaksinasi_int_public/add
                                    </a>
                                </p>
                                <p class="font-semibold text-slate-700 pt-1 print:text-[10px]">
                                    Siapkan KTP, Nama Sesuai Passport, dan Nomor Passport.
                                </p>
                            </div>
                            
                            <!-- QR Code untuk Scanner Antrian -->
                            <div class="flex flex-col items-center justify-center shrink-0 p-2 bg-white rounded-lg border border-slate-200 shadow-sm print:border-slate-300">
                                <qrcode-vue :value="pendaftaran.id_pengguna_jasa.toString()" :size="80" level="M" />
                                <span class="text-[10px] font-bold text-slate-500 mt-1">Scan Antrian</span>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Data Pendaftar -->
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3 pb-1 border-b border-slate-200 print:mb-2 print:pb-0">
                            Ringkasan Calon Penerima Vaksin
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-xs sm:text-sm print:grid-cols-2 print:gap-y-1 print:text-[10px]">
                            <div>
                                <span class="text-slate-500 block text-xs">Nama Lengkap (KTP):</span>
                                <span class="font-bold text-slate-800">{{ pendaftaran.pengguna_jasa?.nama }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Nama Sesuai Paspor:</span>
                                <span class="font-bold text-slate-800">{{ pendaftaran.pengguna_jasa?.nama_passport || '-' }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Nomor Paspor:</span>
                                <span class="font-bold text-slate-800">{{ pendaftaran.pengguna_jasa?.no_passport || '-' }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Tanggal Lahir / Usia:</span>
                                <span class="font-bold text-slate-800">
                                    {{ formatTanggal(pendaftaran.pengguna_jasa?.tanggal_lahir) }} 
                                    ({{ pendaftaran.pengguna_jasa?.usia ? `${pendaftaran.pengguna_jasa.usia} Tahun` : '-' }})
                                </span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Jenis Kelamin:</span>
                                <span class="font-bold text-slate-800">
                                    {{ pendaftaran.pengguna_jasa?.jenis_kelamin === 'L' ? 'Laki-laki' : (pendaftaran.pengguna_jasa?.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                                </span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Nomor HP / WhatsApp:</span>
                                <span class="font-bold text-slate-800">{{ pendaftaran.pengguna_jasa?.no_hp }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Alamat Email:</span>
                                <span class="font-bold text-slate-800">{{ pendaftaran.pengguna_jasa?.email || '-' }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Negara Tujuan:</span>
                                <span class="font-bold text-[#00B9AD]">{{ pendaftaran.pengguna_jasa?.negara_tujuan }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Rencana Keberangkatan:</span>
                                <span class="font-bold text-slate-800">{{ formatTanggal(pendaftaran.pengguna_jasa?.tanggal_berangkat) }}</span>
                            </div>

                            <div>
                                <span class="text-slate-500 block text-xs">Tinggi / Berat Badan:</span>
                                <span class="font-bold text-slate-800">
                                    {{ pendaftaran.pengguna_jasa?.tinggi_badan ? `${pendaftaran.pengguna_jasa.tinggi_badan} cm` : '-' }} / 
                                    {{ pendaftaran.pengguna_jasa?.berat_badan ? `${pendaftaran.pengguna_jasa.berat_badan} kg` : '-' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Lokasi & Layanan Vaksinasi yang Dipilih -->
                    <div class="pt-4 border-t border-slate-200 print:pt-2">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3 pb-1 border-b border-slate-200 print:mb-2 print:pb-0">
                            Lokasi & Layanan Vaksinasi
                        </h2>

                        <div class="mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200 print:mb-2 print:p-2 print:bg-white">
                            <span class="text-xs text-slate-500 block print:text-[10px]">Unit Kerja Pelayanan:</span>
                            <span class="font-bold text-slate-800 text-sm sm:text-base print:text-xs">
                                {{ pendaftaran.unit_kerja?.nama_unit_kerja || 'Unit Kerja' }}
                            </span>
                            <span v-if="pendaftaran.unit_kerja?.lokasi" class="text-xs text-slate-500 block print:text-[10px]">
                                Wilayah: {{ pendaftaran.unit_kerja.lokasi }}
                            </span>
                        </div>

                        <div class="space-y-2 print:space-y-1">
                            <span class="text-xs text-slate-500 block font-semibold print:text-[10px]">Jenis Vaksin yang Dipilih:</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 print:grid-cols-2 print:gap-1">
                                <div
                                    v-for="pel in pendaftaran.pelayanan"
                                    :key="pel.id_pengguna_jasa_pelayanan"
                                    class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/50 flex items-center justify-between print:p-2 print:border-slate-300 print:bg-white"
                                >
                                    <div>
                                        <p class="font-bold text-slate-800 text-sm print:text-xs">
                                            {{ pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.nama_pelayanan }}
                                        </p>
                                        <span class="text-[11px] text-slate-500 print:text-[9px]">Kategori: Vaksinasi</span>
                                    </div>
                                    <span class="text-xs font-extrabold text-[#00B9AD] print:text-slate-800">
                                        {{ formatRupiah(pel.jenis_pelayanan_unit_kerja?.jenis_pelayanan?.biaya_pelayanan) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Petunjuk Kedatangan & Tindakan Lanjut -->
                    <div class="pt-4 border-t border-slate-200 text-xs text-slate-500 space-y-1 print:pt-2 print:text-[10px]">
                        <p class="font-bold text-slate-700">Catatan untuk Pengguna Jasa:</p>
                        <p>1. Simpan atau cetak bukti screening ini sebagai tanda telah menyelesaikan TAHAP I Screening Online.</p>
                        <p>2. Datang ke unit kerja terpilih sesuai jadwal pelayanan dengan membawa KTP dan Paspor asli.</p>
                        <p>3. Patuhi seluruh protokol kesehatan dan arahan petugas kekarantinaan kesehatan.</p>
                    </div>

                    <!-- Navigation Action Buttons (Hidden on Print) -->
                    <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 print:hidden">
                        <Link
                            :href="route('screening.create')"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Daftar / Screening Baru</span>
                        </Link>

                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <button
                                @click="printPage"
                                class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-[#00B9AD] hover:bg-[#009b91] shadow-md shadow-[#00B9AD]/20 transition"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Download PDF</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="w-full py-6 px-4 bg-white border-t border-slate-200 text-center mt-12 print:hidden">
            <div class="max-w-4xl mx-auto flex flex-col items-center gap-1.5">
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

