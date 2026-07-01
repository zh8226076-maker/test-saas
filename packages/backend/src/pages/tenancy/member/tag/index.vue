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
        no-header-search
      >
        <!-- Column: Type -->
        <template #cell(type)="data">
          <span>{{
            store.roles.find((f) => f.value === data.row.type)?.text || "-"
          }}</span>
        </template>

        <!-- Column: Members Count -->
        <template #cell(members_count)="data">
          <b-link
            :to="{ name: 'tenancy-member', query: { tag_id: data.row.id } }"
            class="ml-25"
          >
            {{ data.row.members_count }}
          </b-link>
        </template>

        <!-- Column: Action -->
        <template #cell(action)="data">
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
import AppPlatformIcon from "@/components/app-platform/AppPlatformIcon.vue";
import { useRouter, useRoute } from "vue-router/composables";
import { avatarText } from "@core/utils/filter";
import { getLocaleKey } from "@/libs/locale";
import { useTagStore } from "./useTagStore";

// 取得路由參數
const router = useRouter();
const route = useRoute();

// Store 方法 (API)
const store = useTagStore();

// DOM Element (Ref)
const refPaginationTable = ref(null);
const refHandlerSidebar = ref(null);

// Column（依 <html lang> 語系顯示標籤名稱）
const localeKey = getLocaleKey();
const tableColumns = [
  { label: "標籤名稱", field: `name.${localeKey}`, class: "text-nowrap" },
  { label: "類型", field: "type", class: "text-nowrap" },
  { label: "人數", field: "members_count", class: "text-nowrap" },
  { label: "", field: "action", class: "text-nowrap text-right", width: "0" },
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
