<script setup lang="ts">
import { computed } from 'vue'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { useRole } from '@/composables/useRole'

import {
    Package,
    Boxes,
    AlertTriangle,
    ArrowDownLeft,
    ArrowUpRight,
    Clock3,
} from 'lucide-vue-next'

defineOptions({
    layout: AdventoryLayout,
})

interface Period { count: number; units: number }

const props = defineProps<{
    totalProducts: number
    totalStock: number
    lowStock: number
    outOfStock: number
    inventoryHealth: { safe: number; low: number; empty: number; total: number }
    monthly: { label: string; incoming: Period; outgoing: Period }
    movementChart: Array<{ day: string; date: string; incoming: number; outgoing: number }>
    warehouseStocks: Array<{ id: number; name: string; products_count: number; stock_total: number }>
    lowStockProducts: Array<{ product_id: number; name: string; category: string; warehouse: string; stock: number; minimum: number }>
    transactions: Array<{ code: string; product: string; type: string; quantity: string; date: string }>
}>()

const { user } = useRole()
const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '')
const todayLabel = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })

const format = (value: number) => value.toLocaleString('id-ID')

const statistics = computed(() => [
    { title: 'Total Produk', value: format(props.totalProducts), description: 'Jenis barang terdaftar', icon: Package, color: 'bg-blue-50 text-blue-600' },
    { title: 'Total Stok', value: format(props.totalStock), description: 'Unit tersedia di semua gudang', icon: Boxes, color: 'bg-emerald-50 text-emerald-600' },
    {
        title: 'Transaksi Masuk',
        value: format(props.monthly.incoming.count),
        description: `${props.monthly.label} · ${format(props.monthly.incoming.units)} unit`,
        icon: ArrowDownLeft,
        color: 'bg-green-50 text-green-600',
    },
    {
        title: 'Transaksi Keluar',
        value: format(props.monthly.outgoing.count),
        description: `${props.monthly.label} · ${format(props.monthly.outgoing.units)} unit`,
        icon: ArrowUpRight,
        color: 'bg-violet-50 text-violet-600',
    },
])

// ---- Grafik 7 hari: tinggi batang relatif terhadap nilai tertinggi ----
const chartMax = computed(() => Math.max(1, ...props.movementChart.flatMap(d => [d.incoming, d.outgoing])))
const barHeight = (value: number) => (value === 0 ? 0 : Math.max((value / chartMax.value) * 100, 3))
const chartIsEmpty = computed(() => props.movementChart.every(d => d.incoming === 0 && d.outgoing === 0))

// ---- Donut kondisi inventaris (SVG) ----
const RADIUS = 62
const CIRCUMFERENCE = 2 * Math.PI * RADIUS

const healthPercent = computed(() =>
    props.inventoryHealth.total ? Math.round((props.inventoryHealth.safe / props.inventoryHealth.total) * 100) : 0,
)

const donutSegments = computed(() => {
    const { safe, low, empty, total } = props.inventoryHealth
    if (!total) return []

    let offset = 0
    return [
        { key: 'safe', value: safe, color: '#16a36a' },
        { key: 'low', value: low, color: '#fbbf24' },
        { key: 'empty', value: empty, color: '#f43f5e' },
    ]
        .filter(segment => segment.value > 0)
        .map(segment => {
            const length = (segment.value / total) * CIRCUMFERENCE
            const result = { ...segment, dash: `${length} ${CIRCUMFERENCE - length}`, offset: -offset }
            offset += length
            return result
        })
})

const typeBadge = (type: string) => {
    if (type.includes('Masuk')) return 'bg-emerald-50 text-emerald-700'
    if (type.includes('Keluar')) return 'bg-blue-50 text-blue-700'
    return 'bg-violet-50 text-violet-700'
}
</script>

