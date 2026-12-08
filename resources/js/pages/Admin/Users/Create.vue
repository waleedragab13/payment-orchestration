<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import { computed, watch } from 'vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'

type Product = { id: number; name: string; code: string }
type Role = { id: number; product_id: number; name: string }
type Permission = { id: number; name: string }

const props = defineProps<{
  products: Product[]
  roles: Record<string, Role[]>
  permissions: Permission[]
  canCreatePlatformAdmin: boolean
}>()

const form = useForm<{
  name: string
  email: string
  password: string
  password_confirmation: string
  access_type: 'product_admin' | 'platform_admin' | 'security_admin' | 'operations_admin' | 'custom_role' | 'super_admin'
  product_id: number | ''
  role_id: number | ''
  permission_ids: number[]
}>({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  access_type: 'product_admin',
  product_id: props.products[0]?.id ?? '',
  role_id: '',
  permission_ids: [],
})

const availableRoles = computed(() => form.product_id ? props.roles[String(form.product_id)] ?? [] : [])

watch(() => form.product_id, () => {
  form.role_id = ''
  form.permission_ids = []
})

watch(() => form.access_type, (value) => {
  if (['super_admin', 'platform_admin', 'security_admin', 'operations_admin'].includes(value)) {
    form.product_id = ''
    form.role_id = ''
    form.permission_ids = []
  } else if (!form.product_id) {
    form.product_id = props.products[0]?.id ?? ''
  }
})

const submit = () => form.post('/admin/users')
</script>

<template>
  <AdminLayout>
    <PageHeader title="Create user" description="Create the account and define its first product access in one step." />

    <form class="max-w-3xl space-y-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit">
      <div class="grid gap-5 md:grid-cols-2">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Name
          <input v-model="form.name" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        </label>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Email
          <input v-model="form.email" type="email" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        </label>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Password
          <input v-model="form.password" type="password" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        </label>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
          Confirm password
          <input v-model="form.password_confirmation" type="password" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        </label>
      </div>

      <div class="border-t border-gray-200 pt-6 dark:border-gray-800">
        <h2 class="font-semibold text-gray-900 dark:text-white/90">Initial access</h2>
        <p class="mt-1 text-sm text-gray-500">Choose what the user can do immediately after creation.</p>

        <label class="mt-4 block text-sm font-medium text-gray-700 dark:text-gray-300">
          Access level
          <select v-model="form.access_type" class="mt-2 h-11 w-full rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
            <option value="product_admin">Product Admin</option>
            <option value="custom_role">Custom product role</option>
            <option v-if="canCreatePlatformAdmin" value="platform_admin">Admin — all products</option>
            <option v-if="canCreatePlatformAdmin" value="security_admin">Security Admin — all products</option>
            <option v-if="canCreatePlatformAdmin" value="operations_admin">Operations Admin — all products</option>
            <option v-if="canCreatePlatformAdmin" value="super_admin">Super Admin</option>
          </select>
        </label>

        <div v-if="['super_admin', 'platform_admin', 'security_admin', 'operations_admin'].includes(form.access_type)" class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-200">
          <span v-if="form.access_type === 'super_admin'">Super Admin has unrestricted platform access.</span>
          <span v-else-if="form.access_type === 'platform_admin'">Platform Admin can manage configured product administration, but cannot create or modify Super Admin accounts.</span>
          <span v-else-if="form.access_type === 'security_admin'">Security Admin can manage security-related catalog permissions across active products.</span>
          <span v-else>Operations Admin receives only the currently implemented operations permissions; future payment workflows remain unavailable.</span>
        </div>

        <template v-else>
          <label class="mt-4 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Product
            <select v-model="form.product_id" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
              <option disabled value="">Select product</option>
              <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} ({{ product.code }})</option>
            </select>
          </label>

          <label v-if="form.access_type === 'custom_role'" class="mt-4 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Role
            <select v-model="form.role_id" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
              <option disabled value="">Select role</option>
              <option v-for="role in availableRoles" :key="role.id" :value="role.id">{{ role.name }}</option>
            </select>
            <span v-if="!availableRoles.length" class="mt-2 block text-xs text-gray-500">Create a product role before selecting Custom product role.</span>
          </label>

          <fieldset class="mt-5">
            <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Direct permissions (optional)</legend>
            <div v-if="permissions.length" class="mt-3 grid gap-3 sm:grid-cols-2">
              <label v-for="permission in permissions" :key="permission.id" class="flex items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-700">
                <input v-model="form.permission_ids" type="checkbox" :value="permission.id" class="h-4 w-4 rounded border-gray-300 text-brand-500">
                <span>{{ permission.name }}</span>
              </label>
            </div>
            <p v-else class="mt-2 text-sm text-gray-500">No permissions have been created yet.</p>
          </fieldset>
        </template>
      </div>

      <p v-if="Object.values(form.errors)[0]" class="text-sm text-red-600">{{ Object.values(form.errors)[0] }}</p>
      <div class="flex flex-wrap gap-3">
        <button :disabled="form.processing || (!['super_admin', 'platform_admin', 'security_admin', 'operations_admin'].includes(form.access_type) && !products.length)" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Create user</button>
        <Link href="/admin/users" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-5 text-sm dark:border-gray-700">Cancel</Link>
      </div>
    </form>
  </AdminLayout>
</template>
