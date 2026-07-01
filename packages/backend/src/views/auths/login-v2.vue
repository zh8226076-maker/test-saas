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
          請登入您的帳戶，開啟新的體驗。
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
              :disabled="showLoading"
              name="login-email"
              placeholder="john@example.com"
              autofocus
            />
          </b-form-group>

          <!-- password -->
          <b-form-group>
            <div class="d-flex justify-content-between">
              <label for="password">Password</label>
              <!-- <b-link :to="{name:'auth-forgot-password-v1'}">
                <small>Forgot Password?</small>
              </b-link> -->
            </div>
            <b-input-group class="input-group-merge">
              <b-form-input
                id="password"
                v-model="password"
                :type="passwordFieldType"
                :disabled="showLoading"
                class="form-control-merge"
                name="login-password"
                placeholder="Password"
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

          <!-- checkbox -->
          <b-form-group>
            <b-form-checkbox
              id="remember-me"
              v-model="status"
              name="checkbox-1"
            >
              Remember Me
            </b-form-checkbox>
          </b-form-group>

          <!-- submit button -->
          <b-button
            variant="primary"
            type="submit"
            block
            :disabled="showLoading"
            @click="validationForm"
          >
            <b-spinner
              v-if="showLoading"
              small
            />
            Sign in
          </b-button>
        </b-form>

        <b-card-text class="text-center mt-2">
          <span>New on our platform? </span>
          <b-link :to="{ name:'auth-register' }">
            <span>Create an account</span>
          </b-link>
        </b-card-text>

        <!-- <div class="divider my-2">
          <div class="divider-text">
            or
          </div>
        </div> -->

        <!-- social button -->
        <!-- <div class="auth-footer-btn d-flex justify-content-center">
          <b-button
            href="javascript:void(0)"
            variant="facebook"
          >
            <feather-icon icon="FacebookIcon" />
          </b-button>
          <b-button
            href="javascript:void(0)"
            variant="twitter"
          >
            <feather-icon icon="TwitterIcon" />
          </b-button>
          <b-button
            href="javascript:void(0)"
            variant="google"
          >
            <feather-icon icon="MailIcon" />
          </b-button>
          <b-button
            href="javascript:void(0)"
            variant="github"
          >
            <feather-icon icon="GithubIcon" />
          </b-button>
        </div> -->
      </b-card>
      <!-- /Login v1 -->
    </div>
  </div>
</template>

<script setup>
import {
  BButton, BForm, BFormInput, BFormGroup, BCard, BLink, BCardTitle, BCardText, BInputGroup, BInputGroupAppend, BFormCheckbox,
} from 'bootstrap-vue'
import Vue, { ref, computed, onMounted } from 'vue'
import VuexyLogo from '@core/layouts/components/Logo.vue'
import useJwt from '@/auth/jwt/useJwt'
import ToastificationContent from '@core/components/toastification/ToastificationContent.vue'
import { $themeConfig } from '@themeConfig'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useAuthStore } from '@/stores/useAuthStore'
import { backendHistoryBase } from '@/libs/publicUrl'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const authStore = useAuthStore()
const formStore = useFormStore()

const app = $themeConfig.app

const showLoading = ref(false)

const userEmail = ref('')

const password = ref('')

const status = ref('')

const passwordFieldType = ref('password')

const togglePasswordVisibility = () => passwordFieldType.value = passwordFieldType.value === 'password' ? 'text' : 'password'

const passwordToggleIcon = computed(() => (passwordFieldType.value === 'password' ? 'EyeIcon' : 'EyeOffIcon'))

const validationForm = () => {
  showLoading.value = true

  authStore
    .loginUser({
      email: userEmail.value,
      password: password.value,
      status: status.value,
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
    .catch(error => {
      Vue.$toast({
        component: ToastificationContent,
        position: 'top-right',
        props: {
          title: `登入失敗`,
          icon: 'XIcon',
          variant: 'danger',
          text: error.response.data.message,
        },
      })
    })
    .finally(() => showLoading.value = false)
}

onMounted(() => {
  const url = new URL(location.href);

  const accessToken = url.searchParams.get('access_token')

  const redirectUrl = url.searchParams.get('redirect_url')

  if (accessToken) {
    showLoading.value = true

    localStorage.setItem('accessToken', accessToken)

    authStore
      .fetchUser()
      .then(response => {
        const { data } = response.data

        if (!data) return

        localStorage.setItem('userData', JSON.stringify(data.user))

        // redirect_url 可能已包含 /backend 或是完整網址；避免與 Router base 重複導致 404
        let dest = redirectUrl || '/'
        try {
          if (typeof dest === 'string' && dest.startsWith('http')) {
            const u = new URL(dest)
            dest = `${u.pathname}${u.search}${u.hash}`
          }
        } catch {}
        const base = backendHistoryBase() // e.g. /backend
        if (typeof dest === 'string' && base && dest.startsWith(`${base}/`)) {
          dest = dest.slice(base.length) || '/'
        }

        router.replace(dest)
      })
      .finally(() => showLoading.value = false)
  }
})
</script>

<style lang="scss">
@import "@core/scss/vue/pages/page-auth.scss";
</style>

<route lang="yaml">
name: auth-login
meta:
  layout: full
</route>
