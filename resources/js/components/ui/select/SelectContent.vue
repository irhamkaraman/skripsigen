<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { inject, onMounted, onUnmounted } from 'vue'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()

const selectContext = inject('selectContext') as any

const closeOnClickOutside = (event: MouseEvent) => {
  const target = event.target as Element
  if (!target.closest('[data-slot="select"]')) {
    selectContext.isOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', closeOnClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', closeOnClickOutside)
})
</script>

<template>
  <div
    v-if="selectContext?.isOpen?.value"
    data-slot="select-content"
    :class="cn(
      'bg-popover text-popover-foreground data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 relative z-50 max-h-96 min-w-[8rem] overflow-hidden rounded-md border shadow-md',
      'absolute top-full left-0 w-full mt-1',
      props.class,
    )"
  >
    <div class="p-1">
      <slot />
    </div>
  </div>
</template>