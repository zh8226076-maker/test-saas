<template>
  <div class="w-screen min-h-screen-safe flex place-content-center bg-gray-100">
    <div
      id="main"
      class="relative min-w-min-screen min-w-80 max-w-lg w-full border-x border-grey-4 border-solid bg-gray-100"
    >
      <slot />
    </div>
  </div>
</template>

<script setup>
import Vue, { onMounted, watch } from 'vue'

//
const props = defineProps({
  appName: {
    type: String,
    default: () => import.meta.env.VITE_APP_NAME,
  },
  version: String,
  tenant: Object,
  flash: Object,
})

const showAlert = () => {
  if (props.flash.success) {
    Vue.swal.fire({
      icon: 'success',
      title: '成功',
      text: props.flash.success,
      timer: 3000,
      timerProgressBar: true,
      showConfirmButton: false,
    })
  }

  if (props.flash.error) {
    Vue.swal.fire({
      icon: 'error',
      title: '錯誤',
      text: props.flash.error,
      timer: 3000,
      timerProgressBar: true,
      showConfirmButton: false,
    })
  }
}

// 監聽頁面變更以顯示新的閃存訊息
watch(() => props.props, (newFlash, oldFlash) => {
  if (newFlash !== oldFlash) showAlert()
})

onMounted(() => {
  showAlert()
})
</script>
