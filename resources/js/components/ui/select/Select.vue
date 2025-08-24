<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { useVModel } from '@vueuse/core'
import { provide, ref } from 'vue'

const props = defineProps<{
  defaultValue?: string
  modelValue?: string
  class?: HTMLAttributes['class']
  disabled?: boolean
}>()

const emits = defineEmits<{
  (e: 'update:modelValue', payload: string): void
}>()

const modelValue = useVModel(props, 'modelValue', emits, {
  passive: true,
  defaultValue: props.defaultValue,
})

const isOpen = ref(false)
const selectValue = ref('')

// Provide context for child components
provide('selectContext', {
  modelValue,
  isOpen,
  selectValue,
  disabled: props.disabled
})
</script>

<template>
  <div
    data-slot="select"
    :class="cn('relative', props.class)"
  >
    <slot />
  </div>
</template>