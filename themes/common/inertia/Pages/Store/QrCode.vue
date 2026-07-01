<template>
  <div class="p-8 pb-[5.75rem] min-h-full flex flex-col">
    <div class="relative mx-auto w-fit">
      <div class="mx-auto mb-1 w-44 h-44 border-4 border-solid border-white rounded-full relative overflow-hidden flex justify-center items-center">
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

    <p class="text-2xl text-gray-700 font-semibold text-center mb-3">{{ auth?.team_user.display_name || auth?.team_user.name }}</p>

    <label class="block text-sm/6 font-medium text-gray-500 text-center">可以選擇不同的渠道建立行動條碼</label>

    <TSelect
      v-model="selectedChannel"
      :options="channels"
    >
      <!-- 選擇的選項 -->
      <template #selected-option="ctx">
        <img
          :src="line"
          class="h-5 w-5 flex-shrink-0 rounded-full"
        >
        <span class="ml-3 block truncate font-normal">{{ ctx.name }}</span>
      </template>

      <!-- 選項 -->
      <template #option="ctx">
        <img
          :src="line"
          class="h-5 w-5 flex-shrink-0 rounded-full"
        >
        <span class="ml-3 block truncate font-normal">{{ ctx.name }}</span>
      </template>
    </TSelect>

    <template v-if="activeChannel">
      <vue-qr
        ref="refVueQr"
        :size="180"
        :margin="0"
        :text="assignUrl"
        class="p-3 mx-auto"
      />

      <small class="text-center">掃描上方 QR Code 進行專員綁定</small>

      <hr class="my-3">

      <small class="text-center">或複製綁定連結</small>

      <div class="relative mt-2 rounded-md shadow-sm bg-white">
        <input
          :value="assignUrl"
          disabled
          class="block w-full rounded-md border-0 py-1.5 pl-3 pr-10 text-gray-700 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm/6"
        />
        <div class="absolute inset-y-0 right-0 flex items-center">
          <button
            @click="clipboardText(assignUrl)"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-700 focus:outline-none"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="h-5 w-5"
              viewBox="64 64 896 896"
              fill="currentColor"
            >
              <path d="M832 64H296c-4.4 0-8 3.6-8 8v56c0 4.4 3.6 8 8 8h496v688c0 4.4 3.6 8 8 8h56c4.4 0 8-3.6 8-8V96c0-17.7-14.3-32-32-32zM704 192H192c-17.7 0-32 14.3-32 32v530.7c0 8.5 3.4 16.6 9.4 22.6l173.3 173.3c2.2 2.2 4.7 4 7.4 5.5v1.9h4.2c3.5 1.3 7.2 2 11 2H704c17.7 0 32-14.3 32-32V224c0-17.7-14.3-32-32-32zM350 856.2L263.9 770H350v86.2zM664 888H414V746c0-22.1-17.9-40-40-40H232V264h432v624z" />
            </svg>
          </button>
        </div>
      </div>

      <div class="ml-auto mt-2">
        <button
          type="submit"
          class="disabled:opacity-30 rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
          @click="downloadQRCode"
        >
          下載QR Code
        </button>
      </div>
    </template>

    <p class="mt-auto text-xs text-gray-400 text-center flex flex-col">
      <span class="">Powered by {{ appName }}</span>
      <span class="select-none">{{ version }}</span>
    </p>
  </div>
</template>

<script setup>
import Vue, { ref, computed } from 'vue'
import TSelect from '@inertia/components/TSelect.vue'
import WithStoreFooter from '@inertia/Layout/WithStoreFooter.vue'
import line from '@inertia/assets/images/integration/line.png'
import VueQr from 'vue-qr'

//
const props = defineProps({
  channels: Array,
  // Share Data
  auth: Object,
  tenant: Object,
  appName: {
    type: String,
    default: () => import.meta.env.VITE_APP_NAME,
  },
  version: String,
})

// DOM Element (Ref)
const refVueQr = ref(null)

const selectedChannel = ref(props.channels[0]?.id)

const activeChannel = computed(() => props.channels.find(channel => channel.id === selectedChannel.value))

const assignUrl = computed(() => `https://line.me/R/oaMessage/${activeChannel.value?.meta_data?.basic_id}/?${encodeURIComponent(`請發送訊息完成指派: assignToAgent.${props.auth.team_user?.invitation_code}`)}`)

const clipboardText = text => {
  navigator.clipboard.writeText(text)
    .then(() => {
      Vue.swal.fire({
        title: '已複製到剪貼簿',
        icon: 'success',
        toast: true,
        position: 'top',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
      })
    })
    .catch(err => {
      Vue.swal.fire('複製失敗', err, 'error')
    })
}

const downloadQRCode = text => {
  const downloadLink = document.createElement("a");
  downloadLink.href = refVueQr.value.imgUrl;
  downloadLink.download = activeChannel.value.name + '.png';
  document.body.appendChild(downloadLink);
  downloadLink.click();
  document.body.removeChild(downloadLink);
}

defineOptions({ layout: WithStoreFooter })
</script>

<style>
</style>
