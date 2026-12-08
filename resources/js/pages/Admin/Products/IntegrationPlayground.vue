<script setup lang="ts">
import { reactive, ref } from 'vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'

type Client = { id: number; public_id: string; client_id: string; name: string; status: string; scopes: string[] }
type Currency = { code: string; name: string }
type Result = { success?: boolean; upstream_status?: number; data?: any; message?: string }

const props = defineProps<{
  product: { id: number; name: string; code: string }
  csrfToken: string
  baseUrl: string
  clients: Client[]
  currencies: Currency[]
  gateways: string[]
}>()

const client = reactive({
  client_id: props.clients.find((item) => item.status === 'active')?.client_id ?? '',
  client_secret: '',
  scope: 'payment-intents:create payment-intents:checkout',
})
const intent = reactive({
  source_subdomain: 'test-company',
  external_reference: `playground-${Date.now()}`,
  amount: '10.00',
  currency: props.currencies[0]?.code ?? 'EGP',
  description: 'Integration playground test payment',
})
const checkout = reactive({
  payment_intent_id: '',
  gateway: props.gateways[0] ?? 'paytabs',
  payment_method: 'card',
  first_name: 'Test',
  last_name: 'Customer',
  email: 'test@example.com',
  phone_number: '+201000000000',
  apartment: '1',
  street: 'Test Street',
  building: '1',
  city: 'Cairo',
  country: 'EGY',
  floor: '1',
  state: 'Cairo',
})
const callback = reactive({ response_status: 'A', tamper_signature: false })
const accessToken = ref('')
const loading = ref(false)
const error = ref('')
const lastResponse = ref<Result | null>(null)

const csrfToken = (): string => {
  if (props.csrfToken) return props.csrfToken

  const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
  if (metaToken) return metaToken

  const xsrfCookie = document.cookie
    .split('; ')
    .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    ?.split('=').slice(1).join('=')

  if (xsrfCookie) return decodeURIComponent(xsrfCookie)

  return ''
}

const post = async (url: string, body: Record<string, unknown>): Promise<Result> => {
  loading.value = true
  error.value = ''
  try {
    const csrf = csrfToken()
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify({ _token: csrf, ...body }),
    })
    const result = await response.json() as Result
    lastResponse.value = result
    if (!result.success) {
      const upstreamMessage = typeof result.data?.message === 'string'
        ? result.data.message
        : typeof result.data?.error === 'string'
          ? result.data.error
          : null
      error.value = result.message ?? upstreamMessage ?? `Request failed with status ${result.upstream_status ?? response.status}.`
    }
    return result
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'The request failed.'
    return { success: false, message: error.value }
  } finally {
    loading.value = false
  }
}

const getToken = async () => {
  const result = await post(`/admin/products/${props.product.id}/integration-playground/token`, client)
  if (result.success && result.data?.access_token) {
    accessToken.value = result.data.access_token
    lastResponse.value = { ...result, data: { token_type: result.data.token_type, expires_in: result.data.expires_in, scope: result.data.scope } }
    client.client_secret = ''
  }
}

const createIntent = async () => {
  if (!accessToken.value) {
    error.value = 'Get an OAuth token first.'
    return
  }
  const result = await post(`/admin/products/${props.product.id}/integration-playground/payment-intents`, {
    access_token: accessToken.value,
    ...intent,
  })
  const publicId = result.data?.data?.public_id
  if (result.success && publicId) checkout.payment_intent_id = publicId
}

const createCheckout = () => post(`/admin/products/${props.product.id}/integration-playground/checkout`, {
  access_token: accessToken.value,
  payment_intent_id: checkout.payment_intent_id,
  gateway: checkout.gateway,
  payment_method: checkout.payment_method,
  billing_data: {
    first_name: checkout.first_name,
    last_name: checkout.last_name,
    email: checkout.email,
    phone_number: checkout.phone_number,
    apartment: checkout.apartment,
    street: checkout.street,
    building: checkout.building,
    city: checkout.city,
    country: checkout.country,
    floor: checkout.floor,
    state: checkout.state,
  },
})

