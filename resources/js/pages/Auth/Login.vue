<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import AuthLayout from '@/components/layout/AuthLayout.vue'

const form = useForm({ email: '', password: '', remember: false })
const submit = () => form.post('/login')
</script>

<template>
  <AuthLayout>
    <div class="flex w-full flex-1 flex-col justify-center lg:w-1/2">
      <div class="mx-auto w-full max-w-md">
        <div class="mb-8"><h1 class="text-3xl font-semibold text-gray-900 dark:text-white/90">Welcome back</h1><p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Sign in to Engaz Payment administration.</p></div>
        <form class="space-y-5" @submit.prevent="submit">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email<input v-model="form.email" type="email" autocomplete="email" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label>
          <p v-if="form.errors.email" class="-mt-3 text-xs text-red-600">{{ form.errors.email }}</p>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password<input v-model="form.password" type="password" autocomplete="current-password" required class="mt-2 h-11 w-full rounded-lg border border-gray-300 px-4 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></label>
          <p v-if="form.errors.password" class="-mt-3 text-xs text-red-600">{{ form.errors.password }}</p>
          <div class="flex items-center justify-between"><label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400"><input v-model="form.remember" type="checkbox" class="rounded border-gray-300 text-brand-500"> Remember me</label><Link href="/forgot-password" class="text-sm font-medium text-brand-500 hover:text-brand-600">Forgot password?</Link></div>
          <p v-if="Object.values(form.errors)[0]" class="text-sm text-red-600">{{ Object.values(form.errors)[0] }}</p>
          <button :disabled="form.processing" class="h-11 w-full rounded-lg bg-brand-500 font-medium text-white hover:bg-brand-600 disabled:opacity-50">{{ form.processing ? 'Signing in…' : 'Sign in' }}</button>
        </form>
      </div>
    </div>
  </AuthLayout>
</template>
