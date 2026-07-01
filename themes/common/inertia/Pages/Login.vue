<template>
  <div class="min-h-full pb-15 flex flex-col">
    <div class="pt-[4.5rem] px-8 pb-8 flex-1 flex flex-col">
      <div class="mx-auto mb-6 w-[6.75rem] h-[6.75rem] border-4 border-solid border-white rounded-full relative overflow-hidden flex justify-center items-center">
        <div style="padding-top: 100%;"></div>
        <div class="w-full h-full absolute flex justify-center items-center">
          <b-avatar
            :src="''"
            icon="geo-alt-fill"
            size="100"
            class="w-full h-full object-cover object-center"
          />
        </div>
      </div>
      <h2 class="text-3xl text-gray-700 text-center font-semibold">{{ appName }}</h2>
      <div class="mt-4 text-sm text-gray-500 text-center">
        <p class="mt-1 first:mt-0">Powered by {{ appName }}</p>
      </div>

      <!-- <div id="content">
        <div
          id="bottom-button"
          class="d-flex flex-column vh-100 justify-content-end align-items-center"
        >
          <h1>恭喜您完成註冊!</h1>
          <button
            class="btn btn-danger"
          >
            關閉
          </button>
        </div>
      </div> -->

      <form @submit.prevent="onSubmit">
        <b-form-group
          :invalid-feedback="form.errors?.code"
          :state="!Boolean(form.errors?.code)"
        >
          <template #label>
            <span class="text-gray-500">商家代號</span>
          </template>

          <b-form-input
            v-model="form.code"
            :disabled="form.processing"
            @change="form.clearErrors('code')"
          />
        </b-form-group>

        <b-form-group
          :invalid-feedback="form.errors?.email"
          :state="!Boolean(form.errors?.email)"
        >
          <template #label>
            <span class="text-gray-500">信箱</span>
          </template>

          <b-form-input
            type="email"
            v-model="form.email"
            :disabled="form.processing"
            @change="form.clearErrors('email')"
          />
        </b-form-group>

        <b-form-group
          :invalid-feedback="form.errors?.password"
          :state="!Boolean(form.errors?.password)"
        >
          <template #label>
            <span class="text-gray-500">密碼</span>
          </template>

          <b-form-input
            type="password"
            v-model="form.password"
            :disabled="form.processing"
            @change="form.clearErrors('password')"
          />
        </b-form-group>

        <b-alert
          :show="Boolean($page.props.flash?.error)"
          variant="warning"
        >
          <div class="d-flex flex-column">
            <span>{{ $page.props.flash.error }}</span>
            <b-button
              variant="primary"
              size="sm"
              class="mt-3 "
              @click="reoladPage"
            >
              重新整理
            </b-button>
          </div>
        </b-alert>

        <button
          type="submit"
          class="w-full mt-6 leading-[3rem] text-base rounded-full text-white font-bold bg-d bg-gray-600 active:opacity-80 disabled:opacity-30 flex justify-center items-center"
          :disabled="form.processing"
        >
          登入
        </button>
      </form>

      <p
        v-if="env.VITE_TERM_URL && env.VITE_PRIVACY_URL"
        class="mt-4 mb-6 text-gray-500 text-sm text-center"
      >
        <span>送出後即表示同意</span>
        <a
          :href="env.VITE_TERM_URL"
          target="_blank"
          class="text-yellow-600 hover:text-yellow-600"
        >
          服務條款
        </a>
        <span>與</span>
        <a
          :href="env.VITE_PRIVACY_URL"
          target="_blank"
          class="text-yellow-600 hover:text-yellow-600"
        >
          隱私權政策
        </a>
      </p>

      <p class="mt-auto text-xs text-gray-400 text-center flex flex-col">
        <span class="">Powered by {{ appName }}</span>
        <span class="select-none">{{ version }}</span>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { usePage, useForm, router as useRouter } from '@inertiajs/vue2'
import Blank from '@inertia/Layout/Blank.vue'

//
const props = defineProps({
  code: String,
  // Share Data
  appName: {
    type: String,
    default: () => import.meta.env.VITE_APP_NAME,
  },
  version: String,
})

const env = import.meta.env

const page = usePage()

const form = useForm({
  code: props?.code,
  email: null,
  password: null,
})

const onSubmit = () => {
  form.post(page.url, {
    preserveState: true,
    onSuccess: page => {
      const { flash, auth } = page.props
    },
    onError: errors => {
      console.error(errors);
    },
  })
}

const reoladPage = () => window.location.reload()

defineOptions({ layout: Blank })
</script>

<style>
</style>