const simulateCallback = () => post(`/admin/products/${props.product.id}/integration-playground/paytabs-callback`, {
  payment_intent_id: checkout.payment_intent_id,
  response_status: callback.response_status,
  tamper_signature: callback.tamper_signature,
})
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${product.name} · Integration playground`" description="Simulate an external system through the real OAuth and payment API endpoints." />
    <FlashMessage />

    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-200">
      Sandbox tool only. Client secrets and bearer tokens are kept in memory for this page and are never stored by the application.
      Base URL: <code>{{ baseUrl }}</code>
    </div>

    <div v-if="error" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/20 dark:text-red-300">{{ error }}</div>

    <div class="grid gap-6 xl:grid-cols-2">
      <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <h2 class="font-semibold text-gray-900 dark:text-white/90">1. OAuth Client Credentials</h2>
        <p class="mt-1 text-sm text-gray-500">This calls the real <code>/oauth/token</code> endpoint over HTTP.</p>
        <div class="mt-4 space-y-4">
          <select v-model="client.client_id" class="h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select an API client</option>
            <option v-for="item in clients" :key="item.id" :value="item.client_id" :disabled="item.status !== 'active'">{{ item.name }} · {{ item.status }}</option>
          </select>
          <input v-model="client.client_secret" type="password" autocomplete="off" placeholder="Client secret" class="h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="client.scope" placeholder="Scopes separated by spaces" class="h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <button :disabled="loading || !client.client_id || !client.client_secret" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50" @click="getToken">Request token</button>
          <p v-if="accessToken" class="text-sm text-green-700 dark:text-green-300">OAuth token received and held in page memory.</p>
        </div>
      </section>

      <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <h2 class="font-semibold text-gray-900 dark:text-white/90">2. Create Payment Intent</h2>
        <p class="mt-1 text-sm text-gray-500">This calls the real product API with the received bearer token.</p>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
          <input v-model="intent.source_subdomain" placeholder="Source subdomain" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="intent.external_reference" placeholder="External reference" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="intent.amount" placeholder="Amount e.g. 10.00" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <select v-model="intent.currency" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option v-for="currency in currencies" :key="currency.code" :value="currency.code">{{ currency.code }} · {{ currency.name }}</option></select>
          <input v-model="intent.description" placeholder="Description" class="h-11 rounded-lg border border-gray-300 px-4 md:col-span-2 dark:border-gray-700 dark:bg-gray-900">
        </div>
        <button :disabled="loading || !accessToken || !intent.source_subdomain" class="mt-4 h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50" @click="createIntent">Create intent</button>
      </section>

      <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3 xl:col-span-2">
        <h2 class="font-semibold text-gray-900 dark:text-white/90">3. Create Hosted Checkout</h2>
        <p class="mt-1 text-sm text-gray-500">This invokes the real checkout API and, when configured, returns the provider hosted-checkout URL.</p>
        <div class="mt-4 grid gap-4 md:grid-cols-4">
          <input v-model="checkout.payment_intent_id" placeholder="Payment intent public ID" class="h-11 rounded-lg border border-gray-300 px-4 md:col-span-2 dark:border-gray-700 dark:bg-gray-900">
          <select v-model="checkout.gateway" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option v-for="gateway in gateways" :key="gateway" :value="gateway">{{ gateway }}</option></select>
          <input v-model="checkout.payment_method" placeholder="Payment method" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="checkout.first_name" placeholder="First name" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="checkout.last_name" placeholder="Last name" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="checkout.email" type="email" placeholder="Email" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
          <input v-model="checkout.phone_number" placeholder="Phone" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        </div>
        <button :disabled="loading || !accessToken || !checkout.payment_intent_id" class="mt-4 h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50" @click="createCheckout">Create checkout</button>
      </section>

      <section class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 dark:border-gray-700 dark:bg-white/5 xl:col-span-2">
        <h2 class="font-semibold text-gray-900 dark:text-white/90">4. Simulate PayTabs callback</h2>
        <p class="mt-1 text-sm text-gray-500">Local test only. This sends a real signed HTTP callback to the PayTabs webhook route; it does not call PayTabs.</p>
        <div class="mt-4 flex flex-wrap items-center gap-4">
          <select v-model="callback.response_status" class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"><option value="A">Approved (A)</option><option value="D">Declined (D)</option></select>
          <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300"><input v-model="callback.tamper_signature" type="checkbox" class="rounded border-gray-300 text-brand-500"> Send invalid signature</label>
          <button :disabled="loading || !checkout.payment_intent_id" class="h-11 rounded-lg border border-brand-500 px-5 font-medium text-brand-600 disabled:opacity-50 dark:text-brand-300" @click="simulateCallback">Send callback to webhook</button>
        </div>
      </section>
    </div>

    <section v-if="lastResponse" class="mt-6 rounded-xl border border-gray-200 bg-gray-950 p-6 text-sm text-gray-100 dark:border-gray-800">
      <div class="mb-3 flex items-center justify-between"><h2 class="font-semibold">Last upstream response</h2><span class="rounded bg-white/10 px-2 py-1 text-xs">HTTP {{ lastResponse.upstream_status ?? 'n/a' }}</span></div>
      <pre class="max-h-96 overflow-auto whitespace-pre-wrap text-xs">{{ JSON.stringify(lastResponse.data, null, 2) }}</pre>
      <a v-if="lastResponse.data?.data?.checkout_url" :href="lastResponse.data.data.checkout_url" target="_blank" rel="noreferrer" class="mt-4 inline-block rounded bg-brand-500 px-4 py-2 font-medium text-white">Open checkout URL</a>
    </section>
  </AdminLayout>
</template>
