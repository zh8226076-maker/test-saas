<template>
  <div>
    <group-handler-sidebar
      ref="refHandlerSidebar"
      @submit="fetchAll"
    />

    <CTree
      empty-text="無資料"
      default-expand-all
      :data="records || []"
    >
      <template #node="{ node }">
        <span class="align-middle font-weight-bolder">
          {{ node.name }}
        </span>

        <feather-icon
          icon="PlusIcon"
          size="20"
          class="text-success mr-25"
          @click.stop="refHandlerSidebar.handleClick({ parent_id: node.id })"
        />

        <feather-icon
          icon="Edit2Icon"
          size="16"
          class="text-primary mr-25"
          @click.stop="refHandlerSidebar.handleClick(node)"
        />

        <feather-icon
          icon="Trash2Icon"
          size="20"
          class="text-danger mr-25"
          @click.stop="onDelete(node)"
        />
      </template>
    </CTree>

    <feather-icon
      icon="PlusIcon"
      size="20"
      class="cursor-pointer"
      @click="refHandlerSidebar.handleClick()"
    />
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import GroupHandlerSidebar from './components/GroupHandlerSidebar.vue'
import { useTeamGroupStore } from './useTeamGroupStore'
import CTree from '@wsfe/ctree'

// Store 方法 (API)
const store = useTeamGroupStore()

// DOM Element (Ref)
const refHandlerSidebar = ref()

// 資料定義
const records = ref(null)

const fetchAll = (ctx) => {
  store
    .fetchList(ctx)
    .then(response => {
      records.value = response.data.data
    })
}

fetchAll()

const onDelete = row => {
  Vue.swal.fire({
    title: '確定刪除？',
    text: '刪除後無法復原',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: '確定',
    cancelButtonText: '取消',
  }).then(result => {
    if (result.isConfirmed) {
      store
        .removeData(row.id)
        .then(() => fetchAll())
    }
  })
}
</script>

<style>
@import "@wsfe/ctree/dist/ctree.css";
</style>

<route lang="yaml">
meta:
  navActiveLink: tenancy-team-users
</route>
