<template>
  <div>
    <b-modal
      id="role-permission"
      title="查看角色權限"
      hide-footer
    >
      <b-table-simple
        hover
        responsive
      >
        <b-thead>
          <b-tr>
            <b-th />
            <b-th class="text-center">管理員</b-th>
            <b-th class="text-center">專員</b-th>
          </b-tr>
        </b-thead>
        <b-tbody>
          <b-tr>
            <b-th colspan="3">聊天室</b-th>
          </b-tr>
          <b-tr>
            <b-td> - 檢視對話</b-td>
            <b-td class="text-center">全部對話</b-td>
            <b-td class="text-center">指派對話可見</b-td>
          </b-tr>
        </b-tbody>
      </b-table-simple>
    </b-modal>

    <b-card>
      <b-link
        v-b-modal.role-permission
        class1="float-right1"
        class="float-right mb-50"
      >
        了解權限角色
        <feather-icon icon="ExternalLinkIcon" />
      </b-link>

      <!-- 側邊欄處理 -->
      <team-user-handler-sidebar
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
          <div>
            <span class="mr-50">{{ data.value }}</span>
            <b-badge
              :variant="data.row.email_verified_at ? 'light-success' : 'light-danger'"
              class="text-xs small"
            >
              {{ data.row.email_verified_at ? '已驗證' : '未驗證' }}
            </b-badge>
          </div>
          <small>{{ data.row.email }}</small>
        </template>

        <!-- Column: Group -->
        <template #cell(group)="data">
          <div
            v-if="data.row.group?.name"
            class="font-weight-bolder"
          >
            {{ data.row.group?.name }}
          </div>
          <div
            v-else
            class="text-secondary"
          >
            無組別
          </div>
        </template>

        <!-- Column: Role -->
        <template #cell(role)="data">
          <div class="d-flex align-items-center font-weight-bolder">
            <span v-if="data.row.role === null">未指定角色</span>
            <span v-else>{{ store.roles.find(f => f.value === data.row.role)?.text }}</span>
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
import TeamUserHandlerSidebar from './components/TeamUserHandlerSidebar.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useTeamUserStore } from './useTeamUserStore'
import VueQr from 'vue-qr'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useTeamUserStore()

// DOM Element (Ref)
const refPaginationTable = ref(null)
const refHandlerSidebar = ref(null)

// Column
const tableColumns = [
  { label: '團隊成員', field: 'name', class: 'text-nowrap' },
  { label: '分組', field: 'group', class: 'text-nowrap', width: '0' },
  { label: '權限角色', field: 'role', class: 'text-nowrap', width: '0' },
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
</script>

<style>
</style>
