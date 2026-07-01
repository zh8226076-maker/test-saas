<template>
  <b-avatar
    v-bind="$attrs"
    :src="platformImg"
    :size="size"
  />
</template>

<script setup>
import { computed } from 'vue'
import line from '@/assets/images/integration/line.png'
import facebook from '@/assets/images/integration/facebook.png'
import instagram from '@/assets/images/integration/instagram.svg'
import telegram from '@/assets/images/integration/telegram.png'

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
