<template>
    <Layout :pagina="'Gestión de Servicios'">
        <!-- Actions Header -->
        <div class="actions-header">
            <a-row justify="space-between" align="middle" class="header-row">
                <a-col>
                    <h2 class="page-title">Servicios de la Plataforma</h2>
                    <p class="page-description">Administra y monitorea todos los servicios disponibles</p>
                </a-col>
                <a-col>
                    <a-space>
                        <a-button type="default" @click="refreshData">
                            <template #icon><reload-outlined /></template>
                            Actualizar
                        </a-button>
                        <a-button type="primary" @click="showCreateModal">
                            <template #icon><plus-outlined /></template>
                            Nuevo Servicio
                        </a-button>
                    </a-space>
                </a-col>
            </a-row>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-section">
            <a-row :gutter="[16, 16]">
                <a-col :xs="24" :sm="12" :md="6">
                    <a-card class="stat-card active-card">
                        <div class="stat-content">
                            <div class="stat-icon">
                                <api-outlined />
                            </div>
                            <div class="stat-info">
                                <h3>{{ services.filter(s => s.status === 'active').length }}</h3>
                                <p>Servicios Activos</p>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                <a-col :xs="24" :sm="12" :md="6">
                    <a-card class="stat-card maintenance-card">
                        <div class="stat-content">
                            <div class="stat-icon">
                                <tool-outlined />
                            </div>
                            <div class="stat-info">
                                <h3>{{ services.filter(s => s.status === 'maintenance').length }}</h3>
                                <p>En Mantenimiento</p>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                <a-col :xs="24" :sm="12" :md="6">
                    <a-card class="stat-card inactive-card">
                        <div class="stat-content">
                            <div class="stat-icon">
                                <stop-outlined />
                            </div>
                            <div class="stat-info">
                                <h3>{{ services.filter(s => s.status === 'inactive').length }}</h3>
                                <p>Inactivos</p>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                <a-col :xs="24" :sm="12" :md="6">
                    <a-card class="stat-card total-card">
                        <div class="stat-content">
                            <div class="stat-icon">
                                <cloud-server-outlined />
                            </div>
                            <div class="stat-info">
                                <h3>{{ services.length }}</h3>
                                <p>Total Servicios</p>
                            </div>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- Filters and Search -->
        <div class="filters-section">
            <a-card class="filters-card">
                <a-row :gutter="[16, 16]" align="middle">
                    <a-col :xs="24" :sm="8" :md="6">
                        <a-input-search
                            v-model:value="searchTerm"
                            placeholder="Buscar servicios..."
                            @search="handleSearch"
                            allow-clear
                        />
                    </a-col>
                    <a-col :xs="24" :sm="8" :md="4">
                        <a-select
                            v-model:value="statusFilter"
                            placeholder="Estado"
                            style="width: 100%"
                            allow-clear
                            @change="handleFilters"
                        >
                            <a-select-option value="active">Activo</a-select-option>
                            <a-select-option value="inactive">Inactivo</a-select-option>
                            <a-select-option value="maintenance">Mantenimiento</a-select-option>
                        </a-select>
                    </a-col>
                    <a-col :xs="24" :sm="8" :md="4">
                        <a-select
                            v-model:value="categoryFilter"
                            placeholder="Categoría"
                            style="width: 100%"
                            allow-clear
                            @change="handleFilters"
                        >
                            <a-select-option value="identity">Identidad</a-select-option>
                            <a-select-option value="education">Educación</a-select-option>
                            <a-select-option value="health">Salud</a-select-option>
                            <a-select-option value="finance">Finanzas</a-select-option>
                        </a-select>
                    </a-col>
                </a-row>
            </a-card>
        </div>

        <!-- Services Table -->
        <div class="table-section">
            <a-card class="table-card">
                <a-table
                    :dataSource="filteredServices"
                    :columns="columns"
                    :loading="loading"
                    :pagination="{
                        pageSize: 10,
                        showSizeChanger: true,
                        showQuickJumper: true,
                        showTotal: (total, range) => `${range[0]}-${range[1]} de ${total} servicios`
                    }"
                    :scroll="{ x: 1200 }"
                    size="middle"
                    @change="handleTableChange"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'nombre'">
                            <div class="service-name-cell">
                                <a-typography-text strong>{{ record.nombre }}</a-typography-text>
                                <br>
                                <a-typography-text type="secondary" class="service-description">
                                    {{ record.descripcion }}
                                </a-typography-text>
                            </div>
                        </template>
                        
                        <template v-else-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)">
                                {{ getStatusLabel(record.status) }}
                            </a-tag>
                        </template>
                        
                        <template v-else-if="column.key === 'endpoint'">
                            <a-typography-text code copyable>{{ record.endpoint }}</a-typography-text>
                        </template>
                        
                        <template v-else-if="column.key === 'usage_today'">
                            <a-statistic 
                                :value="record.usage_today || 0" 
                                :value-style="{ fontSize: '14px' }"
                                suffix="req"
                            />
                        </template>
                        
                        <template v-else-if="column.key === 'created_at'">
                            {{ formatDate(record.created_at) }}
                        </template>
                        
                        <template v-else-if="column.key === 'actions'">
                            <a-space>
                                <a-tooltip title="Ver detalles">
                                    <a-button type="text" size="small" @click="viewService(record)">
                                        <template #icon><eye-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-tooltip title="Editar">
                                    <a-button type="text" size="small" @click="editService(record)">
                                        <template #icon><edit-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-tooltip title="Configuración">
                                    <a-button type="text" size="small" @click="configureService(record)">
                                        <template #icon><setting-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-popconfirm
                                    :title="`¿Estás seguro de ${record.status === 'active' ? 'desactivar' : 'activar'} este servicio?`"
                                    ok-text="Sí"
                                    cancel-text="No"
                                    @confirm="toggleServiceStatus(record)"
                                >
                                    <a-tooltip :title="record.status === 'active' ? 'Desactivar' : 'Activar'">
                                        <a-button 
                                            type="text" 
                                            size="small"
                                            :danger="record.status === 'active'"
                                        >
                                            <template #icon>
                                                <stop-outlined v-if="record.status === 'active'" />
                                                <play-circle-outlined v-else />
                                            </template>
                                        </a-button>
                                    </a-tooltip>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- Service Detail Modal -->
        <a-modal
            v-model:open="detailModalVisible"
            title="Detalles del Servicio"
            width="800px"
            :footer="null"
        >
            <div v-if="selectedService" class="service-detail">
                <a-descriptions :column="2" bordered>
                    <a-descriptions-item label="Nombre">{{ selectedService.nombre }}</a-descriptions-item>
                    <a-descriptions-item label="Estado">
                        <a-tag :color="getStatusColor(selectedService.status)">
                            {{ getStatusLabel(selectedService.status) }}
                        </a-tag>
                    </a-descriptions-item>
                    <a-descriptions-item label="Descripción" :span="2">
                        {{ selectedService.descripcion }}
                    </a-descriptions-item>
                    <a-descriptions-item label="Endpoint">
                        <a-typography-text code copyable>{{ selectedService.endpoint }}</a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="Documentación">
                        <a :href="selectedService.documentation_url" target="_blank" v-if="selectedService.documentation_url">
                            Ver documentación <link-outlined />
                        </a>
                        <span v-else>-</span>
                    </a-descriptions-item>
                    <a-descriptions-item label="Peticiones Hoy">{{ selectedService.usage_today || 0 }}</a-descriptions-item>
                    <a-descriptions-item label="Fecha de Creación">{{ formatDate(selectedService.created_at) }}</a-descriptions-item>
                </a-descriptions>

                <!-- Usage Chart for Service -->
                <div class="service-usage-chart" style="margin-top: 24px;">
                    <h4>Uso en los últimos 7 días</h4>
                    <div id="serviceUsageDetailChart" style="height: 300px; margin-top: 16px;"></div>
                </div>
            </div>
        </a-modal>

        <!-- Create/Edit Service Modal -->
        <a-modal
            v-model:open="createModalVisible"
            :title="editingService ? 'Editar Servicio' : 'Crear Nuevo Servicio'"
            width="600px"
            @ok="handleSubmit"
            @cancel="handleCancel"
        >
            <a-form
                ref="formRef"
                :model="serviceForm"
                :rules="formRules"
                layout="vertical"
            >
                <a-form-item label="Nombre del Servicio" name="nombre">
                    <a-input v-model:value="serviceForm.nombre" placeholder="Ej: API RENIEC DNI" />
                </a-form-item>

                <a-form-item label="Descripción" name="descripcion">
                    <a-textarea 
                        v-model:value="serviceForm.descripcion" 
                        placeholder="Describe el servicio..."
                        :rows="3"
                    />
                </a-form-item>

                <a-form-item label="Endpoint" name="endpoint">
                    <a-input v-model:value="serviceForm.endpoint" placeholder="/api/service-endpoint" />
                </a-form-item>

                <a-form-item label="URL de Documentación" name="documentation_url">
                    <a-input v-model:value="serviceForm.documentation_url" placeholder="https://docs.example.com" />
                </a-form-item>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="Estado" name="status">
                            <a-select v-model:value="serviceForm.status">
                                <a-select-option value="active">Activo</a-select-option>
                                <a-select-option value="inactive">Inactivo</a-select-option>
                                <a-select-option value="maintenance">Mantenimiento</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="Categoría" name="categoria">
                            <a-select v-model:value="serviceForm.categoria">
                                <a-select-option value="identity">Identidad</a-select-option>
                                <a-select-option value="education">Educación</a-select-option>
                                <a-select-option value="health">Salud</a-select-option>
                                <a-select-option value="finance">Finanzas</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
    </Layout>
