<template>
  <div class="p-8 pt-15 pb-[5.75rem] min-h-full flex flex-col">
    <div class="relative mx-auto w-fit">
      <div class="mx-auto mb-1 w-40 h-40 border-4 border-solid border-white rounded-full relative overflow-hidden flex justify-center items-center">
        <div style="padding-top: 100%;"></div>
        <div class="w-full h-full absolute flex justify-center items-center">
          <b-avatar
            :src="auth.team_user?.picture_url || auth.team_user?.picture_base64 || ''"
            icon="person-fill"
            size="100%"
            class="w-full h-full object-cover object-center"
          />
        </div>
      </div>
    </div>

    <p class="text-2xl text-gray-600 font-semibold text-center">{{ auth?.team_user.display_name || auth?.team_user.name }}</p>
    <p class="text-md text-gray-400/50 text-center">
      <!-- <b-avatar
        size="12"
        :src="auth.channel?.platform === 'LINE' && line || auth.channel?.platform === 'TELEGRAM' && telegram || null"
        variant="transparent"
        class="mr-50"
      />
      <small class="text-truncate">{{ auth.channel?.name || 'N/A' }}</small> -->
    </p>

    <div class="my-6 rounded overflow-hidden text-gray-500 font-semibold">
      <ILink
        v-if="$route().has('store.livechat.index')"
        :href="$route('store.livechat.index', $route().params)"
      >
        <div class="py-2 px-4 w-full bg-white flex items-center">
          <div class="flex-1 mr-1 flex items-center">
            <b-icon
              icon="chat-left-text"
              class="mr-2"
            />
            聊天訊息
          </div>
          <div class="w-5 h-9 flex justify-center items-center font-black">
            <b-icon
              icon="chevron-right"
              class="text-grey-3"
            />
          </div>
        </div>
      </ILink>

      <ILink
        v-if="$route().has('store.qrcode')"
        :href="$route('store.qrcode', $route().params)"
      >
        <div class="py-2 px-4 w-full bg-white flex items-center">
          <div class="flex-1 mr-1 flex items-center">
            <b-icon
              icon="upc-scan"
              class="mr-2"
            />
            QRCode
          </div>
          <div class="w-5 h-9 flex justify-center items-center font-black">
            <b-icon
              icon="chevron-right"
              class="text-grey-3"
            />
          </div>
        </div>
      </ILink>

      <ILink
        v-if="$route().has('store.profile.create')"
        :href="$route('store.profile.create', $route().params)"
      >
        <div class="py-2 px-4 w-full bg-white flex items-center">
          <div class="flex-1 mr-1 flex items-center">
            <svg
              aria-hidden="true"
              focusable="false"
              data-prefix="far"
              data-icon="user-pen"
              class="w-4 h-4 mr-2"
              role="img"
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 640 512"
              data-sentry-element="FontAwesomeIcon"
              data-sentry-source-file="index.tsx"
            >
              <path
                fill="currentColor"
                d="M224 208a80 80 0 1 0 0-160 80 80 0 1 0 0 160zM224 0a128 128 0 1 1 0 256A128 128 0 1 1 224 0zM49.3 464l277.2 0-5.1 20.2c-2.3 9.4-1.8 19 1.4 27.8L29.7 512C13.3 512 0 498.7 0 482.3C0 383.8 79.8 304 178.3 304l45.7 0 45.7 0c48.1 0 91.8 19.1 123.9 50.1L359.6 388c-23.4-22.3-55.1-36-89.9-36l-91.4 0c-65.7 0-120.1 48.7-129 112zM613.8 235.7l14.4 14.4c15.6 15.6 15.6 40.9 0 56.6l-29.4 29.4-71-71 29.4-29.4c15.6-15.6 40.9-15.6 56.6 0zM375.9 417L505.1 287.8l71 71L446.9 487.9c-4.1 4.1-9.2 7-14.9 8.4l-60.1 15c-5.5 1.4-11.2-.2-15.2-4.2s-5.6-9.7-4.2-15.2l15-60.1c1.4-5.6 4.3-10.8 8.4-14.9z"
              ></path>
            </svg>
            個人資料
          </div>
          <div class="w-5 h-9 flex justify-center items-center font-black">
            <b-icon
              icon="chevron-right"
              class="text-grey-3"
            />
          </div>
        </div>
      </ILink>

      <ILink
        v-if="$route().has('store.notification')"
        :href="$route('store.notification', $route().params)"
      >
        <div class="py-2 px-4 w-full bg-white flex items-center">
          <div class="flex-1 mr-1 flex items-center">
            <b-icon
              icon="bell"
              class="mr-2"
            />
            通知設定
          </div>
          <div class="w-5 h-9 flex justify-center items-center font-black">
            <b-icon
              icon="chevron-right"
              class="text-grey-3"
            />
          </div>
        </div>
      </ILink>
    </div>

    <p class="mt-auto text-xs text-gray-400 text-center flex flex-col">
      <span class="">Powered by {{ appName }}</span>
      <span class="select-none">{{ version }}</span>
    </p>
  </div>
</template>

<script setup>
import { Link as ILink } from '@inertiajs/vue2'
import WithStoreFooter from '@inertia/Layout/WithStoreFooter.vue'
import line from '@inertia/assets/images/integration/line.png'
import facebook from '@inertia/assets/images/integration/facebook.png'
import instagram from '@inertia/assets/images/integration/instagram.svg'
import telegram from '@inertia/assets/images/integration/telegram.png'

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

defineOptions({ layout: WithStoreFooter })
</script>

<style>
</style>
