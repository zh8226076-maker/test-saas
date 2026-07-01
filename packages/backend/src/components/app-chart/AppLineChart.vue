<template>
  <BLine
    :chart-data="chartData"
    :chart-options="chartOptions"
  />
</template>

<script>
import { Line as BLine } from 'vue-chartjs'
import { Chart as ChartJS, registerables } from 'chart.js'

ChartJS.register(...registerables)

export default {
  components: {
    BLine,
  },
  props: {
    chartData: {
      type: Object,
      required: true,
    },
    chartOptions: {
      type: Object,
      default: () => ({}),
    },
  },
}
</script>
