<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import {
    ClipboardCheck, Plus, Search, X, Package, CalendarDays,
    CheckCircle2, AlertTriangle, ArrowUpDown,
} from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

interface Product { id: number; name: string; sku: string; unit: string }
interface Warehouse { id: number; name: string }
interface OpnameItem {
    id: number; product_id: number; system_stock: number
    physical_stock: number; difference: number; product: Product
}
interface Opname {
    id: number; opname_code: string; opname_date: string
    notes: string | null; items: OpnameItem[]
    warehouse: Warehouse | null
}
interface PaginationLink { url: string | null; label: string; active: boolean }

const props = defineProps<{
    opnames: { data: Opname[]; links: PaginationLink[]; current_page: number; last_page: number; total: number }
    products: Product[]
    warehouses: Warehouse[]
    stocks: Record<string, Record<string, number>>
}>()

const showModal = ref(false)
const search = ref('')
const productSearch = ref('')
// Stok sistem selalu dibaca per gudang (props.stocks[gudang][produk]).
const stockOf = (warehouseId: number | string, productId: number) => props.stocks[String(warehouseId)]?.[String(productId)] ?? 0
const blankItems = (warehouseId: number | string) =>
    props.products.map(product => ({ product_id: product.id, physical_stock: stockOf(warehouseId, product.id) }))
const defaultWarehouseId = props.warehouses[0]?.id ?? ''

const form = useForm({
    warehouse_id: defaultWarehouseId as number | string,
    opname_date: new Date().toISOString().slice(0, 10),
    notes: '',
    items: blankItems(defaultWarehouseId),
})
const systemStock = (productId: number) => stockOf(form.warehouse_id, productId)
// Ganti gudang = hitung ulang dari stok sistem gudang tersebut.
watch(() => form.warehouse_id, id => { form.items = blankItems(id) })

const filteredOpnames = computed(() => {
    const keyword = search.value.toLowerCase().trim()
    if (!keyword) return props.opnames.data
    return props.opnames.data.filter(opname =>
        [opname.opname_code, opname.notes ?? ''].some(value => value.toLowerCase().includes(keyword)),
    )
})
const filteredProducts = computed(() => {
    const keyword = productSearch.value.toLowerCase().trim()
    return props.products.filter(product =>
        !keyword || `${product.name} ${product.sku}`.toLowerCase().includes(keyword),
    )
})
const totalDifference = computed(() => form.items.reduce((sum, item) =>
    sum + (Number(item.physical_stock) - systemStock(item.product_id)), 0))
const changedCount = computed(() => form.items.filter(item =>
    Number(item.physical_stock) !== systemStock(item.product_id)).length)
const formatDate = (value: string) => {
    const date = value.slice(0, 10).split('-')
    return `${date[2]}/${date[1]}/${date[0]}`
}
const openModal = () => {
    form.reset()
    form.clearErrors()
    form.opname_date = new Date().toISOString().slice(0, 10)
    form.items = blankItems(form.warehouse_id)
    productSearch.value = ''
    showModal.value = true
}
const submit = () => form.post('/stock-opnames', {
    preserveScroll: true,
    onSuccess: () => { showModal.value = false },
})
const goToPage = (url: string | null) => { if (url) router.visit(url, { preserveScroll: true }) }
const differenceLabel = (difference: number) => difference > 0 ? `+${difference}` : `${difference}`
</script>

