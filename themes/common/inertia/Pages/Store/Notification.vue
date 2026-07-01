<template>
  <div class="p-3 pb-[5.75rem] min-h-full flex flex-col">
    <div class="flex items-center text-sm mb-12">
      <b-icon
        icon="chevron-left"
        class="text-zinc-500 cursor-pointer mr-2"
        @click="useRouter.visit($route('store.dashboard', $route().params?.tenant))"
      />

      <h2 class="text-base/7 font-semibold text-gray-900">通知設定</h2>
    </div>

    <div class="flex items-center justify-between crea bg-white mb-2 px-3 py-2">
      <div class="flex items-center gap-x-4">
        <svg
          viewBox="0 0 6 6"
          aria-hidden="true"
          :class="{ 'fill-green-500': Boolean(auth.team_user?.meta_data?.line_notify_token), 'fill-orange-300': !Boolean(auth.team_user?.meta_data?.line_notify_token) }"
          class="h-2.5 w-2.5"
        >
          <circle
            r="3"
            cx="3"
            cy="3"
          ></circle>
        </svg>

        <p class="text-sm/6 font-semibold text-gray-900">Line Notify 通知</p>
      </div>

      <div class="shrink-0 sm:flex sm:flex-col sm:items-end">
        <TButton
          size="small"
          requires-confirmation
          :variant="Boolean(auth.team_user?.meta_data?.line_notify_token) ? 'pink' : 'indigo'"
          @click="onLineNotify(auth.team_user)"
        >
          {{ Boolean(auth.team_user?.meta_data?.line_notify_token) ? '註銷' : '連結' }}
        </TButton>
      </div>
    </div>

    <div class="flex items-center justify-between crea bg-white mb-2 px-3 py-2">
      <div class="flex items-center gap-x-4">
        <svg
          viewBox="0 0 6 6"
          aria-hidden="true"
          :class="{ 'fill-green-500': Boolean(auth.team_user?.meta_data?.fcm_token), 'fill-orange-300': !Boolean(auth.team_user?.meta_data?.fcm_token) }"
          class="h-2.5 w-2.5"
        >
          <circle
            r="3"
            cx="3"
            cy="3"
          ></circle>
        </svg>

        <p class="text-sm/6 font-semibold text-gray-900">App 通知</p>
      </div>
    </div>

    <div class="flex items-center justify-between crea bg-white mb-2 px-3 py-2">
      <div class="flex items-center gap-x-4">
        <svg
          viewBox="0 0 6 6"
          aria-hidden="true"
          :class="{ 'fill-green-500': Boolean(auth.team_user?.meta_data?.fcm_web_token), 'fill-orange-300': !Boolean(auth.team_user?.meta_data?.fcm_web_token) }"
          class="h-2.5 w-2.5"
        >
          <circle
            r="3"
            cx="3"
            cy="3"
          ></circle>
        </svg>

        <p class="text-sm/6 font-semibold text-gray-900">Web 通知</p>
      </div>

      <!-- <div class=" flex flex-col items-end"> -->
      <div class="flex items-center space-x-1">
        <!-- <TButton
          size="small"
          requires-confirmation
          :variant="Boolean(auth.team_user?.meta_data?.fcm_web_token) ? 'pink' : 'indigo'"
          @click="onRegister"
        >
          註冊
        </TButton> -->

        <!-- <button
          :disabled="true"
          class="flex items-center px-6 py-3 font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 disabled:opacity-50"
        >
          <svg
            v-if="true"
            class="w-5 h-5 mr-3 -ml-1 text-white animate-spin"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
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
          <span>{{ true ? '加载中...' : '提交' }}</span>
        </button> -->

        <TButton
          size="small"
          requires-confirmation
          :loading="isLoading"
          :disabled="isLoading"
          :variant="Boolean(auth.team_user?.meta_data?.fcm_web_token) ? 'pink' : 'indigo'"
          @click="onWebNotify(auth.team_user)"
        >
          {{ Boolean(auth.team_user?.meta_data?.fcm_web_token) ? '註銷' : '連結' }}
        </TButton>
      </div>
    </div>
  </div>
</template>

<script setup>
import Vue, { ref, computed, onMounted } from 'vue'
import { usePage, router as useRouter } from '@inertiajs/vue2'
import TSelect from '@inertia/components/TSelect.vue'
import TButton from '@inertia/components/TButton.vue'
import { initializeApp } from 'firebase/app'
import { getMessaging, getToken, onMessage } from 'firebase/messaging'

