<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{
  products: Array<{ id: number; name: string; code: string }>
}>()

const form = useForm({ product_id: props.products[0]?.id ?? '', name: '' })
const submit = () => form.post('/admin/roles')
</script>

<template>
  <AdminLayout>
    <PageHeader title="Create role" description="Create a role inside one active product scope." />
    <EmptyState
      v-if="!products.length"
      title="No active products"
      description="Create or activate a product before adding product-scoped roles."
      action-href="/admin/products"
      action-label="View products"
    />
    <form v-else class="max-w-2xl space-y-5 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit">
      <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
        Product scope
        <select v-model="form.product_id" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
          <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} ({{ product.code }})</option>
        </select>
        <span v-if="form.errors.product_id" class="mt-1 block text-sm text-red-600">{{ form.errors.product_id }}</span>
      </label>
      <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
        Role name
        <input v-model="form.name" required maxlength="125" placeholder="operations-manager" class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <span v-if="form.errors.name" class="mt-1 block text-sm text-red-600">{{ form.errors.name }}</span>
      </label>
      <p class="text-sm text-gray-500">Roles are isolated by Product. The protected global <code>super-admin</code> role cannot be created here.</p>
      <div class="flex gap-3">
        <button :disabled="form.processing" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Create role</button>
        <Link href="/admin/roles" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-5 text-sm dark:border-gray-700">Cancel</Link>
      </div>
    </form>
  </AdminLayout>
</template>
