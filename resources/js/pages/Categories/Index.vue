
<script setup lang="ts">
import { ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import { useRole } from '@/composables/useRole'

import {
    Tags,
    Plus,
    Search,
    Pencil,
    Trash2,
    X,
    Package,
    Layers,
} from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

const { isAdmin } = useRole()

interface Category {
    id: number
    name: string
    description: string | null
    products_count: number
    created_at: string
}

const props = defineProps<{
    categories: {
        data: Category[]
        current_page: number
        last_page: number
        total: number
        links: {
            url: string | null
            label: string
            active: boolean
        }[]
    }
    filters: {
        search?: string
    }
}>()

const search = ref(props.filters.search ?? '')
const modalOpen = ref(false)
const editingId = ref<number | null>(null)
const notice = ref('')

const form = useForm({
    name: '',
    description: '',
})

function searchCategories() {
    router.get('/categories', {
        search: search.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function openCreate() {
    editingId.value = null
    form.reset()
    form.clearErrors()
    notice.value = ''
    modalOpen.value = true
}

function openEdit(category: Category) {
    editingId.value = category.id
    form.clearErrors()
    notice.value = ''

    form.name = category.name
    form.description = category.description ?? ''

    modalOpen.value = true
}

function submitForm() {
    if (editingId.value) {
        form.put(`/categories/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false
                form.reset()
                notice.value = 'Kategori berhasil diperbarui.'
            },
        })
    } else {
        form.post('/categories', {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false
                form.reset()
                notice.value = 'Kategori berhasil ditambahkan.'
            },
        })
    }
}

function deleteCategory(category: Category) {
    if (category.products_count > 0) {
        alert('Kategori ini masih digunakan oleh produk dan tidak dapat dihapus.')
        return
    }

    if (confirm(`Apakah kamu yakin ingin menghapus kategori "${category.name}"?`)) {
        router.delete(`/categories/${category.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                notice.value = 'Kategori berhasil dihapus.'
            },
            onError: (errors) => {
                alert(errors.category ?? 'Kategori gagal dihapus.')
            },
        })
    }
}
</script>

<template>
    <Head title="Manajemen Kategori | Adventory" />

    <div class="space-y-6">

        <!-- Heading -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-emerald-600">
                    Inventory Management
                </p>

                <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">
                    Manajemen Kategori
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Kelola dan kelompokkan produk berdasarkan kategori.
                </p>
            </div>

            <button
                v-if="isAdmin" @click="openCreate"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#117d55]"
            >
                <Plus :size="19" />
                Tambah Kategori
            </button>
        </section>

        <!-- Success notification -->
        <div
            v-if="notice"
            class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
        >
            {{ notice }}

            <button @click="notice = ''">
                <X :size="17" />
            </button>
        </div>

        <!-- Statistics -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Total Kategori</p>
                    <Tags :size="23" class="text-emerald-600" />
                </div>

                <h2 class="mt-4 text-3xl font-bold text-[#173b30]">
                    {{ categories.total }}
                </h2>

                <p class="mt-1 text-xs text-gray-400">
                    Kategori terdaftar
                </p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Kategori Digunakan</p>
                    <Package :size="23" class="text-blue-500" />
                </div>

                <h2 class="mt-4 text-3xl font-bold text-blue-600">
                    {{ categories.data.filter(c => c.products_count > 0).length }}
                </h2>

                <p class="mt-1 text-xs text-gray-400">
                    Pada halaman ini
                </p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Belum Digunakan</p>
                    <Layers :size="23" class="text-amber-500" />
                </div>

                <h2 class="mt-4 text-3xl font-bold text-amber-600">
                    {{ categories.data.filter(c => c.products_count === 0).length }}
                </h2>

                <p class="mt-1 text-xs text-gray-400">
                    Pada halaman ini
                </p>
            </div>
        </section>

        <!-- Category table -->
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h3 class="font-bold text-[#173b30]">
                        Daftar Kategori
                    </h3>

                    <p class="mt-1 text-xs text-gray-400">
                        Semua kategori produk inventaris.
                    </p>
                </div>

                <form @submit.prevent="searchCategories" class="flex gap-2">
                    <div class="relative">
                        <Search
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"
                            :size="17"
                        />

                        <input
                            v-model="search"
                            placeholder="Cari kategori..."
                            class="w-full rounded-xl border border-gray-200 py-2.5 pl-10 pr-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 sm:w-64"
                        />
                    </div>

                    <button class="rounded-xl bg-[#173b30] px-4 text-sm font-medium text-white hover:bg-[#245343]">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Kategori</th>
                            <th class="px-5 py-4 font-semibold">Deskripsi</th>
                            <th class="px-5 py-4 font-semibold">Jumlah Produk</th>
                            <th class="px-5 py-4 font-semibold">Status</th>
                            <th v-if="isAdmin" class="px-5 py-4 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">

                        <tr
                            v-for="category in categories.data"
                            :key="category.id"
                            class="transition hover:bg-gray-50/70"
                        >
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                        <Tags :size="19" />
                                    </div>

                                    <div>
                                        <p class="font-semibold text-gray-700">
                                            {{ category.name }}
                                        </p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            ID: CAT-{{ String(category.id).padStart(3, '0') }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="max-w-xs truncate px-5 py-4 text-gray-500">
                                {{ category.description || 'Tidak ada deskripsi' }}
                            </td>

                            <td class="px-5 py-4 font-semibold text-gray-700">
                                {{ category.products_count }} Produk
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    :class="category.products_count > 0
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-gray-100 text-gray-500'"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold"
                                >
                                    {{ category.products_count > 0 ? 'Digunakan' : 'Kosong' }}
                                </span>
                            </td>

                            <td v-if="isAdmin" class="px-5 py-4">
                                <div class="flex justify-center gap-2">
                                    <button
                                        @click="openEdit(category)"
                                        class="rounded-lg bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                        title="Edit kategori"
                                    >
                                        <Pencil :size="16" />
                                    </button>

                                    <button
                                        @click="deleteCategory(category)"
                                        class="rounded-lg bg-rose-50 p-2 text-rose-600 hover:bg-rose-100"
                                        title="Hapus kategori"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="categories.data.length === 0">
                            <td colspan="5" class="px-5 py-16 text-center">
                                <Tags :size="40" class="mx-auto mb-3 text-gray-300" />

                                <p class="font-semibold text-gray-600">
                                    Tidak ada kategori
                                </p>

                                <p class="mt-1 text-sm text-gray-400">
                                    Tambahkan kategori untuk mengelompokkan produk.
                                </p>

                                <button
                                    v-if="isAdmin" @click="openCreate"
                                    class="mt-4 text-sm font-semibold text-emerald-600 hover:underline"
                                >
                                    + Tambah Kategori
                                </button>
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ categories.total }} kategori ·
                    Halaman {{ categories.current_page }} dari {{ categories.last_page }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="(link, index) in categories.links"
                        :key="index"
                        :disabled="!link.url"
                        @click="link.url && router.visit(link.url, { preserveScroll: true })"
                        v-html="link.label"
                        :class="[
                            'rounded-lg px-3 py-2 text-xs',
                            link.active
                                ? 'bg-[#159565] text-white'
                                : 'bg-gray-50 text-gray-600 hover:bg-gray-100',
                            !link.url ? 'cursor-not-allowed opacity-40' : ''
                        ]"
                    />
                </div>
            </div>
        </section>

        <!-- Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
            @click.self="modalOpen = false"
        >
            <div class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#173b30]">
                            {{ editingId ? 'Edit Kategori' : 'Tambah Kategori Baru' }}
                        </h2>

                        <p class="mt-1 text-xs text-gray-400">
                            Masukkan informasi kategori produk.
                        </p>
                    </div>

                    <button
                        @click="modalOpen = false"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100"
                    >
                        <X :size="21" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-5 p-6">

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">
                            Nama Kategori *
                        </label>

                        <input
                            v-model="form.name"
                            placeholder="Contoh: Elektronik"
                            class="form-input"
                        />

                        <p v-if="form.errors.name" class="text-xs text-rose-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">
                            Deskripsi
                        </label>

                        <textarea
                            v-model="form.description"
                            rows="4"
                            placeholder="Jelaskan kategori produk ini..."
                            class="form-input resize-none"
                        ></textarea>

                        <p v-if="form.errors.description" class="text-xs text-rose-500">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">

                        <button
                            type="button"
                            @click="form.reset()"
                            class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-medium text-gray-600 hover:bg-gray-50"
                        >
                            Reset
                        </button>

                        <button
                            type="button"
                            @click="modalOpen = false"
                            class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-medium text-gray-600 hover:bg-gray-50"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-[#159565] px-6 py-3 text-sm font-semibold text-white hover:bg-[#117d55] disabled:opacity-50"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : editingId
                                        ? 'Simpan Perubahan'
                                        : 'Simpan Kategori'
                            }}
                        </button>
                    </div>

                </form>
            </div>
        </div>

    </div>
</template>

<style scoped>
.form-input {
    width: 100%;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 13px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    background: white;
}

.form-input:focus {
    border-color: #159565;
    box-shadow: 0 0 0 3px rgb(21 149 101 / 10%);
}
</style>