</template>

<script setup>
import Layout from '../../Layouts/LayoutAdmin.vue'
import { ref, onMounted, computed, nextTick } from 'vue'
import axios from 'axios'
import * as echarts from 'echarts'
import {
    PlusOutlined,
    ReloadOutlined,
    EyeOutlined,
    EditOutlined,
    SettingOutlined,
    StopOutlined,
    PlayCircleOutlined,
    ApiOutlined,
    ToolOutlined,
    CloudServerOutlined,
    LinkOutlined
} from '@ant-design/icons-vue'

// Reactive data
const loading = ref(true)
const services = ref([])
const searchTerm = ref('')
const statusFilter = ref(undefined)
const categoryFilter = ref(undefined)
const detailModalVisible = ref(false)
const createModalVisible = ref(false)
const selectedService = ref(null)
const editingService = ref(false)
const formRef = ref()

// Service form
const serviceForm = ref({
    nombre: '',
    descripcion: '',
    endpoint: '',
    documentation_url: '',
    status: 'active',
    categoria: 'identity'
})

// Form rules
const formRules = {
    nombre: [{ required: true, message: 'Por favor ingresa el nombre del servicio' }],
    descripcion: [{ required: true, message: 'Por favor ingresa una descripción' }],
    endpoint: [{ required: true, message: 'Por favor ingresa el endpoint' }],
    status: [{ required: true, message: 'Por favor selecciona un estado' }],
    categoria: [{ required: true, message: 'Por favor selecciona una categoría' }]
}

