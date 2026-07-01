<template>
  <div>
    <h2 class="mb-2">
      <span class="font-weight-bolder">綁定 Telegram</span>
    </h2>

    <b-card>
      <h4>貼上 Access Token<span class="text-danger ml-25">*</span></h4>

      <b-form-group
        label="將「Access Token」的字串複製到這裡貼上。"
        label-for="access_token"
        :invalid-feedback="formStore.errors['access_token']"
        :state="formStore.invalid('access_token')"
      >
        <b-form-textarea
          id="access_token"
          v-model="value.access_token"
          :state="formStore.invalid('access_token')"
          placeholder="在這裡貼上您的 Access Token"
          rows="2"
          @change="formStore.validate(value, 'access_token')"
        />
      </b-form-group>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'

// ------------------------------------------------
const props = defineProps({
  value: {
    type: Object,
    default: () => ({}),
  },
})

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const formStore = useFormStore()
</script>

<style>
</style>
