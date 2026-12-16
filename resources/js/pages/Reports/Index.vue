<script setup lang="ts">
import { computed, reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import { FileText, Printer, Download, Search, RotateCcw, Info } from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

type ColumnType = 'text' | 'number' | 'money' | 'date'

interface Column {
    key: string
    label: string
    type: ColumnType
    align: 'left' | 'right'
}

interface SummaryItem {
    label: string
    value: number
    type: ColumnType
}

type Row = Record<string, string | number | null>

const props = defineProps<{
    report: {
        type: string
        title: string
        period: string
        usesDateRange: boolean
        columns: Column[]
        summary: SummaryItem[]
        rows: {
            data: Row[]
            current_page: number
            last_page: number
            total: number
            links: { url: string | null; label: string; active: boolean }[]
        }
    }
    filters: {
        type: string
        from: string | null
        to: string | null
        product_id: number | null
        category_id: number | null
        warehouse_id: number | null
    }
    types: { value: string; label: string }[]
    products: { id: number; sku: string; name: string }[]
    categories: { id: number; name: string }[]
    warehouses: { id: number; name: string }[]
    errors?: Record<string, string>
}>()

const form = reactive({
    type: props.filters.type,
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    product_id: props.filters.product_id ? String(props.filters.product_id) : '',
    category_id: props.filters.category_id ? String(props.filters.category_id) : '',
    warehouse_id: props.filters.warehouse_id ? String(props.filters.warehouse_id) : '',
})

const dateEnabled = computed(() => form.type !== 'stock')

function queryString(): string {
    const params = new URLSearchParams()
    params.set('type', form.type)

    const optional: Record<string, string> = {
        product_id: form.product_id,
        category_id: form.category_id,
        warehouse_id: form.warehouse_id,
    }

    if (dateEnabled.value) {
        optional.from = form.from
        optional.to = form.to
    }

    Object.entries(optional).forEach(([key, value]) => value && params.set(key, value))

    return params.toString()
}

function show() {
    router.get(`/reports?${queryString()}`, {}, { preserveScroll: true, preserveState: true })
}

function reset() {
    Object.assign(form, { from: '', to: '', product_id: '', category_id: '', warehouse_id: '' })
    show()
}

function printReport() {
    window.open(`/reports/print?${queryString()}`, '_blank', 'noopener')
}

function downloadCsv() {
    window.location.href = `/reports/export?${queryString()}`
}

const numberFormat = new Intl.NumberFormat('id-ID')

function formatValue(type: ColumnType, value: string | number | null): string {
    if (value === null || value === '') {
        return '-'
    }

    switch (type) {
        case 'number':
            return numberFormat.format(Number(value))
        case 'money':
            return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value))
        case 'date':
            return new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
            })
        default:
            return String(value)
    }
}

function statusClass(value: string | number | null): string {
    return (
        {
            Aman: 'bg-emerald-50 text-emerald-700',
            Menipis: 'bg-amber-50 text-amber-700',
            Habis: 'bg-rose-50 text-rose-600',
        }[String(value)] ?? 'bg-gray-100 text-gray-600'
    )
}

const errorMessages = computed(() => Object.values(props.errors ?? {}))
</script>

