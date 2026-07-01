<template>
  <AppPage
    :record="record"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-card title="基本設定">
        <b-form-group
          label-for="name"
          :description="'顯示於快速插入的文字'"
          :invalid-feedback="formStore.errors['name']"
          :state="formStore.invalid('name')"
        >
          <template #label>
            模組名稱<span class="text-danger ml-25">*</span>
          </template>

          <b-form-input
            id="name"
            v-model="recordLocal.name"
            autofocus
            trim
            placeholder="name"
            class="col-12 col-md-6"
            @input="formStore.validate(recordLocal, 'name')"
          />
        </b-form-group>

        <b-form-group
          v-if="recordLocal.condition !== 'friend_welcome'"
          label="關鍵字"
          label-for="keywords"
          :invalid-feedback="formStore.errors['keywords']"
          :state="formStore.invalid('keywords')"
        >
          <template #label>
            關鍵字<span class="text-danger ml-25">*</span>
          </template>

          <b-form-tags
            v-model="recordLocal.keywords"
            input-id="keywords"
            placeholder="請輸入關鍵字"
            class="col-12 col-md-6"
            duplicate-tag-text="重複關鍵字"
            add-button-text="加"
            @input="formStore.validate(recordLocal, 'keywords')"
          />
        </b-form-group>

        <b-form-group
          label-for="condition"
          :invalid-feedback="formStore.errors['condition']"
          :state="formStore.invalid('condition')"
        >
          <template #label>
            觸發條件<span class="text-danger ml-25">*</span>
          </template>

          <b-form-radio-group
            id="condition"
            name="condition"
            v-model="recordLocal.condition"
            @input="formStore.validate(recordLocal, 'condition')"
          >
            <b-form-radio value="text_exactly_match">
              完全符合
              <feather-icon
                v-b-tooltip.hover.top="'則表示用戶輸入的內容必須完全與關鍵字相同，內容中不能有其他文字'"
                icon="HelpCircleIcon"
                size="16"
                class="text-muted cursor-pointer"
              />
            </b-form-radio>

            <b-form-radio value="text_contains">
              含任一關鍵字
              <feather-icon
                v-b-tooltip.hover.top="'表示用戶輸入內容含有所設定的任一關鍵字在內就符合觸發條件'"
                icon="HelpCircleIcon"
                size="16"
                class="text-muted cursor-pointer"
              />
            </b-form-radio>

            <b-form-radio value="text_contains_all">
              含所有關鍵字
              <feather-icon
                v-b-tooltip.hover.top="'表示用戶輸入內容含有所設定的全部關鍵字在內才符合觸發條件'"
                icon="HelpCircleIcon"
                size="16"
                class="text-muted cursor-pointer"
              />
            </b-form-radio>

            <b-form-radio value="friend_welcome">
              好友歡迎詞
              <feather-icon
                v-b-tooltip.hover.top="'表示用戶加入官方帳號才符合觸發條件'"
                icon="HelpCircleIcon"
                size="16"
                class="text-muted cursor-pointer"
              />
            </b-form-radio>
          </b-form-radio-group>
        </b-form-group>

        <!-- 標籤 -->
        <b-form-group
          label="標籤"
          label-for="tags"
        >
          <b-form-tags
            v-model="recordLocal.tags"
            input-id="tags"
            placeholder="請輸入標籤"
            class="col-12 col-md-6"
            duplicate-tag-text="重複標籤"
            add-button-text="加"
          />
        </b-form-group>

        <LineMessageModule
          v-model="recordLocal.event_messages"
          prefix-acl="autoreplies."
          :invalid-feedback="formStore.errors['event_messages']"
          :state="formStore.invalid('event_messages')"
          @input="formStore.validate(recordLocal, 'event_messages')"
        />
      </b-card>
    </template>
  </AppPage>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import LineMessageModule from '@/pages/tenancy/components/LineMessageModule.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useAutoReplyStore } from './useAutoReplyStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useAutoReplyStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
const randomString = (len, charSet) => {
  const charSetStr = charSet || 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'
  let parsingRandomString = ''
  // eslint-disable-next-line
  for (let i = 0; i < len; i++) {
    const randomPoz = Math.floor(Math.random() * charSetStr.length)
    parsingRandomString += charSetStr.substring(randomPoz, randomPoz + 1)
  }
  return parsingRandomString
}

//
if (route.params.id === 'add') {
  formStore.install((params, headers) => store.addData(params, headers))

  record.value = {
    name: `未命名自動對話 #${randomString(6).toUpperCase()}`,
    condition: 'text_exactly_match',
    event_messages: [],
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
  navActiveLink: tenancy-autoreply
</route>
