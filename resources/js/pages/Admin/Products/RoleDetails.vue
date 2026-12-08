<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{
  product: { id: number; name: string; code: string }
  role: { id: number; name: string; guard_name: string; product_id: number }
  permissions: Array<{ id: number; name: string; guard_name: string; assigned: boolean }>
  users: Array<{ id: number; name: string; email: string }>
}>()

const form = useForm({ permission_ids: props.permissions.filter((permission) => permission.assigned).map((permission) => permission.id) })
const submit = () => form.put(`/admin/products/${props.product.id}/roles/${props.role.id}/permissions`)
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${role.name} · Role details`" :description="`${product.name} (${product.code}) · Product-scoped role`" />
    <FlashMessage />

    <div class="grid gap-6 xl:grid-cols-[1.25fr_0.75fr]">
      <form class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit">
        <div class="flex items-center justify-between gap-4">
          <div>
            <h2 class="font-semibold text-gray-900 dark:text-white/90">Permission matrix</h2>
            <p class="mt-1 text-sm text-gray-500">Select the system-defined permissions this role grants.</p>
          </div>
          <span v-if="['product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer'].includes(role.name)" class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600 dark:bg-white/10 dark:text-gray-300">System role</span>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2">
          <label v-for="permission in permissions" :key="permission.id" class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700">
            <input v-model="form.permission_ids" type="checkbox" :value="permission.id" :disabled="['product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer'].includes(role.name)" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-500 disabled:opacity-50">
            <span><span class="block font-medium text-gray-800 dark:text-gray-200">{{ permission.name }}</span><span class="text-xs text-gray-500">{{ permission.guard_name }}</span></span>
          </label>
        </div>
        <p v-if="!permissions.length" class="mt-5 text-sm text-gray-500">No implemented permissions are available. Run the AccessControl seeder.</p>
        <button v-if="!['product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer'].includes(role.name)" :disabled="form.processing" class="mt-6 h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Save permissions</button>
        <p v-else class="mt-5 text-sm text-gray-500">System-role permissions are controlled by the versioned permission matrix.</p>
      </form>

      <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <h2 class="font-semibold text-gray-900 dark:text-white/90">Assigned users</h2>
        <div v-if="users.length" class="mt-4 space-y-3">
          <div v-for="user in users" :key="user.id" class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
            <p class="font-medium text-gray-800 dark:text-gray-200">{{ user.name }}</p>
            <p class="text-sm text-gray-500">{{ user.email }}</p>
          </div>
        </div>
        <p v-else class="mt-4 text-sm text-gray-500">No users are assigned to this role.</p>
      </section>
    </div>

    <div class="mt-6 flex flex-wrap gap-4 text-sm">
      <Link :href="`/admin/products/${product.id}/roles`" class="text-brand-500">← Back to roles</Link>
      <Link :href="`/admin/users`" class="text-brand-500">Manage users</Link>
    </div>
  </AdminLayout>
</template>
