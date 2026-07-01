<template>
  <b-avatar
    v-bind="$attrs"
    :src="platformImg"
    :size="size"
  />
</template>

<script setup>
import { computed } from 'vue'
import line from '@inertia/assets/images/integration/line.png'
import facebook from '@inertia/assets/images/integration/facebook.png'
import instagram from '@inertia/assets/images/integration/instagram.svg'
import telegram from '@inertia/assets/images/integration/telegram.png'


// ------------------------------------------------
const props = defineProps({
  value: null,
  size: null,
})

const platformImg = computed(() => {
  switch (props.value) {
    case 'LINE':
      return line
    case 'TELEGRAM':
      return telegram
    case 'FACEBOOK':
      return facebook
    case 'INSTAGRAM':
      return instagram
    default:
      return null
  }
})
</script>

<style>
</style>
