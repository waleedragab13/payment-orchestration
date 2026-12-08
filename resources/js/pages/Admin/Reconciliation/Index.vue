<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{ product: { id: number; name: string; code: string }; accounts: Array<{ id: number; merchant_reference: string; code: string }>; runs: { data: Array<{ public_id: string; status: string; items_checked: number; items_mismatched: number; created_at?: string }>; links: Array<{ label: string; url: string | null; active: boolean }> } }>()
const form = useForm({ payment_gateway_account_id: props.accounts[0]?.id ?? '', from: '', to: '' })
const providerOnlyForm = useForm({ payment_gateway_account_id: props.accounts[0]?.id ?? '', provider_transaction_reference: '', from: '', to: '' })
const submit = () => form.post(`/admin/products/${props.product.id}/reconciliation`)
const submitProviderOnly = () => providerOnlyForm.post(`/admin/products/${props.product.id}/reconciliation/provider-only`)
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${product.name} · Reconciliation`" description="Inspect provider evidence and recover only authoritative outcomes." />
    <FlashMessage />
    <form class="mb-6 grid gap-3 rounded-xl border border-gray-200 bg-white p-5 md:grid-cols-4 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit">
      <select v-model="form.payment_gateway_account_id" class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900"><option v-for="account in accounts" :key="account.id" :value="account.id">{{ account.code }} · {{ account.merchant_reference }}</option></select>
      <input v-model="form.from" type="datetime-local" required class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900">
      <input v-model="form.to" type="datetime-local" required class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900">
      <button :disabled="form.processing || !accounts.length" class="h-11 rounded-lg bg-brand-500 px-4 font-medium text-white disabled:opacity-50">Run reconciliation</button>
    </form>
    <form class="mb-6 grid gap-3 rounded-xl border border-amber-200 bg-amber-50 p-5 md:grid-cols-5 dark:border-amber-900 dark:bg-amber-950/20" @submit.prevent="submitProviderOnly">
      <select v-model="providerOnlyForm.payment_gateway_account_id" class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900"><option v-for="account in accounts" :key="account.id" :value="account.id">{{ account.code }} · {{ account.merchant_reference }}</option></select>
      <input v-model="providerOnlyForm.provider_transaction_reference" required placeholder="External transaction ID" class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900">
      <input v-model="providerOnlyForm.from" type="datetime-local" required class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900">
      <input v-model="providerOnlyForm.to" type="datetime-local" required class="h-11 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900">
      <button :disabled="providerOnlyForm.processing || !accounts.length" class="h-11 rounded-lg border border-amber-500 px-4 font-medium text-amber-700 disabled:opacity-50">Record provider-only transaction</button>
    </form>
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3"><table class="w-full text-left text-sm"><thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/5"><tr><th class="px-5 py-3">Run</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Checked</th><th class="px-5 py-3">Mismatched</th></tr></thead><tbody><tr v-for="run in runs.data" :key="run.public_id" class="border-b border-gray-100 last:border-0 dark:border-gray-800"><td class="px-5 py-4"><Link class="text-brand-500" :href="`/admin/products/${product.id}/reconciliation/${run.public_id}`">{{ run.public_id }}</Link></td><td class="px-5 py-4">{{ run.status }}</td><td class="px-5 py-4">{{ run.items_checked }}</td><td class="px-5 py-4">{{ run.items_mismatched }}</td></tr></tbody></table><p v-if="!runs.data.length" class="p-6 text-sm text-gray-500">No reconciliation runs yet.</p></div>
  </AdminLayout>
</template>
