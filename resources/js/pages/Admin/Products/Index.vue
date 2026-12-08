<script setup lang="ts">
import { router, Link } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

defineProps<{
  canCreate: boolean
  products: Array<{
    id: number
    name: string
    code: string
    status: string
    description?: string
    canEdit: boolean
    canArchive: boolean
  }>
}>()

const archive = (id: number) => {
  if (window.confirm('Archive this product?')) {
    router.post(`/admin/products/${id}/archive`)
  }
}
</script>

<template>
  <AdminLayout>
    <PageHeader
      title="Products"
      description="Manage active product integrations."
      :action-href="canCreate ? '/admin/products/create' : undefined"
      :action-label="canCreate ? 'Create product' : undefined"
    />
    <FlashMessage />
    <div v-if="!canCreate" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-300">
      Product creation is restricted to a global Super Admin.
    </div>

    <div v-if="products.length" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
      <div v-for="product in products" :key="product.id" class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="font-semibold text-gray-900 dark:text-white/90">{{ product.name }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ product.code }}</p>
          </div>
          <span class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-300">{{ product.status }}</span>
        </div>
        <p class="mt-4 min-h-10 text-sm text-gray-500">{{ product.description || 'No description provided.' }}</p>
        <div class="mt-5 flex flex-wrap gap-3 text-sm">
          <Link :href="`/admin/products/${product.id}/api-clients`" class="text-brand-500">API clients</Link>
          <Link :href="`/admin/products/${product.id}/roles`" class="text-brand-500">Roles</Link>
          <Link :href="`/admin/products/${product.id}/memberships`" class="text-brand-500">Members</Link>
          <Link :href="`/admin/products/${product.id}/payment-intents`" class="text-brand-500">Payment intents</Link>
          <Link :href="`/admin/products/${product.id}/currencies`" class="text-brand-500">Currencies</Link>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-dashed border-gray-200 pt-4 text-sm dark:border-gray-800">
          <span class="text-xs font-semibold uppercase tracking-wide text-gray-400">Additional tools</span>
          <Link :href="`/admin/products/${product.id}/integration-playground`" class="rounded-full bg-violet-50 px-3 py-1 font-medium text-violet-700 hover:bg-violet-100 dark:bg-violet-500/15 dark:text-violet-300">Integration playground · Test</Link>
        </div>
        <div v-if="product.canEdit || product.canArchive" class="mt-5 flex gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
          <Link v-if="product.canEdit" :href="`/admin/products/${product.id}/edit`" class="text-sm text-gray-600 dark:text-gray-300">Edit</Link>
          <button v-if="product.canArchive && product.status !== 'archived'" class="text-sm text-red-600" @click="archive(product.id)">Archive</button>
        </div>
      </div>
    </div>
    <EmptyState v-else title="No products" description="No products are available for your account." />
  </AdminLayout>
</template>
