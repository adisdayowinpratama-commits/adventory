
<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import {
    ArrowDownToLine,
    Plus,
    Search,
    X,
    Trash2,
    Package,
    CalendarDays,
    User,
    ClipboardList,
} from 'lucide-vue-next'

interface Product {
    id: number
    name: string
    sku: string
    stock: number
    unit: string
}

interface StockOutItem {
    id: number
    product_id: number
    quantity: number
    product: Product
}

interface StockOut {
    id: number
    transaction_code: string
    recipient: string
    purpose: string
    transaction_date: string
    notes: string | null
    items: StockOutItem[]
}

interface PaginationLink {
    url: string | null
    label: string
    active: boolean
}

const props = defineProps<{
    stockOuts: {
        data: StockOut[]
        links: PaginationLink[]
        current_page: number
        last_page: number
        total: number
    }
    products: Product[]
}>()

const showModal = ref(false)
const search = ref('')

const form = useForm({
    recipient: '',
    purpose: 'Penjualan',
    transaction_date: new Date().toISOString().slice(0, 10),
    notes: '',
    items: [
        {
            product_id: '',
            quantity: 1,
        },
    ],
})

const filteredStockOuts = computed(() => {
    const keyword = search.value.toLowerCase().trim()

    if (!keyword) return props.stockOuts.data

    return props.stockOuts.data.filter((transaction) =>
        [
            transaction.transaction_code,
            transaction.recipient,
            transaction.purpose,
        ].some((value) => value.toLowerCase().includes(keyword)),
    )
})

const totalUnits = computed(() =>
    form.items.reduce((total, item) => total + Number(item.quantity || 0), 0),
)

const availableProducts = (currentIndex: number) => {
    const selectedIds = form.items
        .filter((_, index) => index !== currentIndex)
        .map((item) => Number(item.product_id))
        .filter(Boolean)

    return props.products.filter(
        (product) => !selectedIds.includes(product.id),
    )
}

const addItem = () => {
    form.items.push({
        product_id: '',
        quantity: 1,
    })
}

const removeItem = (index: number) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1)
    }
}

const selectedProduct = (productId: string | number) => {
    return props.products.find(
        (product) => product.id === Number(productId),
    )
}

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value)

const formatDate = (value: string) => {
    const date = value.slice(0, 10).split('-')
    return `${date[2]}/${date[1]}/${date[0]}`
}

const submit = () => {
    form.post('/stock-outs', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false
            form.reset()
            form.items = [{ product_id: '', quantity: 1 }]
        },
    })
}

const openModal = () => {
    form.reset()
    form.clearErrors()
    form.transaction_date = new Date().toISOString().slice(0, 10)
    form.items = [{ product_id: '', quantity: 1 }]
    showModal.value = true
}

const goToPage = (url: string | null) => {
    if (url) router.visit(url, { preserveScroll: true })
}
</script>

