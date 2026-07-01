<template>
  <b-card v-if="record">
    <b-form-group
      label="Open ECommerce"
      label-for="open_ecommerce"
      :invalid-feedback="formStore.errors['open_ecommerce']"
      :state="formStore.invalid('open_ecommerce')"
    >
      <b-form-checkbox
        v-model="record.open_ecommerce"
        switch
        value="1"
        unchecked-value="0"
        class="custom-control-primary"
      />
    </b-form-group>

    <b-form-group
      label="Tenant Domain"
      label-for="tenant_domain"
      :invalid-feedback="formStore.errors['tenant_domain']"
      :state="formStore.invalid('tenant_domain')"
    >
      <b-form-input
        v-model="record.tenant_domain"
        class="col-12 col-sm-6"
        @change="formStore.validate(record, 'tenant_domain')"
      />
    </b-form-group>

    <b-form-group
      label="Tenant Id"
      label-for="tenant_id"
      :invalid-feedback="formStore.errors['tenant_id']"
      :state="formStore.invalid('tenant_id')"
    >
      <b-form-input
        v-model="record.tenant_id"
        class="col-12 col-sm-6"
        @change="formStore.validate(record, 'tenant_id')"
      />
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
import { useConnectionSettingStore } from './useConnectionSettingStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

const store = useConnectionSettingStore()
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

<route lang="yaml">
meta:
  navActiveLink: tenancy-setting-basic
</route>

