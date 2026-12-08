<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'

defineProps<{
  products: Array<{
    id: number
    name: string
    code: string
    status: string
    roles: Array<{ id: number; name: string; guard_name: string }>
  }>
}>()
</script>

<template>
  <AdminLayout>
    <PageHeader title="Roles" description="Product-scoped roles and access boundaries." action-href="/admin/roles/create" action-label="Create role" />
    <div v-if="products.length" class="space-y-5">
      <section v-for="product in products" :key="product.id" class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="font-semibold text-gray-900 dark:text-white/90">{{ product.name }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ product.code }} · {{ product.status }}</p>
          </div>
          <Link :href="`/admin/products/${product.id}/roles`" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">
            Manage roles
          </Link>
        </div>
        <div v-if="product.roles.length" class="mt-5 flex flex-wrap gap-2">
          <span v-for="role in product.roles" :key="role.id" class="rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">
            {{ role.name }}
          </span>
        </div>
        <p v-else class="mt-5 text-sm text-gray-500">No roles have been created for this product.</p>
      </section>
    </div>
    <EmptyState v-else title="No products" description="You do not have access to any product role scope yet." action-href="/admin/roles/create" action-label="Create role" />
  </AdminLayout>
</template>