// Table columns
const columns = [
    {
        title: 'Servicio',
        dataIndex: 'nombre',
        key: 'nombre',
        width: 300,
        sorter: (a, b) => a.nombre.localeCompare(b.nombre),
    },
    {
        title: 'Estado',
        dataIndex: 'status',
        key: 'status',
        width: 120,
        filters: [
            { text: 'Activo', value: 'active' },
            { text: 'Inactivo', value: 'inactive' },
            { text: 'Mantenimiento', value: 'maintenance' },
        ],
    },
    {
        title: 'Endpoint',
        dataIndex: 'endpoint',
        key: 'endpoint',
        width: 200,
    },
    {
        title: 'Uso Hoy',
        dataIndex: 'usage_today',
        key: 'usage_today',
        width: 100,
        sorter: (a, b) => (a.usage_today || 0) - (b.usage_today || 0),
    },
    {
        title: 'Fecha Creación',
        dataIndex: 'created_at',
        key: 'created_at',
        width: 120,
        sorter: (a, b) => new Date(a.created_at) - new Date(b.created_at),
    },
    {
        title: 'Acciones',
        key: 'actions',
        width: 180,
        fixed: 'right',
    },
]

// Computed
const filteredServices = computed(() => {
    let filtered = [...services.value]
    
    if (searchTerm.value) {
        const search = searchTerm.value.toLowerCase()
        filtered = filtered.filter(service => 
            service.nombre.toLowerCase().includes(search) ||
            service.descripcion.toLowerCase().includes(search) ||
            service.endpoint.toLowerCase().includes(search)
        )
    }
    
    if (statusFilter.value) {
        filtered = filtered.filter(service => service.status === statusFilter.value)
    }
    
    if (categoryFilter.value) {
        filtered = filtered.filter(service => service.categoria === categoryFilter.value)
    }
    
    return filtered
})

// Methods
const fetchServices = async () => {
    try {
        loading.value = true
        // Mock data for now - replace with actual API call
        const response = {
            data: [
                {
                    id: 1,
                    nombre: 'API RENIEC DNI',
                    descripcion: 'Servicio de consulta de datos de identidad por DNI',
                    endpoint: '/api/reniec-dni',
                    documentation_url: 'https://docs.pide.gob.pe/reniec',
                    status: 'active',
                    categoria: 'identity',
                    usage_today: 1245,
                    created_at: '2024-01-15T08:00:00Z'
                },
                {
                    id: 2,
                    nombre: 'API SUNEDU Grado',
                    descripcion: 'Consulta de títulos y grados académicos',
                    endpoint: '/api/sunedu-grado',
                    documentation_url: 'https://docs.pide.gob.pe/sunedu',
                    status: 'active',
                    categoria: 'education',
                    usage_today: 892,
                    created_at: '2024-01-20T10:30:00Z'
                },
                {
                    id: 3,
                    nombre: 'API SIS Seguro',
                    descripcion: 'Verificación de afiliación al SIS',
                    endpoint: '/api/sis-seguro',
                    documentation_url: null,
                    status: 'maintenance',
                    categoria: 'health',
                    usage_today: 0,
                    created_at: '2024-02-01T14:15:00Z'
                }
            ]
        }
        services.value = response.data
        loading.value = false
    } catch (error) {
        console.error('Error fetching services:', error)
        loading.value = false
    }
}

