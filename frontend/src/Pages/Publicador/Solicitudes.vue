<template>
  <a-card title="Estado de Solicitudes">
    <div ref="chartContainer" style="height: 300px"></div>
  </a-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Pie } from '@antv/g2plot'

const chartContainer = ref(null)
let chartInstance = null

onMounted(() => {
  chartInstance = new Pie(chartContainer.value, {
    data: [
      { type: 'Aprobadas', value: 12 },
      { type: 'Pendientes', value: 8 },
      { type: 'Rechazadas', value: 5 },
    ],
    angleField: 'value',
    colorField: 'type',
    radius: 0.8,
    label: { type: 'inner', offset: '-30%', content: '{value}' },
    interactions: [{ type: 'element-active' }],
  })
  chartInstance.render()
})
</script>
