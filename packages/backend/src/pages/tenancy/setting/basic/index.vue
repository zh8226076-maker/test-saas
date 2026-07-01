<template>
  <b-card v-if="record">
    <b-form-group
      label="組織名稱"
      label-for="name"
      :invalid-feedback="formStore.errors['name']"
      :state="formStore.invalid('name')"
    >
      <b-form-input
        v-model="record.name"
        class="col-12 col-sm-6"
        @change="formStore.validate(record, 'name')"
      />
    </b-form-group>

    <b-form-group
      label="組織封面"
      label-for="picture_url"
      :invalid-feedback="formStore.errors['picture_url']"
      :state="formStore.invalid('picture_url')"
    >
      <AppFileBase64
        v-model="record.picture_url"
        accept="image/*"
        upload-url="/api/backend/upload"
        upload-path="setting"
        placeholder="上傳封面"
        style="width: 150px; height: 150px;"
      />
    </b-form-group>

    <b-form-group
      label="組織登入代號"
      label-for="line_token"
      description="此代號用於團隊登入用"
      :invalid-feedback="formStore.errors['code']"
      :state="formStore.invalid('code')"
    >
      <b-input-group class="row col-12 col-sm-6">
        <b-input-group-prepend is-text>
          <input
            v-model="record.open_code"
            type="checkbox"
          >
        </b-input-group-prepend>
        <b-form-input
          v-model="record.code"
          :disabled="!Boolean(record.open_code)"
          @change="formStore.validate(record, 'code')"
        />
      </b-input-group>
    </b-form-group>

    <b-button
      variant="primary"
      class="float-right"
      @click="updateRecord(record)"
    >
      儲存
    </b-button>
  </b-card>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import AppFileBase64 from '@/components/app-file-base64/AppFileBase64.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useTenantSettingStore } from './useTenantSettingStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

const store = useTenantSettingStore()
const formStore = useFormStore()

// loading 動畫
const showLoading = ref(false)

const record = ref(null)

formStore.install((params, headers) => store.updateData(params, headers))

//
store
  .fetchList()
  .then(response => {
    record.value = response.data.data
  })

// 狀態
const updateRecord = recordData => {
  formStore
    .submit(recordData)
    .then(response => {
      Vue.swal.fire(`狀態修改成功`)
    })
}
</script>