<template>
    <Head title="Dashboard | Adventory" />

    <div class="space-y-7">
        <section class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold text-[#173b30]">Ringkasan per Gudang</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="warehouse in warehouseStocks" :key="warehouse.id" class="rounded-xl bg-[#f4faf7] p-4">
                    <p class="font-semibold">{{ warehouse.name }}</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700">{{ Number(warehouse.stock_total || 0).toLocaleString('id-ID') }}</p>
                    <p class="text-xs text-slate-500">Total unit · {{ warehouse.products_count }} produk</p>
                </div>
            </div>
        </section>

        <!-- Page heading -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="mb-1 text-sm font-medium text-[#159565]">
                    {{ todayLabel }}
                </p>
                <h1 class="text-2xl font-bold tracking-tight text-[#173b30] sm:text-3xl">
                    Selamat datang{{ firstName ? `, ${firstName}` : '' }}!
                </h1>
                <p class="mt-2 text-sm text-gray-500">
                    Berikut ringkasan kondisi inventaris bisnis kamu.
                </p>
            </div>

            <div class="inline-flex w-fit items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-600 shadow-sm">
                <Clock3 :size="17" class="text-[#159565]" />
                Overview Inventaris
            </div>
        </section>

        <!-- Statistics -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="item in statistics"
                :key="item.title"
                class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">
                        {{ item.title }}
                    </p>
                    <div :class="['flex h-11 w-11 items-center justify-center rounded-xl', item.color]">
                        <component :is="item.icon" :size="21" />
                    </div>
                </div>

                <div class="mt-5">
                    <h3 class="text-3xl font-bold tracking-tight text-[#173b30]">
                        {{ item.value }}
                    </h3>
                    <p class="mt-1 text-xs text-gray-400">
                        {{ item.description }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Charts -->
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-3">

            <!-- Stock movement chart -->
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm xl:col-span-2 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-[#173b30]">
                            Pergerakan Stok
                        </h3>
                        <p class="mt-1 text-xs text-gray-400">
                            Unit barang masuk dan keluar dalam 7 hari terakhir
                        </p>
                    </div>
                </div>

                <div class="mt-8 flex items-center gap-5 text-xs">
                    <span class="flex items-center gap-2 text-gray-500">
                        <span class="h-2.5 w-2.5 rounded-sm bg-[#16a36a]"></span>
                        Barang Masuk
                    </span>
                    <span class="flex items-center gap-2 text-gray-500">
                        <span class="h-2.5 w-2.5 rounded-sm bg-[#bce8d3]"></span>
                        Barang Keluar
                    </span>
                </div>

                <div class="relative mt-6 flex h-52 items-end justify-between gap-3 border-b border-gray-100 px-2">
                    <p
                        v-if="chartIsEmpty"
                        class="absolute inset-0 flex items-center justify-center pb-8 text-sm text-gray-400"
                    >
                        Belum ada transaksi dalam 7 hari terakhir
                    </p>

                    <div
                        v-for="item in movementChart"
                        :key="item.date"
                        class="flex h-full flex-1 flex-col items-center justify-end gap-3"
                    >
                        <div class="flex h-full w-full items-end justify-center gap-1.5">
                            <div
                                class="w-full max-w-5 rounded-t-md bg-[#16a36a] transition hover:bg-[#118554]"
                                :style="{ height: `${barHeight(item.incoming)}%` }"
                                :title="`Masuk: ${format(item.incoming)} unit`"
                            ></div>

                            <div
                                class="w-full max-w-5 rounded-t-md bg-[#bce8d3] transition hover:bg-[#91d9b5]"
                                :style="{ height: `${barHeight(item.outgoing)}%` }"
                                :title="`Keluar: ${format(item.outgoing)} unit`"
                            ></div>
                        </div>

                        <span class="mb-2 text-xs text-gray-400">
                            {{ item.day }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Stock summary -->
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-[#173b30]">
                            Kondisi Inventaris
                        </h3>
                        <p class="mt-1 text-xs text-gray-400">
                            Ringkasan ketersediaan produk
                        </p>
                    </div>
                    <Boxes :size="20" class="text-[#159565]" />
                </div>

                <div class="my-7 flex items-center justify-center">
                    <div class="relative flex h-40 w-40 items-center justify-center">
                        <svg viewBox="0 0 160 160" class="absolute inset-0 h-full w-full -rotate-90">
                            <circle cx="80" cy="80" :r="62" fill="none" stroke="#e3f3eb" stroke-width="16" />
                            <circle
                                v-for="segment in donutSegments"
                                :key="segment.key"
                                cx="80"
                                cy="80"
                                :r="62"
                                fill="none"
                                :stroke="segment.color"
                                stroke-width="16"
                                :stroke-dasharray="segment.dash"
                                :stroke-dashoffset="segment.offset"
                            />
                        </svg>
                        <div class="relative text-center">
                            <h3 class="text-3xl font-bold text-[#173b30]">{{ healthPercent }}%</h3>
                            <p class="text-[11px] text-gray-400">Stok aman</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-sm text-gray-500">
                            <span class="h-2 w-2 rounded-full bg-[#16a36a]"></span>
                            Stok aman
                        </span>
                        <span class="text-sm font-semibold text-gray-700">{{ format(inventoryHealth.safe) }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-sm text-gray-500">
                            <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                            Stok menipis
                        </span>
                        <span class="text-sm font-semibold text-gray-700">{{ format(inventoryHealth.low) }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-sm text-gray-500">
                            <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                            Stok habis
                        </span>
                        <span class="text-sm font-semibold text-gray-700">{{ format(inventoryHealth.empty) }}</span>
                    </div>
                </div>

                <p class="mt-5 border-t border-gray-50 pt-4 text-[11px] text-gray-400">
                    Dihitung dari {{ format(inventoryHealth.total) }} saldo barang di seluruh gudang.
                </p>
            </div>
        </section>

        <!-- Recent transactions and low stock -->
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-3">

            <!-- Transactions table -->
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm xl:col-span-2">
                <div class="flex items-center justify-between p-5 sm:p-6">
                    <div>
                        <h3 class="font-bold text-[#173b30]">
                            Transaksi Terbaru
                        </h3>
                        <p class="mt-1 text-xs text-gray-400">
                            Aktivitas inventaris terakhir
                        </p>
                    </div>
                    <Link
                        href="/inventory/movements"
                        class="rounded-lg bg-[#e8f6ef] px-3 py-2 text-xs font-semibold text-[#138253] transition hover:bg-[#d6f0e3]"
                    >
                        Lihat semua
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-left text-sm">
                        <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-400">
                            <tr>
                                <th class="px-6 py-3 font-medium">Kode Transaksi</th>
                                <th class="px-6 py-3 font-medium">Produk</th>
                                <th class="px-6 py-3 font-medium">Jenis</th>
                                <th class="px-6 py-3 font-medium">Jumlah</th>
                                <th class="px-6 py-3 font-medium">Tanggal</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-50">
                            <tr
                                v-for="(transaction, index) in transactions"
                                :key="`${transaction.code}-${index}`"
                                class="transition hover:bg-gray-50/70"
                            >
                                <td class="px-6 py-4 font-medium text-[#138253]">
                                    {{ transaction.code }}
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-700">
                                    {{ transaction.product }}
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        :class="typeBadge(transaction.type)"
                                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                                    >
                                        {{ transaction.type }}
                                    </span>
                                </td>
                                <td
                                    :class="transaction.quantity.startsWith('+')
                                        ? 'text-emerald-600'
                                        : 'text-blue-600'"
                                    class="px-6 py-4 font-semibold"
                                >
                                    {{ transaction.quantity }}
                                </td>
                                <td class="px-6 py-4 text-gray-400">
                                    {{ transaction.date }}
                                </td>
                            </tr>
                            <tr v-if="transactions.length === 0">
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-400">
                                    Belum ada transaksi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Low stock -->
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-[#173b30]">
                            Stok Menipis
                        </h3>
                        <p class="mt-1 text-xs text-gray-400">
                            Produk yang perlu diperhatikan
                        </p>
                    </div>
                    <AlertTriangle :size="20" class="text-amber-500" />
                </div>

                <div class="mt-5 space-y-4">
                    <div
                        v-for="(product, index) in lowStockProducts"
                        :key="`${product.product_id}-${index}`"
                        class="border-b border-gray-50 pb-4 last:border-0 last:pb-0"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-gray-700">
                                    {{ product.name }}
                                </p>
                                <p class="mt-1 text-xs text-gray-400">
                                    {{ product.category }} · {{ product.warehouse }}
                                </p>
                            </div>

                            <span
                                :class="product.stock === 0
                                    ? 'bg-rose-50 text-rose-600'
                                    : 'bg-amber-50 text-amber-600'"
                                class="rounded-lg px-2 py-1 text-xs font-semibold"
                            >
                                {{ product.stock }} Unit
                            </span>
                        </div>

                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div
                                :class="product.stock === 0 ? 'bg-rose-500' : 'bg-amber-400'"
                                class="h-full rounded-full"
                                :style="{ width: `${Math.min(product.stock / product.minimum * 100, 100)}%` }"
                            ></div>
                        </div>

                        <p class="mt-1.5 text-[10px] text-gray-400">
                            Minimum stok: {{ product.minimum }} unit
                        </p>
                    </div>

                    <p v-if="lowStockProducts.length === 0" class="py-6 text-center text-sm text-gray-400">
                        Semua stok masih di atas batas minimum.
                    </p>
                </div>

                <Link
                    v-if="lowStock + outOfStock > 0"
                    href="/inventory/report?status=low"
                    class="mt-5 block rounded-xl border border-gray-100 py-2.5 text-center text-xs font-semibold text-[#138253] transition hover:bg-gray-50"
                >
                    Lihat semua di Persediaan
                </Link>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-gray-200 pt-5 text-center text-xs text-gray-400">
            © 2026 Adventory. Advanced Inventory Management System.
        </footer>
    </div>
</template>