<script setup lang="ts">
import { computed, ref } from 'vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'

type Permission = { id: number; name: string; guard_name: string; module: string; description: string; roles: Array<{ id: number; name: string; product_id: number | null }> }
type ReservedPermission = { name: string; module: string; description: string; reserved?: boolean }

const props = defineProps<{ permissions: Permission[]; reserved: ReservedPermission[] }>()
const search = ref('')
const activeModule = ref('All')
const modules = computed(() => ['All', ...new Set(props.permissions.map((permission) => permission.module))])
const filteredPermissions = computed(() => props.permissions.filter((permission) => {
  const query = search.value.toLowerCase()
  return (activeModule.value === 'All' || permission.module === activeModule.value)
    && (!query || `${permission.name} ${permission.description}`.toLowerCase().includes(query))
}))
</script>

<template>
  <AdminLayout>
    <PageHeader title="Permission catalog" description="System-defined permissions grouped by module. Permission names are version-controlled and cannot be created from the UI." />

    <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
      <div class="grid gap-4 md:grid-cols-[1fr_220px]">
        <input v-model="search" placeholder="Search permissions..." class="h-11 rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <select v-model="activeModule" class="h-11 rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900">
          <option v-for="module in modules" :key="module" :value="module">{{ module }}</option>
        </select>
      </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
      <div class="overflow-x-auto">
        <table class="w-full min-w-220 text-left text-sm">
          <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/5">
            <tr><th class="px-6 py-4">Permission</th><th class="px-6 py-4">Module</th><th class="px-6 py-4">Description</th><th class="px-6 py-4">Used by roles</th></tr>
          </thead>
          <tbody>
            <tr v-for="permission in filteredPermissions" :key="permission.id" class="border-b border-gray-100 last:border-0 dark:border-gray-800">
              <td class="px-6 py-4 font-medium text-gray-900 dark:text-white/90">{{ permission.name }}</td>
              <td class="px-6 py-4"><span class="rounded-full bg-brand-50 px-2 py-1 text-xs text-brand-600 dark:bg-brand-500/10 dark:text-brand-300">{{ permission.module }}</span></td>
              <td class="px-6 py-4 text-gray-500">{{ permission.description }}</td>
              <td class="px-6 py-4 text-gray-500">{{ permission.roles.length ? permission.roles.map((role) => role.name).join(', ') : 'Not assigned' }}</td>
            </tr>
            <tr v-if="!filteredPermissions.length"><td colspan="4" class="px-6 py-10 text-center text-gray-500">No permissions match the current filters.</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="reserved.length" class="mt-6 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-5 dark:border-gray-700 dark:bg-white/3">
      <h2 class="font-semibold text-gray-900 dark:text-white/90">Reserved for future modules</h2>
      <p class="mt-1 text-sm text-gray-500">These names are documented but not seeded or assignable until their workflows are implemented.</p>
      <div class="mt-4 flex flex-wrap gap-2"><span v-for="permission in reserved" :key="permission.name" class="rounded-full border border-gray-300 px-3 py-1 text-xs text-gray-500 dark:border-gray-700">{{ permission.name }}</span></div>
    </section>
  </AdminLayout>
</template>
