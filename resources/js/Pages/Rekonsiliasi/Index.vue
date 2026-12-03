<script setup>
import { ref, computed, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Swal from 'sweetalert2';

const props = defineProps({
    tanggal: {
        type: String,
        required: true,
    },
    isToday: {
        type: Boolean,
        default: true,
    },
    canEdit: {
        type: Boolean,
        default: true,
    },
    selectedUnitKerja: {
        type: Object,
        default: null,
    },
    isUnitKerjaLocked: {
        type: Boolean,
        default: false,
    },
    allUnitKerja: {
        type: Array,
        default: () => [],
    },
    rekonsiliasi: {
        type: Object,
        default: null,
    },
    items: {
        type: Array,
        default: () => [],
    },
    historyList: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_layanan: 0,
            total_sisovi: 0,
            total_realisasi: 0,
            total_selisih: 0,
        }),
    },
});

// State filter tanggal & unit kerja
const currentDateFilter = ref(props.tanggal);
const selectedUnitKerjaId = ref(
    props.selectedUnitKerja?.id ||
    props.selectedUnitKerja?.id_unit_kerja ||
    (props.allUnitKerja[0]?.id ?? props.allUnitKerja[0]?.id_unit_kerja ?? '')
);

// Form Rekonsiliasi
const form = useForm({
    tanggal_rekonsiliasi: props.tanggal,
    id_unit_kerja: selectedUnitKerjaId.value,
    catatan: props.rekonsiliasi?.catatan || '',
    items: props.items.map(item => ({
        id_biaya: item.id_biaya,
        nama_layanan: item.nama_layanan,
        kategori: item.kategori,
        biaya_pelayanan: item.biaya_pelayanan,
        sisovi_jumlah: item.sisovi_jumlah,
        realisasi_jumlah: item.realisasi_jumlah,
        selisih: item.selisih,
    })),
});

// Sinkronisasi form jika props berubah (misal ganti tanggal)
watch(
    () => props.items,
    (newItems) => {
        form.tanggal_rekonsiliasi = props.tanggal;
        form.id_unit_kerja = selectedUnitKerjaId.value;
        form.catatan = props.rekonsiliasi?.catatan || '';
        form.items = newItems.map(item => ({
            id_biaya: item.id_biaya,
            nama_layanan: item.nama_layanan,
            kategori: item.kategori,
            biaya_pelayanan: item.biaya_pelayanan,
            sisovi_jumlah: item.sisovi_jumlah,
            realisasi_jumlah: item.realisasi_jumlah,
            selisih: item.selisih,
        }));
    },
    { deep: true }
);

// Handler perubahan input realisasi
const onRealisasiChange = (index) => {
    const row = form.items[index];
    if (row.realisasi_jumlah === '' || row.realisasi_jumlah === null || isNaN(row.realisasi_jumlah)) {
        row.realisasi_jumlah = 0;
    }
    row.realisasi_jumlah = Math.max(0, parseInt(row.realisasi_jumlah, 10) || 0);
    row.selisih = row.realisasi_jumlah - row.sisovi_jumlah;
};

// Hitung statistik form realtime
const totalSisoviLive = computed(() => {
    return form.items.reduce((acc, cur) => acc + (parseInt(cur.sisovi_jumlah, 10) || 0), 0);
});

const totalRealisasiLive = computed(() => {
    return form.items.reduce((acc, cur) => acc + (parseInt(cur.realisasi_jumlah, 10) || 0), 0);
});

const totalSelisihLive = computed(() => {
    return totalRealisasiLive.value - totalSisoviLive.value;
});

// Ganti tanggal filter
const onDateChange = () => {
    router.get(
        route('rekonsiliasi.index'),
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
        currentDateFilter.value = today.toISOString().split('T')[0];
    } else if (type === 'yesterday') {
        const y = new Date(today);
        y.setDate(today.getDate() - 1);
        currentDateFilter.value = y.toISOString().split('T')[0];
    }
    onDateChange();
};

const activeDatePreset = computed(() => {
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    const y = new Date(today);
    y.setDate(today.getDate() - 1);
    const yesterdayStr = y.toISOString().split('T')[0];

    if (currentDateFilter.value === todayStr) return 'today';
    if (currentDateFilter.value === yesterdayStr) return 'yesterday';
    return null;
});

