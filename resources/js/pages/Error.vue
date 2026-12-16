<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { ShieldAlert, SearchX } from 'lucide-vue-next'
import AdventoryLayout from '@/layouts/AdventoryLayout.vue'

defineOptions({ layout: AdventoryLayout })

const props = defineProps<{ status: number }>()

const content = computed(() =>
    props.status === 403
        ? {
              title: 'Akses Ditolak',
              message: 'Anda tidak memiliki izin untuk membuka halaman ini. Hubungi administrator jika menurut Anda ini keliru.',
              icon: ShieldAlert,
          }
        : {
              title: 'Halaman Tidak Ditemukan',
              message: 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.',
              icon: SearchX,
          },
)
</script>

<template>
    <Head :title="content.title" />

    <div class="mx-auto flex max-w-md flex-col items-center py-20 text-center">
        <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
            <component :is="content.icon" :size="32" />
        </div>
        <p class="text-sm font-semibold text-gray-400">{{ status }}</p>
        <h1 class="mt-1 text-2xl font-bold text-[#173b30]">{{ content.title }}</h1>
        <p class="mt-2 text-sm text-gray-500">{{ content.message }}</p>
        <Link
            href="/dashboard"
            class="mt-6 rounded-xl bg-[#159565] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#117d55]"
        >
            Kembali ke Dashboard
        </Link>
    </div>
</template>
