<template>
  <AppSidebar
    v-model="isHandlerSidebar"
    :loading="showLoading"
    :record="record"
    @hidden="record = null"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-form-group
        label="上層部門"
        label-for="parent_id"
        :invalid-feedback="formStore.errors['parent_id']"
        :state="formStore.invalid('parent_id')"
        class="col-12"
      >
        <AppSelect
          input-id="parent_id"
          v-model="recordLocal.parent_id"
          disabled
          :clearable="false"
          :http="{
            lazy: true,
            method: 'post',
            url: '/api/backend/team-groups/options',
            then: response => response.data.data,
          }"
          :getOptionLabel="option => option.name"
          :reduce="option => option.id"
          @input="formStore.validate(recordLocal, 'parent_id')"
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
    </template>
  </AppSidebar>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSelect from '@/components/app-select/AppSelect.vue'
import AppSidebar from '@/components/app-view/AppSidebar.vue'
import AppPlatformIcon from '@/components/app-platform/AppPlatformIcon.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useTeamGroupStore } from '../useTeamGroupStore'

const emit = defineEmits({
  submit: null,
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useTeamGroupStore()
const formStore = useFormStore()

// 資料定義
const isHandlerSidebar = ref(false)
const showLoading = ref(false)
const record = ref(null)

// 編輯觸發點擊
const handleClick = ctx => {
  isHandlerSidebar.value = true

  if (ctx?.id) {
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
      parent_id: ctx?.parent_id,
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
