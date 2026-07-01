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
          輸入您的電子郵件，我們將發送驗證碼至您的信箱。
        </b-card-text>

        <!-- form -->
        <b-form
          class="auth-login-form mt-2"
          @submit.prevent
        >
          <!-- email -->
          <b-form-group
            label-for="email"
            label="Email"
          >
            <b-form-input
              id="email"
              v-model="userEmail"
              name="login-email"
              placeholder="john@example.com"
              autofocus
              :disabled="loading || Boolean(success)"
            />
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
            發送驗證碼
          </b-button>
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

        <b-card-text class="text-center mt-2">
          <span>Already have an account? </span>
          <b-link :to="{ name:'auth-login' }">
            <span>Sign in instead</span>
          </b-link>
        </b-card-text>

        <!-- <div
          v-if="env.VITE_FACEBOOK_CLIENT_ID"
          class="divider my-2"
        >
          <div class="divider-text">
            or
          </div>
        </div>

        <b-button
          v-if="env.VITE_FACEBOOK_CLIENT_ID"
          block
          variant="transparent"
          style="background-color: #1877f2; !important; color: #fff; !important;"
          :disabled="loading || Boolean(success)"
          @click="facebookLogin"
        >
          <b-spinner
            v-if="loading"
            small
          />
          使用 Facebook 帳號繼續
        </b-button> -->
      </b-card>
      <!-- /Login v1 -->
    </div>
  </div>
</template>

<script setup>
import Vue, { ref, computed, onMounted } from 'vue'
import VuexyLogo from '@core/layouts/components/Logo.vue'
import useJwt from '@/auth/jwt/useJwt'
import ToastificationContent from '@core/components/toastification/ToastificationContent.vue'
import { $themeConfig } from '@themeConfig'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useAuthStore } from '@/stores/useAuthStore'
import facebook from '@/libs/facebook.js'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const authStore = useAuthStore()
const formStore = useFormStore()

const app = $themeConfig.app

const env = import.meta.env

const loading = ref(false)

const success = ref(null)

const message = ref(null)

const userEmail = ref('')

const validationForm = () => {
  loading.value = true

  authStore
    .sendVerification({
      email: userEmail.value,
    })
    .then(response => success.value = response.data.message)
    .catch(error => message.value = error.response.data.message)
    .finally(() => loading.value = false)
}

const facebookLogin = () => {
  loading.value = true

  facebook.init().then(() => {
    FB.login((response) => {
      if (response.authResponse) {
        const authResponse = response.authResponse;
        FB.api('/me', { fields: 'name,email' }, function (response) {
          authStore
            .sendVerification({
              email: response.email,
              social_platform: 'facebook',
              access_token: authResponse.accessToken,
              signed_request: authResponse.signedRequest,
            })
            .then(response => {
              success.value = response.data.message

              router.replace({ name: 'auth-verify', query: { token: response.data.data } })
            })
            .catch(error => message.value = error.response.data.message)
            .finally(() => loading.value = false)
        })
      } else {
        loading.value = false
        console.log('Facebook Login Failed')
      }
    }, { scope: 'email,public_profile,read_insights' })
  })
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
