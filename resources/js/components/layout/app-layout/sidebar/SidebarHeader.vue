<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { SidebarHeader } from '@/components/ui/sidebar'
import { Button } from '@/components/ui/button'
import { useSidebar } from '@/composables/useSidebar'
import { XIcon } from '@/icons/layout'

interface AppSidebarHeaderProps {
  showContent: boolean
}

defineProps<AppSidebarHeaderProps>()

const { isMobile, setOpenMobile } = useSidebar()
</script>

<template>
  <SidebarHeader class="px-5 py-8">
    <div class="flex items-center justify-between gap-3">
      <Link href="/dashboard" class="min-w-0 flex-1">
        <template v-if="showContent">
          <img
            class="dark:hidden"
            :src="'/images/logo/logo.svg'"
            alt="Logo"
            width="150"
            height="40"
            :style="{ width: 'auto', height: 'auto' }"
          />
          <img
            class="hidden dark:block"
            :src="'/images/logo/logo-dark.svg'"
            alt="Logo"
            width="150"
            height="40"
            :style="{ width: 'auto', height: 'auto' }"
          />
        </template>
        <img
          v-else
          :src="'/images/logo/logo-icon.svg'"
          alt="Logo"
          width="32"
          height="32"
          :style="{ width: 'auto', height: 'auto' }"
        />
      </Link>
      <Button
        v-if="isMobile"
        variant="ghost"
        size="icon"
        aria-label="Close sidebar"
        class="shrink-0 text-gray-500 dark:text-gray-400"
        @click="setOpenMobile(false)"
      >
        <XIcon class="size-5" />
      </Button>
    </div>
  </SidebarHeader>
</template>
