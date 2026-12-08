<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageHeader from '@/components/app/PageHeader.vue'
const props = defineProps<{ products: Array<{ id: number; name: string; code: string; status: string }>; activeProductId?: number | null }>()
const form = useForm({ product_id: props.activeProductId ?? props.products[0]?.id ?? '' })
const submit = () => form.post('/admin/context')
</script>
<template><AdminLayout><PageHeader title="Product context" description="Choose the product boundary for product-scoped administration." /><form class="max-w-xl rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3" @submit.prevent="submit"><label class="block text-sm font-medium">Product<select v-model="form.product_id" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 bg-white px-4 dark:border-gray-700 dark:bg-gray-900"><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} ({{ product.code }})</option></select></label><p v-if="!products.length" class="mt-3 text-sm text-gray-500">No accessible active products.</p><p v-if="Object.values(form.errors)[0]" class="mt-3 text-sm text-red-600">{{ Object.values(form.errors)[0] }}</p><div class="mt-5 flex gap-3"><button :disabled="form.processing || !products.length" class="h-11 rounded-lg bg-brand-500 px-5 font-medium text-white">Continue</button><Link href="/dashboard" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-5 text-sm dark:border-gray-700">Cancel</Link></div></form></AdminLayout></template>
