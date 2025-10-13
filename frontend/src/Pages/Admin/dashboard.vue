<template>
    <Layout :pagina="'Dashboard'">
        <!-- KPI Cards Row -->
        <div class="kpi-section">
            <a-row :gutter="[16, 16]" class="kpi-cards">
                <a-col :xs="24" :sm="12" :md="8" :lg="6">
                    <a-card class="kpi-card requests-card" :loading="loading">
                        <div class="kpi-content">
                            <div class="kpi-icon">
                                <api-outlined />
                            </div>
                            <div class="kpi-stats">
                                <h3>{{ formatNumber(kpis.overview?.requests_today || 0) }}</h3>
                                <p>Peticiones Hoy</p>
                                <span class="kpi-trend positive">+{{ kpis.overview?.requests_this_month || 0 }} este mes</span>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                
                <a-col :xs="24" :sm="12" :md="8" :lg="6">
                    <a-card class="kpi-card services-card" :loading="loading">
                        <div class="kpi-content">
                            <div class="kpi-icon">
                                <cloud-server-outlined />
                            </div>
                            <div class="kpi-stats">
                                <h3>{{ kpis.overview?.total_services || 0 }}</h3>
                                <p>Servicios Activos</p>
                                <span class="kpi-trend neutral">{{ kpis.overview?.total_offices || 0 }} oficinas</span>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                
                <a-col :xs="24" :sm="12" :md="8" :lg="6">
                    <a-card class="kpi-card success-card" :loading="loading">
                        <div class="kpi-content">
                            <div class="kpi-icon">
                                <check-circle-outlined />
                            </div>
                            <div class="kpi-stats">
                                <h3>{{ kpis.overview?.success_rate || 0 }}%</h3>
                                <p>Tasa de Éxito</p>
                                <span class="kpi-trend" :class="getSuccessRateTrend(kpis.overview?.success_rate)">
                                    {{ kpis.overview?.error_requests_today || 0 }} errores hoy
                                </span>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                
                <a-col :xs="24" :sm="12" :md="8" :lg="6">
                    <a-card class="kpi-card plans-card" :loading="loading">
                        <div class="kpi-content">
                            <div class="kpi-icon">
                                <team-outlined />
                            </div>
                            <div class="kpi-stats">
                                <h3>{{ kpis.overview?.active_plans || 0 }}</h3>
                                <p>Planes Activos</p>
                                <span class="kpi-trend positive">Afiliaciones</span>
                            </div>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <a-row :gutter="[16, 16]">
                <!-- Daily Usage Chart -->
                <a-col :xs="24" :lg="12">
                    <a-card title="Uso Diario (Últimos 7 días)" class="chart-card">
                        <div id="dailyUsageChart" style="height: 300px;"></div>
                    </a-card>
                </a-col>
                
                <!-- Service Usage Distribution -->
                <a-col :xs="24" :lg="12">
                    <a-card title="Distribución por Servicios" class="chart-card">
                        <div id="serviceUsageChart" style="height: 300px;"></div>
                    </a-card>
                </a-col>
                
                <!-- Hourly Usage Chart -->
                <a-col :xs="24" :lg="12">
                    <a-card title="Uso por Horas (Hoy)" class="chart-card">
                        <div id="hourlyUsageChart" style="height: 300px;"></div>
                    </a-card>
                </a-col>
                
                <!-- Top Services -->
                <a-col :xs="24" :lg="12">
                    <a-card title="Servicios Más Utilizados Hoy" class="chart-card">
                        <div class="top-services-list">
                            <div v-for="(service, index) in kpis.top_services" :key="index" class="service-item">
                                <div class="service-rank">{{ index + 1 }}</div>
                                <div class="service-info">
                                    <div class="service-name">{{ service.nombre }}</div>
                                    <div class="service-requests">{{ service.requests }} peticiones</div>
                                </div>
                                <div class="service-progress">
                                    <a-progress 
                                        :percent="getServicePercentage(service.requests)" 
                                        :showInfo="false" 
                                        size="small"
                                    />
                                </div>
                            </div>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- Service Performance Table -->
        <div class="performance-section">
            <a-card title="Rendimiento de Servicios" class="performance-card">
                <a-table 
                    :dataSource="servicePerformance" 
                    :columns="performanceColumns"
                    :loading="performanceLoading"
                    :pagination="{ pageSize: 10 }"
                    size="middle"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'success_rate'">
                            <a-progress 
                                :percent="parseFloat(record.success_rate).toFixed(1)" 
                                size="small"
                                :status="getProgressStatus(record.success_rate)"
                            />
                        </template>
                        <template v-else-if="column.key === 'total_requests'">
                            <a-tag color="blue">{{ formatNumber(record.total_requests) }}</a-tag>
                        </template>
                        <template v-else-if="column.key === 'today_requests'">
                            <a-tag color="green">{{ record.today_requests }}</a-tag>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- Recent Logs Table -->
        <div class="logs-section">
            <a-card title="Registros Recientes" class="logs-card">
                <a-table 
                    :dataSource="recentLogs.slice(0, 20)" 
                    :columns="logsColumns"
                    :loading="logsLoading"
                    :pagination="{ pageSize: 10 }"
                    size="small"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'response_code'">
                            <a-tag :color="getStatusColor(record.response_code)">
                                {{ record.response_code }}
                            </a-tag>
                        </template>
                        <template v-else-if="column.key === 'method'">
                            <a-tag color="processing">{{ record.method }}</a-tag>
                        </template>
                        <template v-else-if="column.key === 'created_at'">
                            {{ formatDateTime(record.created_at) }}
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </Layout>
</template>

