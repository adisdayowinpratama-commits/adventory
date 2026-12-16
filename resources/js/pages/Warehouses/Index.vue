<script setup lang="ts">
import { ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'

defineOptions({ layout: AdventoryLayout })

type Warehouse = {
  id: number
  code: string
  name: string
  location: string | null
  description: string | null
  is_active: boolean
  products_count: number
}

const props = defineProps<{ warehouses: Warehouse[] }>()
const editing = ref<number | null>(null)
const form = useForm({
  code: '',
  name: '',
  location: '',
  description: '',
  is_active: true,
})

function edit(warehouse: Warehouse) {
  editing.value = warehouse.id
  form.code = warehouse.code
  form.name = warehouse.name
  form.location = warehouse.location ?? ''
  form.description = warehouse.description ?? ''
  form.is_active = warehouse.is_active
}

function reset() {
  editing.value = null
  form.reset()
  form.clearErrors()
}

function submit() {
  if (editing.value !== null) {
    form.put(`/warehouses/${editing.value}`, { onSuccess: reset })
    return
  }

  form.post('/warehouses', { onSuccess: reset })
}

function deleteWarehouse(warehouse: Warehouse) {
  if (warehouse.code === 'MAIN') return
  if (window.confirm(`Hapus gudang "${warehouse.name}"?`)) {
    router.delete(`/warehouses/${warehouse.id}`)
  }
}
</script>

<template>
  <Head title="Manajemen Gudang" />

  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-800">Manajemen Gudang</h1>
      <p class="text-sm text-slate-500">Kelola lokasi penyimpanan dan status gudang.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
      <form @submit.prevent="submit" class="h-fit space-y-3 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">{{ editing !== null ? 'Edit Gudang' : 'Tambah Gudang' }}</h2>

        <input v-model="form.code" placeholder="Kode gudang" class="w-full rounded-lg border p-3" />
        <input v-model="form.name" placeholder="Nama gudang" class="w-full rounded-lg border p-3" />
        <input v-model="form.location" placeholder="Lokasi" class="w-full rounded-lg border p-3" />
        <textarea v-model="form.description" placeholder="Deskripsi" class="w-full rounded-lg border p-3" />

        <label class="flex gap-2 text-sm">
          <input v-model="form.is_active" type="checkbox" />
          Gudang aktif
        </label>

        <div class="flex gap-2">
          <button class="rounded-lg bg-emerald-700 px-4 py-2 text-white" :disabled="form.processing">
            Simpan
          </button>
          <button v-if="editing !== null" type="button" @click="reset" class="rounded-lg border px-4 py-2">
            Batal
          </button>
        </div>

        <p v-if="form.errors.code || form.errors.name" class="text-sm text-red-600">
          {{ form.errors.code || form.errors.name }}
        </p>
      </form>

      <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-slate-500">
            <tr>
              <th class="p-4">Gudang</th>
              <th class="p-4">Lokasi</th>
              <th class="p-4">Produk</th>
              <th class="p-4">Status</th>
              <th class="p-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="warehouse in props.warehouses" :key="warehouse.id" class="border-t">
              <td class="p-4">
                <b>{{ warehouse.name }}</b>
                <div class="text-xs text-slate-500">{{ warehouse.code }}</div>
              </td>
              <td class="p-4">{{ warehouse.location || '-' }}</td>
              <td class="p-4">{{ warehouse.products_count }}</td>
              <td class="p-4">{{ warehouse.is_active ? 'Aktif' : 'Nonaktif' }}</td>
              <td class="space-x-2 p-4">
                <button type="button" @click="edit(warehouse)" class="text-emerald-700">Edit</button>
                <button
                  v-if="warehouse.code !== 'MAIN'"
                  type="button"
                  @click="deleteWarehouse(warehouse)"
                  class="text-red-600"
                >
                  Hapus
                </button>
              </td>
            </tr>
            <tr v-if="props.warehouses.length === 0">
              <td colspan="5" class="p-6 text-center text-slate-500">Belum ada data gudang.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
