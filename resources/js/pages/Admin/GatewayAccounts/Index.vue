<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

type Field = { key: string; label: string; type: string; secret?: boolean; required?: boolean; options?: string[] }
type Gateway = { code: string; name: string; credential_schema: Field[]; configuration_schema: Field[]; environments: string[] }
type Account = { id: number; display_name: string; gateway: string; gateway_name: string; merchant_reference: string; provider_account_identifier: string; environment: string; region?: string; status: string; currencies: string[]; credential_status: Record<string, boolean>; products: Array<{ id: number; name: string; code: string }> }
type FormValue = string | number | string[]
type GatewayForm = { gateway: string; display_name: string; provider_account_identifier: string; merchant_reference: string; environment: string; region: string; currencies: string[]; product_ids: number[]; credentials: Record<string, FormValue>; configuration: Record<string, FormValue> }

const props = defineProps<{
  accounts: { data: Account[]; links: Array<{ url: string | null; label: string; active: boolean }>; current_page: number; last_page: number }
  gateways: Gateway[]
  products: Array<{ id: number; name: string; code: string }>
  currencies: Array<{ code: string; name: string; minor_units: number }>
  filters: Record<string, string | number | null>
}>()
const page = usePage<{ auth?: { user?: { can_manage_gateway_accounts?: boolean } } }>()
const canManage = computed(() => Boolean(page.props.auth?.user?.can_manage_gateway_accounts))
const selectedGateway = ref(props.gateways[0]?.code ?? '')
const selectedManifest = computed(() => props.gateways.find((item) => item.code === selectedGateway.value) ?? props.gateways[0])
const form = useForm<GatewayForm>({ gateway: selectedGateway.value, display_name: '', provider_account_identifier: '', merchant_reference: '', environment: 'sandbox', region: '', currencies: props.currencies[0]?.code ? [props.currencies[0].code] : [], product_ids: [], credentials: {}, configuration: {} })
const search = ref(String(props.filters.q ?? ''))

const initialize = (gateway?: Gateway) => {
  if (!gateway) return
  form.gateway = gateway.code
  form.environment = gateway.environments[0] ?? 'sandbox'
  form.credentials = Object.fromEntries(gateway.credential_schema.map((field) => [field.key, '']))
  form.configuration = Object.fromEntries(gateway.configuration_schema.map((field) => [field.key, field.key === 'region' ? (gateway.configuration_schema.find((item) => item.key === 'region')?.options?.[0] ?? '') : field.type === 'list' ? [] : '']))
  form.region = typeof form.configuration.region === 'string' ? form.configuration.region : ''
}
initialize(selectedManifest.value)

const create = () => {
  if (selectedManifest.value && form.configuration.region !== undefined) form.configuration.region = form.region
  form.post('/admin/gateway-accounts', { preserveScroll: true })
}
const filter = () => router.get('/admin/gateway-accounts', { q: search.value, gateway: props.filters.gateway, environment: props.filters.environment, status: props.filters.status, product_id: props.filters.product_id }, { preserveState: true, replace: true })
const toggleStatus = (account: Account) => useForm({ status: account.status === 'active' ? 'inactive' : 'active' }).post(`/admin/gateway-accounts/${account.id}/status`, { preserveScroll: true })
</script>

