<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{
  product: { id: number; name: string; code: string }
  intents: { data: Array<{ public_id: string; external_reference: string; amount: string; currency: string; status: string; source_subdomain?: string; created_at?: string }>; links: Array<{ label: string; url: string | null; active: boolean }> }
}>()

const cancel = (publicId: string) => {
  if (window.confirm('Cancel this payment intent?')) router.post(`/admin/products/${props.product.id}/payment-intents/${publicId}/cancel`)
}
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${product.name} · Payment intents`" description="Product-scoped payment intent records. Provider checkout and settlement are not enabled in this sprint." />
    <FlashMessage />
    <div v-if="intents.data.length" class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
      <div class="overflow-x-auto">
        <table class="w-full min-w-220 text-left text-sm">
          <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/5"><tr><th class="px-6 py-4">Reference</th><th class="px-6 py-4">Amount</th><th class="px-6 py-4">Status</th><th class="px-6 py-4 text-right">Actions</th></tr></thead>
          <tbody><tr v-for="intent in intents.data" :key="intent.public_id" class="border-b border-gray-100 last:border-0 dark:border-gray-800"><td class="px-6 py-4"><p class="font-medium text-gray-900 dark:text-white/90">{{ intent.external_reference }}</p><p class="text-xs text-gray-500">{{ intent.public_id }}</p></td><td class="px-6 py-4">{{ intent.amount }} {{ intent.currency }}</td><td class="px-6 py-4"><span class="rounded-full bg-gray-100 px-2 py-1 text-xs dark:bg-white/10">{{ intent.status }}</span></td><td class="px-6 py-4 text-right"><Link :href="`/admin/products/${product.id}/payment-intents/${intent.public_id}`" class="mr-4 text-brand-500">Details</Link><button v-if="['created', 'processing'].includes(intent.status)" class="text-red-600" @click="cancel(intent.public_id)">Cancel</button></td></tr></tbody>
        </table>
      </div>
      <div class="flex gap-2 border-t border-gray-200 p-4 dark:border-gray-800"><Link v-for="link in intents.links" :key="link.label" :href="link.url ?? '#'" :class="['rounded px-3 py-1 text-xs', link.active ? 'bg-brand-500 text-white' : 'border border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300']" v-html="link.label" /></div>
    </div>
    <EmptyState v-else title="No payment intents" description="No payment intent has been created for this product." />
    <Link :href="`/admin/products`" class="mt-6 inline-block text-sm text-brand-500">← Back to products</Link>
  </AdminLayout>
</template>
