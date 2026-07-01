<template>
  <div class="w-screen min-h-screen-safe flex place-content-center bg-gray-100">
    <div class="relative min-w-min-screen min-w-80 max-w-lg w-full border-x border-grey-4 border-solid bg-gray-100">
      <div class="pb-[4.5rem]">
        <slot />
      </div>

      <div style="height: 0px;">
        <div
          class="fixed left-0 w-screen flex"
          style="bottom: 0px;"
        >
          <div class="flex-1 bg-transparent z-[999]"></div>
          <div class="min-w-min-screen min-w-80 max-w-lg w-full">
            <div class="h-[4.5rem] w-full text-gray-400 bg-white border-t border-solid border-grey-4 flex items-stretch">
              <ILink
                v-if="$route().has('store.livechat.index')"
                :href="$route('store.livechat.index', $route().params)"
                class="relative flex flex-col justify-center items-center flex-1 text-gray-500 hover:text-gray-500 hover:no-underline"
              >
                <span
                  v-if="$route().current('store.livechat.index')"
                  class="absolute top-0 w-10 h-[3px] bg-gray-500 rounded-full"
                />
                <b-icon
                  icon="chat-text"
                  scale="1.5"
                />
                <small class="mt-1.5">訊息管理</small>
              </ILink>

              <ILink
                v-if="$route().has('store.dashboard')"
                :href="$route('store.dashboard', $route().params)"
                class="relative flex flex-col justify-center items-center flex-1 text-gray-500 hover:text-gray-500 hover:no-underline"
              >
                <span
                  v-if="$route().current('store.dashboard')"
                  class="absolute top-0 w-10 h-[3px] bg-gray-500 rounded-full"
                />
                <b-icon
                  icon="gear"
                  scale="1.5"
                />
                <small class="mt-1.5">會員資訊</small>
              </ILink>
            </div>
          </div>
          <div class="flex-1 bg-transparent z-[999]"></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import Vue, { onMounted, watch } from 'vue'
import { Link as ILink } from '@inertiajs/vue2'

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
