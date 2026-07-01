<template>
  <div>
    <b-tabs>
      <template #tabs-end>
        <b-nav-item
          :to="{ name: 'tenancy-member' }"
          :active="$route.name === 'tenancy-member'"
          @click="() => {}"
        >
          所有會員
        </b-nav-item>

        <b-nav-item
          :to="{ name: 'tenancy-member-tag' }"
          :active="$route.name === 'tenancy-member-tag'"
          @click="() => {}"
        >
          標籤管理
        </b-nav-item>
      </template>
    </b-tabs>

    <router-view />
  </div>
</template>

<script setup>

</script>

<style>
</style>
