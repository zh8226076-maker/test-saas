<template>
  <div>
    <b-card>
      <!-- Table -->
      <AppSmartTable
        ref="refPaginationTable"
        should-load-data
        :fetch-all="fetchAll"
        :tableColumns="tableColumns"
        :line-numbers="true"
        @add-handler="() => $router.push({ name: `${$route.name}-id`, params: { id: 'add' } })"
      >
        <!-- Column: Action -->
        <template #cell(action)="data">
          <b-button
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-success"
            size="sm"
            class="btn-icon ml-50"
            @click="() => $router.push({ name: `${$route.name}-id`, params: { id: data.row.id } })"
          >
            <feather-icon icon="Edit2Icon" />
          </b-button>

          <b-button
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-danger"
            size="sm"
            class="btn-icon ml-50"
            @click="removeRecord(data.row)"
          >
            <feather-icon icon="Trash2Icon" />
          </b-button>
        </template>
      </AppSmartTable>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSmartTable from '@/components/app-smart-table/AppSmartTable.vue'
import { useTemplateStore } from './useTemplateStore'
import { useRouter, useRoute } from 'vue-router/composables'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useTemplateStore()

// DOM Element (Ref)
const refPaginationTable = ref(null)

// Column
const tableColumns = [
  { label: '模板名稱', field: 'name', class: 'text-nowrap', width: '0' },
  { label: '識別符', field: 'handle', class: 'text-nowrap' },
  { label: '建立於', field: 'created_at', class: 'text-nowrap', width: '0', formatFn: value => Vue.prototype.$d(value && new Date(value), { format: 'YYYY-MM-DD HH:mm' }), },
  { label: '', field: 'action', class: 'text-nowrap text-right', width: '0' },
]

const fetchAll = (ctx, callback) => {
  store
    .fetchList(ctx)
    .then(response => {
      const { data, meta } = response.data
      callback(data, meta.total)
    })
}

const removeRecord = row => {
  refPaginationTable.value.removeClosure(() => {
    store
      .removeData(row.id)
      .then(response => {
        refPaginationTable.value.refetchData('remove')
      })
  })
}
</script>

<style>
</style>
