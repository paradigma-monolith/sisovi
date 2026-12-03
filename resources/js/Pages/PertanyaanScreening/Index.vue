<script setup>
import { ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
    kategori: {
        type: String,
        default: 'umum',
    },
    counts: {
        type: Object,
        default: () => ({ umum: 0, tbc: 0, wus: 0, semua: 0 }),
    },
});

// Category Switcher
const activeKategori = ref(props.kategori);

const changeKategori = (kat) => {
    activeKategori.value = kat;
    router.get(
        route('pertanyaan-screening.index'),
        { kategori: kat },
        { preserveState: true, replace: true }
    );
};

// Local items array for live drag-and-drop reordering
const localItems = ref([...props.items]);
watch(() => props.items, (newItems) => {
    localItems.value = [...newItems];
});

// Drag and Drop Logic
const draggedIndex = ref(null);
const dragOverIndex = ref(null);
const isReordering = ref(false);

const onDragStart = (index, event) => {
    draggedIndex.value = index;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', index.toString());
    }
};

const onDragOver = (index, event) => {
    event.preventDefault();
    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }
    dragOverIndex.value = index;
};

const onDragLeave = () => {
    dragOverIndex.value = null;
};

const onDrop = (targetIndex) => {
    if (draggedIndex.value === null || draggedIndex.value === targetIndex) {
        draggedIndex.value = null;
        dragOverIndex.value = null;
        return;
    }

    // Reorder local array
    const movedItem = localItems.value.splice(draggedIndex.value, 1)[0];
    localItems.value.splice(targetIndex, 0, movedItem);

    // Reassign sequential no_urut
    localItems.value.forEach((item, idx) => {
        item.no_urut = idx + 1;
    });

    draggedIndex.value = null;
    dragOverIndex.value = null;

    // Persist new order to server
    saveOrder();
};

// Move Up / Move Down Button Handlers (Accessibility & Alternative to Drag)
const moveItem = (index, direction) => {
    const targetIndex = index + direction;
    if (targetIndex < 0 || targetIndex >= localItems.value.length) return;

    const item = localItems.value.splice(index, 1)[0];
    localItems.value.splice(targetIndex, 0, item);

    localItems.value.forEach((row, idx) => {
        row.no_urut = idx + 1;
    });

    saveOrder();
};

const saveOrder = () => {
    isReordering.value = true;
    const payload = localItems.value.map(item => ({
        id_pertanyaan_screening: item.id_pertanyaan_screening,
        no_urut: item.no_urut,
    }));

    router.post(route('pertanyaan-screening.reorder'), { items: payload }, {
        preserveScroll: true,
        onFinish: () => {
            isReordering.value = false;
        },
    });
};

// Modal State
const showSingleModal = ref(false);
const showMultipleModal = ref(false);
const showDeleteModal = ref(false);
const isEditing = ref(false);
const itemToDelete = ref(null);

// Single Item Form
const singleForm = useForm({
    id_pertanyaan_screening: null,
    kategori: 'umum',
    pertanyaan: '',
    is_required: true,
    is_active: true,
});

// Multiple Items Form
const multipleForm = useForm({
    kategori_batch: 'umum',
    items: [
        { pertanyaan: '', kategori: 'umum', is_required: true, is_active: true },
        { pertanyaan: '', kategori: 'umum', is_required: true, is_active: true },
    ],
});

const onBatchCategoryChange = () => {
    multipleForm.items.forEach(item => {
        item.kategori = multipleForm.kategori_batch;
    });
};

const addMultipleRow = () => {
    multipleForm.items.push({
        pertanyaan: '',
        kategori: multipleForm.kategori_batch,
        is_required: true,
        is_active: true,
    });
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
    singleForm.kategori = activeKategori.value === 'semua' ? 'umum' : activeKategori.value;
    singleForm.is_required = true;
    singleForm.is_active = true;
    showSingleModal.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    singleForm.clearErrors();
    singleForm.id_pertanyaan_screening = item.id_pertanyaan_screening;
    singleForm.kategori = item.kategori;
    singleForm.pertanyaan = item.pertanyaan;
    singleForm.is_required = Boolean(item.is_required);
    singleForm.is_active = Boolean(item.is_active);
    showSingleModal.value = true;
};

