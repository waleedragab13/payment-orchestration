<script setup lang="ts">
import { router, Link, useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FlashMessage from '@/components/app/FlashMessage.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const props = defineProps<{
  user: { id: number; name: string; email: string }
  products: Array<{ id: number; name: string; code: string }>
  selectedProductId?: number
  roles: Array<{ id: number; name: string; guard_name: string; assigned: boolean }>
  permissions: Array<{ id: number; name: string; guard_name: string; assigned: boolean }>
}>()

const selectedProductId = ref(props.selectedProductId ?? '')
const roleForm = useForm({ product_id: selectedProductId.value, role_id: props.roles.find((role) => !role.assigned)?.id ?? '' })
const permissionForm = useForm({ product_id: selectedProductId.value, permission_id: props.permissions.find((permission) => !permission.assigned)?.id ?? '' })

watch(() => props.selectedProductId, (value) => {
  selectedProductId.value = value ?? ''
  roleForm.product_id = selectedProductId.value
  permissionForm.product_id = selectedProductId.value
  roleForm.role_id = props.roles.find((role) => !role.assigned)?.id ?? ''
  permissionForm.permission_id = props.permissions.find((permission) => !permission.assigned)?.id ?? ''
})

const changeProduct = () => {
  roleForm.product_id = selectedProductId.value
  permissionForm.product_id = selectedProductId.value
  router.get(`/admin/users/${props.user.id}/access`, { product_id: selectedProductId.value }, { preserveState: true })
}

const assignRole = () => roleForm.post(`/admin/users/${props.user.id}/access/roles`)
const assignPermission = () => permissionForm.post(`/admin/users/${props.user.id}/access/permissions`)

const revokeRole = (roleId: number) => {
  if (props.selectedProductId) router.delete(`/admin/users/${props.user.id}/access/roles/${props.selectedProductId}/${roleId}`)
}

const revokePermission = (permissionId: number) => {
  if (props.selectedProductId) router.delete(`/admin/users/${props.user.id}/access/permissions/${props.selectedProductId}/${permissionId}`)
}
</script>

<template>
  <AdminLayout>
    <PageHeader :title="`${user.name} · Access`" :description="`${user.email} · Product-scoped roles and permissions`" />
    <FlashMessage />

    <div v-if="!products.length">
      <EmptyState title="No active products" description="Create or activate a product before assigning roles and permissions." />
    </div>
    <template v-else>
      <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
        <label class="block max-w-xl text-sm font-medium text-gray-700 dark:text-gray-300">
          Product scope
          <select v-model="selectedProductId" class="mt-2 h-11 w-full rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900" @change="changeProduct">
            <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} ({{ product.code }})</option>
          </select>
        </label>
        <p class="mt-2 text-sm text-gray-500">The user must have active membership in this product before access can be assigned.</p>
      </section>

      <div v-if="selectedProductId" class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
          <h2 class="font-semibold text-gray-900 dark:text-white/90">Roles</h2>
          <form class="mt-4 flex flex-col gap-3 sm:flex-row" @submit.prevent="assignRole">
            <select v-model="roleForm.role_id" required class="h-11 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
              <option disabled value="">Select role</option>
              <option v-for="role in roles.filter((item) => !item.assigned)" :key="role.id" :value="role.id">{{ role.name }}</option>
            </select>
            <button :disabled="roleForm.processing || !roles.some((role) => !role.assigned)" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Assign role</button>
          </form>
          <p v-if="roleForm.errors.role_id || roleForm.errors.product_id" class="mt-2 text-sm text-red-600">{{ roleForm.errors.role_id || roleForm.errors.product_id }}</p>
          <div v-if="roles.some((role) => role.assigned)" class="mt-5 space-y-2">
            <div v-for="role in roles.filter((item) => item.assigned)" :key="role.id" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
              <span class="text-sm font-medium">{{ role.name }}</span>
              <button class="text-sm text-red-600" @click="revokeRole(role.id)">Remove</button>
            </div>
          </div>
          <p v-else class="mt-5 text-sm text-gray-500">No roles assigned in this product.</p>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
          <h2 class="font-semibold text-gray-900 dark:text-white/90">Direct permissions</h2>
          <form class="mt-4 flex flex-col gap-3 sm:flex-row" @submit.prevent="assignPermission">
            <select v-model="permissionForm.permission_id" required class="h-11 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
              <option disabled value="">Select permission</option>
              <option v-for="permission in permissions.filter((item) => !item.assigned)" :key="permission.id" :value="permission.id">{{ permission.name }}</option>
            </select>
            <button :disabled="permissionForm.processing || !permissions.some((permission) => !permission.assigned)" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Assign permission</button>
          </form>
          <p v-if="permissionForm.errors.permission_id || permissionForm.errors.product_id" class="mt-2 text-sm text-red-600">{{ permissionForm.errors.permission_id || permissionForm.errors.product_id }}</p>
          <div v-if="permissions.some((permission) => permission.assigned)" class="mt-5 space-y-2">
            <div v-for="permission in permissions.filter((item) => item.assigned)" :key="permission.id" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
              <span class="text-sm font-medium">{{ permission.name }}</span>
              <button class="text-sm text-red-600" @click="revokePermission(permission.id)">Remove</button>
            </div>
          </div>
          <p v-else class="mt-5 text-sm text-gray-500">No direct permissions assigned in this product.</p>
        </section>
      </div>
    </template>

    <Link href="/admin/users" class="mt-6 inline-flex text-sm text-brand-500">← Back to users</Link>
  </AdminLayout>
</template>
