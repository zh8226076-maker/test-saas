<template>
  <AppPage :record="record">
    <template #form="{ recordLocal }">
      <b-card>
        <b-form-group
          label="Channel ID"
          label-for="id"
        >
          <b-form-input
            id="id"
            disabled
            v-model="recordLocal.id"
            placeholder="id"
          />
        </b-form-group>

        <b-form-group
          label="Channel Secret"
          label-for="secret"
        >
          <b-form-input
            id="secret"
            disabled
            v-model="recordLocal.secret"
            placeholder="secret"
          />
        </b-form-group>

        <b-form-group
          label="Channel Login ID"
          label-for="id"
        >
          <b-form-input
            id="id"
            disabled
            :value="recordLocal.login?.id"
          />
        </b-form-group>

        <b-form-group
          label="Channel Login Secret"
          label-for="secret"
        >
          <b-form-input
            id="secret"
            disabled
            :value="recordLocal.login?.secret"
          />
        </b-form-group>

        <b-form-group
          label="Liff Url"
          label-for="liff"
        >
          <b-input-group>
            <b-form-input
              id="liff"
              disabled
              :value="recordLocal.liff?.fullview"
            />
            <b-input-group-append
              v-if="recordLocal.liff?.fullview"
              is-text
            >
              <b-link
                :href="`https://liff.line.me/${recordLocal.liff.fullview}?liffId=${recordLocal.liff.fullview}`"
                target="_blank"
              >
                <feather-icon
                  icon="LinkIcon"
                  class="cursor-pointer"
                />
              </b-link>
            </b-input-group-append>
          </b-input-group>
        </b-form-group>
      </b-card>
    </template>
  </AppPage>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import AppSelect from '@/components/app-select/AppSelect.vue'
import AppCoolLightBox from '@/components/app-cool-light-box/AppCoolLightBox.vue'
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
store
  .fetchOne(route.params.id)
  .then(response => {
    record.value = response.data
  })

const goToUrl = liffId => window.open(`https://liff.line.me/${liffId}?liffId=${liffId}`, '_blank')
</script>

<style>
</style>

<route lang="yaml">
meta:
  navActiveLink: tenancy-channel
</route>