<script setup>
import Layout from '../../Layouts/LayoutAdmin.vue'
import { ref, onMounted, nextTick } from 'vue'
import axios from 'axios'
import * as echarts from 'echarts'
import { 
    ApiOutlined, 
    CloudServerOutlined, 
    CheckCircleOutlined, 
    TeamOutlined 
} from '@ant-design/icons-vue'

// Reactive data
const loading = ref(true)
const performanceLoading = ref(true)
const logsLoading = ref(true)
const kpis = ref({})
const analytics = ref({})
const servicePerformance = ref([])
const recentLogs = ref([])

// Chart instances
let dailyUsageChart = null
let serviceUsageChart = null
let hourlyUsageChart = null

// Table columns
const performanceColumns = [
    {
        title: 'Servicio',
        dataIndex: 'service_name',
        key: 'service_name',
    },
    {
        title: 'Total Peticiones',
        dataIndex: 'total_requests',
        key: 'total_requests',
        sorter: (a, b) => a.total_requests - b.total_requests,
    },
    {
        title: 'Tasa de Éxito',
        dataIndex: 'success_rate',
        key: 'success_rate',
        sorter: (a, b) => parseFloat(a.success_rate) - parseFloat(b.success_rate),
    },
    {
        title: 'Hoy',
        dataIndex: 'today_requests',
        key: 'today_requests',
        sorter: (a, b) => a.today_requests - b.today_requests,
    },
]

const logsColumns = [
    {
        title: 'Método',
        dataIndex: 'method',
        key: 'method',
        width: 80,
    },
    {
        title: 'Endpoint',
        dataIndex: 'endpoint',
        key: 'endpoint',
    },
    {
        title: 'Servicio',
        dataIndex: 'service_name',
        key: 'service_name',
    },
    {
        title: 'Oficina',
        dataIndex: 'office_name',
        key: 'office_name',
    },
    {
        title: 'Estado',
        dataIndex: 'response_code',
        key: 'response_code',
        width: 80,
    },
    {
        title: 'IP',
        dataIndex: 'ip',
        key: 'ip',
        width: 120,
    },
    {
        title: 'Fecha',
        dataIndex: 'created_at',
        key: 'created_at',
        width: 150,
    },
]

// Methods
const fetchDashboardData = async () => {
    try {
        loading.value = true
        
        // Fetch KPIs
        const kpiResponse = await axios.get('/api/dashboard/kpis')
        kpis.value = kpiResponse.data.data
        
        // Fetch analytics
        const analyticsResponse = await axios.get('/api/dashboard/analytics')
        analytics.value = analyticsResponse.data.data
        
        loading.value = false
        
        // Initialize charts after data is loaded
        await nextTick()
        initializeCharts()
        
    } catch (error) {
        console.error('Error fetching dashboard data:', error)
        loading.value = false
    }
}

const fetchServicePerformance = async () => {
    try {
        performanceLoading.value = true
        const response = await axios.get('/api/dashboard/service-performance')
        servicePerformance.value = response.data.data
        performanceLoading.value = false
    } catch (error) {
        console.error('Error fetching service performance:', error)
        performanceLoading.value = false
    }
}

