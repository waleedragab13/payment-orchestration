<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import AuthLayout from '@/components/layout/AuthLayout.vue'

const page = usePage<{ flash?: { status?: string } }>()
const resend = () => router.post('/email/verification-notification')
</script>

<template><AuthLayout><div class="flex w-full flex-1 flex-col justify-center lg:w-1/2"><div class="mx-auto w-full max-w-md text-center"><h1 class="text-3xl font-semibold text-gray-900 dark:text-white/90">Verify your email</h1><p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Check your inbox and follow the verification link to continue.</p><button class="mt-8 h-11 rounded-lg bg-brand-500 px-6 font-medium text-white" @click="resend">Resend email</button><p v-if="page.props.flash?.status" class="mt-4 text-sm text-green-600">{{ page.props.flash.status }}</p></div></div></AuthLayout></template>
