<template>
  <div class="dateRow text-center">
    <div class="dateRow__dataBox badge-pill d-inline-block">
      <small>{{ moment(value).format('M/D (dd)') }}</small>
    </div>
  </div>
</template>

<script setup>
import moment from 'moment'

const props = defineProps({
  value: [String, null],
})
</script>

<style lang="scss" scoped>
// 分隔線
.dateRow {
  margin: 5px 0 0.5rem 0;
}

.dateRow__dataBox {
  background-color: hsla(0, 0%, 45.9%, 0.4196078431372549);
  color: #fff;
  padding: 5px 15px;
  line-height: 1.2;
  font-size: 14px;
  letter-spacing: 1px;
}
</style>
