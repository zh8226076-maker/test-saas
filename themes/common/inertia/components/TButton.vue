<template>
  <button
    :type="type"
    :class="buttonClasses"
    :disabled="disabled"
    class="flex items-center justify-center"
    @click="handleClick"
  >
    <svg
      v-if="loading"
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
      class="w-3 h-3 mr-1 text-white animate-spin"
    >
      <circle
        class="opacity-25"
        cx="12"
        cy="12"
        r="10"
        stroke="currentColor"
        stroke-width="4"
      ></circle>
      <path
        class="opacity-75"
        fill="currentColor"
        d="M4 12a8 8 0 018-8v8z"
      ></path>
    </svg>

    <slot />
  </button>
</template>

<script setup>
import Vue, { ref, computed, onMounted, onUnmounted } from 'vue'

// ------------------------------------------------
const props = defineProps({
  loading: Boolean,
  type: {
    type: String,
    default: 'button',
  },
  size: {
    type: String,
    default: 'small', // 'small', 'medium', 'large'
  },
  variant: {
    type: String,
    default: 'indigo', // 您可以根據需要添加更多變體
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  requiresConfirmation: {
    type: Boolean,
    default: false,
  },
  icon: {
    type: String,
    default: 'warning', // 可以是 'warning', 'error', 'success', 'info', 'question'
  },
  confirmTitle: String,
  confirmText: String,
})

// ------------------------------------------------
const emit = defineEmits({
  click: null,
})

const buttonClasses = computed(() => {
  let sizeClasses = ''
  if (props.size === 'small') {
    sizeClasses = 'px-2 py-1 text-xs'
  } else if (props.size === 'medium') {
    sizeClasses = 'px-3 py-2 text-sm'
  } else if (props.size === 'large') {
    sizeClasses = 'px-4 py-3 text-base'
  }

  let variantClasses = ''
  switch (props.variant) {
    case 'indigo':
      variantClasses = 'text-white bg-indigo-600 hover:bg-indigo-500 focus-visible:outline-indigo-600'
      break
    case 'red':
      variantClasses = 'text-white bg-red-600 hover:bg-red-500 focus-visible:outline-red-600'
      break
    case 'green':
      variantClasses = 'text-white bg-green-600 hover:bg-green-500 focus-visible:outline-green-600'
      break
    case 'yellow':
      variantClasses = 'text-white bg-yellow-500 hover:bg-yellow-400 focus-visible:outline-yellow-500'
      break
    case 'gray':
      variantClasses = 'text-white bg-gray-600 hover:bg-gray-500 focus-visible:outline-gray-600'
      break
    case 'blue':
      variantClasses = 'text-white bg-blue-600 hover:bg-blue-500 focus-visible:outline-blue-600'
      break
    case 'pink':
      variantClasses = 'text-white bg-pink-600 hover:bg-pink-500 focus-visible:outline-pink-600'
      break
    case 'purple':
      variantClasses = 'text-white bg-purple-600 hover:bg-purple-500 focus-visible:outline-purple-600'
      break
    case 'outline-red':
      variantClasses = 'border-[1px] border-red-500 text-red-500 hover:bg-red-500 hover:text-white focus-visible:outline-red-500'
      break
    case 'outline-green':
      variantClasses = 'border-[1px] border-green-500 text-green-500 hover:bg-green-500 hover:text-white focus-visible:outline-green-500'
      break
    case 'outline-blue':
      variantClasses = 'border-[1px] border-blue-500 text-blue-500 hover:bg-blue-500 hover:text-white focus-visible:outline-blue-500'
      break
    case 'outline-gray':
      variantClasses = 'border-[1px] border-gray-500 text-gray-500 hover:bg-gray-500 hover:text-white focus-visible:outline-gray-500'
      break
    case 'outline-yellow':
      variantClasses = 'border-[1px] border-yellow-500 text-yellow-500 hover:bg-yellow-500 hover:text-white focus-visible:outline-yellow-500'
      break
    default:
      variantClasses = 'bg-indigo-600 hover:bg-indigo-500 focus-visible:outline-indigo-600'
  }

  return `disabled:opacity-40 rounded-md ${sizeClasses} font-semibold shadow-sm ${variantClasses} focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2`
})

const handleClick = () => {
  if (!props.requiresConfirmation) {
    emit('click')

    return
  }

  Vue.swal.fire({
    title: props.confirmTitle || '確認操作',
    text: props.confirmText || '您確定要執行此操作嗎？',
    icon: props.icon || 'warning',
    showCancelButton: true,
    confirmButtonText: '確定',
    cancelButtonText: '取消',
  }).then(result => {
    if (result.isConfirmed) emit('click')
  })
}

</script>

<style>
</style>
