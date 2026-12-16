
<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import {
    Plus, Search, ArrowDownToLine, Package,
    Truck, CalendarDays, Trash2, X, ClipboardList
} from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

interface Product {
    id: number
    name: string
    sku: string
    stock: number
    unit: string
    purchase_price: number
}

interface Warehouse { id: number; name: string }

interface Supplier {
    id: number
    name: string
    supplier_code: string
}

interface StockItem {
    id: number
    quantity: number
    purchase_price: number
    product: Product
}

interface StockIn {
    id: number
    transaction_code: string
    transaction_date: string
    notes: string | null
    supplier: Supplier
    items: StockItem[]
}

const props = defineProps<{
    stockIns: {
        data: StockIn[]
        current_page: number
        last_page: number
        total: number
        links: {
            url: string | null
            label: string
            active: boolean
        }[]
    }
    suppliers: Supplier[]
    products: Product[]
    warehouses: Warehouse[]
}>()

const modalOpen = ref(false)
const notice = ref('')

const form = useForm({
    warehouse_id: '',
    supplier_id: '',
    transaction_date: new Date().toISOString().slice(0, 10),
    notes: '',
    items: [{
        product_id: '',
        quantity: 1,
        purchase_price: 0,
    }],
})

const totalItems = computed(() =>
    form.items.reduce((total, item) => total + Number(item.quantity || 0), 0)
)

const totalValue = computed(() =>
    form.items.reduce(
        (total, item) =>
            total + Number(item.quantity || 0) * Number(item.purchase_price || 0),
        0
    )
)

function formatCurrency(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value)
}

function formatDate(date: string) {
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(date))
}

function addItem() {
    form.items.push({
        product_id: '',
        quantity: 1,
        purchase_price: 0,
    })
}

function removeItem(index: number) {
    if (form.items.length > 1) {
        form.items.splice(index, 1)
    }
}

function updateProduct(index: number) {
    const selected = props.products.find(
        product => product.id === Number(form.items[index].product_id)
    )

    if (selected) {
        form.items[index].purchase_price = Number(selected.purchase_price)
    }
}

function openModal() {
    form.reset()
    form.clearErrors()
    form.transaction_date = new Date().toISOString().slice(0, 10)
    form.items = [{
        product_id: '',
        quantity: 1,
        purchase_price: 0,
    }]
    modalOpen.value = true
}

function submitForm() {
    form.post('/stock-ins', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false
            notice.value = 'Transaksi stok masuk berhasil disimpan.'
            form.reset()
        },
    })
}
</script>

