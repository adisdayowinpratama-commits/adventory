<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import { Boxes, History, Search } from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

type Status = 'safe' | 'low' | 'empty'

interface Row {
    product_id: number
    sku: string
    name: string
    unit: string
    warehouse: string
    stock: number
    minimum_stock: number
    status: Status
}

const props = defineProps<{
    rows: {
        data: Row[]
        current_page: number
        last_page: number
        total: number
        links: { url: string | null; label: string; active: boolean }[]
    }
    warehouses: { id: number; name: string }[]
    filters: { warehouse_id: number | null; status: Status | null; search: string }
    counts: { all: number; safe: number; low: number; empty: number }
}>()

const search = ref(props.filters.search ?? '')
const warehouseId = ref(props.filters.warehouse_id ? String(props.filters.warehouse_id) : '')

const tabs: { value: Status | ''; label: string; count: () => number; active: string }[] = [
    { value: '', label: 'Semua', count: () => props.counts.all, active: 'bg-[#173b30] text-white' },
    { value: 'safe', label: 'Aman', count: () => props.counts.safe, active: 'bg-emerald-600 text-white' },
    { value: 'low', label: 'Menipis', count: () => props.counts.low, active: 'bg-amber-500 text-white' },
    { value: 'empty', label: 'Habis', count: () => props.counts.empty, active: 'bg-rose-600 text-white' },
]

const badge: Record<Status, { label: string; class: string }> = {
    safe: { label: 'Aman', class: 'bg-emerald-50 text-emerald-700' },
    low: { label: 'Menipis', class: 'bg-amber-50 text-amber-700' },
    empty: { label: 'Habis', class: 'bg-rose-50 text-rose-600' },
}

function load(status: Status | '' | null = props.filters.status) {
    router.get(
        '/inventory/report',
        {
            search: search.value || undefined,
            warehouse_id: warehouseId.value || undefined,
            status: status || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    )
}

const format = (value: number) => value.toLocaleString('id-ID')
</script>

<template>
    <Head title="Persediaan | Adventory" />

    <div class="space-y-6">
        <section>
            <p class="text-sm font-medium text-emerald-600">Inventaris</p>
            <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">Persediaan</h1>
            <p class="mt-2 text-sm text-gray-500">Pantau saldo stok setiap barang di tiap gudang, lengkap dengan status batas minimum.</p>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="space-y-4 p-5 sm:p-6">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        @click="load(tab.value)"
                        :class="(filters.status ?? '') === tab.value ? tab.active : 'bg-gray-50 text-gray-600 hover:bg-gray-100'"
                        class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                    >
                        {{ tab.label }}
                        <span class="ml-1 opacity-80">({{ format(tab.count()) }})</span>
                    </button>
                </div>

                <form @submit.prevent="load()" class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative flex-1">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" :size="17" />
                        <input
                            v-model="search"
                            placeholder="Cari nama barang atau SKU..."
                            class="w-full rounded-xl border border-gray-200 py-2.5 pl-10 pr-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                        />
                    </div>

                    <select
                        v-model="warehouseId"
                        @change="load()"
                        class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
                    >
                        <option value="">Semua gudang</option>
                        <option v-for="warehouse in warehouses" :key="warehouse.id" :value="String(warehouse.id)">
                            {{ warehouse.name }}
                        </option>
                    </select>

                    <button class="rounded-xl bg-[#173b30] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#245343]">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">SKU</th>
                            <th class="px-5 py-4 font-semibold">Barang</th>
                            <th class="px-5 py-4 font-semibold">Gudang</th>
                            <th class="px-5 py-4 text-right font-semibold">Stok</th>
                            <th class="px-5 py-4 text-right font-semibold">Minimum</th>
                            <th class="px-5 py-4 font-semibold">Status</th>
                            <th class="px-5 py-4 text-center font-semibold">Riwayat</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(row, index) in rows.data" :key="`${row.product_id}-${row.warehouse}-${index}`" class="transition hover:bg-gray-50/70">
                            <td class="px-5 py-3.5 text-gray-500">{{ row.sku }}</td>
                            <td class="px-5 py-3.5 font-semibold text-gray-700">{{ row.name }}</td>
                            <td class="px-5 py-3.5 text-gray-600">{{ row.warehouse }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-gray-700">{{ format(row.stock) }} {{ row.unit }}</td>
                            <td class="px-5 py-3.5 text-right text-gray-500">{{ row.minimum_stock ? format(row.minimum_stock) : '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span :class="badge[row.status].class" class="rounded-full px-3 py-1 text-xs font-semibold">
                                    {{ badge[row.status].label }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <Link
                                    :href="`/inventory/movements?product_id=${row.product_id}`"
                                    class="inline-flex rounded-lg bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                    title="Lihat riwayat mutasi barang ini"
                                >
                                    <History :size="16" />
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="rows.data.length === 0">
                            <td colspan="7" class="px-5 py-16 text-center">
                                <Boxes class="mx-auto mb-3 text-gray-300" :size="40" />
                                <p class="font-semibold text-gray-600">Tidak ada data persediaan</p>
                                <p class="mt-1 text-sm text-gray-400">Coba ubah kata kunci atau filter.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ format(rows.total) }} saldo · Halaman {{ rows.current_page }} dari {{ rows.last_page }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="(link, index) in rows.links"
                        :key="index"
                        :disabled="!link.url"
                        @click="link.url && router.visit(link.url, { preserveScroll: true })"
                        v-html="link.label"
                        :class="[
                            'rounded-lg px-3 py-2 text-xs',
                            link.active ? 'bg-[#159565] text-white' : 'bg-gray-50 text-gray-600 hover:bg-gray-100',
                            !link.url ? 'cursor-not-allowed opacity-40' : '',
                        ]"
                    />
                </div>
            </div>
        </section>
    </div>
</template>
