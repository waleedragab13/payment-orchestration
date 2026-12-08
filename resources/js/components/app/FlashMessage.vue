<script setup lang="ts">
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage<{ flash?: { status?: string; api_client_secret?: string } }>()
const status = computed(() => page.props.flash?.status)
const secret = computed(() => page.props.flash?.api_client_secret)
</script>

<template>
  <div v-if="status || secret" class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-900/50 dark:bg-green-950/30 dark:text-green-300">
    <p v-if="status">{{ status }}</p>
    <p v-if="secret" class="mt-2 break-all font-mono">One-time secret: {{ secret }}</p>
  </div>
</template>
