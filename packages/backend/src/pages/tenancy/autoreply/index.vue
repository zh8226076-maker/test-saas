<template>
  <div class="pb-1">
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
        <!-- Column: Status -->
        <template #cell(status)="data">
          <div class="d-flex align-items-center">
            <b-form-checkbox
              v-model="data.value"
              name="check-button"
              class="custom-control-success"
              switch
              value="active"
              unchecked-value="inactive"
              @change="changeStatus($event, data.row)"
            >
              <span class="switch-icon-left">
                <feather-icon icon="CheckIcon" />
              </span>
              <span class="switch-icon-right">
                <feather-icon icon="XIcon" />
              </span>
            </b-form-checkbox>
            <feather-icon
              v-if="data.row.status_message"
              v-b-tooltip.hover.top="data.row.status_message"
              icon="AlertTriangleIcon"
              size="14"
              class="cursor-pointer mr-25 text-danger"
            />
          </div>
        </template>

        <!-- Column: Keywords -->
        <template #cell(keywords)="data">
          <div class="d-flex align-items-center">
            <span class="text-success mr-50">關鍵字</span>

            <!-- 關鍵字只顯示前五筆 -->
            <b-badge
              v-for="(key, index) in data.value?.filter((f, i) => i < 5)"
              :key="index"
              variant="light-secondary"
              class="mr-25"
            >
              {{ key }}
            </b-badge>

            <!-- 關鍵字大於五筆才會顯示 -->
            <template v-if="data.value?.length > 5">
              <b-badge
                :id="`popover-keys-${data.id}`"
                href="#"
                variant="dark"
                class="ml-50"
              >
                +{{ data.value?.length - 5 }}
              </b-badge>

              <b-popover
                :target="`popover-keys-${data.id}`"
                placement="top"
                triggers="focus"
              >
                <template #title>
                  用戶輸入
                </template>
                <b-badge
                  v-for="(key, index) in data.value?.filter((f, i) => i >= 5)"
                  :key="index"
                  variant="light-secondary"
                  class="mr-25"
                >
                  {{ key }}
                </b-badge>
              </b-popover>
            </template>
          </div>
        </template>

        <!-- Column: Condition -->
        <template #cell(condition)="data">
          <span v-if="data.value === 'text_exactly_match'">完全符合</span>
          <span v-else-if="data.value === 'text_contains'">含任一關鍵字</span>
          <span v-else-if="data.value === 'text_contains_all'">含所有關鍵字</span>
          <span v-else-if="data.value === 'friend_welcome'">好友歡迎詞</span>
          <span
            v-else
            class="text-danger"
          >
            不明
          </span>
        </template>

        <!-- Column: Actions -->
        <template #cell(actions)="data">
          <span class="text-success mr-50">{{ data.value?.length || 0 }}</span>
          <span>個觸發動作</span>
        </template>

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
        <!-- / End Table -->
      </AppSmartTable>
    </b-card>
  </div>
</template>

<script setup>
import Vue, { ref } from 'vue'
import AppSmartTable from '@/components/app-smart-table/AppSmartTable.vue'
import AppCustomSearch from '@/components/app-smart-table/AppCustomSearch.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useAutoReplyStore } from './useAutoReplyStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useAutoReplyStore()

// DOM Element (Ref)
const refPaginationTable = ref(null)

// Column
const tableColumns = [
  { label: '狀態', field: 'status', width: '0' },
  { label: '名稱', field: 'name', class: 'text-nowrap' },
  { label: '使用者輸入', field: 'keywords', class: 'text-nowrap' },
  { label: '條件', field: 'condition', class: 'text-nowrap' },
  { label: '觸發動作', field: 'actions', class: 'text-nowrap', width: '0' },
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

const changeStatus = (checked, record) => {
  refPaginationTable.value.tableLoading = true

  store
    .changeStatusData(record.id, { status: checked })
    .then(response => {
      refPaginationTable.value.refetchData()
    })
    .finally(() => refPaginationTable.value.tableLoading = false)
}
</script>

<style>
</style>
