<script setup lang="ts">
import { router, Link } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{
  product: { id: number; name: string; code?: string }
  roles: Array<{ id: number; name: string; guard_name: string }>
}>()

const remove = (id: number) => {
  if (window.confirm('Delete this role?')) {
    router.delete(`/admin/products/${props.product.id}/roles/${id}`)
  }
}
</script>

<template>
  <AdminLayout>
    <PageHeader
      :title="`${product.name} · Roles`"
      description="Product-scoped roles are managed through Spatie Teams."
      :action-href="`/admin/products/${product.id}/roles/create`"
      action-label="Create role"
    />
    <FlashMessage />

    <div
      v-if="roles.length"
      class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3"
    >
      <div class="overflow-x-auto">
        <table class="w-full min-w-160 text-left text-sm">
          <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/5">
            <tr>
              <th class="px-6 py-4">Role</th>
              <th class="px-6 py-4">Guard</th>
              <th class="px-6 py-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="role in roles" :key="role.id" class="border-b border-gray-100 last:border-0 dark:border-gray-800">
              <td class="px-6 py-4 font-medium text-gray-900 dark:text-white/90">{{ role.name }}</td>
              <td class="px-6 py-4 text-gray-500">{{ role.guard_name }}</td>
              <td class="px-6 py-4 text-right">
                <Link :href="`/admin/products/${product.id}/roles/${role.id}`" class="mr-4 text-brand-500 hover:text-brand-600">Details</Link>
                <Link v-if="!['product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer'].includes(role.name)" :href="`/admin/products/${product.id}/roles/${role.id}/edit`" class="mr-4 text-brand-500 hover:text-brand-600">Edit</Link>
                <button v-if="!['product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer'].includes(role.name)" class="text-red-600 hover:text-red-700" @click="remove(role.id)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <EmptyState
      v-else
      title="No product roles"
      description="Create the first role for this product."
      :action-href="`/admin/products/${product.id}/roles/create`"
      action-label="Create role"
    />
    <div class="mt-6 flex flex-wrap gap-4 text-sm">
      <Link :href="`/admin/products/${product.id}/memberships`" class="text-brand-500">Manage memberships →</Link>
    </div>
  </AdminLayout>
</template>
