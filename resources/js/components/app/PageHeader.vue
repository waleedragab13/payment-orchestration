<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

defineProps<{ title: string; description?: string; actionHref?: string; actionLabel?: string }>()
</script>

<template>
  <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900 dark:text-white/90">{{ title }}</h1>
      <p v-if="description" class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ description }}</p>
    </div>
    <Link v-if="actionHref && actionLabel" :href="actionHref" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600">
      {{ actionLabel }}
    </Link>
  </div>
</template>
