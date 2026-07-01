<template>
  <div class="p-8 pt-15 pb-[5.75rem] min-h-full flex flex-col">
    <h1 class="text-2xl text-gray-600 font-semibold text-center mb-8">
      申請進度查詢
    </h1>

    <div class="flex-1 text-gray-500 text-center">
      <p class="text-sm">此頁面內容請依需求自行編輯。</p>
    </div>

    <p class="mt-auto text-xs text-gray-400 text-center flex flex-col">
      <span class="">Powered by {{ appName }}</span>
      <span class="select-none">{{ version }}</span>
    </p>
  </div>
</template>

<script setup>
defineProps({
  auth: Object,
  tenant: Object,
  appName: {
    type: String,
    default: () => import.meta.env.VITE_APP_NAME,
  },
  version: String,
});
</script>

<style></style>
