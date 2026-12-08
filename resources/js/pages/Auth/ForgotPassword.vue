<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import AuthLayout from '@/components/layout/AuthLayout.vue'

const form = useForm({ email: '' })
const submit = () => form.post('/forgot-password')
</script>

<template><AuthLayout><div class="flex w-full flex-1 flex-col justify-center lg:w-1/2"><div class="mx-auto w-full max-w-md"><h1 class="text-3xl font-semibold text-gray-900 dark:text-white/90">Reset your password</h1><p class="mt-2 text-sm text-gray-500 dark:text-gray-400">We will send a reset link to your email.</p><form class="mt-8 space-y-5" @submit.prevent="submit"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email<input v-model="form.email" type="email" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label><p v-if="form.errors.email" class="text-xs text-red-600">{{ form.errors.email }}</p><button :disabled="form.processing" class="h-11 w-full rounded-lg bg-brand-500 font-medium text-white disabled:opacity-50">Send reset link</button></form><Link href="/login" class="mt-6 block text-center text-sm font-medium text-brand-500">Back to sign in</Link></div></div></AuthLayout></template>
