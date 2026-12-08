<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'
const props = defineProps<{ product: { id: number; name: string; code: string; description?: string } }>()
const form = useForm({ name: props.product.name, code: props.product.code, description: props.product.description ?? '' })
const submit = () => form.put(`/admin/products/${props.product.id}`)
</script>
<template><AdminLayout><PageHeader title="Edit product" /><form class="max-w-2xl space-y-5 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit"><label class="block text-sm font-medium">Name<input v-model="form.name" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900"></label><label class="block text-sm font-medium">Code<input v-model="form.code" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 uppercase dark:border-gray-700 dark:bg-gray-900"></label><label class="block text-sm font-medium">Description<textarea v-model="form.description" rows="4" class="mt-2 w-full rounded-lg border border-gray-300 px-4 py-3 dark:border-gray-700 dark:bg-gray-900"></textarea></label><p v-if="Object.values(form.errors)[0]" class="text-sm text-red-600">{{ Object.values(form.errors)[0] }}</p><div class="flex gap-3"><button :disabled="form.processing" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white">Save</button><Link href="/admin/products" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-5 text-sm dark:border-gray-700">Cancel</Link></div></form></AdminLayout></template>
