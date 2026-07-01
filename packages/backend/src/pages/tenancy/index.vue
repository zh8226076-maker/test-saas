<template>
  <div>
    <p>
      日期範圍：{{ start.format("YYYY-MM-DD") }} 至
      {{ end.format("YYYY-MM-DD") }}
    </p>

    <b-skeleton-wrapper :loading="chartLoading">
      <template #loading>
        <b-row>
          <b-col v-for="index in 6" :key="index" lg="2" sm="4">
            <b-card>
              <b-skeleton width="85%"></b-skeleton>
              <b-skeleton width="55%"></b-skeleton>
            </b-card>
          </b-col>
        </b-row>
      </template>

      <b-row>
        <b-col
          v-for="(column, index) in cardColumns"
          :key="`column-${index}`"
          lg="2"
          sm="4"
        >
          <b-card no-body>
            <b-card-body
              class="d-flex justify-content-between align-items-center"
            >
              <div class="truncate">
                <h2 class="mb-25 font-weight-bolder">
                  {{ cardRows ? cardRows[column.field] : "--" }}
                </h2>
                <span>{{ column.label }}</span>
              </div>
            </b-card-body>
          </b-card>
        </b-col>
      </b-row>
    </b-skeleton-wrapper>

    <b-overlay :show="chartLoading" class="card p-2">
      <AppLineChart
        ref="refChart"
        :chart-data="chartData"
        :chart-options="chartOptions"
      />
    </b-overlay>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";
import AppLineChart from "@/components/app-chart/AppLineChart.vue";
import axios from "@axios";
import moment from "moment";

// DOM Element (Ref)
const refChart = ref(null);

// Card Columns
const cardColumns = [
  {
    label: "總使用者數",
    field: "total",
  },
  {
    label: "新使用者數",
    field: "new",
  },
  {
    label: "活躍使用者數",
    field: "active",
  },
  {
    label: "推播使用者數",
    field: "push",
  },
  {
    label: "封鎖人數",
    field: "unfollow",
  },
  {
    label: "總訊息數",
    field: "total_messages",
  },
];

// Card Rows
const cardRows = ref(null);

// 起始
const start = moment().subtract(7, "days");

// 結束
const end = moment();

// 日期範圍
const dateRange = Array.from({ length: end.diff(start, "days") + 1 }, (_, i) =>
  start.clone().add(i, "days").format("YYYY-MM-DD")
);

//
const chatMessageData = ref(null);

//
const chartLoading = ref(true);

//
const chartData = computed(() => ({
  labels: dateRange,
  datasets: [
    {
      label: "LINE",
      data: dateRange.map(
        (date) =>
          chatMessageData.value?.LINE?.filter(
            (entry) => entry.date === date
          ).reduce((sum, item) => sum + item.total, 0) || 0
      ),
      fill: true,
      pointBorderColor: "rgba(0, 195, 0, 1)",
      backgroundColor: "rgba(0, 195, 0, 0.2)",
      borderWidth: 1.5,
      borderColor: "rgba(0, 195, 0, 1)",
      pointHoverBorderColor: "#fff",
      pointBorderColor: "rgba(0, 195, 0, 1)",
      pointHoverBackgroundColor: "rgba(0, 195, 0, 1)",
    },
  ],
}));

//
const chartOptions = {
  responsive: true,
  scales: {
    x: {
      ticks: {
        maxTicksLimit: 8,
        maxRotation: 0,
        minRotation: 0,
        // callback: (value, index, values) => moment(value).format('MM-DD'),
      },
    },
    y: {
      beginAtZero: true,
    },
  },
};

onMounted(() => {
  axios
    .get("/api/backend/analysis/bot", {
      params: {
        start: start.format("YYYY-MM-DD"),
        end: end.format("YYYY-MM-DD"),
      },
    })
    .then((response) => {
      cardRows.value = response.data.data;
    });

  axios
    .get("/api/backend/analysis/messages", {
      params: {
        start: start.format("YYYY-MM-DD"),
        end: end.format("YYYY-MM-DD"),
      },
    })
    .then((response) => {
      chatMessageData.value = response.data.data;
    })
    .finally(() => (chartLoading.value = false));
});
</script>

<style></style>

<route lang="yaml">
meta:
  navActiveLink: index
</route>
