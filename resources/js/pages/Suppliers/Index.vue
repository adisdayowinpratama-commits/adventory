
<script setup lang="ts">
import { ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'

import {
    Truck,
    Plus,
    Search,
    Pencil,
    Trash2,
    X,
    Building2,
    Mail,
    Phone,
    MapPin,
} from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

interface Supplier {
    id: number
    supplier_code: string
    name: string
    contact_person: string | null
    email: string | null
    phone: string | null
    address: string | null
    notes: string | null
    created_at: string
}

const props = defineProps<{
    suppliers: {
        data: Supplier[]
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
    supplier_code: '',
    name: '',
    contact_person: '',
    email: '',
    phone: '',
    address: '',
    notes: '',
})

function searchSuppliers() {
    router.get('/suppliers', {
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
    modalOpen.value = true
}

function openEdit(supplier: Supplier) {
    editingId.value = supplier.id
    form.clearErrors()

    form.supplier_code = supplier.supplier_code
    form.name = supplier.name
    form.contact_person = supplier.contact_person ?? ''
    form.email = supplier.email ?? ''
    form.phone = supplier.phone ?? ''
    form.address = supplier.address ?? ''
    form.notes = supplier.notes ?? ''

    modalOpen.value = true
}

function submitForm() {
    if (editingId.value) {
        form.put(`/suppliers/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false
                notice.value = 'Supplier berhasil diperbarui.'
                form.reset()
            },
        })
    } else {
        form.post('/suppliers', {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false
                notice.value = 'Supplier berhasil ditambahkan.'
                form.reset()
            },
        })
    }
}

function deleteSupplier(supplier: Supplier) {
    if (confirm(`Yakin ingin menghapus supplier "${supplier.name}"?`)) {
        router.delete(`/suppliers/${supplier.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                notice.value = 'Supplier berhasil dihapus.'
            },
        })
    }
}

function formatDate(date: string) {
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(date))
}
</script>

<template>
    <Head title="Manajemen Supplier | Adventory" />

    <div class="space-y-6">

        <!-- Heading -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-emerald-600">
                    Inventory Management
                </p>

                <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">
                    Manajemen Supplier
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Kelola informasi pemasok barang inventaris.
                </p>
            </div>

            <button
                @click="openCreate"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#117d55]"
            >
                <Plus :size="19" />
                Tambah Supplier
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
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Total Supplier</p>
                    <Truck :size="23" class="text-emerald-600" />
                </div>

                <h2 class="mt-4 text-3xl font-bold text-[#173b30]">
                    {{ suppliers.total }}
                </h2>

                <p class="mt-1 text-xs text-gray-400">
                    Supplier terdaftar
                </p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Memiliki Email</p>
                    <Mail :size="23" class="text-blue-500" />
                </div>

                <h2 class="mt-4 text-3xl font-bold text-blue-600">
                    {{ suppliers.data.filter(s => s.email).length }}
                </h2>

                <p class="mt-1 text-xs text-gray-400">
                    Pada halaman ini
                </p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Memiliki Nomor Telepon</p>
                    <Phone :size="23" class="text-amber-500" />
                </div>

                <h2 class="mt-4 text-3xl font-bold text-amber-600">
                    {{ suppliers.data.filter(s => s.phone).length }}
                </h2>

                <p class="mt-1 text-xs text-gray-400">
                    Pada halaman ini
                </p>
            </div>
        </section>

        <!-- Supplier Table -->
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h3 class="font-bold text-[#173b30]">
                        Daftar Supplier
                    </h3>

                    <p class="mt-1 text-xs text-gray-400">
                        Informasi seluruh pemasok inventaris.
                    </p>
                </div>

                <form @submit.prevent="searchSuppliers" class="flex gap-2">
                    <div class="relative">
                        <Search
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"
                            :size="17"
                        />

                        <input
                            v-model="search"
                            placeholder="Cari nama atau kode..."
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
                            <th class="px-5 py-4 font-semibold">Supplier</th>
                            <th class="px-5 py-4 font-semibold">Kontak</th>
                            <th class="px-5 py-4 font-semibold">Informasi</th>
                            <th class="px-5 py-4 font-semibold">Tanggal Daftar</th>
                            <th class="px-5 py-4 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">

                        <tr
                            v-for="supplier in suppliers.data"
                            :key="supplier.id"
                            class="transition hover:bg-gray-50/70"
                        >
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                        <Building2 :size="19" />
                                    </div>

                                    <div>
                                        <p class="font-semibold text-gray-700">
                                            {{ supplier.name }}
                                        </p>

                                        <p class="mt-1 text-xs text-gray-400">
                                            {{ supplier.supplier_code }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-gray-700">
                                    {{ supplier.contact_person || '-' }}
                                </p>

                                <p class="mt-1 text-xs text-gray-400">
                                    {{ supplier.phone || 'Tidak ada nomor telepon' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="text-gray-600">
                                    {{ supplier.email || '-' }}
                                </p>

                                <p class="mt-1 max-w-48 truncate text-xs text-gray-400">
                                    {{ supplier.address || 'Alamat belum tersedia' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-gray-500">
                                {{ formatDate(supplier.created_at) }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex justify-center gap-2">
                                    <button
                                        @click="openEdit(supplier)"
                                        class="rounded-lg bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                        title="Edit supplier"
                                    >
                                        <Pencil :size="16" />
                                    </button>

                                    <button
                                        @click="deleteSupplier(supplier)"
                                        class="rounded-lg bg-rose-50 p-2 text-rose-600 hover:bg-rose-100"
                                        title="Hapus supplier"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="suppliers.data.length === 0">
                            <td colspan="5" class="px-5 py-16 text-center">
                                <Truck :size="40" class="mx-auto mb-3 text-gray-300" />

                                <p class="font-semibold text-gray-600">
                                    Belum ada supplier
                                </p>

                                <p class="mt-1 text-sm text-gray-400">
                                    Tambahkan pemasok pertama ke Adventory.
                                </p>

                                <button
                                    @click="openCreate"
                                    class="mt-4 text-sm font-semibold text-emerald-600 hover:underline"
                                >
                                    + Tambah Supplier
                                </button>
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ suppliers.total }} supplier ·
                    Halaman {{ suppliers.current_page }} dari {{ suppliers.last_page }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="(link, index) in suppliers.links"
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

        <!-- Supplier Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm"
            @click.self="modalOpen = false"
        >
            <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#173b30]">
                            {{ editingId ? 'Edit Supplier' : 'Tambah Supplier Baru' }}
                        </h2>

                        <p class="mt-1 text-xs text-gray-400">
                            Masukkan informasi pemasok barang.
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

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">
                                Kode Supplier *
                            </label>

                            <input
                                v-model="form.supplier_code"
                                placeholder="SUP-001"
                                class="form-input"
                            />

                            <p v-if="form.errors.supplier_code" class="text-xs text-rose-500">
                                {{ form.errors.supplier_code }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">
                                Nama Perusahaan *
                            </label>

                            <input
                                v-model="form.name"
                                placeholder="PT Contoh Supplier"
                                class="form-input"
                            />

                            <p v-if="form.errors.name" class="text-xs text-rose-500">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">
                                Nama Kontak
                            </label>

                            <input
                                v-model="form.contact_person"
                                placeholder="Nama penanggung jawab"
                                class="form-input"
                            />

                            <p v-if="form.errors.contact_person" class="text-xs text-rose-500">
                                {{ form.errors.contact_person }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">
                                Nomor Telepon
                            </label>

                            <input
                                v-model="form.phone"
                                placeholder="08xxxxxxxxxx"
                                class="form-input"
                            />

                            <p v-if="form.errors.phone" class="text-xs text-rose-500">
                                {{ form.errors.phone }}
                            </p>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="text-sm font-medium text-gray-700">
                                Email
                            </label>

                            <input
                                v-model="form.email"
                                type="email"
                                placeholder="supplier@email.com"
                                class="form-input"
                            />

                            <p v-if="form.errors.email" class="text-xs text-rose-500">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="text-sm font-medium text-gray-700">
                                Alamat
                            </label>

                            <textarea
                                v-model="form.address"
                                rows="2"
                                placeholder="Alamat lengkap supplier..."
                                class="form-input resize-none"
                            ></textarea>

                            <p v-if="form.errors.address" class="text-xs text-rose-500">
                                {{ form.errors.address }}
                            </p>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="text-sm font-medium text-gray-700">
                                Catatan
                            </label>

                            <textarea
                                v-model="form.notes"
                                rows="2"
                                placeholder="Informasi tambahan (opsional)"
                                class="form-input resize-none"
                            ></textarea>

                            <p v-if="form.errors.notes" class="text-xs text-rose-500">
                                {{ form.errors.notes }}
                            </p>
                        </div>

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
                                        : 'Simpan Supplier'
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