const fetchRecentLogs = async () => {
    try {
        logsLoading.value = true
        const response = await axios.get('/api/dashboard/recent-logs?limit=50')
        recentLogs.value = response.data.data
        logsLoading.value = false
    } catch (error) {
        console.error('Error fetching recent logs:', error)
        logsLoading.value = false
    }
}

const initializeCharts = () => {
    // Daily Usage Chart
    const dailyChartDom = document.getElementById('dailyUsageChart')
    if (dailyChartDom && analytics.value.daily_usage) {
        dailyUsageChart = echarts.init(dailyChartDom)
        const dailyOption = {
            tooltip: {
                trigger: 'axis'
            },
            legend: {
                data: ['Total', 'Exitosas', 'Fallidas']
            },
            xAxis: {
                type: 'category',
                data: analytics.value.daily_usage.map(item => item.date)
            },
            yAxis: {
                type: 'value'
            },
            series: [
                {
                    name: 'Total',
                    type: 'line',
                    data: analytics.value.daily_usage.map(item => item.total_requests),
                    smooth: true
                },
                {
                    name: 'Exitosas',
                    type: 'line',
                    data: analytics.value.daily_usage.map(item => item.successful_requests),
                    smooth: true
                },
                {
                    name: 'Fallidas',
                    type: 'line',
                    data: analytics.value.daily_usage.map(item => item.failed_requests),
                    smooth: true
                }
            ]
        }
        dailyUsageChart.setOption(dailyOption)
    }
    
    // Service Usage Chart (Pie)
    const serviceChartDom = document.getElementById('serviceUsageChart')
    if (serviceChartDom && analytics.value.service_usage) {
        serviceUsageChart = echarts.init(serviceChartDom)
        const serviceOption = {
            tooltip: {
                trigger: 'item'
            },
            series: [
                {
                    type: 'pie',
                    radius: '50%',
                    data: analytics.value.service_usage.map(item => ({
                        value: item.requests,
                        name: item.service_name
                    })),
                    emphasis: {
                        itemStyle: {
                            shadowBlur: 10,
                            shadowOffsetX: 0,
                            shadowColor: 'rgba(0, 0, 0, 0.5)'
                        }
                    }
                }
            ]
        }
        serviceUsageChart.setOption(serviceOption)
    }
    
    // Hourly Usage Chart
    const hourlyChartDom = document.getElementById('hourlyUsageChart')
    if (hourlyChartDom && analytics.value.hourly_usage) {
        hourlyUsageChart = echarts.init(hourlyChartDom)
        const hourlyOption = {
            tooltip: {
                trigger: 'axis'
            },
            xAxis: {
                type: 'category',
                data: Array.from({length: 24}, (_, i) => `${i}:00`)
            },
            yAxis: {
                type: 'value'
            },
            series: [
                {
                    name: 'Peticiones',
                    type: 'bar',
                    data: Array.from({length: 24}, (_, i) => {
                        const hourData = analytics.value.hourly_usage.find(h => h.hour === i)
                        return hourData ? hourData.requests : 0
                    })
                }
            ]
        }
        hourlyUsageChart.setOption(hourlyOption)
    }
}

// Utility functions
const formatNumber = (num) => {
    return new Intl.NumberFormat('es-ES').format(num)
}

const formatDateTime = (dateString) => {
    return new Date(dateString).toLocaleString('es-ES')
}

const getSuccessRateTrend = (rate) => {
    if (rate >= 95) return 'positive'
    if (rate >= 85) return 'neutral'
    return 'negative'
}

const getServicePercentage = (requests) => {
    const maxRequests = Math.max(...(kpis.value.top_services || []).map(s => s.requests))
    return maxRequests > 0 ? Math.round((requests / maxRequests) * 100) : 0
}

const getProgressStatus = (rate) => {
    if (parseFloat(rate) >= 95) return 'success'
    if (parseFloat(rate) >= 85) return 'normal'
    return 'exception'
}

const getStatusColor = (status) => {
    if (status >= 200 && status < 300) return 'success'
    if (status >= 400 && status < 500) return 'warning'
    if (status >= 500) return 'error'
    return 'default'
}

// Lifecycle
onMounted(() => {
    fetchDashboardData()
    fetchServicePerformance()
    fetchRecentLogs()
})
</script>

<style scoped>
/* KPI Section */
.kpi-section {
    margin-bottom: 24px;
}

