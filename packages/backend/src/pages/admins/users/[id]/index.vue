<template>
  <AppPage
    :record="record"
    @submit="submit"
  >
    <template #form="{ recordLocal }">
      <b-card>
        <b-row>
          <b-form-group
            label-for="name"
            :invalid-feedback="formStore.errors['name']"
            :state="formStore.invalid('name')"
            class="col-12 col-sm-6"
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
            class="col-12 col-sm-6"
          >
            <template #label>
              信箱
              <span class="text-danger">*</span>
            </template>

            <b-form-input
              id="email"
              v-model="recordLocal.email"
              placeholder="email"
              @change="formStore.validate(recordLocal, 'email')"
            />
          </b-form-group>

          <b-form-group
            label-for="password"
            :invalid-feedback="formStore.errors['password']"
            :state="formStore.invalid('password')"
            class="col-12 col-sm-6"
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
            class="col-12 col-sm-6"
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
        </b-row>
      </b-card>
    </template>
  </AppPage>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useUserStore } from '../useUserStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useUserStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
if (route.params.id === 'add') {
  formStore.install((params, headers) => store.addData(params, headers))

  record.value = {}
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
  navActiveLink: admins-users
</route>