<template>
    <Head title="Stok Masuk | Adventory" />

    <div class="space-y-6">

        <!-- Header -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-emerald-600">
                    Inventory Management
                </p>

                <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">
                    Stok Masuk
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Catat penerimaan barang dari supplier.
                </p>
            </div>

            <button
                @click="openModal"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white hover:bg-[#117d55]"
            >
                <Plus :size="19" />
                Tambah Stok Masuk
            </button>
        </section>

        <!-- Notification -->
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
                <div class="flex justify-between">
                    <p class="text-sm text-gray-500">Total Transaksi</p>
                    <ClipboardList class="text-emerald-600" :size="23" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-[#173b30]">
                    {{ stockIns.total }}
                </h2>
                <p class="mt-1 text-xs text-gray-400">Transaksi tercatat</p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex justify-between">
                    <p class="text-sm text-gray-500">Total Barang Masuk</p>
                    <Package class="text-blue-500" :size="23" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-blue-600">
                    {{ stockIns.data.reduce(
                        (total, transaction) =>
                            total + transaction.items.reduce(
                                (sum, item) => sum + item.quantity, 0
                            ), 0
                    ) }}
                </h2>
                <p class="mt-1 text-xs text-gray-400">Unit pada halaman ini</p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex justify-between">
                    <p class="text-sm text-gray-500">Jumlah Supplier</p>
                    <Truck class="text-amber-500" :size="23" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-amber-600">
                    {{ suppliers.length }}
                </h2>
                <p class="mt-1 text-xs text-gray-400">Supplier tersedia</p>
            </div>
        </section>

        <!-- Transaction table -->
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="p-5 sm:p-6">
                <h3 class="font-bold text-[#173b30]">Riwayat Stok Masuk</h3>
                <p class="mt-1 text-xs text-gray-400">
                    Daftar transaksi penerimaan barang.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
                        <tr>
                            <th class="px-5 py-4">Kode Transaksi</th>
                            <th class="px-5 py-4">Tanggal</th>
                            <th class="px-5 py-4">Supplier</th>
                            <th class="px-5 py-4">Jumlah Jenis</th>
                            <th class="px-5 py-4">Total Unit</th>
                            <th class="px-5 py-4">Nilai Pembelian</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">
                        <tr
                            v-for="transaction in stockIns.data"
                            :key="transaction.id"
                            class="hover:bg-gray-50/70"
                        >
                            <td class="px-5 py-4 font-semibold text-emerald-700">
                                {{ transaction.transaction_code }}
                            </td>

                            <td class="px-5 py-4 text-gray-500">
                                {{ formatDate(transaction.transaction_date) }}
                            </td>

                            <td class="px-5 py-4 font-medium text-gray-700">
                                {{ transaction.supplier.name }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ transaction.items.length }} jenis
                            </td>

                            <td class="px-5 py-4 font-semibold text-gray-700">
                                {{ transaction.items.reduce(
                                    (sum, item) => sum + item.quantity, 0
                                ) }} unit
                            </td>

                            <td class="px-5 py-4 font-semibold text-gray-700">
                                {{ formatCurrency(transaction.items.reduce(
                                    (sum, item) =>
                                        sum + item.quantity * Number(item.purchase_price),
                                    0
                                )) }}
                            </td>
                        </tr>

                        <tr v-if="stockIns.data.length === 0">
                            <td colspan="6" class="px-5 py-16 text-center">
                                <ArrowDownToLine
                                    :size="40"
                                    class="mx-auto mb-3 text-gray-300"
                                />
                                <p class="font-semibold text-gray-600">
                                    Belum ada transaksi stok masuk
                                </p>
                                <p class="mt-1 text-sm text-gray-400">
                                    Mulai catat penerimaan barang pertama.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ stockIns.total }} transaksi
                </p>

                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="(link, index) in stockIns.links"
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

        <!-- Add transaction modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
            @click.self="modalOpen = false"
        >
            <div class="my-auto w-full max-w-3xl rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#173b30]">
                            Tambah Stok Masuk
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">
                            Isi informasi penerimaan barang.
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

                    <div>
                        <label class="form-label">Gudang Tujuan *</label>
                        <select v-model="form.warehouse_id" class="form-input">
                            <option value="">Pilih Gudang</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="String(warehouse.id)">{{ warehouse.name }}</option>
                        </select>
                        <p v-if="form.errors.warehouse_id" class="form-error">{{ form.errors.warehouse_id }}</p>
                    </div>
                    <!-- Supplier and date -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label">Supplier *</label>

                            <select v-model="form.supplier_id" class="form-input">
                                <option value="">Pilih Supplier</option>
                                <option
                                    v-for="supplier in suppliers"
                                    :key="supplier.id"
                                    :value="String(supplier.id)"
                                >
                                    {{ supplier.supplier_code }} - {{ supplier.name }}
                                </option>
                            </select>

                            <p v-if="form.errors.supplier_id" class="form-error">
                                {{ form.errors.supplier_id }}
                            </p>

                            <p v-if="suppliers.length === 0" class="form-error">
                                Tambahkan supplier terlebih dahulu.
                            </p>
                        </div>

                        <div>
                            <label class="form-label">Tanggal Transaksi *</label>

                            <input
                                v-model="form.transaction_date"
                                type="date"
                                class="form-input"
                            />

                            <p v-if="form.errors.transaction_date" class="form-error">
                                {{ form.errors.transaction_date }}
                            </p>
                        </div>
                    </div>

                    <!-- Products -->
                    <div class="border-t border-gray-100 pt-5">
                        <div class="mb-4 flex items-center justify-between">
                            <div>
                                <h3 class="font-bold text-[#173b30]">
                                    Daftar Produk
                                </h3>
                                <p class="mt-1 text-xs text-gray-400">
                                    Tambahkan produk yang diterima.
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="addItem"
                                class="flex items-center gap-1 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                            >
                                <Plus :size="15" />
                                Tambah Produk
                            </button>
                        </div>

                        <div class="space-y-4">
                            <div
                                v-for="(item, index) in form.items"
                                :key="index"
                                class="rounded-xl border border-gray-200 bg-gray-50/70 p-4"
                            >
                                <div class="mb-3 flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-500">
                                        PRODUK {{ index + 1 }}
                                    </span>

                                    <button
                                        v-if="form.items.length > 1"
                                        type="button"
                                        @click="removeItem(index)"
                                        class="text-rose-500 hover:text-rose-700"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div class="sm:col-span-3">
                                        <label class="form-label">Pilih Produk *</label>

                                        <select
                                            v-model="item.product_id"
                                            @change="updateProduct(index)"
                                            class="form-input"
                                        >
                                            <option value="">Pilih Produk</option>

                                            <option
                                                v-for="product in products"
                                                :key="product.id"
                                                :value="String(product.id)"
                                            >
                                                {{ product.sku }} - {{ product.name }}
                                                (Stok: {{ product.stock }})
                                            </option>
                                        </select>

                                        <p v-if="form.errors[`items.${index}.product_id`]" class="form-error">
                                            {{ form.errors[`items.${index}.product_id`] }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="form-label">Jumlah *</label>

                                        <input
                                            v-model.number="item.quantity"
                                            type="number"
                                            min="1"
                                            class="form-input"
                                        />

                                        <p v-if="form.errors[`items.${index}.quantity`]" class="form-error">
                                            {{ form.errors[`items.${index}.quantity`] }}
                                        </p>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="form-label">Harga Beli per Unit *</label>

                                        <input
                                            v-model.number="item.purchase_price"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="form-input"
                                        />

                                        <p v-if="form.errors[`items.${index}.purchase_price`]" class="form-error">
                                            {{ form.errors[`items.${index}.purchase_price`] }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3 text-right text-xs text-gray-500">
                                    Subtotal:
                                    <strong class="text-emerald-700">
                                        {{ formatCurrency(
                                            Number(item.quantity || 0) *
                                            Number(item.purchase_price || 0)
                                        ) }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <p v-if="form.errors.items" class="form-error mt-2">
                            {{ form.errors.items }}
                        </p>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="form-label">Catatan</label>
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            placeholder="Catatan tambahan..."
                            class="form-input resize-none"
                        ></textarea>
                    </div>

                    <!-- Summary -->
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Total Jenis Produk</span>
                            <strong>{{ form.items.length }}</strong>
                        </div>

                        <div class="mt-2 flex justify-between text-sm text-gray-600">
                            <span>Total Unit</span>
                            <strong>{{ totalItems }}</strong>
                        </div>

                        <div class="mt-3 flex justify-between border-t border-emerald-200 pt-3">
                            <span class="font-semibold text-[#173b30]">
                                Total Pembelian
                            </span>
                            <strong class="text-lg text-emerald-700">
                                {{ formatCurrency(totalValue) }}
                            </strong>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">
                        <button
                            type="button"
                            @click="modalOpen = false"
                            class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-medium text-gray-600"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing || suppliers.length === 0 || products.length === 0"
                            class="rounded-xl bg-[#159565] px-6 py-3 text-sm font-semibold text-white hover:bg-[#117d55] disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Transaksi' }}
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.form-label {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
}

.form-input {
    width: 100%;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 13px;
    outline: none;
    background: white;
    transition: border-color .2s, box-shadow .2s;
}

.form-input:focus {
    border-color: #159565;
    box-shadow: 0 0 0 3px rgb(21 149 101 / 10%);
}

.form-error {
    margin-top: 5px;
    font-size: 12px;
    color: #e11d48;
}
</style>
