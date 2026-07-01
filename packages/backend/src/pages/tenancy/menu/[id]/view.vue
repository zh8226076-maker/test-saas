<template>
  <AppPage :record="record">
    <template #form="{ recordLocal }">
      <LineMenu
        v-if="recordLocal.platform === 'LINE'"
        view
        disabled
        :value="recordLocal"
        @input="record = $event"
      />

      <TelegramMenu
        v-else-if="recordLocal.platform === 'TELEGRAM'"
        view
        disabled
        :value="recordLocal"
        @input="record = $event"
      />

      <b-card
        v-else
        class="text-center"
      >
        <b-alert
          show
          variant="danger"
          class="mb-0"
        >
          <div class="alert-body">
            <feather-icon icon="AlertTriangleIcon" />
            當前平台尚未開放，請選擇其他平台。
          </div>
        </b-alert>
      </b-card>

    </template>
  </AppPage>
</template>

<script setup>
import Vue, { computed, ref, watch } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import LineMenu from './components/LineMenu.vue'
import TelegramMenu from './components/TelegramMenu.vue'
import AppDraggableResizable from './components/AppDraggableResizable.vue'
import AppFlatPickr from '@/components/app-flat-pickr/AppFlatPickr.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useMenuStore } from '../useMenuStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useMenuStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
store
  .fetchOne(route.params.id)
  .then(response => {
    const { data } = response.data

    record.value = data
  })
</script>

<route lang="yaml">
meta:
  navActiveLink: tenancy-menu
</route>
