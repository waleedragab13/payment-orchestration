<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

type Currency = { code: string; name: string; symbol?: string; minor_units: number; is_active?: boolean }

const props = defineProps<{
  product: { id: number; name: string; code: string }
  assignedCurrencies: Currency[]
  availableCurrencies: Currency[]
}>()

const form = useForm({ currency: props.availableCurrencies[0]?.code ?? '' })
const add = () => form.post(`/admin/products/${props.product.id}/currencies`, { preserveScroll: true })
const remove = (currency: string) => {
  if (window.confirm(`Remove ${currency} from this product?`)) {
    useForm({}).delete(`/admin/products/${props.product.id}/currencies/${currency}`, { preserveScroll: true })
  }
}
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${product.name} · Currencies`" description="Enable the currencies that this product is allowed to use in payment intents." />
    <FlashMessage />

    <section class="mb-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
      <h2 class="font-semibold text-gray-900 dark:text-white/90">Enable product currency</h2>
      <form class="mt-4 flex flex-wrap gap-4" @submit.prevent="add">
        <select v-model="form.currency" required class="h-11 min-w-72 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <option value="" disabled>Select a currency</option>
          <option v-for="currency in availableCurrencies" :key="currency.code" :value="currency.code">{{ currency.code }} · {{ currency.name }}</option>
        </select>
        <button :disabled="form.processing || !form.currency" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Enable currency</button>
      </form>
      <p v-if="!availableCurrencies.length" class="mt-3 text-sm text-gray-500">No inactive product currencies are available.</p>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
      <div v-if="assignedCurrencies.length" class="divide-y divide-gray-100 dark:divide-gray-800">
        <div v-for="currency in assignedCurrencies" :key="currency.code" class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
          <div><p class="font-medium">{{ currency.code }} · {{ currency.name }}</p><p class="text-sm text-gray-500">Minor units: {{ currency.minor_units }}</p></div>
          <button class="text-sm text-red-600" @click="remove(currency.code)">Remove</button>
        </div>
      </div>
      <EmptyState v-else title="No product currencies" description="Enable at least one currency before creating payment intents." />
    </section>

    <div class="mt-6 flex flex-wrap gap-4 text-sm">
      <Link href="/admin/gateways" class="text-brand-500">Gateway catalog</Link>
      <Link :href="`/admin/products/${product.id}/integration-playground`" class="rounded-full bg-violet-50 px-3 py-1 font-medium text-violet-700 hover:bg-violet-100 dark:bg-violet-500/15 dark:text-violet-300">Integration playground · Test</Link>
    </div>
  </AdminLayout>
</template>
