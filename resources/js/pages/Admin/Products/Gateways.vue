<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'

type Field = { key: string; label: string; type: string; secret?: boolean; required?: boolean; options?: string[] }
type Gateway = { code: string; name: string; capabilities: string[]; credential_schema: Field[]; configuration_schema: Field[]; environments: string[]; webhook: boolean; inquiry: boolean }
type Account = { id: number; gateway: string; gateway_name: string; merchant_reference: string; environment: string; status: string; configuration: Record<string, unknown>; configured_credentials: string[]; currencies: string[] }
type DynamicValue = string | number | string[]
type GatewayForm = { gateway: string; merchant_reference: string; environment: string; currencies: string[]; credentials: Record<string, DynamicValue>; configuration: Record<string, DynamicValue> }

const props = defineProps<{ product: { id: number; name: string; code: string }; accounts: Account[]; gateways: Gateway[]; currencies: Array<{ code: string; name: string; minor_units: number }> }>()
const selectedGateway = ref(props.gateways[0]?.code ?? '')
const selectedManifest = computed(() => props.gateways.find((gateway) => gateway.code === selectedGateway.value) ?? props.gateways[0])
const form = useForm<GatewayForm>({ gateway: selectedGateway.value, merchant_reference: '', environment: 'sandbox', currencies: props.currencies[0]?.code ? [props.currencies[0].code] : [], credentials: {}, configuration: {} })
const rotate = reactive<Record<number, string>>({})
const selectedCurrency = ref('')

const initialiseFields = (gateway?: Gateway) => {
  if (!gateway) return
  form.gateway = gateway.code
  form.credentials = Object.fromEntries(gateway.credential_schema.map((field) => [field.key, ''])) as Record<string, DynamicValue>
  form.configuration = Object.fromEntries(gateway.configuration_schema.map((field) => [field.key, ''])) as Record<string, DynamicValue>
  form.environment = gateway.environments[0] ?? 'sandbox'
}
initialiseFields(selectedManifest.value)
watch(selectedGateway, (code) => initialiseFields(props.gateways.find((gateway) => gateway.code === code)))

const addCurrency = () => {
  if (selectedCurrency.value && !form.currencies.includes(selectedCurrency.value)) form.currencies.push(selectedCurrency.value)
  selectedCurrency.value = ''
}
const removeCurrency = (currency: string) => { form.currencies = form.currencies.filter((item) => item !== currency) }
const create = () => form.post(`/admin/products/${props.product.id}/gateways`, { preserveScroll: true, onSuccess: () => form.reset('merchant_reference', 'credentials') })
const saveRotation = (account: Account) => {
  const manifest = props.gateways.find((gateway) => gateway.code === account.gateway)
  const key = manifest?.credential_schema.find((field) => field.secret)?.key ?? ''
  useForm({ credential_key: key, credential_value: rotate[account.id] ?? '' }).post(`/admin/products/${props.product.id}/gateways/${account.id}/rotate`, { preserveScroll: true, onSuccess: () => { rotate[account.id] = '' } })
}
const setStatus = (id: number, status: string) => useForm({ status }).post(`/admin/products/${props.product.id}/gateways/${id}/status`, { preserveScroll: true })
const diagnose = (id: number) => useForm({}).post(`/admin/products/${props.product.id}/gateways/${id}/diagnose`, { preserveScroll: true })
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${product.name} · Payment gateways`" description="Configure Engaz-owned gateway accounts and assign supported currencies. Forms are provided by trusted gateway manifests." />
    <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
      <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="font-semibold">Add gateway account</h2><select v-model="selectedGateway" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option v-for="gateway in gateways" :key="gateway.code" :value="gateway.code">{{ gateway.name }}</option></select></div>
      <p v-if="selectedManifest" class="mt-2 text-sm text-gray-500">Capabilities: {{ selectedManifest.capabilities.join(', ') }}</p>
      <form v-if="selectedManifest" class="mt-4 grid gap-4 md:grid-cols-3" @submit.prevent="create">
        <input v-model="form.merchant_reference" required placeholder="Merchant reference" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <select v-model="form.environment" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option v-for="environment in selectedManifest.environments" :key="environment" :value="environment">{{ environment }}</option></select>
        <div v-for="field in selectedManifest.credential_schema" :key="`credential-${field.key}`"><input v-model="form.credentials[field.key]" :type="field.secret ? 'password' : field.type === 'number' ? 'number' : 'text'" :required="field.required" :placeholder="field.label" class="h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"></div>
        <div v-for="field in selectedManifest.configuration_schema" :key="`configuration-${field.key}`"><select v-if="field.type === 'select'" v-model="form.configuration[field.key]" :required="field.required" class="h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option value="">{{ field.label }}</option><option v-for="option in field.options ?? []" :key="option" :value="option">{{ option }}</option></select><textarea v-else-if="field.type === 'json'" v-model="form.configuration[field.key]" :required="field.required" :placeholder="field.label" class="min-h-11 w-full rounded-lg border border-gray-300 px-4 py-2 dark:border-gray-700 dark:bg-gray-900" /><input v-else v-model="form.configuration[field.key]" :type="field.type === 'number' ? 'number' : field.type === 'url' ? 'url' : 'text'" :required="field.required" :placeholder="field.label" class="h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"></div>
        <div class="md:col-span-3"><label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Supported currencies</label><div class="flex gap-2"><select v-model="selectedCurrency" class="h-11 min-w-0 flex-1 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option value="">Select currency</option><option v-for="currency in currencies" :key="currency.code" :value="currency.code" :disabled="form.currencies.includes(currency.code)">{{ currency.code }} · {{ currency.name }}</option></select><button type="button" class="h-11 rounded-lg border border-brand-500 px-3 text-sm text-brand-600" @click="addCurrency">Add</button></div><div class="mt-2 flex min-h-7 flex-wrap gap-2"><span v-for="currency in form.currencies" :key="currency" class="rounded-full bg-brand-50 px-3 py-1 text-xs text-brand-700">{{ currency }} <button type="button" @click="removeCurrency(currency)">×</button></span></div></div>
        <button class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50 md:col-span-3" :disabled="form.processing">Save {{ selectedManifest.name }} account</button>
      </form>
    </section>
    <section class="mt-6 space-y-4"><article v-for="account in accounts" :key="account.id" class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3"><div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="font-semibold">{{ account.merchant_reference }}</h2><p class="text-sm text-gray-500">{{ account.gateway_name }} · {{ account.environment }}</p></div><span class="rounded-full px-3 py-1 text-xs" :class="account.status === 'active' ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'">{{ account.status }}</span></div><p class="mt-3 text-sm text-gray-500">Currencies: {{ account.currencies.join(', ') }} · Configured credentials: {{ account.configured_credentials.join(', ') || 'none' }}</p><div class="mt-4 flex flex-wrap items-center gap-3"><input v-model="rotate[account.id]" type="password" placeholder="New secret credential" class="h-10 rounded-lg border border-gray-300 px-3 dark:border-gray-700 dark:bg-gray-900"><button class="text-sm text-brand-500" @click="saveRotation(account)">Rotate credential</button><button class="text-sm text-brand-500" @click="diagnose(account.id)">Run diagnostics</button><button class="text-sm text-red-600" @click="setStatus(account.id, account.status === 'active' ? 'inactive' : 'active')">{{ account.status === 'active' ? 'Deactivate' : 'Activate' }}</button></div></article><p v-if="!accounts.length" class="rounded-xl border border-dashed border-gray-300 p-6 text-sm text-gray-500">No gateway accounts assigned to this product.</p></section>
  </AdminLayout>
</template>
