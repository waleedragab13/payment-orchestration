<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

type Gateway = {
  code: string
  name: string
  capabilities: string[]
  environments: string[]
  supported_currencies: string[]
  supported_regions: string[]
  webhook: boolean
  inquiry: boolean
  diagnostics: boolean
  account_count: number
  active_account_count: number
}

defineProps<{ gateways: Gateway[] }>()
const page = usePage<{ auth?: { user?: { can_manage_gateway_accounts?: boolean } } }>()
</script>

<template>
  <AdminLayout>
    <PageHeader title="Gateway catalog" description="Installed payment gateways and their Engaz merchant-account capabilities." :action-href="page.props.auth?.user?.can_manage_gateway_accounts ? '/admin/gateway-accounts' : undefined" :action-label="page.props.auth?.user?.can_manage_gateway_accounts ? 'Manage accounts' : undefined" />
    <FlashMessage />
    <div class="grid gap-5 md:grid-cols-2">
      <article v-for="gateway in gateways" :key="gateway.code" class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex items-start justify-between gap-3">
          <div><h2 class="text-lg font-semibold text-gray-900 dark:text-white/90">{{ gateway.name }}</h2><p class="mt-1 font-mono text-xs text-gray-500">{{ gateway.code }}</p></div>
          <span class="rounded-full bg-green-50 px-3 py-1 text-xs text-green-700 dark:bg-green-500/10 dark:text-green-300">Installed</span>
        </div>
        <p class="mt-4 text-sm text-gray-500">Capabilities: {{ gateway.capabilities.join(', ') || 'None declared' }}</p>
        <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
          <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5"><p class="text-xs text-gray-500">Accounts</p><p class="mt-1 font-semibold">{{ gateway.account_count }}</p></div>
          <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5"><p class="text-xs text-gray-500">Active</p><p class="mt-1 font-semibold">{{ gateway.active_account_count }}</p></div>
        </div>
        <div class="mt-5 flex flex-wrap gap-2 text-xs text-gray-500"><span>Environments: {{ gateway.environments.join(', ') }}</span><span v-if="gateway.inquiry">· Inquiry</span><span v-if="gateway.webhook">· Verified webhook</span><span v-if="gateway.diagnostics">· Diagnostics</span></div>
      </article>
    </div>
    <div v-if="!gateways.length" class="rounded-xl border border-dashed border-gray-300 p-8 text-sm text-gray-500">No gateway plugins are installed.</div>
  </AdminLayout>
</template>