<template>
  <AdminLayout>
    <PageHeader title="Gateway accounts" description="Manage Engaz-owned provider accounts, credentials, routing assignments, and diagnostics." />
    <FlashMessage />

    <section v-if="canManage" class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
      <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="font-semibold text-gray-900 dark:text-white/90">Add Engaz gateway account</h2><select v-model="selectedGateway" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900" @change="initialize(selectedManifest)"><option v-for="gateway in gateways" :key="gateway.code" :value="gateway.code">{{ gateway.name }}</option></select></div>
      <form v-if="selectedManifest" class="mt-5 grid gap-4 md:grid-cols-2" @submit.prevent="create">
        <input v-model="form.display_name" required placeholder="Display name" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <input v-model="form.provider_account_identifier" required placeholder="Provider account identifier" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <input v-model="form.merchant_reference" placeholder="Merchant reference (optional)" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <select v-model="form.environment" required class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option v-for="environment in selectedManifest.environments" :key="environment" :value="environment">{{ environment }}</option></select>
        <input v-model="form.region" placeholder="Region / country" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <template v-for="field in selectedManifest.credential_schema" :key="`credential-${field.key}`"><input v-model="(form.credentials as Record<string, FormValue>)[field.key]" :type="field.secret ? 'password' : field.type === 'number' ? 'number' : 'text'" :required="field.required" :placeholder="field.label" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"></template>
        <template v-for="field in selectedManifest.configuration_schema" :key="`configuration-${field.key}`"><select v-if="field.type === 'select'" v-model="(form.configuration as Record<string, FormValue>)[field.key]" :required="field.required" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ field.label }}</option><option v-for="option in field.options ?? []" :key="option" :value="option">{{ option }}</option></select><textarea v-else-if="field.type === 'json'" v-model="(form.configuration as Record<string, FormValue>)[field.key]" :required="field.required" :placeholder="field.label" class="min-h-11 rounded-lg border border-gray-300 px-4 py-2 dark:border-gray-700 dark:bg-gray-900" /><input v-else v-model="(form.configuration as Record<string, FormValue>)[field.key]" :type="field.type === 'number' ? 'number' : field.type === 'url' ? 'url' : 'text'" :required="field.required" :placeholder="field.label" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"></template>
        <div class="md:col-span-2"><label class="mb-2 block text-sm font-medium">Supported currencies</label><div class="flex flex-wrap gap-2"><label v-for="currency in currencies" :key="currency.code" class="inline-flex items-center gap-2 rounded-full bg-gray-50 px-3 py-2 text-sm dark:bg-white/5"><input v-model="form.currencies" type="checkbox" :value="currency.code">{{ currency.code }}</label></div></div>
        <div class="md:col-span-2"><label class="mb-2 block text-sm font-medium">Product assignments (optional)</label><div class="flex flex-wrap gap-2"><label v-for="product in products" :key="product.id" class="inline-flex items-center gap-2 rounded-full bg-gray-50 px-3 py-2 text-sm dark:bg-white/5"><input v-model="form.product_ids" type="checkbox" :value="product.id">{{ product.name }}</label></div></div>
        <button :disabled="form.processing" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50 md:col-span-2">Create account</button>
      </form>
    </section>

    <section class="mt-6 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/3"><form class="flex flex-wrap gap-3" @submit.prevent="filter"><input v-model="search" placeholder="Search account name or provider ID" class="h-10 min-w-64 flex-1 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900"><select class="h-10 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900"><option value="">All gateways</option><option v-for="gateway in gateways" :key="gateway.code" :value="gateway.code">{{ gateway.name }}</option></select><button class="h-10 rounded-lg border border-brand-500 px-4 text-sm text-brand-600">Filter</button></form></section>
    <section class="mt-6 space-y-4"><article v-for="account in accounts.data" :key="account.id" class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3"><div class="flex flex-wrap items-start justify-between gap-3"><div><Link :href="`/admin/gateway-accounts/${account.id}`" class="font-semibold text-brand-600">{{ account.display_name }}</Link><p class="mt-1 text-sm text-gray-500">{{ account.gateway_name }} · {{ account.environment }} · {{ account.provider_account_identifier }}</p></div><span class="rounded-full px-3 py-1 text-xs" :class="account.status === 'active' ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'">{{ account.status }}</span></div><p class="mt-3 text-sm text-gray-500">Currencies: {{ account.currencies.join(', ') || 'none' }} · Products: {{ account.products.map((product) => product.name).join(', ') || 'unassigned' }}</p><div v-if="canManage" class="mt-4"><button class="text-sm text-red-600" @click="toggleStatus(account)">{{ account.status === 'active' ? 'Deactivate' : 'Activate' }}</button></div></article><p v-if="!accounts.data.length" class="rounded-xl border border-dashed border-gray-300 p-8 text-sm text-gray-500">No gateway accounts match the current filters.</p></section>
  </AdminLayout>
</template>
