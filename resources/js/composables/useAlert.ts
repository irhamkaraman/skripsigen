import { ref } from 'vue';

interface AlertItem {
  id: string;
  type: 'success' | 'error' | 'warning' | 'info';
  title?: string;
  message: string;
  duration?: number;
  show: boolean;
}

const alerts = ref<AlertItem[]>([]);

export const useAlert = () => {
  const showAlert = (options: Omit<AlertItem, 'id' | 'show'>) => {
    // Clear existing alerts to prevent stacking
    clearAll();

    const id = Date.now().toString() + Math.random().toString(36).substr(2, 9);
    const alert: AlertItem = {
      id,
      show: true,
      duration: 3000, // Changed from 5000 to 3000 (3 seconds)
      ...options
    };

    alerts.value.push(alert);

    // Timer auto-close sudah dihandle di Alert.vue component
    // Tidak perlu timer tambahan di sini untuk mencegah double timer

    return id;
  };

  const removeAlert = (id: string) => {
    const index = alerts.value.findIndex(alert => alert.id === id);
    if (index > -1) {
      alerts.value[index].show = false;
      setTimeout(() => {
        alerts.value.splice(index, 1);
      }, 300);
    }
  };

  const success = (message: string, title?: string, duration?: number) => {
    return showAlert({ type: 'success', message, title, duration });
  };

  const error = (message: string, title?: string, duration?: number) => {
    return showAlert({ type: 'error', message, title, duration });
  };

  const warning = (message: string, title?: string, duration?: number) => {
    return showAlert({ type: 'warning', message, title, duration });
  };

  const info = (message: string, title?: string, duration?: number) => {
    return showAlert({ type: 'info', message, title, duration });
  };

  const clearAll = () => {
    alerts.value.forEach(alert => {
      alert.show = false;
    });
    setTimeout(() => {
      alerts.value.splice(0);
    }, 4000);
  };

  return {
    alerts,
    showAlert,
    removeAlert,
    success,
    error,
    warning,
    info,
    clearAll
  };
};
