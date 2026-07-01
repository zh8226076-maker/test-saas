<template>
  <AppPage
    ref="refAppPage"
    :record="record"
    @submit="submit"
  >
    <template #submit-action="{ recordLocal }">
      <b-button
        variant="outline-primary"
        :disabled="formStore.processing"
        class="mr-1"
        @click="submit({ ...recordLocal, is_draft: true })"
      >
        <b-spinner
          v-if="formStore.processing"
          small
          class="mr-50"
        />
        <feather-icon
          icon="FileTextIcon"
          class="d-inline d-sm-none"
        />
        <span class="d-none d-sm-inline">儲存草稿</span>
      </b-button>
      <b-button
        v-if="record !== null"
        :variant="record?.id ? 'flat-primary' : 'primary'"
        :disabled="formStore.processing"
        :class="{ 'bg-light-success': record?.id }"
        @click="submit({ ...recordLocal })"
      >
        <b-spinner
          v-if="formStore.processing"
          small
          class="mr-50"
        />
        <feather-icon
          icon="SaveIcon"
          class="d-inline d-sm-none"
        />
        <span class="d-none d-sm-inline">{{ record?.id ? '保存' : '發布' }}</span>
      </b-button>
    </template>

    <template #form="{ recordLocal }">
      <LineMenu
        v-if="recordLocal.platform === 'LINE'"
        :value="recordLocal"
        @input="record = $event"
      />

      <TelegramMenu
        v-else-if="recordLocal.platform === 'TELEGRAM'"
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

// DOM Element (Ref)
const refAppPage = ref(null)

// 資料定義
const record = ref(null)

//
if (route.params.id === 'add') {
  formStore.install((params, headers) => store.addData(params, headers))

  record.value = {
    parent_id: route.query?.parent_id || null,
    platform: route.query?.platform,
    name: '未命名選單 #' + Math.random().toString(36).substring(2).substring(0, 3),
    type: 'normal',
  }
} else {
  formStore.install((params, headers) => store.updateData(route.params.id, params, headers))

  store
    .fetchOne(route.params.id)
    .then(response => {
      const { data } = response.data

      record.value = data
    })
}

//
const submit = recordData => {
  formStore
    .submit(recordData)
    .then(response => {
      router.push({ name: route.meta.navActiveLink })
    })
}
</script>

<route lang="yaml">
meta:
  navActiveLink: tenancy-menu
</route>