// Format tanggal & uang
const formatTanggalIndo = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

const formatRupiah = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(num);
};

// Simpan Rekonsiliasi
const submitRekonsiliasi = () => {
    if (!props.canEdit) {
        Swal.fire({
            icon: 'warning',
            title: 'Terkunci',
            text: 'Rekonsiliasi untuk tanggal lampau sudah terkunci dan tidak dapat diubah.',
            confirmButtonColor: '#00B9AD',
        });
        return;
    }

    Swal.fire({
        title: 'Konfirmasi Rekonsiliasi',
        html: `
            <div class="text-left text-xs space-y-2 text-slate-600">
                <p>Apakah Anda yakin data pengeluaran fisik sudah sesuai dengan pencatatan ril di unit kerja hari ini?</p>
                <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                    <p><strong>Total Sistem SISOVI:</strong> ${totalSisoviLive.value} unit</p>
                    <p><strong>Total Realisasi Ril:</strong> ${totalRealisasiLive.value} unit</p>
                    <p><strong>Total Selisih:</strong> <span class="${totalSelisihLive.value === 0 ? 'text-emerald-600 font-bold' : totalSelisihLive.value > 0 ? 'text-blue-600 font-bold' : 'text-rose-600 font-bold'}">${totalSelisihLive.value > 0 ? '+' : ''}${totalSelisihLive.value} unit</span></p>
                </div>
                <p class="text-[11px] text-amber-600">Catatan: Anda masih dapat memperbarui data ini hingga pukul 23:59 WIB hari ini.</p>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#00B9AD',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Simpan Rekonsiliasi',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            form.tanggal_rekonsiliasi = currentDateFilter.value;
            form.id_unit_kerja = selectedUnitKerjaId.value;

            form.post(route('rekonsiliasi.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Disimpan',
                        text: 'Data rekonsiliasi pengeluaran berhasil disimpan ke sistem.',
                        timer: 2000,
                        showConfirmButton: false,
                    });
                },
                onError: (errors) => {
                    const msg = Object.values(errors).flat().join('<br>');
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        html: msg || 'Terjadi kesalahan saat menyimpan rekonsiliasi.',
                        confirmButtonColor: '#00B9AD',
                    });
                },
            });
        }
    });
};

// Cetak Berita Acara Rekonsiliasi
const printRekonsiliasi = () => {
    window.print();
};
</script>

<template>
    <Head title="Rekonsiliasi Pengeluaran Layanan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes flex items-center gap-2">
                        <span>Berita Acara Rekonsiliasi Pengeluaran Layanan & Vaksinasi</span>
                    </h1>
                    <p class="text-xs text-slate-500">
                        Laporan perbandingan layanan dan vaksinasi yang dikeluarkan oleh unit kerja dengan jumlah yang diakui oleh sistem.
                    </p>
                </div>
            </div>
        </template>

        <!-- Print Header Only -->
        <div class="hidden print:block mb-6 text-center border-b-2 border-slate-900 pb-4">
            <h1 class="text-lg font-black tracking-wider uppercase">
                BERITA ACARA REKONSILIASI PENGELUARAN LAYANAN & VAKSINASI
            </h1>
            <h2 class="text-sm font-bold text-slate-800 uppercase mt-0.5">
                BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG
            </h2>
            <p class="text-xs text-slate-600 mt-1">
                Unit Kerja: <strong>{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</strong> &bull;
                Lokasi: <strong>{{ selectedUnitKerja?.lokasi || '-' }}</strong> &bull;
                Tanggal Rekonsiliasi: <strong>{{ formatTanggalIndo(currentDateFilter) }}</strong>
            </p>
        </div>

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
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Alert Banner -->
            <div
                v-if="canEdit"
                class="rounded-2xl border border-teal-200 bg-teal-50/70 p-4 text-xs text-teal-900 flex items-start gap-3 print:hidden"
            >
                <div class="w-6 h-6 rounded-lg bg-teal-100 text-[#008a82] flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <p class="font-bold text-teal-950">
                        Input Rekonsiliasi Pengeluaran Hari Ini ({{ formatTanggalIndo(currentDateFilter) }})
                    </p>
                    <p class="text-teal-800 leading-relaxed">
                        Data kolom <strong>Pengeluaran SISOVI</strong> dihitung otomatis dari sistem secara realtime. Silakan masukkan jumlah pengeluaran fisik yang sebenarnya pada kolom <strong>Rekonsiliasi (Ril)</strong>. Setelah disimpan, data ini dapat Anda edit sewaktu-waktu <strong>sebelum besok</strong>.
                    </p>
                </div>
            </div>

            <div
                v-else
                class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-xs text-amber-900 flex items-start gap-3 print:hidden"
            >
                <div class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <p class="font-bold text-amber-950">
                        Rekonsiliasi Tanggal Lampau Terkunci (Read-Only)
                    </p>
                    <p class="text-amber-800 leading-relaxed">
                        Tanggal <strong>{{ formatTanggalIndo(currentDateFilter) }}</strong> telah melewati hari pelaksanaan. Sesuai kebijakan sistem, data rekonsiliasi yang telah lewat tidak dapat diubah kembali.
                    </p>
                </div>
            </div>

            <!-- Summary KPI Statistics Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Total Layanan -->
                <div class="rounded-2xl bg-white p-4 border border-slate-100 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">
                        Jenis Layanan
                    </span>
                    <div class="text-2xl font-black text-slate-800 mt-1 font-mono">
                        {{ form.items.length }}
                    </div>
                    <span class="text-[10px] text-slate-500 font-medium">Vaksinasi & Administrasi</span>
                </div>

                <!-- Total SISOVI -->
                <div class="rounded-2xl bg-white p-4 border border-teal-100/70 bg-gradient-to-br from-white to-teal-50/30 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 block">
                        Pengeluaran SISOVI
                    </span>
                    <div class="text-2xl font-black text-teal-800 mt-1 font-mono">
                        {{ totalSisoviLive }}
                    </div>
                    <span class="text-[10px] text-teal-600 font-medium">Dihitung dari sistem</span>
                </div>

                <!-- Total Realisasi Ril -->
                <div class="rounded-2xl bg-white p-4 border border-blue-100/70 bg-gradient-to-br from-white to-blue-50/30 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 block">
                        Realisasi Fisik (Ril)
                    </span>
                    <div class="text-2xl font-black text-blue-800 mt-1 font-mono">
                        {{ totalRealisasiLive }}
                    </div>
                    <span class="text-[10px] text-blue-600 font-medium">Input manual fisik</span>
                </div>

                <!-- Total Selisih -->
                <div
                    class="rounded-2xl p-4 border shadow-2xs"
                    :class="[
                        totalSelisihLive === 0
                            ? 'bg-emerald-50/50 border-emerald-200 text-emerald-900'
                            : totalSelisihLive > 0
                                ? 'bg-blue-50/50 border-blue-200 text-blue-900'
                                : 'bg-rose-50/50 border-rose-200 text-rose-900'
                    ]"
                >
                    <span class="text-[10px] font-bold uppercase tracking-wider block opacity-75">
                        Total Selisih (Ril - SISOVI)
                    </span>
                    <div class="text-2xl font-black mt-1 font-mono">
                        {{ totalSelisihLive > 0 ? '+' : '' }}{{ totalSelisihLive }}
                    </div>
                    <span class="text-[10px] font-bold">
                        {{ totalSelisihLive === 0 ? '✓ Sesuai (Klop)' : (totalSelisihLive > 0 ? 'Surplus (+)' : 'Minus (Defisit)') }}
                    </span>
                </div>
            </div>

            <!-- Form & Table Rekonsiliasi -->
            <form @submit.prevent="submitRekonsiliasi" class="space-y-6">
                <div class="rounded-3xl bg-white border border-slate-100 shadow-xs overflow-hidden">
                    <!-- Table Header Title -->
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#00B9AD]"></span>
                            <h2 class="text-sm font-bold text-slate-800">
                                Rincian Rekonsiliasi Pengeluaran per Layanan
                            </h2>
                            <span class="text-xs text-slate-400">({{ form.items.length }} item)</span>
                        </div>
                        <span class="text-xs text-slate-500 font-medium">
                            Unit: <strong>{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</strong> &bull; {{ formatTanggalIndo(currentDateFilter) }}
                        </span>
                    </div>

                    <!-- Table Data -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-4 text-center w-12">No</th>
                                    <th class="py-3 px-4 min-w-[200px]">Nama Layanan</th>
                                    <th class="py-3 px-4 w-32">Kategori</th>
                                    <th class="py-3 px-4 text-right w-32">Tarif Satuan</th>
                                    <th class="py-3 px-4 text-center w-36 bg-teal-50/40">
                                        Pengeluaran SISOVI
                                        <span class="block text-[9px] font-normal text-teal-700 capitalize">(Sistem Langsung)</span>
                                    </th>
                                    <th class="py-3 px-4 text-center w-40 bg-blue-50/40">
                                        Rekonsiliasi Ril
                                        <span class="block text-[9px] font-normal text-blue-700 capitalize">(Input Manual)</span>
                                    </th>
                                    <th class="py-3 px-4 text-center w-32">
                                        Selisih
                                        <span class="block text-[9px] font-normal text-slate-400 capitalize">(Ril - SISOVI)</span>
                                    </th>
                                    <th class="py-3 px-4 text-center w-28">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(row, idx) in form.items"
                                    :key="row.id_biaya"
                                    class="hover:bg-slate-50/60 transition"
                                >
                                    <!-- No -->
                                    <td class="py-3 px-4 text-center font-bold text-slate-400">
                                        {{ idx + 1 }}
                                    </td>

                                    <!-- Nama Layanan -->
                                    <td class="py-3 px-4">
                                        <div class="text-slate-800 text-xs">
                                            {{ row.nama_layanan }}
                                        </div>
                                    </td>

                                    <!-- Kategori -->
                                    <td class="py-3 px-4">
                                        <span
                                            class="inline-block px-2 py-0.5 rounded text-[10px] font-bold"
                                            :class="[
                                                row.kategori === 'Vaksinasi'
                                                    ? 'bg-purple-50 text-purple-700 border border-purple-200'
                                                    : row.kategori === 'Sertifikat'
                                                        ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                                        : 'bg-slate-100 text-slate-700 border border-slate-200'
                                            ]"
                                        >
                                            {{ row.kategori || 'Umum' }}
                                        </span>
                                    </td>

                                    <!-- Tarif Satuan -->
                                    <td class="py-3 px-4 text-right font-mono text-slate-600">
                                        {{ formatRupiah(row.biaya_pelayanan) }}
                                    </td>

                                    <!-- Pengeluaran SISOVI (Dihitung Sistem Langsung) -->
                                    <td class="py-3 px-4 text-center bg-teal-50/30">
                                        <span class="inline-flex items-center justify-center min-w-[36px] px-2.5 py-1 rounded-lg text-xs font-black font-mono bg-teal-100 text-teal-800 border border-teal-200 shadow-2xs">
                                            {{ row.sisovi_jumlah }}
                                        </span>
                                    </td>

                                    <!-- Rekonsiliasi (Input Manual Sesuai Ril) -->
                                    <td class="py-3 px-4 text-center bg-blue-50/30">
                                        <div v-if="canEdit" class="flex items-center justify-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="row.realisasi_jumlah = Math.max(0, row.realisasi_jumlah - 1); onRealisasiChange(idx);"
                                                class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 flex items-center justify-center font-bold text-xs transition"
                                                title="Kurang 1"
                                            >
                                                -
                                            </button>
                                            <input
                                                type="number"
                                                min="0"
                                                v-model.number="row.realisasi_jumlah"
                                                @input="onRealisasiChange(idx)"
                                                class="w-20 text-center font-black font-mono text-xs rounded-lg border-slate-300 py-1 px-2 text-slate-900 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] shadow-2xs"
                                                placeholder="0"
                                            />
                                            <button
                                                type="button"
                                                @click="row.realisasi_jumlah = (row.realisasi_jumlah || 0) + 1; onRealisasiChange(idx);"
                                                class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 flex items-center justify-center font-bold text-xs transition"
                                                title="Tambah 1"
                                            >
                                                +
                                            </button>
                                        </div>
                                        <div v-else class="font-black font-mono text-xs text-slate-800">
                                            {{ row.realisasi_jumlah }}
                                        </div>
                                    </td>

                                    <!-- Selisih -->
                                    <td class="py-3 px-4 text-center">
                                        <span
                                            class="inline-flex items-center justify-center min-w-[36px] px-2 py-0.5 rounded text-[11px] font-black font-mono"
                                            :class="[
                                                row.selisih === 0
                                                    ? 'bg-slate-100 text-slate-600'
                                                    : row.selisih > 0
                                                        ? 'bg-blue-100 text-blue-700 border border-blue-200'
                                                        : 'bg-rose-100 text-rose-700 border border-rose-200'
                                            ]"
                                        >
                                            {{ row.selisih > 0 ? '+' : '' }}{{ row.selisih }}
                                        </span>
                                    </td>

                                    <!-- Status Klop/Tidak -->
                                    <td class="py-3 px-4 text-center">
                                        <span
                                            v-if="row.selisih === 0"
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200"
                                        >
                                            <svg class="w-3 h-3 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                            Klop
                                        </span>
                                        <span
                                            v-else-if="row.selisih > 0"
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-200"
                                        >
                                            Surplus
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200"
                                        >
                                            Minus
                                        </span>
                                    </td>
                                </tr>

                                <tr v-if="form.items.length === 0">
                                    <td colspan="8" class="text-center py-8 text-xs text-slate-400">
                                        Belum ada data master pelayanan.
                                    </td>
                                </tr>
                            </tbody>

                            <!-- Table Footer Total -->
                            <tfoot>
                                <tr class="bg-slate-50/90 font-bold border-t-2 border-slate-200 text-slate-700 text-xs">
                                    <td colspan="4" class="py-3 px-4 text-right uppercase tracking-wider text-[11px]">
                                        Total Pengeluaran Layanan:
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-black text-teal-800 text-sm bg-teal-50/50">
                                        {{ totalSisoviLive }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-black text-blue-800 text-sm bg-blue-50/50">
                                        {{ totalRealisasiLive }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-black text-sm">
                                        <span
                                            :class="[
                                                totalSelisihLive === 0
                                                    ? 'text-emerald-700'
                                                    : totalSelisihLive > 0
                                                        ? 'text-blue-700'
                                                        : 'text-rose-700'
                                            ]"
                                        >
                                            {{ totalSelisihLive > 0 ? '+' : '' }}{{ totalSelisihLive }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                            :class="totalSelisihLive === 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                        >
                                            {{ totalSelisihLive === 0 ? 'Match' : 'Ada Selisih' }}
                                        </span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Bagian Catatan & Tombol Simpan -->
                <div class="rounded-3xl bg-white p-5 sm:p-6 border border-slate-100 shadow-xs space-y-4">
                    <div>
                        <label for="catatan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Catatan Rekonsiliasi Pengeluaran
                        </label>
                        <textarea
                            id="catatan"
                            v-model="form.catatan"
                            :disabled="!canEdit"
                            rows="3"
                            placeholder="Tuliskan keterangan bila ada selisih, vaksin sisa, rusak/pecah, atau catatan operasional harian..."
                            class="block w-full rounded-2xl border-slate-300 text-xs text-slate-800 placeholder-slate-400 focus:border-[#00B9AD] focus:ring-1 focus:ring-[#00B9AD] transition disabled:bg-slate-50 disabled:text-slate-500"
                        ></textarea>
                        <p v-if="form.errors.catatan" class="mt-1 text-xs text-red-600">
                            {{ form.errors.catatan }}
                        </p>
                    </div>

                    <!-- Petugas Recorder Info (jika sudah disimpan) -->
                    <div
                        v-if="props.rekonsiliasi"
                        class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-500 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div>
                            Tercatat oleh: <strong>{{ props.rekonsiliasi.creator?.name || 'Petugas' }}</strong> pada {{ new Date(props.rekonsiliasi.created_at).toLocaleString('id-ID') }}
                        </div>
                        <div v-if="props.rekonsiliasi.updater">
                            Terakhir diubah: <strong>{{ props.rekonsiliasi.updater?.name }}</strong> pada {{ new Date(props.rekonsiliasi.updated_at).toLocaleString('id-ID') }}
                        </div>
                    </div>

                    <!-- Tombol Aksi Simpan -->
                    <div class="flex items-center justify-end gap-3 pt-2 print:hidden">
                        <button
                            v-if="canEdit"
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-2xl text-xs font-bold text-white bg-[#00B9AD] hover:bg-[#00a399] active:scale-95 shadow-md shadow-[#00B9AD]/25 transition disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg v-if="form.processing" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ props.rekonsiliasi ? 'Perbarui Rekonsiliasi Hari Ini' : 'Simpan Rekonsiliasi Hari Ini' }}</span>
                        </button>
                        <div v-else class="text-xs text-slate-400 italic">
                            Data terkunci untuk tanggal lampau.
                        </div>
                    </div>
                </div>
            </form>

            <!-- Riwayat Rekonsiliasi Unit Kerja (Print Hidden) -->
            <div class="rounded-3xl bg-white p-5 sm:p-6 border border-slate-100 shadow-xs space-y-4 print:hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Riwayat Rekonsiliasi Pengeluaran
                        </h3>
                        <p class="text-xs text-slate-500">
                            Daftar rekonsiliasi harian di unit kerja {{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                                <th class="py-2.5 px-3 text-center">SISOVI</th>
                                <th class="py-2.5 px-3 text-center">Realisasi Ril</th>
                                <th class="py-2.5 px-3 text-center">Selisih</th>
                                <th class="py-2.5 px-3">Petugas</th>
                                <th class="py-2.5 px-3">Catatan</th>
                                <th class="py-2.5 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="h in historyList"
                                :key="h.id_rekonsiliasi"
                                class="hover:bg-slate-50/60 transition"
                            >
                                <td class="py-2.5 px-3 font-bold text-slate-800">
                                    {{ formatTanggalIndo(h.tanggal_rekonsiliasi) }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-bold"
                                        :class="h.is_editable ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ h.is_editable ? 'Bisa Diedit' : 'Terkunci' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-teal-800">
                                    {{ h.total_sisovi }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-blue-800">
                                    {{ h.total_realisasi }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-black">
                                    <span :class="h.total_selisih === 0 ? 'text-emerald-700' : h.total_selisih > 0 ? 'text-blue-700' : 'text-rose-700'">
                                        {{ h.total_selisih > 0 ? '+' : '' }}{{ h.total_selisih }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-600">
                                    {{ h.created_by_name }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-500 max-w-[200px] truncate" :title="h.catatan">
                                    {{ h.catatan || '-' }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <button
                                        type="button"
                                        @click="currentDateFilter = h.tanggal_rekonsiliasi; onDateChange();"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-[#008a82] bg-teal-50 hover:bg-teal-100 transition"
                                    >
                                        Buka
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="historyList.length === 0">
                                <td colspan="8" class="text-center py-6 text-xs text-slate-400">
                                    Belum ada riwayat rekonsiliasi pengeluaran di unit kerja ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Print Signatures (Print only) -->
            <div class="hidden print:grid grid-cols-2 gap-8 pt-8 text-center text-xs">
                <div>
                    <p class="text-slate-500">Mengetahui,</p>
                    <p class="font-bold text-slate-800 mt-0.5">Penanggung Jawab Pelayanan</p>
                    <div class="h-20"></div>
                    <p class="font-bold border-b border-slate-900 inline-block px-8 pb-0.5">
                        ( .................................................... )
                    </p>
                    <p class="text-[10px] text-slate-500 mt-0.5">NIP: ................................................</p>
                </div>
                <div>
                    <p class="text-slate-500">Petugas Rekonsiliasi,</p>
                    <p class="font-bold text-slate-800 mt-0.5">{{ selectedUnitKerja?.nama_unit_kerja || selectedUnitKerja?.unit_kerja }}</p>
                    <div class="h-20"></div>
                    <p class="font-bold border-b border-slate-900 inline-block px-8 pb-0.5">
                        ( {{ $page.props.auth.user.name }} )
                    </p>
                    <p class="text-[10px] text-slate-500 mt-0.5">NIP: {{ $page.props.auth.user.nip || '-' }}</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    body {
        background-color: white !important;
        font-size: 11px !important;
    }
}
</style>

