<template>
  <AppPage
    :record="record"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-card>
        <b-form-group
          label="擁有者"
          label-for="owner_by"
          :invalid-feedback="formStore.errors['owner_by']"
          :state="formStore.invalid('owner_by')"
        >
          <AppSelect
            input-id="owner_by"
            v-model="recordLocal.owner_by"
            placeholder="-- 請選擇擁有者 --"
            :http="{
              lazy: true,
              method: 'post',
              url: '/api/backend/users/options',
              then: response => response.data.data,
            }"
            :getOptionLabel="option => `${option.name} - ${option.email}`"
            :reduce="option => option.id"
            @input="formStore.validate(recordLocal, 'owner_by')"
          />
        </b-form-group>

        <b-form-group
          label="租戶編號"
          label-for="id"
          :invalid-feedback="formStore.errors['id']"
          :state="formStore.invalid('id')"
        >
          <template #label>
            租戶編號
            <small class="text-muted">(若無特殊需求，請勿填寫)</small>
          </template>

          <b-form-input
            id="id"
            v-model="recordLocal.id"
            placeholder="id"
            :disabled="route.params.id !== 'add'"
            @change="formStore.validate(recordLocal, 'id')"
          />
        </b-form-group>

        <b-form-group
          label-for="name"
          :invalid-feedback="formStore.errors['name']"
          :state="formStore.invalid('name')"
        >
          <template #label>
            租戶名稱
            <span class="text-danger">*</span>
          </template>

          <b-form-input
            id="name"
            v-model="recordLocal.name"
            placeholder="name"
            @change="formStore.validate(recordLocal, 'name')"
          />
        </b-form-group>

        <b-form-group
          label="到期日"
          label-for="expiry_date"
          :invalid-feedback="formStore.errors['expiry_date']"
          :state="formStore.invalid('expiry_date')"
        >
          <AppFlatPickr
            v-model="recordLocal.expiry_date"
            type="datetime"
            :config="{ defaultHour: 0, defaultMinute: 0, altFormat: 'Y-m-d H:i', altInput: true, dateFormat: 'Z' }"
            @input="formStore.validate(recordLocal, 'expiry_date')"
          />
          <div
            v-if="!recordLocal.expiry_date"
            class="text-success"
          >
            <small>永久有效</small>
          </div>

          <div
            v-else-if="moment(recordLocal.expiry_date).isBefore(moment())"
            class="text-danger"
          >
            <small>此項目已過期</small>
          </div>

          <small
            v-else
            class="text-warning"
          >
            剩餘租期: {{ moment(recordLocal.expiry_date).fromNow() }}
          </small>
        </b-form-group>

        <b-form-group
          label="角色"
          label-for="roles"
          :invalid-feedback="formStore.errors['roles']"
          :state="formStore.invalid('roles')"
        >
          <AppSelect
            input-id="roles"
            v-model="recordLocal.roles"
            placeholder="-- 請選擇角色 --"
            :http="{
              lazy: true,
              method: 'post',
              url: '/api/backend/roles/options',
              then: response => response.data.data,
            }"
            :getOptionLabel="option => option.name"
            :reduce="option => option.name"
            :multiple="true"
            @input="formStore.validate(recordLocal, 'roles')"
          />
        </b-form-group>

        <b-form-group
          label="權限表"
          label-for="permissions"
          :invalid-feedback="formStore.errors['permissions']"
          :state="formStore.invalid('permissions')"
        >
          <template #label>
            權限表
            <small class="text-muted">(需要額外權限時，下方權限表可進行設定)</small>
          </template>

          <PermissionList v-model="recordLocal.permissions" />
        </b-form-group>
      </b-card>
    </template>
  </AppPage>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import AppSelect from '@/components/app-select/AppSelect.vue'
import AppFlatPickr from '@/components/app-flat-pickr/AppFlatPickr.vue'
import PermissionList from '@/pages/admins/components/PermissionList.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useTenantStore } from './useTenantStore'
import moment from 'moment'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useTenantStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
if (route.params.id === 'add') {
  formStore.install((params, headers) => store.addData(params, headers))

  record.value = {
    roles: [],
    permissions: [],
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
    .then(response => router.push({ name: route.meta.navActiveLink }))
}
</script>

<style>
</style>

<route lang="yaml">
meta:
  navActiveLink: admins-tenants
</route>
