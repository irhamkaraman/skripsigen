<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { X, CheckCircle, AlertCircle, XCircle, Info } from 'lucide-vue-next';

interface Props {
  type?: 'success' | 'error' | 'warning' | 'info';
  title?: string;
  message: string;
  duration?: number;
  show?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  type: 'info',
  duration: 3000, // Changed from 5000 to 3000 (3 seconds)
  show: false
});

const emit = defineEmits<{
  close: [];
}>();

const isVisible = ref(false);
const isAnimating = ref(false);
const isHovered = ref(false);
let autoCloseTimer: ReturnType<typeof setTimeout> | null = null;

const alertClasses = computed(() => {
  const baseClasses = 'fixed top-4 right-4 z-50 max-w-sm sm:max-w-md w-[calc(100vw-2rem)] sm:w-full bg-white dark:bg-black border rounded-lg shadow-lg transform transition-all duration-300 ease-in-out';

  const typeClasses = {
    success: 'border-green-200 dark:border-green-800',
    error: 'border-red-200 dark:border-red-800',
    warning: 'border-yellow-200 dark:border-yellow-800',
    info: 'border-blue-200 dark:border-blue-800'
  };

  const animationClasses = isVisible.value
    ? 'translate-y-0 opacity-100'
    : '-translate-y-full opacity-0';

  return `${baseClasses} ${typeClasses[props.type]} ${animationClasses}`;
});

const iconComponent = computed(() => {
  const icons = {
    success: CheckCircle,
    error: XCircle,
    warning: AlertCircle,
    info: Info
  };
  return icons[props.type];
});

const iconClasses = computed(() => {
  const classes = {
    success: 'text-green-500',
    error: 'text-red-500',
    warning: 'text-yellow-500',
    info: 'text-blue-500'
  };
  return `h-5 w-5 ${classes[props.type]}`;
});

const close = () => {
  if (autoCloseTimer) {
    clearTimeout(autoCloseTimer);
    autoCloseTimer = null;
  }
  isVisible.value = false;
  setTimeout(() => {
    emit('close');
  }, 300);
};

const startAutoCloseTimer = () => {
  if (props.duration > 0 && !autoCloseTimer) {
    autoCloseTimer = setTimeout(() => {
      if (!isHovered.value) {
        close();
      } else {
        // Restart timer when hover ends
        startAutoCloseTimer();
      }
    }, props.duration);
  }
};

const handleMouseEnter = () => {
  isHovered.value = true;
  if (autoCloseTimer) {
    clearTimeout(autoCloseTimer);
    autoCloseTimer = null;
  }
};

const handleMouseLeave = () => {
  isHovered.value = false;
  startAutoCloseTimer();
};

onMounted(() => {
  if (props.show) {
    // Small delay to ensure smooth animation
    setTimeout(() => {
      isVisible.value = true;
    }, 50);

    // Start auto close timer
    startAutoCloseTimer();
  }
});

// Watch for show prop changes
watch(() => props.show, (newValue) => {
  if (newValue) {
    setTimeout(() => {
      isVisible.value = true;
    }, 50);

    startAutoCloseTimer();
  } else {
    isVisible.value = false;
    if (autoCloseTimer) {
      clearTimeout(autoCloseTimer);
      autoCloseTimer = null;
    }
  }
});
</script>

<template>
  <Teleport to="body">
    <div
      v-if="show"
      :class="alertClasses"
      @mouseenter="handleMouseEnter"
      @mouseleave="handleMouseLeave"
    >
      <div class="p-3 sm:p-4">
        <div class="flex items-start">
          <div class="flex-shrink-0">
            <component :is="iconComponent" :class="iconClasses" />
          </div>
          <div class="ml-2 sm:ml-3 w-0 flex-1 min-w-0">
            <h3 v-if="title" class="text-sm font-medium text-gray-900 dark:text-white break-words">
              {{ title }}
            </h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 break-words" :class="{ 'mt-1': title }">
              {{ message }}
            </p>
          </div>
          <div class="ml-2 sm:ml-4 flex-shrink-0 flex">
            <button
              @click="close"
              class="inline-flex text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 rounded-md p-1"
            >
              <span class="sr-only">Close</span>
              <X class="h-4 w-4 sm:h-5 sm:w-5" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
