<template>
  <app-collapse-item title="選單列表" :isVisible="true">
    <template #header>
      <slot name="collapse-item-header" />
    </template>

    <!-- Table -->
    <AppSmartTable
      ref="refPaginationTable"
      :table-columns="tableColumns"
      :table-rows="rows"
      :line-numbers="true"
    >
      <template #header>
        <div></div>
      </template>

      <template #pagination-bottom>
        <div></div>
      </template>

      <!-- Column: Name -->
      <template #cell(name)="data">
        <b-link
          :to="{ name: `${$route.name}-id-view`, params: { id: data.row.id } }"
        >
          {{ data.row.name }}
        </b-link>
      </template>

      <!-- Column: Channels -->
      <template #cell(channels)="data">
        <b-avatar-group class="w-100">
          <b-avatar
            v-for="(channel, index) in data.row.channels"
            :key="index"
            :text="channel.name.substring(0, 1)"
            :src="channel.picture_url"
            :badge-variant="`${
              resolveUserStatusVariant(channel.pivot?.status).color
            }`"
            badge
            v-b-tooltip.hover="
              `${channel.name}-${
                resolveUserStatusVariant(channel.pivot?.status).label
              }: ${channel.pivot?.status_message}`
            "
            class="mr-1"
          />
        </b-avatar-group>
      </template>

      <!-- Column: Status -->
      <template #cell(status)="data">
        <b-badge
          pill
          :variant="`light-${resolveUserStatusVariant(data.row.status).color}`"
          class="text-capitalize badge-pink"
        >
          {{ resolveUserStatusVariant(data.row.status).label }}
        </b-badge>
      </template>

      <!-- Column: Period -->
      <template #cell(period)="data">
        <div v-if="data.row.starts_at && data.row.ends_at">
          <span>{{
            $d(data.row.starts_at, { format: "YYYY-MM-DD HH:mm" })
          }}</span>
          <br />
          <span>{{
            $d(data.row.ends_at, { format: "YYYY-MM-DD HH:mm" })
          }}</span>
        </div>

        <div v-else>
          {{
            (data.row.type === "normal" && "常態性運行") ||
            (data.row.type === "page" && "頁面選單") ||
            "未知運行"
          }}
        </div>
      </template>

      <!-- Column: Action -->
      <template #cell(action)="data">
        <b-button
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="flat-success"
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
          v-if="data.row.status === 'schedule' || data.row.status === 'running'"
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="flat-info"
          size="sm"
          class="btn-icon ml-50"
          @click="pauseRecord(data.row)"
        >
          <feather-icon icon="PauseIcon" />
        </b-button>

        <b-button
          v-if="data.row.status !== 'schedule' && data.row.status !== 'running'"
          v-ripple.400="'rgba(255, 255, 255, 0.15)'"
          variant="flat-danger"
          size="sm"
          class="btn-icon ml-50"
          @click="removeRecord(data.row)"
        >
          <feather-icon icon="Trash2Icon" />
        </b-button>
      </template>
      <!-- / End Table -->
    </AppSmartTable>
  </app-collapse-item>
</template>

<script setup>
import Vue, { ref, onMounted, watch } from "vue";
import AppSmartTable from "@/components/app-smart-table/AppSmartTable.vue";
import AppCollapseItem from "@core/components/app-collapse/AppCollapseItem.vue";
import { useMenuStore } from "../useMenuStore";
import { computed } from "vue";
import { VueGoodTable } from "vue-good-table";

// ------------------------------------------------
const props = defineProps({
  rows: {
    type: Array,
    default: () => [],
  },
});

// ------------------------------------------------
const emit = defineEmits({
  refetch: null,
});

// Store 方法 (API)
const store = useMenuStore();

// DOM Element (Ref)
const refPaginationTable = ref(null);

// Column
const tableColumns = [
  { label: "選單名稱", field: "name", class: "text-nowrap" },
  { label: "運作渠道", field: "channels", class: "text-nowrap" },
  { label: "運行狀態", field: "status", class: "text-nowrap" },
  { label: "運行期間", field: "period", class: "text-nowrap" },
  {
    label: "操作",
    field: "action",
    class: "text-nowrap text-right",
    width: "0",
  },
];

const columns = computed(() =>
  tableColumns.map((column) => {
    return {
      name: column.label,
      key: column.field,
      class: column.class,
      width: column.width,
    };
  })
);

const removeRecord = (row) => {
  refPaginationTable.value.removeClosure(() => {
    store.removeData(row.id).then((response) => {
      Vue.swal.close();

      emit("refetch");
    });
  });
};

const pauseRecord = (row) => {
  Vue.swal
    .fire({
      title: "暫停運行",
      text: "確定要暫停運行此選單嗎？",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "確定",
      cancelButtonText: "取消",
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
    })
    .then((result) => {
      if (result.isConfirmed) {
        Vue.swal.fire({
          title: "執行中...",
          showConfirmButton: false,
          willOpen: () => {
            Vue.swal.showLoading();
          },
        });

        store.pauseData(row.id).then((response) => {
          Vue.swal.close();

          emit("refetch");
        });
      }
    });
};

// Use Func
const resolveUserStatusVariant = (status) => {
  //   if (status === 0) return { label: '草稿', color: 'warning' }
  if (status === "schedule") return { label: "排程", color: "warning" };
  if (status === "running") return { label: "運行中", color: "success" };
  if (status === "closed") return { label: "已結束", color: "info" };
  if (status === "draft") return { label: "草稿", color: "secondary" };
  if (status === "pause") return { label: "暫停", color: "danger" };
  return { label: status, color: "primary" };
};
</script>

<style></style>
