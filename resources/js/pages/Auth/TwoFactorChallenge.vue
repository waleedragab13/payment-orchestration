<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import AuthLayout from '@/components/layout/AuthLayout.vue'

const form = useForm({ code: '', recovery_code: '' })
const submit = () => form.post('/two-factor-challenge')
</script>

<template><AuthLayout><div class="flex w-full flex-1 flex-col justify-center lg:w-1/2"><div class="mx-auto w-full max-w-md"><h1 class="text-3xl font-semibold text-gray-900 dark:text-white/90">Two-factor authentication</h1><p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Enter your authenticator code or a recovery code.</p><form class="mt-8 space-y-5" @submit.prevent="submit"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Authentication code<input v-model="form.code" inputmode="numeric" autocomplete="one-time-code" class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label><label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Recovery code<input v-model="form.recovery_code" class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label><p v-if="form.errors.code || form.errors.recovery_code" class="text-xs text-red-600">{{ form.errors.code || form.errors.recovery_code }}</p><button :disabled="form.processing" class="h-11 w-full rounded-lg bg-brand-500 font-medium text-white">Continue</button></form></div></div></AuthLayout></template>
