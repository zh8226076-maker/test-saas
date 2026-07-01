<template>
  <div>
    <h2 class="mb-2">
      <span class="font-weight-bolder">綁定 Instagram</span>
    </h2>

    <b-card>
      <h4>1. 貼上 Page ID<span class="text-danger ml-25">*</span></h4>

      <b-form-group
        label="將「Page ID」的字串複製到這裡貼上。"
        label-for="page_id"
        :invalid-feedback="formStore.errors['page_id']"
        :state="formStore.invalid('page_id')"
      >
        <b-form-input
          id="page_id"
          v-model="value.page_id"
          :state="formStore.invalid('page_id')"
          :disabled="route.params.id !== 'add'"
          placeholder="在這裡貼上您的 Page ID"
          @change="formStore.validate(value, 'page_id')"
        />
      </b-form-group>

      <h4>2. 貼上 Page Access Token<span class="text-danger ml-25">*</span></h4>

      <b-form-group
        label="將「Page Access Token」的字串複製到這裡貼上。"
        label-for="page_access_token"
        :invalid-feedback="formStore.errors['page_access_token']"
        :state="formStore.invalid('page_access_token')"
      >
        <b-form-textarea
          id="page_access_token"
          v-model="value.page_access_token"
          :state="formStore.invalid('page_access_token')"
          placeholder="在這裡貼上您的 Page Access Token"
          rows="2"
          @change="formStore.validate(value, 'page_access_token')"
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
