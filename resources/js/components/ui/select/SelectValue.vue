<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { inject, computed } from 'vue'

const props = defineProps<{
  class?: HTMLAttributes['class']
  placeholder?: string
}>()

const selectContext = inject('selectContext') as any

const displayValue = computed(() => {
  return selectContext?.selectValue?.value || props.placeholder || ''
})
</script>

<template>
  <span
    data-slot="select-value"
    :class="cn('block truncate', props.class)"
  >
    {{ displayValue }}
  </span>
</template>