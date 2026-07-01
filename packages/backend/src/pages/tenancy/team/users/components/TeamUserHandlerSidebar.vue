<template>
  <AppSidebar
    v-model="isHandlerSidebar"
    :record="record"
    @hidden="record = null"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-form-group
        label-for="group_id"
        :invalid-feedback="formStore.errors['group_id']"
        :state="formStore.invalid('group_id')"
        class="col-12"
      >
        <template #label>
          群組別
        </template>

        <AppSelect
          input-id="group_id"
          v-model="recordLocal.group_id"
          placeholder="-- 請選擇 --"
          :http="{
            lazy: true,
            method: 'post',
            url: '/api/backend/team-groups/options',
            then: response => response.data.data,
          }"
          :getOptionLabel="option => option.name"
          :reduce="option => option.id"
          @input="formStore.validate(recordLocal, 'group_id')"
        />
      </b-form-group>

      <b-form-group
        label-for="name"
        :invalid-feedback="formStore.errors['name']"
        :state="formStore.invalid('name')"
        class="col-12"
      >
        <template #label>
          名稱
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
        label-for="email"
        :invalid-feedback="formStore.errors['email']"
        :state="formStore.invalid('email')"
        class="col-12"
      >
        <template #label>
          信箱
          <span class="text-danger">*</span>
        </template>

        <b-form-input
          id="email"
          v-model="recordLocal.email"
          :disabled="Boolean(recordLocal.id)"
          placeholder="email"
          @change="formStore.validate(recordLocal, 'email')"
        />
      </b-form-group>

      <b-form-group
        label-for="password"
        :invalid-feedback="formStore.errors['password']"
        :state="formStore.invalid('password')"
        class="col-12"
      >
        <template #label>
          密碼
          <span :class="[`text-danger`, {'d-none': recordLocal.id}]">*</span>
        </template>

        <b-form-input
          id="password"
          type="password"
          v-model="recordLocal.password"
          placeholder="password"
          @change="formStore.validate(recordLocal, 'password,password_confirmation')"
        />
      </b-form-group>

      <b-form-group
        label-for="password_confirmation"
        :invalid-feedback="formStore.errors['password_confirmation']"
        :state="formStore.invalid('password_confirmation')"
        class="col-12"
      >
        <template #label>
          確認密碼
          <span :class="[`text-danger`, {'d-none': recordLocal.id}]">*</span>
        </template>

        <b-form-input
          id="password_confirmation"
          type="password"
          v-model="recordLocal.password_confirmation"
          placeholder="password_confirmation"
          @change="formStore.validate(recordLocal, 'password,password_confirmation')"
        />
      </b-form-group>

      <b-form-group
        label-for="role"
        :invalid-feedback="formStore.errors['role']"
        :state="formStore.invalid('role')"
        class="col-12"
      >
        <template #label>
          權限種類
          <span class="text-danger">*</span>
        </template>

        <b-form-select
          id="role"
          v-model="recordLocal.role"
          :options="store.roles"
        />
      </b-form-group>
    </template>
  </AppSidebar>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSidebar from '@/components/app-view/AppSidebar.vue'
import AppSelect from '@/components/app-select/AppSelect.vue'
import AppPlatformIcon from '@/components/app-platform/AppPlatformIcon.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useTeamUserStore } from '../useTeamUserStore'

const emit = defineEmits({
  submit: null,
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useTeamUserStore()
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
      role: 'user',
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