//
const props = defineProps({
  // Share Data
  auth: Object,
  tenant: Object,
  appName: {
    type: String,
    default: () => import.meta.env.VITE_APP_NAME,
  },
  version: String,
})

const isLoading = ref(false)

const isActive = ref(false)

const webFcmToken = ref(null)

// Page
const page = usePage()

// Firebase 配置
const config = {
  apiKey: "AIzaSyDIUlZ_qALJFrElFpDPCyG7I6G5L82JDtY",
  authDomain: "guidemee-80e0f.firebaseapp.com",
  projectId: "guidemee-80e0f",
  storageBucket: "guidemee-80e0f.firebasestorage.app",
  messagingSenderId: "690745867339",
  appId: "1:690745867339:web:2d23da7fdddeee7f0c61ce",
  measurementId: "G-05G83SXWL1"
}

const getPushSubscription = registration => {
  // 初始化 Firebase
  const app = initializeApp(config)

  // 初始化服務
  const messaging = getMessaging(app)

  // 獲得 FCM 令牌
  getToken(messaging, { vapidKey: import.meta.env.VITE_FIREBASE_VAPID_KEY, serviceWorkerRegistration: registration })
    .then(currentToken => {
      if (!currentToken) throw new Error('無法獲得 FCM 令牌')

      useRouter.visit(page.url, {
        method: 'post',
        data: {
          type: 'fcm_web',
          fcm_web_token: currentToken,
        },
        replace: false,
        onSuccess: page => {
          Vue.swal.fire({
            title: '通知已開啟',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false,
          })

          isLoading.value = false
        },
        onError: errors => {
          Vue.swal.fire({
            title: '開啟通知錯誤',
            icon: 'error',
          })

          isLoading.value = false
        },
      })
    })
    .catch(error => {
      Vue.swal.fire({
        title: '無法獲得 FCM 令牌',
        icon: 'error',
      })

      isLoading.value = false
    })
}

const onWebNotify = user => {
  if (!'serviceWorker' in navigator) {
    console.log('Service Worker 不支援。')
    return
  }

  // 載入中
  isLoading.value = true

  if (user.meta_data?.fcm_web_token) {
    navigator.serviceWorker.getRegistrations()
      .then((registrations) => {
        registrations.forEach(registration => {
          registration.unregister()
            .then((boolean) => {
              if (boolean) {
                console.log('註銷 Service Worker 成功。');
              } else {
                console.error('註銷 Service Worker 失敗。');
              }
            })
        })
      })
      .catch(error => {
        Vue.swal.fire({
          title: '註銷通知錯誤',
          icon: 'error',
        })
      })

    useRouter.visit(page.url, {
      method: 'delete',
      data: {
        type: 'fcm_web',
      },
      replace: false,
      onSuccess: page => {
        Vue.swal.fire({
          title: '通知已關閉',
          icon: 'success',
          timer: 2000,
          showConfirmButton: false,
        })
        isLoading.value = false
      },
      onError: errors => {
        Vue.swal.fire({
          title: '開啟通知錯誤',
          icon: 'error',
        })
        isLoading.value = false
      },
    })
  } else {
    // 通知權限
    Notification.requestPermission()
      .then(permission => {
        if (permission !== 'granted') throw new Error('未授予通知權限')

        return navigator.serviceWorker.register('/firebase-messaging-sw.js')
      })
      .then(registration => {
        setTimeout(() => {
          getPushSubscription(registration)
        }, 3500)
      })
      .catch(error => {
        Vue.swal.fire({
          title: '無法取得通知權限或 Token',
          icon: 'error',
        })

        isLoading.value = false
      })
  }
}

//
const onLineNotify = user => {
  const notificationToken = user?.meta_data?.line_notify_token

  if (notificationToken) {
    window.axios
      .delete(route('notify.revoke'), {
        params: {
          access_token: notificationToken,
          tenant: props.tenant.id,
          store: props.auth.team_user.id,
        }
      })
      .then(response => {
        Vue.swal.fire({
          title: '通知已關閉',
          icon: 'success',
          timer: 2000,
          showConfirmButton: false,
        })

        useRouter.reload({ replace: true })
      })
      .catch(error => {
        Vue.swal.fire({
          title: '關閉通知錯誤',
          icon: 'error',
        })
      })
  } else {
    const redirectUrl = route('notify.redirect', {
      tenant: props.tenant.id,
      redirect_url: window.location.href,
    })

    window.location = redirectUrl
  }
}
</script>

<style>
</style>
