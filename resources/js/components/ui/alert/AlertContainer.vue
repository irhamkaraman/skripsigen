<script setup lang="ts">
import { useAlert } from '@/composables/useAlert';
import Alert from './Alert.vue';

const { alerts, removeAlert } = useAlert();

const handleClose = (id: string) => {
  removeAlert(id);
};
</script>

<template>
  <div class="fixed top-4 right-4 z-50 space-y-2 max-w-sm sm:max-w-md w-[calc(100vw-2rem)] sm:w-full">
    <Alert
      v-for="alert in alerts"
      :key="alert.id"
      :type="alert.type"
      :title="alert.title"
      :message="alert.message"
      :duration="alert.duration || 3000"
      :show="alert.show"
      @close="handleClose(alert.id)"
    />
  </div>
</template>
