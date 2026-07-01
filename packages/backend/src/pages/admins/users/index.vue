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
        @add-handler="
          () =>
            $router.push({ name: `${$route.name}-id`, params: { id: 'add' } })
        "
      >
        <!-- Column: User -->
        <template #cell(user)="data">
          <b-media vertical-align="center">
            <template #aside>
              <b-avatar
                size="38"
                :src="data.row.pictureUrl"
                :text="data.row.name.charAt(0).toUpperCase()"
                :variant="`light-primary`"
              />
            </template>
            <div class="font-weight-bold d-block text-nowrap">
              <b-link class="mr-25">{{ data.row.name }}</b-link>
            </div>
            <small class="text-muted">{{ data.row.email }}</small>
            <b-badge
              size="sm"
              pill
              :variant="
                data.row.email_verified_at ? 'light-success' : 'light-danger'
              "
              class="ml-50"
            >
              <small>{{
                data.row.email_verified_at ? "已驗證" : "未驗證"
              }}</small>
            </b-badge>
          </b-media>
        </template>

        <!-- Column: Action -->
        <template #cell(action)="data">
          <b-button
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-secondary"
            size="sm"
            class="btn-icon ml-50"
            @click="
              () =>
                $router.push({
                  name: `${$route.name}-id-view`,
                  params: { id: data.row.id },
                })
            "
          >
            <feather-icon icon="EyeIcon" />
          </b-button>

          <b-button
            v-ripple.400="'rgba(255, 255, 255, 0.15)'"
            variant="outline-success"
            size="sm"
            class="btn-icon ml-50"
            @click="
              () =>
                $router.push({
                  name: `${$route.name}-id`,
                  params: { id: data.row.id },
                })
            "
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
import Vue, { ref } from "vue";
import AppSmartTable from "@/components/app-smart-table/AppSmartTable.vue";
import AppCustomSearch from "@/components/app-smart-table/AppCustomSearch.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { useUserStore } from "./useUserStore";

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useUserStore();

// DOM Element (Ref)
const refPaginationTable = ref(null);

// Column
const tableColumns = [
  { label: "使用者", field: "user", class: "text-nowrap" },
  {
    label: "創建於",
    field: "created_at",
    sortable: true,
    formatFn: (value) =>
      Vue.prototype.$d(value && new Date(value), {
        format: "YYYY-MM-DD HH:mm",
      }),
    class: "text-nowrap",
    width: "0",
  },
  {
    label: "更新於",
    field: "updated_at",
    sortable: true,
    formatFn: (value) =>
      Vue.prototype.$d(value && new Date(value), {
        format: "YYYY-MM-DD HH:mm",
      }),
    class: "text-nowrap",
    width: "0",
  },
  { label: "", field: "action", class: "text-right text-nowrap", width: "0" },
];

const fetchAll = (ctx, callback) => {
  store.fetchList(ctx).then((response) => {
    const { data, meta } = response.data;

    callback(data, meta.total);
  });
};

const removeRecord = (row) => {
  refPaginationTable.value.removeClosure(() => {
    store.removeData(row.id).then((response) => {
      refPaginationTable.value.refetchData("remove");
    });
  });
};
</script>

<style></style>
