<template>
  <div class="pb-1">
    <b-card>
      <!-- 側邊欄處理 -->
      <handler-sidebar
        ref="refHandlerSidebar"
        @submit="refPaginationTable.refetchData()"
      />

      <!-- Table -->
      <AppSmartTable
        ref="refPaginationTable"
        should-load-data
        :fetch-all="fetchAll"
        :tableColumns="tableColumns"
        :line-numbers="true"
        @add-handler="refHandlerSidebar.handleClick()"
      >
        <!-- Column: Name -->
        <template #cell(name)="data">
          <div>{{ data.row.display_name }}</div>
          <small>({{ data.row.name }})</small>
        </template>

        <!-- Column: Permission -->
        <template #cell(permissions)="data">
          <div class="d-flex align-items-center">
            <div
              v-if="data.value.length === 0"
              class="text-muted"
            >
              無權限
            </div>

            <!-- 關鍵字只顯示前五筆 -->
            <b-badge
              v-else
              v-for="(permission, index) in getVisiblePermissions(data.value).visible"
              :key="`visible-${index}`"
              variant="light-secondary"
              class="mr-25"
            >
              {{ permission.name }}
            </b-badge>

            <template v-if="getVisiblePermissions(data.value || []).hiddenCount > 0">
              <b-badge
                :id="`popover-${data.id}`"
                href="#"
                variant="dark"
              >
                +{{ getVisiblePermissions(data.value || []).hiddenCount }}
              </b-badge>

              <b-popover
                :target="`popover-${data.id}`"
                placement="top"
                triggers="focus"
              >
                <template #title>
                  權限
                </template>

                <b-badge
                  v-for="(permission, index) in getVisiblePermissions(data.value).hidden"
                  :key="`hidden-${index}`"
                  variant="light-secondary"
                  class="mr-25"
                >
                  {{ permission.name }}
                </b-badge>
              </b-popover>
            </template>
          </div>
        </template>

        <!-- Column: Action -->
        <template #cell(action)="data">
          <b-button
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-success"
            size="sm"
            class="btn-icon ml-50"
            @click="() => refHandlerSidebar.handleClick(data.row)"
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
        <!-- / End Table -->
      </AppSmartTable>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSmartTable from '@/components/app-smart-table/AppSmartTable.vue'
import AppCustomSearch from '@/components/app-smart-table/AppCustomSearch.vue'
import HandlerSidebar from './components/HandlerSidebar.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useRoleStore } from './useRoleStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useRoleStore()

// DOM Element (Ref)
const refPaginationTable = ref(null)
const refHandlerSidebar = ref(null)

// Column
const tableColumns = [
  { label: '名稱', field: 'name', class: 'text-nowrap' },
  { label: '描述', field: 'description', class: 'text-nowrap' },
  { label: '使用數', field: 'usage_count', class: 'text-nowrap text-center' },
  { label: '權限', field: 'permissions', class: 'text-nowrap', width: '0' },
  { label: '', field: 'action', class: 'text-right text-nowrap', width: '0' },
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

const getVisiblePermissions = (permissions, maxChars = 30) => {
  let visible = []
  let hidden = []
  let totalChars = 0

  for (let permission of permissions) {
    const name = permission.name || ''
    const length = name.length

    // 檢查添加當前標籤後是否超過最大字元限制
    if (totalChars + length + (visible.length > 0 ? 1 : 0) <= maxChars) {
      // 如果不是第一個標籤，計算一個額外的空格或分隔符的字元
      totalChars += length + (visible.length > 0 ? 1 : 0)
      visible.push(permission)
    } else {
      hidden.push(permission)
      // break
    }
  }

  const hiddenCount = permissions.length - visible.length

  return { visible, hidden, hiddenCount }
}
</script>

<style>
</style>
