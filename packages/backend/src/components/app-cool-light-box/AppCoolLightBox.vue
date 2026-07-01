<template>
  <div>
    <CoolLightBox
      :items="items"
      :index="index"
      @close="index = null"
    />

    <img
      :src="value"
      style="cursor: zoom-in;"
      class="w-100"
      @click="index = 0"
    >
  </div>

</template>

<script setup>
import { ref } from 'vue'
import CoolLightBox from 'vue-cool-lightbox'
import 'vue-cool-lightbox/dist/vue-cool-lightbox.min.css'

// ------------------------------------------------
const props = defineProps({
  value: String,
})

const index = ref(null)

const items = ref([props.value])

</script>

<style>
</style>
