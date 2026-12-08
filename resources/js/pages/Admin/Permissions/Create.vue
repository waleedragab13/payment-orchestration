<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'

const form = useForm({ name: '' })
const submit = () => form.post('/admin/permissions')
</script>

<template>
  <AdminLayout>
    <PageHeader title="Create permission" description="Add a global permission definition." />
    <form class="max-w-2xl space-y-5 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit">
      <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
        Permission name
        <input v-model="form.name" required maxlength="125" placeholder="products.view" class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900">
        <span v-if="form.errors.name" class="mt-1 block text-sm text-red-600">{{ form.errors.name }}</span>
      </label>
      <div class="flex gap-3">
        <button :disabled="form.processing" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white disabled:opacity-50">Create permission</button>
        <Link href="/admin/permissions" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-5 text-sm dark:border-gray-700">Cancel</Link>
      </div>
    </form>
  </AdminLayout>
</template>
