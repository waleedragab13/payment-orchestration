<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

defineProps<{ title: string; description: string; actionHref?: string; actionLabel?: string }>()
</script>

<template>
  <div class="rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-gray-700">
    <p class="font-medium text-gray-800 dark:text-white/90">{{ title }}</p>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ description }}</p>
    <Link
      v-if="actionHref && actionLabel"
      :href="actionHref"
      class="mt-5 inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600"
    >
      {{ actionLabel }}
    </Link>
  </div>
</template>
