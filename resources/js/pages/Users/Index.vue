<script setup lang="ts">
import { ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'
import { useRole } from '@/composables/useRole'
import { getInitials } from '@/composables/useInitials'
import { Users, Plus, Search, Pencil, Trash2, X, ShieldCheck, UserCheck, UserX } from 'lucide-vue-next'

defineOptions({ layout: AdventoryLayout })

type RoleValue = 'admin' | 'warehouse_staff'

interface ManagedUser {
    id: number
    name: string
    email: string
    role: RoleValue
    role_label: string
    is_active: boolean
    created_at: string | null
}

const props = defineProps<{
    users: {
        data: ManagedUser[]
        current_page: number
        last_page: number
        total: number
        links: { url: string | null; label: string; active: boolean }[]
    }
    filters: { search?: string; role?: string; status?: string }
    stats: { total: number; admins: number; active: number; inactive: number }
    roles: { value: RoleValue; label: string }[]
}>()

const { user: me } = useRole()

const search = ref(props.filters.search ?? '')
const roleFilter = ref(props.filters.role ?? '')
const statusFilter = ref(props.filters.status ?? '')

const modalOpen = ref(false)
const editingId = ref<number | null>(null)
const notice = ref('')

const form = useForm({
    name: '',
    email: '',
    role: 'warehouse_staff' as RoleValue,
    is_active: true,
    password: '',
    password_confirmation: '',
})

function applyFilters() {
    router.get(
        '/users',
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    )
}

function openCreate() {
    editingId.value = null
    form.reset()
    form.clearErrors()
    notice.value = ''
    modalOpen.value = true
}

function openEdit(target: ManagedUser) {
    editingId.value = target.id
    form.clearErrors()
    notice.value = ''

    form.name = target.name
    form.email = target.email
    form.role = target.role
    form.is_active = target.is_active
    form.password = ''
    form.password_confirmation = ''

    modalOpen.value = true
}

function submitForm() {
    const done = (message: string) => () => {
        modalOpen.value = false
        form.reset()
        notice.value = message
    }

    if (editingId.value) {
        form.put(`/users/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: done('Pengguna berhasil diperbarui.'),
        })
    } else {
        form.post('/users', {
            preserveScroll: true,
            onSuccess: done('Pengguna berhasil ditambahkan.'),
        })
    }
}

function deleteUser(target: ManagedUser) {
    if (!confirm(`Hapus pengguna "${target.name}"? Jika hanya ingin mencabut akses, nonaktifkan akunnya saja.`)) {
        return
    }

    router.delete(`/users/${target.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            notice.value = 'Pengguna berhasil dihapus.'
        },
        onError: (errors) => {
            alert(errors.user ?? 'Pengguna gagal dihapus.')
        },
    })
}

const isSelf = (target: ManagedUser) => target.id === me.value?.id
</script>

<template>
    <Head title="Manajemen Pengguna | Adventory" />

    <div class="space-y-6">
        <!-- Heading -->
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-emerald-600">Management</p>
                <h1 class="mt-1 text-2xl font-bold text-[#173b30] sm:text-3xl">Manajemen Pengguna</h1>
                <p class="mt-2 text-sm text-gray-500">Kelola akun, peran, dan akses pengguna sistem.</p>
            </div>

            <button
                @click="openCreate"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#117d55]"
            >
                <Plus :size="19" />
                Tambah Pengguna
            </button>
        </section>

        <!-- Notification -->
        <div
            v-if="notice"
            class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
        >
            {{ notice }}
            <button @click="notice = ''"><X :size="17" /></button>
        </div>

        <!-- Statistics -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Total Pengguna</p>
                    <Users :size="23" class="text-emerald-600" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-[#173b30]">{{ stats.total }}</h2>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Administrator</p>
                    <ShieldCheck :size="23" class="text-blue-500" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-blue-600">{{ stats.admins }}</h2>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Akun Aktif</p>
                    <UserCheck :size="23" class="text-emerald-600" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-emerald-600">{{ stats.active }}</h2>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Nonaktif</p>
                    <UserX :size="23" class="text-rose-500" />
                </div>
                <h2 class="mt-4 text-3xl font-bold text-rose-600">{{ stats.inactive }}</h2>
            </div>
        </section>

        <!-- Table -->
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-4 p-5 lg:flex-row lg:items-center sm:p-6">
                <div>
                    <h3 class="font-bold text-[#173b30]">Daftar Pengguna</h3>
                    <p class="mt-1 text-xs text-gray-400">Semua akun yang dapat masuk ke sistem.</p>
                </div>

                <form @submit.prevent="applyFilters" class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" :size="17" />
                        <input
                            v-model="search"
                            placeholder="Cari nama atau email..."
                            class="w-full rounded-xl border border-gray-200 py-2.5 pl-10 pr-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 sm:w-60"
                        />
                    </div>

                    <select
                        v-model="roleFilter"
                        @change="applyFilters"
                        class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
                    >
                        <option value="">Semua peran</option>
                        <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                    </select>

                    <select
                        v-model="statusFilter"
                        @change="applyFilters"
                        class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
                    >
                        <option value="">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>

                    <button class="rounded-xl bg-[#173b30] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#245343]">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Pengguna</th>
                            <th class="px-5 py-4 font-semibold">Peran</th>
                            <th class="px-5 py-4 font-semibold">Status</th>
                            <th class="px-5 py-4 font-semibold">Dibuat</th>
                            <th class="px-5 py-4 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="row in users.data" :key="row.id" class="transition hover:bg-gray-50/70">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-sm font-bold text-emerald-700">
                                        {{ getInitials(row.name) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-700">
                                            {{ row.name }}
                                            <span v-if="isSelf(row)" class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-500">
                                                Anda
                                            </span>
                                        </p>
                                        <p class="mt-1 text-xs text-gray-400">{{ row.email }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    :class="row.role === 'admin' ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-600'"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold"
                                >
                                    {{ row.role_label }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    :class="row.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600'"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold"
                                >
                                    {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-gray-500">{{ row.created_at ?? '-' }}</td>

                            <td class="px-5 py-4">
                                <div class="flex justify-center gap-2">
                                    <button
                                        @click="openEdit(row)"
                                        class="rounded-lg bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                        title="Edit pengguna"
                                    >
                                        <Pencil :size="16" />
                                    </button>

                                    <button
                                        v-if="!isSelf(row)"
                                        @click="deleteUser(row)"
                                        class="rounded-lg bg-rose-50 p-2 text-rose-600 hover:bg-rose-100"
                                        title="Hapus pengguna"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="users.data.length === 0">
                            <td colspan="5" class="px-5 py-16 text-center">
                                <Users class="mx-auto mb-3 text-gray-300" :size="40" />
                                <p class="font-semibold text-gray-600">Tidak ada pengguna ditemukan</p>
                                <p class="mt-1 text-sm text-gray-400">Coba ubah kata kunci atau filter pencarian.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-400">
                    Total {{ users.total }} pengguna · Halaman {{ users.current_page }} dari {{ users.last_page }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="(link, index) in users.links"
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
                            {{ editingId ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Atur identitas, peran, dan status akun.</p>
                    </div>

                    <button @click="modalOpen = false" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100">
                        <X :size="21" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-5 p-6">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Nama Lengkap *</label>
                        <input v-model="form.name" placeholder="Contoh: Budi Santoso" class="form-input" />
                        <p v-if="form.errors.name" class="text-xs text-rose-500">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Email *</label>
                        <input v-model="form.email" type="email" placeholder="nama@perusahaan.com" class="form-input" />
                        <p v-if="form.errors.email" class="text-xs text-rose-500">{{ form.errors.email }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700">Peran *</label>
                        <select v-model="form.role" class="form-input">
                            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                        </select>
                        <p v-if="form.errors.role" class="text-xs text-rose-500">{{ form.errors.role }}</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">
                                Password {{ editingId ? '' : '*' }}
                            </label>
                            <input
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                :placeholder="editingId ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"
                                class="form-input"
                            />
                            <p v-if="form.errors.password" class="text-xs text-rose-500">{{ form.errors.password }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700">Ulangi Password</label>
                            <input
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                class="form-input"
                            />
                        </div>
                    </div>

                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-4">
                        <input v-model="form.is_active" type="checkbox" class="mt-0.5 h-4 w-4 accent-emerald-600" />
                        <span>
                            <span class="block text-sm font-medium text-gray-700">Akun aktif</span>
                            <span class="block text-xs text-gray-400">
                                Akun nonaktif tidak dapat masuk, dan langsung keluar jika sedang login.
                            </span>
                        </span>
                    </label>
                    <p v-if="form.errors.is_active" class="-mt-3 text-xs text-rose-500">{{ form.errors.is_active }}</p>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">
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
                            {{ form.processing ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