const openMultipleModal = () => {
    multipleForm.reset();
    multipleForm.clearErrors();
    const defaultKat = activeKategori.value === 'semua' ? 'umum' : activeKategori.value;
    multipleForm.kategori_batch = defaultKat;
    multipleForm.items = [
        { pertanyaan: '', kategori: defaultKat, is_required: true, is_active: true },
        { pertanyaan: '', kategori: defaultKat, is_required: true, is_active: true },
    ];
    showMultipleModal.value = true;
};

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

// Submit Handlers
const submitSingle = () => {
    if (isEditing.value) {
        singleForm.put(route('pertanyaan-screening.update', singleForm.id_pertanyaan_screening), {
            onSuccess: () => {
                showSingleModal.value = false;
                singleForm.reset();
            },
        });
    } else {
        singleForm.post(route('pertanyaan-screening.store'), {
            onSuccess: () => {
                showSingleModal.value = false;
                singleForm.reset();
            },
        });
    }
};

const submitMultiple = () => {
    multipleForm.post(route('pertanyaan-screening.store'), {
        onSuccess: () => {
            showMultipleModal.value = false;
            multipleForm.reset();
        },
    });
};

const deleteItem = () => {
    if (itemToDelete.value) {
        router.delete(route('pertanyaan-screening.destroy', itemToDelete.value.id_pertanyaan_screening), {
            onSuccess: () => {
                showDeleteModal.value = false;
                itemToDelete.value = null;
            },
        });
    }
};
</script>