<template>
    <Head title="Stock Opname" />
    <div class="space-y-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex items-center gap-2">
                    <div class="rounded-xl bg-violet-100 p-2 text-violet-700"><ClipboardCheck class="h-6 w-6" /></div>
                    <h1 class="text-2xl font-bold text-slate-800">Stock Opname</h1>
                </div>
                <p class="mt-2 text-sm text-slate-500">Cocokkan stok fisik dengan catatan sistem dan sesuaikan selisihnya.</p>
            </div>
            <button @click="openModal" :disabled="products.length === 0 || warehouses.length === 0" class="inline-flex items-center justify-center gap-2 rounded-xl bg-violet-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50">
                <Plus class="h-4 w-4" /> Buat Stock Opname
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between"><div><p class="text-sm text-slate-500">Total Audit</p><p class="mt-2 text-2xl font-bold text-slate-800">{{ opnames.total }}</p></div><div class="rounded-xl bg-blue-50 p-3 text-blue-600"><ClipboardCheck class="h-6 w-6" /></div></div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between"><div><p class="text-sm text-slate-500">Produk Terdaftar</p><p class="mt-2 text-2xl font-bold text-slate-800">{{ products.length }}</p></div><div class="rounded-xl bg-emerald-50 p-3 text-emerald-600"><Package class="h-6 w-6" /></div></div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center">
                <div><h2 class="font-bold text-slate-800">Riwayat Stock Opname</h2><p class="mt-1 text-sm text-slate-500">Hasil pemeriksaan dan penyesuaian stok sebelumnya.</p></div>
                <div class="relative"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" /><input v-model="search" type="text" placeholder="Cari kode audit..." class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-4 text-sm outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100 sm:w-64" /></div>
            </div>
            <div v-if="filteredOpnames.length" class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Kode Audit</th><th class="px-5 py-4">Tanggal</th><th class="px-5 py-4">Gudang</th><th class="px-5 py-4">Jumlah Produk</th><th class="px-5 py-4">Ada Selisih</th><th class="px-5 py-4">Catatan</th><th class="px-5 py-4">Rincian</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="opname in filteredOpnames" :key="opname.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ opname.opname_code }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ formatDate(opname.opname_date) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ opname.warehouse?.name ?? 'Semua gudang (lama)' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ opname.items.length }} produk</td>
                            <td class="px-5 py-4"><span :class="opname.items.some(item => item.difference !== 0) ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold"><AlertTriangle v-if="opname.items.some(item => item.difference !== 0)" class="h-3.5 w-3.5" /><CheckCircle2 v-else class="h-3.5 w-3.5" />{{ opname.items.filter(item => item.difference !== 0).length }} produk</span></td>
                            <td class="max-w-xs truncate px-5 py-4 text-slate-500">{{ opname.notes || '-' }}</td>
                            <td class="px-5 py-4"><details class="group"><summary class="cursor-pointer font-semibold text-violet-700 hover:text-violet-900">Lihat rincian</summary><div class="absolute z-20 mt-2 max-h-72 w-[min(620px,80vw)] overflow-auto rounded-xl border border-slate-200 bg-white p-3 shadow-xl"><table class="w-full text-xs"><thead class="text-left text-slate-500"><tr><th class="py-2">Produk</th><th class="py-2 text-right">Sistem</th><th class="py-2 text-right">Fisik</th><th class="py-2 text-right">Selisih</th></tr></thead><tbody class="divide-y divide-slate-100"><tr v-for="item in opname.items" :key="item.id"><td class="py-2 pr-3"><span class="font-medium text-slate-700">{{ item.product?.name || 'Produk dihapus' }}</span><span class="block text-slate-400">{{ item.product?.sku || '-' }}</span></td><td class="py-2 text-right">{{ item.system_stock }}</td><td class="py-2 text-right">{{ item.physical_stock }}</td><td class="py-2 text-right font-semibold" :class="item.difference > 0 ? 'text-emerald-600' : item.difference < 0 ? 'text-red-600' : 'text-slate-400'">{{ differenceLabel(item.difference) }}</td></tr></tbody></table></div></details></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="px-6 py-14 text-center"><div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><ClipboardCheck class="h-7 w-7" /></div><h3 class="mt-4 font-semibold text-slate-800">Belum ada data stock opname</h3><p class="mt-1 text-sm text-slate-500">Buat audit pertama untuk mulai mencocokkan stok gudang.</p></div>
            <div v-if="opnames.links.length > 3" class="flex flex-wrap justify-center gap-1 border-t border-slate-100 p-4"><button v-for="(link, index) in opnames.links" :key="index" @click="goToPage(link.url)" :disabled="!link.url" v-html="link.label" :class="link.active ? 'bg-violet-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'" class="min-w-9 rounded-lg border border-slate-200 px-3 py-2 text-sm disabled:opacity-40" /></div>
        </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-3 sm:p-6" @click.self="showModal = false">
        <div class="flex max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-start justify-between border-b border-slate-100 p-5 sm:p-6"><div><div class="flex items-center gap-2"><div class="rounded-xl bg-violet-100 p-2 text-violet-700"><ClipboardCheck class="h-5 w-5" /></div><h2 class="text-lg font-bold text-slate-800">Buat Stock Opname</h2></div><p class="mt-2 text-sm text-slate-500">Masukkan jumlah fisik hasil penghitungan di gudang.</p></div><button @click="showModal = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><X class="h-5 w-5" /></button></div>
            <form @submit.prevent="submit" class="flex min-h-0 flex-1 flex-col">
                <div class="space-y-4 overflow-y-auto p-5 sm:p-6">
                    <div><label class="mb-2 block text-sm font-semibold text-slate-700">Gudang yang Diaudit</label><select v-model="form.warehouse_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100"><option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">{{ warehouse.name }}</option></select><p v-if="form.errors.warehouse_id" class="mt-1 text-xs text-red-600">{{ form.errors.warehouse_id }}</p><p class="mt-1 text-xs text-slate-400">Stok sistem di bawah adalah stok gudang ini. Mengganti gudang akan mengatur ulang isian jumlah fisik.</p></div>
                    <div class="grid gap-4 sm:grid-cols-2"><div><label class="mb-2 block text-sm font-semibold text-slate-700">Tanggal Audit</label><div class="relative"><CalendarDays class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" /><input v-model="form.opname_date" type="date" required class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3 text-sm outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100" /></div><p v-if="form.errors.opname_date" class="mt-1 text-xs text-red-600">{{ form.errors.opname_date }}</p></div><div><label class="mb-2 block text-sm font-semibold text-slate-700">Catatan (Opsional)</label><input v-model="form.notes" type="text" maxlength="1000" placeholder="Contoh: Audit akhir bulan" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100" /></div></div>
                    <div class="flex flex-col justify-between gap-3 rounded-xl bg-violet-50 p-4 sm:flex-row sm:items-center"><div><p class="text-sm font-semibold text-violet-900">Ringkasan pemeriksaan</p><p class="mt-1 text-xs text-violet-700">{{ products.length }} produk · {{ changedCount }} produk memiliki selisih</p></div><div class="text-sm font-bold text-violet-900">Total selisih: {{ totalDifference > 0 ? '+' : '' }}{{ totalDifference }}</div></div>
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h3 class="font-semibold text-slate-800">Daftar Produk</h3><p class="text-xs text-slate-500">Isi jumlah fisik untuk setiap produk.</p></div><div class="relative"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" /><input v-model="productSearch" type="text" placeholder="Cari produk / SKU..." class="w-full rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-sm outline-none focus:border-violet-500 sm:w-64" /></div></div>
                    <div v-if="form.errors.items" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ form.errors.items }}</div>
                    <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[650px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Produk</th><th class="px-4 py-3">SKU</th><th class="px-4 py-3 text-right">Stok Sistem</th><th class="px-4 py-3 text-right">Stok Fisik</th><th class="px-4 py-3 text-right">Selisih</th></tr></thead><tbody class="divide-y divide-slate-100"><tr v-for="product in filteredProducts" :key="product.id"><td class="px-4 py-3"><p class="font-medium text-slate-800">{{ product.name }}</p><p class="text-xs text-slate-400">{{ product.unit }}</p></td><td class="px-4 py-3 text-slate-500">{{ product.sku }}</td><td class="px-4 py-3 text-right font-medium text-slate-700">{{ systemStock(product.id) }}</td><td class="px-4 py-3"><input v-model.number="form.items.find(item => item.product_id === product.id)!.physical_stock" type="number" min="0" max="1000000" required class="ml-auto block w-28 rounded-lg border border-slate-200 px-3 py-2 text-right outline-none focus:border-violet-500" /></td><td class="px-4 py-3 text-right font-semibold" :class="Number(form.items.find(item => item.product_id === product.id)?.physical_stock) - systemStock(product.id) > 0 ? 'text-emerald-600' : Number(form.items.find(item => item.product_id === product.id)?.physical_stock) - systemStock(product.id) < 0 ? 'text-red-600' : 'text-slate-400'"><span class="inline-flex items-center justify-end gap-1"><ArrowUpDown class="h-3.5 w-3.5" />{{ differenceLabel(Number(form.items.find(item => item.product_id === product.id)?.physical_stock) - systemStock(product.id)) }}</span></td></tr><tr v-if="filteredProducts.length === 0"><td colspan="6" class="px-4 py-8 text-center text-slate-500">Produk tidak ditemukan.</td></tr></tbody></table></div>
                    <p class="text-xs leading-relaxed text-amber-700">Perhatian: saat audit disimpan, stok produk di gudang yang dipilih akan langsung disesuaikan dengan jumlah fisik yang dimasukkan, dan selisihnya dicatat di Riwayat Mutasi. Pastikan penghitungan sudah benar.</p>
                </div>
                <div class="flex flex-col-reverse justify-end gap-2 border-t border-slate-100 bg-white p-5 sm:flex-row sm:px-6"><button type="button" @click="showModal = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button><button type="submit" :disabled="form.processing || products.length === 0" class="rounded-xl bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-violet-700 disabled:opacity-50">{{ form.processing ? 'Menyimpan...' : 'Simpan Audit & Sesuaikan Stok' }}</button></div>
            </form>
        </div>
    </div>
</template>
