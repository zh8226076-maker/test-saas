<template>
  <AppPage :record="record">
    <template #form="{ recordLocal }">
      <b-row>
        <b-form-group
          label="名稱"
          label-for="name"
          class="col-12 col-sm-6"
        >
          <b-form-input
            id="name"
            disabled
            v-model="recordLocal.name"
            placeholder="name"
          />
        </b-form-group>

        <b-form-group
          label="信箱"
          label-for="email"
          class="col-12 col-sm-6"
        >
          <b-form-input
            id="email"
            disabled
            v-model="recordLocal.email"
            placeholder="email"
          />
        </b-form-group>
      </b-row>

      <h3 class="mt-2">Token 管理</h3>

      <b-table-simple
        responsive
        hover
        class="card"
      >

        <b-thead head-variant="dark">
          <b-tr>
            <b-th class="text-nowrap">名稱</b-th>
            <b-th class="text-nowrap">權限</b-th>
            <b-th class="text-nowrap">創建於</b-th>
            <b-th class="text-nowrap">最後使用</b-th>
            <b-th class="text-nowrap">到期日</b-th>
            <b-th class="text-nowrap"></b-th>
          </b-tr>
        </b-thead>
        <b-tbody>
          <b-tr
            v-for="(token, index) in recordLocal.tokens"
            :key="`token-${index}`"
          >
            <b-td class="text-nowrap">{{ token.name }}</b-td>
            <b-td class="text-nowrap">{{ token.abilities.join(',') }}</b-td>
            <b-td class="text-nowrap">{{ $d(new Date(token.created_at), { format: 'YYYY-MM-DD HH:mm' }) }}</b-td>
            <b-td class="text-nowrap">{{ $d(new Date(token.updated_at), { format: 'YYYY-MM-DD HH:mm' }) }}</b-td>
            <b-td class="text-nowrap">{{ token.expires_at || '-' }}</b-td>
            <b-td class="text-nowrap">
              <b-button
                v-ripple.400="'rgba(255, 255, 255, 0.15)'"
                variant="outline-danger"
                size="sm"
                class="btn-icon ml-50"
                @click="removeToken(token)"
              >
                <feather-icon icon="Trash2Icon" />
              </b-button>
            </b-td>
          </b-tr>
        </b-tbody>
      </b-table-simple>

      <div v-if="recordLocal.tokens.length === 0">
        <b-alert
          show
          variant="primary"
          class="mt-1 text-center"
        >
          <div class="alert-body">
            <b>尚無 Token 資料</b>
          </div>
        </b-alert>
      </div>
    </template>
  </AppPage>
</template>

<script setup>
import Vue, { ref, onMounted } from 'vue'
import AppPage from '@/components/app-view/AppPage.vue'
import { useRouter, useRoute } from 'vue-router/composables'
import { useFormStore } from '@/stores/useFormStore'
import { useUserStore } from '../useUserStore'

// 取得路由參數
const router = useRouter()
const route = useRoute()

// Store 方法 (API)
const store = useUserStore()
const formStore = useFormStore()

// 資料定義
const record = ref(null)

//
const loadRecord = () => {
  store
    .fetchOne(route.params.id)
    .then(response => {
      record.value = response.data.data
    })
}

const removeToken = token => {
  store
    .revokeData(route.params.id, { token_id: token.id })
    .then(response => {
      loadRecord()
    })
}

onMounted(() => loadRecord())
</script>

<style>
</style>

<route lang="yaml">
meta:
  navActiveLink: admins-users
</route>