<template>
    <Head title="Laporan Inventaris | Adventory" />

    <div class="space-y-6">
        <!-- Heading -->
        <section>
            <p class="text-sm font-medium text-emerald-600">Management</p>
            <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">Laporan Inventaris</h1>
            <p class="mt-2 text-sm text-gray-500">
                Susun laporan stok, barang masuk, dan barang keluar, lalu cetak atau unduh.
            </p>
        </section>

        <!-- Filter panel -->
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
            <form @submit.prevent="show" class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Jenis Laporan</label>
                        <select v-model="form.type" class="form-input">
                            <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                        <p v-if="errors?.type" class="text-xs text-rose-500">{{ errors.type }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Dari Tanggal</label>
                        <input v-model="form.from" type="date" :disabled="!dateEnabled" class="form-input disabled:bg-gray-50 disabled:text-gray-400" />
                        <p v-if="errors?.from" class="text-xs text-rose-500">{{ errors.from }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Sampai Tanggal</label>
                        <input v-model="form.to" type="date" :disabled="!dateEnabled" class="form-input disabled:bg-gray-50 disabled:text-gray-400" />
                        <p v-if="errors?.to" class="text-xs text-rose-500">{{ errors.to }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Barang</label>
                        <select v-model="form.product_id" class="form-input">
                            <option value="">Semua barang</option>
                            <option v-for="product in products" :key="product.id" :value="String(product.id)">
                                {{ product.sku }} - {{ product.name }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Kategori</label>
                        <select v-model="form.category_id" class="form-input">
                            <option value="">Semua kategori</option>
                            <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                                {{ category.name }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Gudang</label>
                        <select v-model="form.warehouse_id" class="form-input">
                            <option value="">Semua gudang</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="String(warehouse.id)">
                                {{ warehouse.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <p v-if="!dateEnabled" class="flex items-center gap-2 text-xs text-gray-400">
                    <Info :size="14" />
                    Laporan stok menampilkan posisi stok saat ini, sehingga filter tanggal tidak berlaku.
                </p>

                <div v-if="errorMessages.length && !errors?.type && !errors?.from && !errors?.to" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600">
                    {{ errorMessages[0] }}
                </div>

                <div class="flex flex-col gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:justify-between">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#117d55]"
                        >
                            <Search :size="17" />
                            Tampilkan
                        </button>

                        <button
                            type="button"
                            @click="reset"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-5 py-3 text-sm font-medium text-gray-600 hover:bg-gray-50"
                        >
                            <RotateCcw :size="16" />
                            Reset
                        </button>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <button
                            type="button"
                            @click="printReport"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#159565] px-5 py-3 text-sm font-semibold text-[#159565] transition hover:bg-emerald-50"
                        >
                            <Printer :size="17" />
                            Cetak
                        </button>

                        <button
                            type="button"
                            @click="downloadCsv"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#173b30] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#245343]"
                        >
                            <Download :size="17" />
                            Unduh CSV
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Summary -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <div
                v-for="item in report.summary"
                :key="item.label"
                class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
            >
                <p class="text-xs text-gray-500">{{ item.label }}</p>
                <h2 class="mt-3 text-2xl font-bold text-[#173b30]">{{ formatValue(item.type, item.value) }}</h2>
            </div>
        </section>

        <!-- Preview table -->
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 p-5 sm:p-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <FileText :size="20" />
                    </div>
                    <div>
                        <h3 class="font-bold text-[#173b30]">{{ report.title }}</h3>
                        <p class="mt-1 text-xs text-gray-400">{{ report.period }}</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
                        <tr>
                            <th
                                v-for="column in report.columns"
                                :key="column.key"
                                :class="column.align === 'right' ? 'text-right' : ''"
                                class="px-5 py-4 font-semibold"
                            >
                                {{ column.label }}
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(row, index) in report.rows.data" :key="index" class="transition hover:bg-gray-50/70">
                            <td
                                v-for="column in report.columns"
                                :key="column.key"
                                :class="column.align === 'right' ? 'text-right' : ''"
                                class="px-5 py-3.5 text-gray-600"
                            >
                                <span
                                    v-if="column.key === 'status'"
                                    :class="statusClass(row[column.key])"
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                >
                                    {{ row[column.key] }}
                                </span>
                                <template v-else>{{ formatValue(column.type, row[column.key]) }}</template>
                            </td>
                        </tr>

                        <tr v-if="report.rows.data.length === 0">
                            <td :colspan="report.columns.length" class="px-5 py-16 text-center">
                                <FileText class="mx-auto mb-3 text-gray-300" :size="40" />
                                <p class="font-semibold text-gray-600">Tidak ada data</p>
                                <p class="mt-1 text-sm text-gray-400">Tidak ada data untuk filter yang dipilih.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ report.rows.total }} baris · Halaman {{ report.rows.current_page }} dari {{ report.rows.last_page }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="(link, index) in report.rows.links"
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
