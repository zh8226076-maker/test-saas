<template>
  <AppPage
    :record="record"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <LinkedLine
        v-if="recordLocal.platform === 'LINE'"
        :value="recordLocal"
        @input="recordLocal = $event"
      />

      <LinkedFacebook
        v-else-if="recordLocal.platform === 'FACEBOOK'"
        :value="recordLocal"
        @input="recordLocal = $event"
      />

      <LinkedInstagram
        v-else-if="recordLocal.platform === 'INSTAGRAM'"
        :value="recordLocal"
        @input="recordLocal = $event"
      />

      <LinkedTelegram
        v-else-if="recordLocal.platform === 'TELEGRAM'"
        :value="recordLocal"
        @input="recordLocal = $event"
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
import Vue, { ref } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import LinkedLine from './components/LinkedLine.vue'
import LinkedFacebook from './components/LinkedFacebook.vue'
import LinkedInstagram from './components/LinkedInstagram.vue'
import LinkedTelegram from './components/LinkedTelegram.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useChannelStore } from '../useChannelStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useChannelStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
if (route.params.id === 'add') {
  formStore.install((params, headers) => store.addData(params, headers))

  record.value = {
    platform: route.query?.platform,
  }
} else {
  formStore.install((params, headers) => store.updateData(route.params.id, params, headers))

  store
    .fetchOne(route.params.id)
    .then(response => {
      const { data } = response.data

      record.value = response.data
    })
}

//
const submit = recordData => {
  formStore
    .submit(recordData)
    .then(response => {
      const { data } = response.data

      router.push({ name: route.meta.navActiveLink })
    })
}
</script>

<style>
</style>

<route lang="yaml">
meta:
  navActiveLink: tenancy-channel
</route>
