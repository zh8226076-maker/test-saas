<template>
  <div class="ellipsis-text">
    <!-- 移動順序 -->
    <feather-icon
      icon="MoveIcon"
      class="mr-75 cursor-move handle"
    />

    <!-- 警示 -->
    <feather-icon
      v-b-tooltip.hover.right="'未知組件'"
      icon="AlertTriangleIcon"
      size="16"
      class="mt-25 cursor-pointer float-right text-warning"
    />

    <small style="color: #82868b; opacity: .4;">不明組件</small>
  </div>
</template>

<script setup>

</script>

<style lang="scss">
.ellipsis-text {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
</style>
