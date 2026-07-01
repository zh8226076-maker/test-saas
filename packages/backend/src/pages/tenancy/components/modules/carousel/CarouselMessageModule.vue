<template>
  <b-overlay
    :show="showLoading"
    rounded="sm"
    variant="light"
    blur="1px"
  >
    <!-- 輪播訊息 -->
    <b-form-group
      label="輪播訊息"
      label-for="image"
      class="m-0"
    >
      <div class="row">

        <!-- 模擬檢視 -->
        <div
          :id="`flex-mock-view-`"
          style="background: #849ebf; padding-top: 2rem; padding: 1rem;"
          class="col-4 text-white"
        >
          無法預覽
        </div>

        <!-- 容器設計 -->
        <carouse-message-module-handler
          v-model="value"
          @input="emit('input', $event)"
        />
      </div>
    </b-form-group>
  </b-overlay>
</template>

<script setup>
import Vue, { ref, computed } from 'vue'
import CarouseMessageModuleHandler from './CarouseMessageModuleHandler.vue'

const props = defineProps({
  value: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits({
  input: null,
})

const showLoading = ref(false)
</script>