.kpi-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}

.kpi-content {
    display: flex;
    align-items: center;
    padding: 8px 0;
}

.kpi-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin-right: 16px;
    color: white;
}

.requests-card .kpi-icon {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.services-card .kpi-icon {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.success-card .kpi-icon {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.plans-card .kpi-icon {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.kpi-stats h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #1f2937;
    line-height: 1.2;
}

.kpi-stats p {
    margin: 4px 0 8px 0;
    font-size: 14px;
    color: #6b7280;
    font-weight: 500;
}

.kpi-trend {
    font-size: 12px;
    font-weight: 500;
    padding: 2px 8px;
    border-radius: 12px;
    display: inline-block;
}

.kpi-trend.positive {
    background-color: #dcfce7;
    color: #166534;
}

.kpi-trend.neutral {
    background-color: #fef3c7;
    color: #92400e;
}

.kpi-trend.negative {
    background-color: #fee2e2;
    color: #991b1b;
}

/* Charts Section */
.charts-section {
    margin-bottom: 24px;
}

.chart-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.chart-card :deep(.ant-card-head) {
    border-bottom: 1px solid #f0f0f0;
    background: #fafafa;
    border-radius: 12px 12px 0 0;
}

.chart-card :deep(.ant-card-head-title) {
    font-weight: 600;
    color: #1f2937;
}

/* Top Services List */
.top-services-list {
    padding: 8px 0;
}

.service-item {
    display: flex;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.service-item:last-child {
    border-bottom: none;
}

.service-rank {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
    margin-right: 12px;
    flex-shrink: 0;
}

.service-info {
    flex: 1;
    margin-right: 12px;
}

.service-name {
    font-weight: 600;
    color: #1f2937;
    font-size: 14px;
    margin-bottom: 4px;
}

.service-requests {
    font-size: 12px;
    color: #6b7280;
}

.service-progress {
    width: 100px;
    flex-shrink: 0;
}

/* Performance Section */
.performance-section {
    margin-bottom: 24px;
}

.performance-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.performance-card :deep(.ant-card-head) {
    border-bottom: 1px solid #f0f0f0;
    background: #fafafa;
    border-radius: 12px 12px 0 0;
}

.performance-card :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
}

.performance-card :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fafc;
}

/* Logs Section */
.logs-section {
    margin-bottom: 24px;
}

.logs-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.logs-card :deep(.ant-card-head) {
    border-bottom: 1px solid #f0f0f0;
    background: #fafafa;
    border-radius: 12px 12px 0 0;
}

.logs-card :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
}

.logs-card :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fafc;
}

.logs-card :deep(.ant-table-small .ant-table-tbody > tr > td) {
    padding: 8px;
}

/* Responsive */
@media (max-width: 768px) {
    .kpi-content {
        flex-direction: column;
        text-align: center;
    }
    
    .kpi-icon {
        margin-right: 0;
        margin-bottom: 12px;
    }
    
    .service-item {
        flex-direction: column;
        text-align: center;
        padding: 16px 0;
    }
    
    .service-rank {
        margin-right: 0;
        margin-bottom: 8px;
    }
    
    .service-info {
        margin-right: 0;
        margin-bottom: 8px;
    }
    
    .service-progress {
        width: 100%;
    }
}

/* Chart container adjustments */
#dailyUsageChart,
#serviceUsageChart,
#hourlyUsageChart {
    min-height: 300px;
}

/* Loading states */
.kpi-card.ant-card-loading .kpi-content {
    opacity: 0.6;
}

/* Custom card styles for better visual hierarchy */
.chart-card,
.performance-card,
.logs-card {
    margin-bottom: 0;
}

.chart-card :deep(.ant-card-body),
.performance-card :deep(.ant-card-body),
.logs-card :deep(.ant-card-body) {
    padding: 16px;
}

/* Status indicators */
.logs-card :deep(.ant-tag) {
    border-radius: 4px;
    font-weight: 500;
}

.performance-card :deep(.ant-progress-success-bg),
.performance-card :deep(.ant-progress-bg) {
    border-radius: 4px;
}

/* Table enhancements */
.performance-card :deep(.ant-table),
.logs-card :deep(.ant-table) {
    border-radius: 8px;
    overflow: hidden;
}

.performance-card :deep(.ant-table-container),
.logs-card :deep(.ant-table-container) {
    border-radius: 8px;
}
</style>