<template>
    <Head title="Pertanyaan Screening - SISOVI" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 leading-tight font-kemenkes">
                        Pertanyaan Screening Kesehatan
                    </h1>
                    <p class="text-xs text-slate-500">
                        Kelola instrumen pertanyaan screening untuk vaksinasi internasional
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Category Tabs & Actions Bar -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <!-- Category Tabs (Umum, TBC, WUS, Semua) -->
                    <div class="flex items-center gap-1.5 p-1 bg-slate-100/80 rounded-xl max-w-fit overflow-x-auto">
                        <button
                            @click="changeKategori('umum')"
                            :class="[
                                'px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 whitespace-nowrap',
                                activeKategori === 'umum'
                                    ? 'bg-[#00B9AD] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'
                            ]"
                        >
                            <span>Skrining Umum</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="activeKategori === 'umum' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                                {{ counts.umum }}
                            </span>
                        </button>

                        <button
                            @click="changeKategori('tbc')"
                            :class="[
                                'px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 whitespace-nowrap',
                                activeKategori === 'tbc'
                                    ? 'bg-[#00B9AD] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'
                            ]"
                        >
                            <span>Skrining TBC</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="activeKategori === 'tbc' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                                {{ counts.tbc }}
                            </span>
                        </button>

                        <button
                            @click="changeKategori('wus')"
                            :class="[
                                'px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 whitespace-nowrap',
                                activeKategori === 'wus'
                                    ? 'bg-[#00B9AD] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'
                            ]"
                        >
                            <span>Skrining WUS (Wanita Usia Subur)</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="activeKategori === 'wus' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                                {{ counts.wus }}
                            </span>
                        </button>

                        <button
                            @click="changeKategori('semua')"
                            :class="[
                                'px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 whitespace-nowrap',
                                activeKategori === 'semua'
                                    ? 'bg-[#00B9AD] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'
                            ]"
                        >
                            <span>Semua Kategori</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="activeKategori === 'semua' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                                {{ counts.semua }}
                            </span>
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2">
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
                            <span>Tambah Pertanyaan</span>
                        </button>
                    </div>
                </div>

                <!-- Info Hint for Drag and Drop -->
                <div class="flex items-center justify-between text-[11px] text-slate-500 bg-sky-50/70 border border-sky-100 rounded-xl px-3.5 py-2">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#60C0D0]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>
                            <strong>Petunjuk Urutan:</strong> Tarik dan lepas (<strong>drag & drop</strong>) ikon pegangan titik di sebelah kiri untuk mengubah nomor urut pertanyaan secara instan.
                        </span>
                    </div>
                    <span v-if="isReordering" class="text-xs font-semibold text-[#00B9AD] flex items-center gap-1.5 animate-pulse">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Menyimpan urutan...
                    </span>
                </div>
            </div>

            <!-- Drag and Drop List / Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3 w-10 text-center">Urut</th>
                                <th class="py-3 px-3 w-12 text-center">No</th>
                                <th class="py-3 px-4">Pertanyaan Screening</th>
                                <th class="py-3 px-4 w-28 text-center">Kategori</th>
                                <th class="py-3 px-4 w-24 text-center">Wajib</th>
                                <th class="py-3 px-4 w-24 text-center">Status</th>
                                <th class="py-3 px-4 w-32 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(item, idx) in localItems"
                                :key="item.id_pertanyaan_screening"
                                draggable="true"
                                @dragstart="onDragStart(idx, $event)"
                                @dragover="onDragOver(idx, $event)"
                                @dragleave="onDragLeave"
                                @drop="onDrop(idx)"
                                :class="[
                                    'transition select-none',
                                    draggedIndex === idx ? 'opacity-40 bg-teal-50/40' : 'hover:bg-slate-50/80',
                                    dragOverIndex === idx ? 'border-t-2 border-[#00B9AD] bg-teal-50/20' : ''
                                ]"
                            >
                                <!-- Drag Handle -->
                                <td class="py-3 px-3 text-center cursor-grab active:cursor-grabbing text-slate-400 hover:text-[#00B9AD]" title="Tahan dan geser untuk ubah urutan">
                                    <svg class="w-5 h-5 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16" />
                                    </svg>
                                </td>

                                <!-- No Urut (Dynamically updated from drag & drop) -->
                                <td class="py-3 px-3 text-center font-mono font-bold text-slate-700 bg-slate-50/40">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-[#008a82]">
                                        {{ item.no_urut }}
                                    </span>
                                </td>

                                <!-- Pertanyaan Text -->
                                <td class="py-3 px-4 text-slate-800 leading-relaxed font-medium">
                                    {{ item.pertanyaan }}
                                </td>

                                <!-- Kategori Badge -->
                                <td class="py-3 px-4 text-center">
                                    <span
                                        class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider"
                                        :class="{
                                            'bg-teal-50 text-teal-700 border border-teal-200': item.kategori === 'umum',
                                            'bg-amber-50 text-amber-700 border border-amber-200': item.kategori === 'tbc',
                                            'bg-purple-50 text-purple-700 border border-purple-200': item.kategori === 'wus',
                                        }"
                                    >
                                        {{ item.kategori }}
                                    </span>
                                </td>

                                <!-- Is Required -->
                                <td class="py-3 px-4 text-center">
                                    <span
                                        class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                        :class="item.is_required ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ item.is_required ? 'Wajib' : 'Opsional' }}
                                    </span>
                                </td>

                                <!-- Is Active -->
                                <td class="py-3 px-4 text-center">
                                    <span
                                        class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                        :class="item.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-50 text-rose-600'"
                                    >
                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <!-- Actions & Up/Down Arrows -->
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <!-- Move Up Button -->
                                        <button
                                            @click="moveItem(idx, -1)"
                                            :disabled="idx === 0"
                                            class="p-1 rounded text-slate-400 hover:text-slate-700 disabled:opacity-20"
                                            title="Geser ke atas"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                            </svg>
                                        </button>

                                        <!-- Move Down Button -->
                                        <button
                                            @click="moveItem(idx, 1)"
                                            :disabled="idx === localItems.length - 1"
                                            class="p-1 rounded text-slate-400 hover:text-slate-700 disabled:opacity-20"
                                            title="Geser ke bawah"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        <span class="w-px h-3.5 bg-slate-200 mx-0.5"></span>

                                        <!-- Edit Button -->
                                        <button
                                            @click="openEditModal(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00B9AD] hover:bg-teal-50 transition"
                                            title="Edit Pertanyaan"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                        </button>

                                        <!-- Delete Button -->
                                        <button
                                            @click="confirmDelete(item)"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition"
                                            title="Hapus Pertanyaan"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="localItems.length === 0">
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <p class="font-medium text-slate-500">Belum ada pertanyaan pada kategori ini</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Tambah Pertanyaan" atau "Input Multiple" untuk membuat instrumen screening.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs bg-slate-50/50 text-slate-500">
                    <span>Total pertanyaan terdaftar: <strong>{{ localItems.length }}</strong></span>
                    <span class="text-[11px] text-slate-400">Urutan nomor otomatis tersimpan saat Anda menggeser baris</span>
                </div>
            </div>

        </div>

        <!-- Modal 1: Single Insert / Edit -->
        <div v-if="showSingleModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                        {{ isEditing ? 'Edit Pertanyaan Screening' : 'Tambah Pertanyaan Screening' }}
                    </h3>
                    <button @click="showSingleModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitSingle" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kategori Screening</label>
                        <select
                            v-model="singleForm.kategori"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition bg-white"
                        >
                            <option value="umum">Skrining Umum</option>
                            <option value="tbc">Skrining TBC</option>
                            <option value="wus">Skrining WUS (Wanita Usia Subur)</option>
                        </select>
                        <p v-if="singleForm.errors.kategori" class="text-red-500 mt-1">{{ singleForm.errors.kategori }}</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Teks Pertanyaan</label>
                        <textarea
                            v-model="singleForm.pertanyaan"
                            rows="3"
                            required
                            placeholder="Contoh: Apakah saat ini Anda sedang mengalami demam atau batuk?"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:border-[#00B9AD] focus:ring-2 focus:ring-[#00B9AD]/20 transition"
                        ></textarea>
                        <p v-if="singleForm.errors.pertanyaan" class="text-red-500 mt-1">{{ singleForm.errors.pertanyaan }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-1">
                        <label class="flex items-center gap-2 cursor-pointer select-none p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                            <input
                                type="checkbox"
                                v-model="singleForm.is_required"
                                class="w-4 h-4 rounded border-slate-300 text-[#00B9AD] focus:ring-[#00B9AD]"
                            />
                            <div>
                                <span class="font-semibold text-slate-700 block">Wajib Diisi</span>
                                <span class="text-[10px] text-slate-400 block">Peserta harus menjawab</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer select-none p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                            <input
                                type="checkbox"
                                v-model="singleForm.is_active"
                                class="w-4 h-4 rounded border-slate-300 text-[#00B9AD] focus:ring-[#00B9AD]"
                            />
                            <div>
                                <span class="font-semibold text-slate-700 block">Status Aktif</span>
                                <span class="text-[10px] text-slate-400 block">Tampil pada form screening</span>
                            </div>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showSingleModal = false"
                            class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 transition font-semibold"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="singleForm.processing"
                            class="px-4 py-2 rounded-xl text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50"
                        >
                            {{ singleForm.processing ? 'Menyimpan...' : 'Simpan Pertanyaan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal 2: Multiple Insert Modal -->
        <div v-if="showMultipleModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 font-kemenkes">
                            Input Multiple Pertanyaan Screening
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            Tambahkan beberapa pertanyaan sekaligus. Nomor urut otomatis dihitung berurutan.
                        </p>
                    </div>
                    <button @click="showMultipleModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <!-- Batch Header: Pilih Kategori Default -->
                <div class="px-6 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-4 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-slate-700">Set Kategori Semua Baris:</span>
                        <select
                            v-model="multipleForm.kategori_batch"
                            @change="onBatchCategoryChange"
                            class="py-1 px-3 rounded-lg border border-slate-300 text-xs bg-white font-semibold text-[#008a82]"
                        >
                            <option value="umum">Skrining Umum</option>
                            <option value="tbc">Skrining TBC</option>
                            <option value="wus">Skrining WUS</option>
                        </select>
                    </div>
                    <span class="text-slate-400 text-[11px]">
                        Nomor urut otomatis melanjutkan urutan terakhir
                    </span>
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

                            <div class="md:col-span-6">
                                <label class="block text-[10px] font-bold text-slate-600 mb-0.5 md:hidden">Pertanyaan</label>
                                <input
                                    v-model="row.pertanyaan"
                                    type="text"
                                    required
                                    placeholder="Tulis pertanyaan..."
                                    class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-bold text-slate-600 mb-0.5 md:hidden">Kategori</label>
                                <select
                                    v-model="row.kategori"
                                    class="w-full text-xs py-1.5 px-2 rounded-lg border border-slate-300 focus:border-[#00B9AD] bg-white"
                                >
                                    <option value="umum">Umum</option>
                                    <option value="tbc">TBC</option>
                                    <option value="wus">WUS</option>
                                </select>
                            </div>

                            <div class="md:col-span-2 flex items-center justify-around gap-2">
                                <label class="inline-flex items-center gap-1 text-[11px] text-slate-700 cursor-pointer">
                                    <input type="checkbox" v-model="row.is_required" class="rounded border-slate-300 text-[#00B9AD] text-xs" />
                                    <span>Wajib</span>
                                </label>
                                <label class="inline-flex items-center gap-1 text-[11px] text-slate-700 cursor-pointer">
                                    <input type="checkbox" v-model="row.is_active" class="rounded border-slate-300 text-[#00B9AD] text-xs" />
                                    <span>Aktif</span>
                                </label>
                            </div>

                            <div class="md:col-span-1 text-center">
                                <button
                                    type="button"
                                    @click="removeMultipleRow(idx)"
                                    :disabled="multipleForm.items.length <= 1"
                                    class="text-slate-400 hover:text-red-600 p-1 rounded disabled:opacity-20"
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
                                class="w-full py-2 border-2 border-dashed border-[#00B9AD]/40 rounded-xl text-xs font-semibold text-[#008a82] hover:bg-teal-50/50 hover:border-[#00B9AD] transition flex items-center justify-center gap-1.5"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Baris Pertanyaan Lainnya</span>
                            </button>
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between bg-slate-50">
                        <span class="text-xs text-slate-500 font-medium">
                            Total baris: {{ multipleForm.items.length }} pertanyaan
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showMultipleModal = false"
                                class="px-4 py-2 rounded-xl text-xs text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 transition font-semibold"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="multipleForm.processing"
                                class="px-4 py-2 rounded-xl text-xs text-white bg-[#00B9AD] hover:bg-[#009b91] transition font-semibold disabled:opacity-50"
                            >
                                {{ multipleForm.processing ? 'Menyimpan...' : 'Simpan Semua Pertanyaan' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal 3: Delete Confirmation -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-sm p-6 text-center">
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1 font-kemenkes">Hapus Pertanyaan Screening?</h3>
                <p class="text-xs text-slate-500 mb-6">
                    Apakah Anda yakin ingin menghapus pertanyaan ini? Urutan nomor pertanyaan yang tersisa akan otomatis ditata ulang.
                </p>
                <div class="flex items-center justify-center gap-2">
                    <button
                        @click="showDeleteModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition"
                    >
                        Batal
                    </button>
                    <button
                        @click="deleteItem"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-red-600 hover:bg-red-700 transition"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

