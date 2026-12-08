<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{
  product: { id: number; name: string; code: string }
  intent: { public_id: string; external_reference: string; amount: string; currency: string; status: string; description?: string; source_subdomain?: string; expires_at?: string; attempts: Array<{ public_id: string; attempt_number: number; status: string; amount: string; currency: string; failure_message?: string }>; status_history: Array<{ from_status?: string; to_status: string; source: string; created_at?: string }> }
}>()

const cancel = () => {
  if (window.confirm('Cancel this payment intent?')) router.post(`/admin/products/${props.product.id}/payment-intents/${props.intent.public_id}/cancel`)
}
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${intent.external_reference} · Payment intent`" :description="`${product.name} (${product.code}) · ${intent.public_id}`" />
    <FlashMessage />
    <section class="grid gap-4 md:grid-cols-3"><div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3"><p class="text-sm text-gray-500">Amount</p><p class="mt-2 text-xl font-semibold">{{ intent.amount }} {{ intent.currency }}</p></div><div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3"><p class="text-sm text-gray-500">Status</p><p class="mt-2 text-xl font-semibold">{{ intent.status }}</p></div><div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3"><p class="text-sm text-gray-500">Source subdomain</p><p class="mt-2 break-all text-xl font-semibold">{{ intent.source_subdomain ?? '—' }}</p></div></section>
    <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3"><p class="text-sm text-gray-500">Description</p><p class="mt-2 text-gray-800 dark:text-gray-200">{{ intent.description || '—' }}</p><button v-if="['created', 'processing'].includes(intent.status)" class="mt-5 h-10 rounded-lg bg-red-600 px-4 text-sm font-medium text-white" @click="cancel">Cancel intent</button></section>
    <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3"><h2 class="font-semibold">Attempts</h2><p v-if="!intent.attempts.length" class="mt-3 text-sm text-gray-500">No provider attempts have been created.</p><div v-for="attempt in intent.attempts" :key="attempt.public_id" class="mt-3 rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700">Attempt #{{ attempt.attempt_number }} · {{ attempt.status }} · {{ attempt.amount }} {{ attempt.currency }}</div></section>
    <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3"><h2 class="font-semibold">Status history</h2><div v-for="entry in intent.status_history" :key="`${entry.created_at}-${entry.to_status}`" class="mt-3 text-sm text-gray-600 dark:text-gray-300">{{ entry.from_status || '—' }} → {{ entry.to_status }} · {{ entry.source }}</div></section>
    <Link :href="`/admin/products/${product.id}/payment-intents`" class="mt-6 inline-block text-sm text-brand-500">← Back to payment intents</Link>
  </AdminLayout>
</template>
