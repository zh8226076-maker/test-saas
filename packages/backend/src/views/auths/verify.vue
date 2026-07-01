<template>
  <div class="auth-wrapper auth-v1 px-2">
    <div class="auth-inner py-2">

      <!-- Login v1 -->
      <b-card class="mb-0">
        <b-link class="brand-logo">
          <vuexy-logo />

          <h2 class="brand-text text-primary ml-1">
            {{ app.appName }}
          </h2>
        </b-link>

        <b-card-title class="mb-1">
          歡迎使用 {{ app.appName }}! 👋
        </b-card-title>
        <b-card-text class="mb-2">
          請驗證您的帳戶，完成註冊流程。
        </b-card-text>

        <!-- form -->
        <b-form
          class="auth-login-form mt-2"
          @submit.prevent
        >
          <b-overlay
            :show="loading || Boolean(success)"
            rounded="sm"
          >
            <!-- username -->
            <b-form-group
              label-for="username"
              label="Username"
            >
              <b-form-input
                id="username"
                v-model="username"
                name="login-username"
                placeholder="用戶名"
                autofocus
              />
            </b-form-group>

            <!-- organization -->
            <b-form-group
              label-for="organization"
              label="organization"
            >
              <b-form-input
                id="organization"
                v-model="organization"
                name="login-organization"
                placeholder="公司或組織名稱"
              />
            </b-form-group>

            <!-- password -->
            <b-form-group>
              <div class="d-flex justify-content-between">
                <label for="password">Password</label>
              </div>
              <b-input-group class="input-group-merge">
                <b-form-input
                  id="password"
                  v-model="password"
                  :type="passwordFieldType"
                  class="form-control-merge"
                  name="login-password"
                  placeholder="登入密碼"
                  :disabled="loading || Boolean(success)"
                />

                <b-input-group-append is-text>
                  <feather-icon
                    class="cursor-pointer"
                    :icon="passwordToggleIcon"
                    @click="togglePasswordVisibility"
                  />
                </b-input-group-append>
              </b-input-group>
            </b-form-group>

            <!-- submit button -->
            <b-button
              variant="primary"
              type="submit"
              block
              :disabled="loading || Boolean(success)"
              @click="validationForm"
            >
              <b-spinner
                v-if="loading"
                small
              />
              驗證
            </b-button>
          </b-overlay>
        </b-form>

        <b-alert
          :show="Boolean(success) || Boolean(message)"
          :variant="success ? 'success' : 'danger'"
          class="mt-1"
        >
          <div class="alert-body">
            <span class="ml-25">{{ success || message || '發生錯誤' }}</span>
          </div>
        </b-alert>
      </b-card>
      <!-- /Login v1 -->
    </div>
  </div>
</template>

<script setup>
import {
  BButton, BForm, BFormInput, BFormGroup, BCard, BLink, BCardTitle, BCardText, BInputGroup, BInputGroupAppend, BFormCheckbox,
} from 'bootstrap-vue'
import Vue, { ref, computed } from 'vue'
import VuexyLogo from '@core/layouts/components/Logo.vue'
import useJwt from '@/auth/jwt/useJwt'
import ToastificationContent from '@core/components/toastification/ToastificationContent.vue'
import { $themeConfig } from '@themeConfig'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useAuthStore } from '@/stores/useAuthStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const authStore = useAuthStore()
const formStore = useFormStore()

const app = $themeConfig.app

const username = ref('')

const organization = ref('')

const password = ref('')

const passwordFieldType = ref('password')

const togglePasswordVisibility = () => passwordFieldType.value = passwordFieldType.value === 'password' ? 'text' : 'password'

const passwordToggleIcon = computed(() => (passwordFieldType.value === 'password' ? 'EyeIcon' : 'EyeOffIcon'))

const loading = ref(false)

const success = ref(null)

const message = ref(null)

const validationForm = () => {
  loading.value = true

  authStore
    .verifyUser({
      token: route.query?.token,
      username: username.value,
      organization: organization.value,
      password: password.value,
    })
    .then(response => {
      const { data, message } = response.data

      useJwt.setToken(data.access_token)

      localStorage.setItem('userData', JSON.stringify(data.user_data))

      router.replace('/')
        .then(() => {
          Vue.$toast({
            component: ToastificationContent,
            position: 'top-right',
            props: {
              title: `歡迎回來`,
              icon: 'CoffeeIcon',
              variant: 'success',
              text: message || `您已成功登錄 !`,
            },
          })
        })
    })
    .catch(error => message.value = error.response.data.message)
    .finally(() => loading.value = false)
}
</script>

<style lang="scss">
@import "@core/scss/vue/pages/page-auth.scss";
</style>

<route lang="yaml">
name: auth-login
meta:
  layout: full
</route>