const refreshData = () => {
    fetchServices()
}

const handleSearch = () => {
    // Search is reactive through computed property
}

const handleFilters = () => {
    // Filters are reactive through computed property
}

const handleTableChange = (pagination, filters, sorter) => {
    // Handle table changes if needed
}

const viewService = (service) => {
    selectedService.value = service
    detailModalVisible.value = true
    
    // Initialize chart after modal is shown
    nextTick(() => {
        initServiceDetailChart()
    })
}

const editService = (service) => {
    editingService.value = true
    serviceForm.value = { ...service }
    createModalVisible.value = true
}

const configureService = (service) => {
    // Open service configuration
    console.log('Configure service:', service)
}

const toggleServiceStatus = async (service) => {
    try {
        const newStatus = service.status === 'active' ? 'inactive' : 'active'
        // Mock API call
        console.log(`Toggling service ${service.id} status to ${newStatus}`)
        service.status = newStatus
    } catch (error) {
        console.error('Error toggling service status:', error)
    }
}

const showCreateModal = () => {
    editingService.value = false
    serviceForm.value = {
        nombre: '',
        descripcion: '',
        endpoint: '',
        documentation_url: '',
        status: 'active',
        categoria: 'identity'
    }
    createModalVisible.value = true
}

const handleSubmit = async () => {
    try {
        const valid = await formRef.value.validate()
        if (valid) {
            // Mock API call
            console.log('Submitting service:', serviceForm.value)
            createModalVisible.value = false
            await refreshData()
        }
    } catch (error) {
        console.error('Form validation failed:', error)
    }
}

const handleCancel = () => {
    createModalVisible.value = false
    formRef.value?.resetFields()
}

const initServiceDetailChart = () => {
    const chartDom = document.getElementById('serviceUsageDetailChart')
    if (chartDom) {
        const chart = echarts.init(chartDom)
        
        // Mock data for the last 7 days
        const dates = Array.from({length: 7}, (_, i) => {
            const date = new Date()
            date.setDate(date.getDate() - (6 - i))
            return date.toISOString().split('T')[0]
        })
        
        const data = [120, 98, 150, 200, 180, 165, selectedService.value?.usage_today || 0]
        
        const option = {
            tooltip: {
                trigger: 'axis'
            },
            xAxis: {
                type: 'category',
                data: dates
            },
            yAxis: {
                type: 'value'
            },
            series: [{
                name: 'Peticiones',
                type: 'line',
                data: data,
                smooth: true,
                areaStyle: {}
            }]
        }
        
        chart.setOption(option)
    }
}

// Utility functions
const getStatusColor = (status) => {
    const colors = {
        active: 'success',
        inactive: 'error',
        maintenance: 'warning'
    }
    return colors[status] || 'default'
}

const getStatusLabel = (status) => {
    const labels = {
        active: 'Activo',
        inactive: 'Inactivo',
        maintenance: 'Mantenimiento'
    }
    return labels[status] || status
}

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('es-ES')
}

// Lifecycle
onMounted(() => {
    fetchServices()
})
</script>

<style scoped>
.actions-header {
    margin-bottom: 24px;
}

.page-title {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
    color: #1f2937;
}

.page-description {
    margin: 4px 0 0 0;
    color: #6b7280;
    font-size: 14px;
}

.stats-section {
    margin-bottom: 24px;
}

.stat-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}

.stat-content {
    display: flex;
    align-items: center;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-right: 16px;
    color: white;
}

.active-card .stat-icon {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.maintenance-card .stat-icon {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.inactive-card .stat-icon {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.total-card .stat-icon {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

.stat-info h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    color: #1f2937;
    line-height: 1.2;
}

.stat-info p {
    margin: 4px 0 0 0;
    font-size: 14px;
    color: #6b7280;
    font-weight: 500;
}

.filters-section {
    margin-bottom: 24px;
}

.filters-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
}

.table-section {
    margin-bottom: 24px;
}

.table-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.table-card :deep(.ant-table) {
    border-radius: 8px;
}

.table-card :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
}

.table-card :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fafc;
}

.service-name-cell .service-description {
    font-size: 12px;
    max-width: 250px;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.service-detail {
    padding: 16px 0;
}

.service-usage-chart h4 {
    margin: 0 0 16px 0;
    font-size: 16px;
    font-weight: 600;
    color: #1f2937;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stat-content {
        flex-direction: column;
        text-align: center;
    }
    
    .stat-icon {
        margin-right: 0;
        margin-bottom: 12px;
    }
    
    .header-row {
        flex-direction: column;
        gap: 16px;
        align-items: flex-start;
    }
}
</style>