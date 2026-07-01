<template>
  <div>
    <!-- 影片訊息 -->
    <b-form-group
      label="影片訊息"
      label-for="image"
      class="m-0"
    >
      <video
        v-if="value"
        x-webkit-airplay="allow"
        webkit-playsinline=""
        playsinline=""
        jw-loaded="data"
        class="jw-video jw-reset"
        :src="value"
      />

      <b-card
        v-if="!value"
        no-body
        class="m-0 cursor-pointer text-center bg-light-secondary width-250 height-250"
      >
        <p class="p-1 mt-1">
          {{ placeholder }}
        </p>
      </b-card>
    </b-form-group>

    <!-- 自訂 Url -->
    <b-button
      size="sm"
      class="mt-1"
      @click="modalShow = !modalShow"
    >
      自訂 Url
    </b-button>

    <b-modal
      :title="`請輸入自訂的 URL 網址`"
      v-model="modalShow"
      ok-only
      ok-title="確定"
      @ok="$emit('input', customUrl)"
    >
      <b-form-input
        v-model="customUrl"
        autofocus
        trim
        placeholder="請輸入 URL 網址"
      />
    </b-modal>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  value: String,
  order: {
    type: Number,
    default: 0,
  },
  placeholder: {
    type: String,
    default: '長度 < 3分鐘, 檔案大小 < 30mb',
  },
})

const emit = defineEmits({
  input: null,
})

const modalShow = ref(false)

const customUrl = ref(null)
</script>

<style>
</style>
