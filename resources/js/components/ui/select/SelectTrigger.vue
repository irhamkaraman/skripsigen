<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { inject, computed } from 'vue'
import { ChevronDown } from 'lucide-vue-next'

const props = defineProps<{
  class?: HTMLAttributes['class']
  placeholder?: string
}>()

const selectContext = inject('selectContext') as any

const displayValue = computed(() => {
  return selectContext?.selectValue?.value || props.placeholder || 'Select an option'
})

const toggleOpen = () => {
  if (!selectContext?.disabled) {
    selectContext.isOpen.value = !selectContext.isOpen.value
  }
}
</script>

<template>
  <button
    type="button"
    data-slot="select-trigger"
    :disabled="selectContext?.disabled"
    @click="toggleOpen"
    :class="cn(
      'placeholder:text-muted-foreground border-input bg-background ring-offset-background focus:ring-ring flex h-9 w-full items-center justify-between whitespace-nowrap rounded-md border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1',
      props.class,
    )"
  >
    <span>{{ displayValue }}</span>
    <ChevronDown class="h-4 w-4 opacity-50" />
  </button>
</template>