
<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import { useRole } from '@/composables/useRole'
import {
    Plus, Search, Package, Pencil, Trash2,
    X, Boxes, AlertTriangle, ChevronLeft,
    ChevronRight, RotateCcw
} from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

const { isAdmin } = useRole()

interface Category {
    id: number
    name: string
}

interface Product {
    id: number
    category_id: number
    sku: string
    name: string
    unit: string
    purchase_price: number
    selling_price: number
    stock: number
    minimum_stock: number
    description: string | null
    category: Category
}

const props = defineProps<{
    products: {
        data: Product[]
        current_page: number
        last_page: number
        total: number
        links: { url: string | null; label: string; active: boolean }[]
    }
    categories: Category[]
    filters: { search?: string }
}>()

const search = ref(props.filters.search ?? '')
const modalOpen = ref(false)
const editingId = ref<number | null>(null)

const form = useForm({
    category_id: '',
    sku: '',
    name: '',
    unit: 'pcs',
    purchase_price: 0,
    selling_price: 0,
    stock: 0,
    minimum_stock: 0,
    description: '',
})

function searchProducts() {
    router.get('/products', { search: search.value || undefined }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function openCreate() {
    editingId.value = null
    form.reset()
    form.clearErrors()
    form.unit = 'pcs'
    modalOpen.value = true
}

function openEdit(product: Product) {
    editingId.value = product.id
    form.clearErrors()

    form.category_id = String(product.category_id)
    form.sku = product.sku
    form.name = product.name
    form.unit = product.unit
    form.purchase_price = Number(product.purchase_price)
    form.selling_price = Number(product.selling_price)
    form.stock = product.stock
    form.minimum_stock = product.minimum_stock
    form.description = product.description ?? ''

    modalOpen.value = true
}

function submitForm() {
    if (editingId.value) {
        form.put(`/products/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false
                form.reset()
            },
        })
    } else {
        form.post('/products', {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false
                form.reset()
            },
        })
    }
}

function deleteProduct(product: Product) {
    if (confirm(`Yakin ingin menghapus ${product.name}?`)) {
        router.delete(`/products/${product.id}`, {
            preserveScroll: true,
        })
    }
}

function formatCurrency(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value)
}

function stockStatus(product: Product) {
    if (product.stock === 0) return 'Habis'
    if (product.stock <= product.minimum_stock) return 'Menipis'
    return 'Tersedia'
}

function statusClass(product: Product) {
    if (product.stock === 0) return 'bg-rose-50 text-rose-600'
    if (product.stock <= product.minimum_stock) return 'bg-amber-50 text-amber-700'
    return 'bg-emerald-50 text-emerald-700'
}
</script>

<template>
    <Head title="Manajemen Barang | Adventory" />

    <div class="space-y-6">

        <!-- Heading -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-emerald-600">Inventory Management</p>
                <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">
                    Manajemen Barang
                </h1>
                <p class="mt-2 text-sm text-gray-500">
                    Kelola seluruh produk dan persediaan inventaris.
                </p>
            </div>

            <button
                v-if="isAdmin" @click="openCreate"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#117d55]"
            >
                <Plus :size="19" />
                Tambah Barang
            </button>
        </section>

        <!-- Statistics -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Total Produk</p>
                    <Package class="text-blue-500" :size="22" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-[#173b30]">
                    {{ products.total }}
                </h2>
                <p class="mt-1 text-xs text-gray-400">Produk terdaftar</p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Stok Menipis</p>
                    <AlertTriangle class="text-amber-500" :size="22" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-amber-600">
                    {{ products.data.filter(p => p.stock > 0 && p.stock <= p.minimum_stock).length }}
                </h2>
                <p class="mt-1 text-xs text-gray-400">Pada halaman ini</p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Stok Habis</p>
                    <Boxes class="text-rose-500" :size="22" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-rose-600">
                    {{ products.data.filter(p => p.stock === 0).length }}
                </h2>
                <p class="mt-1 text-xs text-gray-400">Pada halaman ini</p>
            </div>
        </section>

        <!-- Product table -->
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h3 class="font-bold text-[#173b30]">Daftar Produk</h3>
                    <p class="mt-1 text-xs text-gray-400">
                        Data barang yang tersimpan di database.
                    </p>
                </div>

                <form @submit.prevent="searchProducts" class="flex gap-2">
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" :size="17" />
                        <input
                            v-model="search"
                            placeholder="Cari nama atau SKU..."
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
                            <th class="px-5 py-4 font-semibold">Produk</th>
                            <th class="px-5 py-4 font-semibold">SKU</th>
                            <th class="px-5 py-4 font-semibold">Kategori</th>
                            <th class="px-5 py-4 font-semibold">Harga Jual</th>
                            <th class="px-5 py-4 font-semibold">Stok</th>
                            <th class="px-5 py-4 font-semibold">Status</th>
                            <th v-if="isAdmin" class="px-5 py-4 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">
                        <tr
                            v-for="product in products.data"
                            :key="product.id"
                            class="transition hover:bg-gray-50/70"
                        >
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                        <Package :size="19" />
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-700">
                                            {{ product.name }}
                                        </p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            {{ product.unit }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4 font-medium text-gray-500">
                                {{ product.sku }}
                            </td>

                            <td class="px-5 py-4 text-gray-500">
                                {{ product.category?.name ?? '-' }}
                            </td>

                            <td class="px-5 py-4 font-medium text-gray-700">
                                {{ formatCurrency(Number(product.selling_price)) }}
                            </td>

                            <td class="px-5 py-4 font-semibold text-gray-700">
                                {{ product.stock }} {{ product.unit }}
                            </td>

                            <td class="px-5 py-4">
                                <span :class="statusClass(product)" class="rounded-full px-3 py-1.5 text-xs font-semibold">
                                    {{ stockStatus(product) }}
                                </span>
                            </td>

                            <td v-if="isAdmin" class="px-5 py-4">
                                <div class="flex justify-center gap-2">
                                    <button
                                        @click="openEdit(product)"
                                        class="rounded-lg bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                        title="Edit"
                                    >
                                        <Pencil :size="16" />
                                    </button>

                                    <button
                                        @click="deleteProduct(product)"
                                        class="rounded-lg bg-rose-50 p-2 text-rose-600 hover:bg-rose-100"
                                        title="Hapus"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="products.data.length === 0">
                            <td colspan="7" class="px-5 py-16 text-center">
                                <Package class="mx-auto mb-3 text-gray-300" :size="40" />
                                <p class="font-semibold text-gray-600">Belum ada produk</p>
                                <p class="mt-1 text-sm text-gray-400">
                                    Tambahkan produk pertama ke inventaris Adventory.
                                </p>
                                <button v-if="isAdmin" @click="openCreate" class="mt-4 text-sm font-semibold text-emerald-600 hover:underline">
                                    + Tambah Barang
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ products.total }} produk · Halaman {{ products.current_page }} dari {{ products.last_page }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="(link, index) in products.links"
                        :key="index"
                        :disabled="!link.url"
                        @click="link.url && router.visit(link.url, { preserveScroll: true })"
                        v-html="link.label"
                        :class="[
                            'rounded-lg px-3 py-2 text-xs',
                            link.active ? 'bg-[#159565] text-white' : 'bg-gray-50 text-gray-600 hover:bg-gray-100',
                            !link.url ? 'cursor-not-allowed opacity-40' : ''
                        ]"
                    />
                </div>
            </div>
        </section>

        <!-- Product modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
            @click.self="modalOpen = false"
        >
            <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#173b30]">
                            {{ editingId ? 'Edit Barang' : 'Tambah Barang Baru' }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">
                            Lengkapi informasi produk inventaris.
                        </p>
                    </div>

                    <button @click="modalOpen = false" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100">
                        <X :size="21" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-5 p-6">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Nama Produk *</label>
                            <input v-model="form.name" placeholder="Contoh: Wireless Mouse" class="form-input" />
                            <p v-if="form.errors.name" class="text-xs text-rose-500">{{ form.errors.name }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">SKU / Kode Barang *</label>
                            <input v-model="form.sku" placeholder="Contoh: PRD-001" class="form-input" />
                            <p v-if="form.errors.sku" class="text-xs text-rose-500">{{ form.errors.sku }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Kategori *</label>
                            <select v-model="form.category_id" class="form-input">
                                <option value="">Pilih kategori</option>
                                <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                                    {{ category.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.category_id" class="text-xs text-rose-500">{{ form.errors.category_id }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Satuan *</label>
                            <select v-model="form.unit" class="form-input">
                                <option value="pcs">Pcs</option>
                                <option value="unit">Unit</option>
                                <option value="box">Box</option>
                                <option value="set">Set</option>
                                <option value="kg">Kg</option>
                                <option value="meter">Meter</option>
                            </select>
                            <p v-if="form.errors.unit" class="text-xs text-rose-500">{{ form.errors.unit }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Harga Beli (Rp) *</label>
                            <input v-model="form.purchase_price" type="number" min="0" class="form-input" />
                            <p v-if="form.errors.purchase_price" class="text-xs text-rose-500">{{ form.errors.purchase_price }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Harga Jual (Rp) *</label>
                            <input v-model="form.selling_price" type="number" min="0" class="form-input" />
                            <p v-if="form.errors.selling_price" class="text-xs text-rose-500">{{ form.errors.selling_price }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Jumlah Stok *</label>
                            <input v-model="form.stock" type="number" min="0" class="form-input" />
                            <p v-if="form.errors.stock" class="text-xs text-rose-500">{{ form.errors.stock }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Stok Minimum *</label>
                            <input v-model="form.minimum_stock" type="number" min="0" class="form-input" />
                            <p v-if="form.errors.minimum_stock" class="text-xs text-rose-500">{{ form.errors.minimum_stock }}</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Deskripsi</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Deskripsi produk (opsional)"
                            class="form-input resize-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-rose-500">{{ form.errors.description }}</p>
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">
                        <button
                            type="button"
                            @click="form.reset()"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-5 py-3 text-sm font-medium text-gray-600 hover:bg-gray-50"
                        >
                            <RotateCcw :size="16" />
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
                            {{ form.processing ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Produk' }}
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
