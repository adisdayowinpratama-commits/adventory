import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { getInitials } from '@/composables/useInitials';
import type { User } from '@/types/auth';

/**
 * Info user yang sedang login + peran. Hanya untuk mengatur tampilan;
 * pembatasan akses yang sebenarnya dilakukan di server (middleware `role`).
 */
export function useRole() {
    const page = usePage();

    const user = computed<User | null>(() => page.props.auth?.user ?? null);
    const isAdmin = computed(() => user.value?.role === 'admin');
    const roleLabel = computed(() => user.value?.role_label ?? '');
    const initials = computed(() => getInitials(user.value?.name) || '?');

    return { user, isAdmin, roleLabel, initials };
}
