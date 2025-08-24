<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { inject } from 'vue'
import { Check } from 'lucide-vue-next'

const props = defineProps<{
  value: string
  class?: HTMLAttributes['class']
  disabled?: boolean
}>()

const selectContext = inject('selectContext') as any

const selectItem = () => {
  if (!props.disabled) {
    selectContext.modelValue.value = props.value
    selectContext.selectValue.value = props.value
    selectContext.isOpen.value = false
  }
}

const isSelected = () => {
  return selectContext?.modelValue?.value === props.value
}
</script>

<template>
  <div
    data-slot="select-item"
    :data-disabled="disabled ? '' : undefined"
    @click="selectItem"
    :class="cn(
      'focus:bg-accent focus:text-accent-foreground relative flex w-full cursor-default select-none items-center rounded-sm py-1.5 pl-2 pr-8 text-sm outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50',
      'hover:bg-accent hover:text-accent-foreground',
      isSelected() && 'bg-accent text-accent-foreground',
      props.class,
    )"
  >
    <span class="absolute right-2 flex h-3.5 w-3.5 items-center justify-center">
      <Check v-if="isSelected()" class="h-4 w-4" />
    </span>
    <slot />
  </div>
</template>