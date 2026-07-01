<template>
  <AppSidebar
    v-model="isHandlerSidebar"
    :record="record"
    @hidden="record = null"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-form-group
        label="角色名稱"
        label-for="display_name"
        :invalid-feedback="formStore.errors['display_name']"
        :state="formStore.invalid('display_name')"
        class="col-12"
      >
        <template #label>
          角色名稱
          <span class="text-danger">*</span>
        </template>

        <b-form-input
          id="display_name"
          v-model="recordLocal.display_name"
          placeholder="display_name"
          @change="formStore.validate(recordLocal, 'display_name')"
        />
      </b-form-group>

      <b-form-group
        label="角色參數"
        label-for="name"
        :invalid-feedback="formStore.errors['name']"
        :state="formStore.invalid('name')"
        class="col-12"
      >
        <template #label>
          角色參數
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
        label="描述"
        label-for="description"
        :invalid-feedback="formStore.errors['description']"
        :state="formStore.invalid('description')"
        class="col-12"
      >
        <b-form-input
          id="description"
          v-model="recordLocal.description"
          placeholder="description"
          @change="formStore.validate(recordLocal, 'description')"
        />
      </b-form-group>

      <b-form-group
        label="權限表"
        label-for="permissions"
        :invalid-feedback="formStore.errors['permissions']"
        :state="formStore.invalid('permissions')"
        class="col-12"
      >
        <PermissionList v-model="recordLocal.permissions" />
      </b-form-group>
    </template>
  </AppSidebar>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSidebar from '@/components/app-view/AppSidebar.vue'
import PermissionList from '@/pages/admins/components/PermissionList.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useRoleStore } from '../useRoleStore'

const emit = defineEmits({
  submit: null,
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useRoleStore()
const formStore = useFormStore()

// 資料定義
const isHandlerSidebar = ref(false)
const showLoading = ref(false)
const record = ref(null)

// 編輯觸發點擊
const handleClick = ctx => {
  isHandlerSidebar.value = true

  if (ctx) {
    formStore.install((params, headers) => store.updateData(ctx.id, params, headers))

    showLoading.value = true

    store
      .fetchOne(ctx.id)
      .then(response => {
        const { data } = response.data

        record.value = data
      })
      .finally(() => showLoading.value = false)
  } else {
    formStore.install((params, headers) => store.addData(params, headers))

    record.value = {
      permissions: [],
    }
  }
}

const submit = recordData => {
  showLoading.value = true

  formStore
    .submit(recordData)
    .then(response => {
      isHandlerSidebar.value = false

      emit('submit')
    })
    .finally(() => showLoading.value = false)
}

// 讓外部可以取得屬性, 預設不會暴露
defineExpose({
  handleClick,
})
</script>