<template>
    <Head title="Stok Keluar" />

    <AdventoryLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="rounded-xl bg-emerald-100 p-2 text-emerald-700">
                            <ArrowDownToLine class="h-6 w-6" />
                        </div>
                        <h1 class="text-2xl font-bold text-slate-800">
                            Stok Keluar
                        </h1>
                    </div>
                    <p class="mt-2 text-sm text-slate-500">
                        Kelola pencatatan barang yang keluar dari gudang.
                    </p>
                </div>

                <button
                    @click="openModal"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Stok Keluar
                </button>
            </div>

            <!-- Summary -->
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Total Transaksi</p>
                            <p class="mt-2 text-2xl font-bold text-slate-800">
                                {{ stockOuts.total }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-3 text-blue-600">
                            <ClipboardList class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Produk Tersedia</p>
                            <p class="mt-2 text-2xl font-bold text-slate-800">
                                {{ products.length }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-emerald-50 p-3 text-emerald-600">
                            <Package class="h-6 w-6" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- History -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="font-bold text-slate-800">Riwayat Stok Keluar</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Daftar transaksi barang keluar.
                        </p>
                    </div>

                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari transaksi..."
                            class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-4 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 sm:w-64"
                        />
                    </div>
                </div>

                <div v-if="filteredStockOuts.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Kode Transaksi</th>
                                <th class="px-5 py-4 font-semibold">Tanggal</th>
                                <th class="px-5 py-4 font-semibold">Penerima</th>
                                <th class="px-5 py-4 font-semibold">Tujuan</th>
                                <th class="px-5 py-4 font-semibold">Produk</th>
                                <th class="px-5 py-4 font-semibold">Total Unit</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="transaction in filteredStockOuts"
                                :key="transaction.id"
                                class="transition hover:bg-slate-50"
                            >
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-emerald-700">
                                    {{ transaction.transaction_code }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ formatDate(transaction.transaction_date) }}
                                </td>
                                <td class="px-5 py-4 font-medium text-slate-700">
                                    {{ transaction.recipient }}
                                </td>
                                <td class="px-5 py-4 text-slate-600">
                                    {{ transaction.purpose }}
                                </td>
                                <td class="px-5 py-4 text-slate-600">
                                    <div
                                        v-for="item in transaction.items"
                                        :key="item.id"
                                        class="mb-1 last:mb-0"
                                    >
                                        {{ item.product?.name ?? 'Produk dihapus' }}
                                        <span class="text-slate-400">
                                            ({{ item.quantity }})
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 font-semibold text-slate-700">
                                    {{
                                        transaction.items.reduce(
                                            (sum, item) => sum + Number(item.quantity),
                                            0,
                                        )
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-14 text-center">
                    <Package class="mx-auto h-10 w-10 text-slate-300" />
                    <p class="mt-3 font-medium text-slate-600">
                        {{ search ? 'Transaksi tidak ditemukan.' : 'Belum ada transaksi stok keluar.' }}
                    </p>
                    <p class="mt-1 text-sm text-slate-400">
                        Tambahkan transaksi untuk mulai mencatat barang keluar.
                    </p>
                </div>

                <!-- Pagination -->
                <div
                    v-if="stockOuts.last_page > 1 && !search"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4"
                >
                    <p class="text-sm text-slate-500">
                        Halaman {{ stockOuts.current_page }} dari {{ stockOuts.last_page }}
                    </p>

                    <div class="flex flex-wrap gap-1">
                        <button
                            v-for="(link, index) in stockOuts.links"
                            :key="index"
                            :disabled="!link.url"
                            @click="goToPage(link.url)"
                            v-html="link.label"
                            class="rounded-lg border px-3 py-2 text-sm transition disabled:cursor-not-allowed disabled:opacity-40"
                            :class="link.active
                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"
            @click.self="showModal = false"
        >
            <div class="my-6 w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 p-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">
                            Tambah Transaksi Stok Keluar
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Isi informasi barang yang akan dikeluarkan.
                        </p>
                    </div>
                    <button
                        @click="showModal = false"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-5 p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Penerima / Tujuan
                            </label>
                            <input
                                v-model="form.recipient"
                                type="text"
                                placeholder="Contoh: Pelanggan atau Divisi IT"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            />
                            <p v-if="form.errors.recipient" class="mt-1 text-xs text-red-600">
                                {{ form.errors.recipient }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Keperluan
                            </label>
                            <select
                                v-model="form.purpose"
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            >
                                <option>Penjualan</option>
                                <option>Pemakaian Internal</option>
                                <option>Barang Rusak</option>
                                <option>Retur ke Supplier</option>
                                <option>Lainnya</option>
                            </select>
                            <p v-if="form.errors.purpose" class="mt-1 text-xs text-red-600">
                                {{ form.errors.purpose }}
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Tanggal Transaksi
                            </label>
                            <input
                                v-model="form.transaction_date"
                                type="date"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                            />
                            <p v-if="form.errors.transaction_date" class="mt-1 text-xs text-red-600">
                                {{ form.errors.transaction_date }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h3 class="font-semibold text-slate-800">Daftar Produk</h3>
                                <p class="text-xs text-slate-500">
                                    Stok akan otomatis berkurang setelah transaksi disimpan.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="addItem"
                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                            >
                                <Plus class="h-4 w-4" />
                                Tambah Produk
                            </button>
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="(item, index) in form.items"
                                :key="index"
                                class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_130px_40px]"
                            >
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                        Produk
                                    </label>
                                    <select
                                        v-model="item.product_id"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
                                    >
                                        <option value="">Pilih produk</option>
                                        <option
                                            v-for="product in availableProducts(index)"
                                            :key="product.id"
                                            :value="product.id"
                                        >
                                            {{ product.name }} — Stok: {{ product.stock }} {{ product.unit }}
                                        </option>
                                    </select>

                                    <p
                                        v-if="form.errors[`items.${index}.product_id`]"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ form.errors[`items.${index}.product_id`] }}
                                    </p>

                                    <p
                                        v-if="item.product_id && selectedProduct(item.product_id)"
                                        class="mt-1 text-xs text-slate-500"
                                    >
                                        Stok tersedia:
                                        <strong>{{ selectedProduct(item.product_id)?.stock }}</strong>
                                        {{ selectedProduct(item.product_id)?.unit }}
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                        Jumlah Keluar
                                    </label>
                                    <input
                                        v-model.number="item.quantity"
                                        type="number"
                                        min="1"
                                        :max="selectedProduct(item.product_id)?.stock ?? 1000000"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
                                    />
                                    <p
                                        v-if="form.errors[`items.${index}.quantity`]"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ form.errors[`items.${index}.quantity`] }}
                                    </p>
                                </div>

                                <div class="flex items-end justify-center">
                                    <button
                                        type="button"
                                        @click="removeItem(index)"
                                        :disabled="form.items.length === 1"
                                        class="rounded-lg p-2.5 text-red-500 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-30"
                                        title="Hapus produk"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p v-if="form.errors.items" class="mt-2 text-xs text-red-600">
                            {{ form.errors.items }}
                        </p>

                        <div class="mt-3 flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3">
                            <span class="text-sm font-medium text-emerald-800">
                                Total unit yang dikeluarkan
                            </span>
                            <span class="text-lg font-bold text-emerald-700">
                                {{ totalUnits }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            Catatan (Opsional)
                        </label>
                        <textarea
                            v-model="form.notes"
                            rows="3"
                            placeholder="Tambahkan catatan transaksi..."
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                        />
                        <p v-if="form.errors.notes" class="mt-1 text-xs text-red-600">
                            {{ form.errors.notes }}
                        </p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing || !products.length"
                            class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Transaksi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdventoryLayout>
</template>
