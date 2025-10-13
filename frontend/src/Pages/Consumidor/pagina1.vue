<template>
  <a-layout-content style="padding: 24px">
    <!-- Header -->
    <div class="page-header">
      <a-row :gutter="24" align="middle">
        <a-col :span="18">
          <a-typography-title :level="2">
            <UnorderedListOutlined />
            Mis Solicitudes
          </a-typography-title>
          <a-typography-paragraph type="secondary">
            Gestiona y monitorea el estado de todas tus solicitudes de servicios
          </a-typography-paragraph>
        </a-col>
        <a-col :span="6">
          <a-button type="primary" size="large" @click="showNewRequestModal = true">
            <PlusOutlined />
            Nueva Solicitud
          </a-button>
        </a-col>
      </a-row>
    </div>

    <!-- Stats Cards -->
    <a-row :gutter="24" class="stats-row">
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Total Solicitudes"
            :value="stats.total"
            :prefix="h(FileTextOutlined)"
            :value-style="{ color: '#1890ff' }"
          />
        </a-card>
      </a-col>
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Pendientes"
            :value="stats.pending"
            :prefix="h(ClockCircleOutlined)"
            :value-style="{ color: '#faad14' }"
          />
        </a-card>
      </a-col>
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="En Proceso"
            :value="stats.inProgress"
            :prefix="h(SyncOutlined)"
            :value-style="{ color: '#1890ff' }"
          />
        </a-card>
      </a-col>
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Completadas"
            :value="stats.completed"
            :prefix="h(CheckCircleOutlined)"
            :value-style="{ color: '#52c41a' }"
          />
        </a-card>
      </a-col>
    </a-row>

    <!-- Filters -->
    <a-card :bordered="false" class="filters-card">
      <a-row :gutter="16" align="middle">
        <a-col :span="6">
          <a-input-search
            v-model:value="filters.search"
            placeholder="Buscar solicitudes..."
            @search="handleSearch"
          >
            <template #prefix>
              <SearchOutlined />
            </template>
          </a-input-search>
        </a-col>
        <a-col :span="4">
          <a-select
            v-model:value="filters.status"
            placeholder="Estado"
            style="width: 100%"
            @change="handleFilterChange"
          >
            <a-select-option value="">Todos los estados</a-select-option>
            <a-select-option value="pending">Pendiente</a-select-option>
            <a-select-option value="in_review">En Revisión</a-select-option>
            <a-select-option value="approved">Aprobado</a-select-option>
            <a-select-option value="in_progress">En Proceso</a-select-option>
            <a-select-option value="completed">Completado</a-select-option>
            <a-select-option value="cancelled">Cancelado</a-select-option>
            <a-select-option value="rejected">Rechazado</a-select-option>
          </a-select>
        </a-col>
        <a-col :span="4">
          <a-select
            v-model:value="filters.priority"
            placeholder="Prioridad"
            style="width: 100%"
            @change="handleFilterChange"
          >
            <a-select-option value="">Todas las prioridades</a-select-option>
            <a-select-option value="low">Baja</a-select-option>
            <a-select-option value="medium">Media</a-select-option>
            <a-select-option value="high">Alta</a-select-option>
            <a-select-option value="urgent">Urgente</a-select-option>
          </a-select>
        </a-col>
        <a-col :span="4">
          <a-range-picker
            v-model:value="filters.dateRange"
            format="DD/MM/YYYY"
            placeholder="[Fecha inicio, Fecha fin]"
            @change="handleFilterChange"
          />
        </a-col>
        <a-col :span="4">
          <a-select
            v-model:value="filters.sortBy"
            placeholder="Ordenar por"
            style="width: 100%"
            @change="handleFilterChange"
          >
            <a-select-option value="recent">Más recientes</a-select-option>
            <a-select-option value="oldest">Más antiguas</a-select-option>
            <a-select-option value="priority">Prioridad</a-select-option>
            <a-select-option value="status">Estado</a-select-option>
          </a-select>
        </a-col>
        <a-col :span="2">
          <a-tooltip title="Actualizar">
            <a-button 
              :icon="h(ReloadOutlined)" 
              @click="loadRequests"
              :loading="loading"
            />
          </a-tooltip>
        </a-col>
      </a-row>
    </a-card>

    <!-- Requests List -->
    <a-spin :spinning="loading">
      <a-list
        :data-source="paginatedRequests"
        :pagination="{
          current: pagination.current,
          pageSize: pagination.pageSize,
          total: filteredRequests.length,
          showSizeChanger: true,
          showQuickJumper: true,
          showTotal: (total, range) => `${range[0]}-${range[1]} de ${total} solicitudes`,
        }"
        @change="handlePaginationChange"
      >
        <template #renderItem="{ item }">
          <a-list-item
            :actions="[
              { 
                icon: h(EyeOutlined), 
                text: 'Ver Detalles', 
                click: () => handleViewRequest(item) 
              },
              { 
                icon: h(MessageOutlined), 
                text: 'Comentarios', 
                click: () => handleViewComments(item),
                disabled: !item.comments || item.comments.length === 0
              },
              { 
                icon: h(DeleteOutlined), 
                text: 'Cancelar', 
                click: () => handleCancelRequest(item),
                disabled: !['pending', 'in_review'].includes(item.status),
                danger: true
              }
            ]"
          >
            <a-list-item-meta>
              <template #avatar>
                <a-badge 
                  :count="item.priority === 'urgent' ? '!' : (item.priority === 'high' ? '!' : 0)"
                  :color="item.priority === 'urgent' ? 'red' : 'orange'"
                >
                  <a-avatar
                    :style="{ backgroundColor: getCategoryColor(item.service?.category) }"
                  >
                    <template #icon>
                      <component :is="getCategoryIcon(item.service?.category)" />
                    </template>
                  </a-avatar>
                </a-badge>
              </template>
              
              <template #title>
                <a-space>
                  <span>{{ item.service?.name }}</span>
                  <a-tag :color="getStatusConfig(item.status).color">
                    {{ getStatusConfig(item.status).label }}
                  </a-tag>
                  <a-tag 
                    :color="getPriorityColor(item.priority)"
                    v-if="item.priority && item.priority !== 'medium'"
                  >
                    {{ getPriorityLabel(item.priority) }}
                  </a-tag>
                </a-space>
              </template>
              
              <template #description>
                <div class="request-description">
                  <p><strong>ID:</strong> {{ item.id }}</p>
                  <p><strong>Solicitado:</strong> {{ formatDate(item.created_at) }}</p>
                  <p v-if="item.notes"><strong>Notas:</strong> {{ item.notes }}</p>
                  <p v-if="item.estimated_completion">
                    <strong>Estimación:</strong> {{ formatDate(item.estimated_completion) }}
                  </p>
                </div>
              </template>
            </a-list-item-meta>
            
            <!-- Progress Indicator -->
            <div class="request-progress">
              <RequestStatusTracker :request="item" />
            </div>
          </a-list-item>
        </template>
      </a-list>
    </a-spin>

    <!-- Request Details Modal -->
    <a-modal
      v-model:open="showRequestDetails"
      :title="`Solicitud #${selectedRequest?.id}`"
      :footer="null"
      width="900px"
    >
      <template v-if="selectedRequest">
        <a-descriptions :column="2" bordered>
          <a-descriptions-item label="Servicio" :span="2">
            <a-space>
              <a-avatar :style="{ backgroundColor: getCategoryColor(selectedRequest.service?.category) }">
                <template #icon>
                  <component :is="getCategoryIcon(selectedRequest.service?.category)" />
                </template>
              </a-avatar>
              {{ selectedRequest.service?.name }}
            </a-space>
          </a-descriptions-item>
          <a-descriptions-item label="Estado">
            <a-tag :color="getStatusConfig(selectedRequest.status).color">
              {{ getStatusConfig(selectedRequest.status).label }}
            </a-tag>
          </a-descriptions-item>
          <a-descriptions-item label="Prioridad">
            <a-tag :color="getPriorityColor(selectedRequest.priority)">
              {{ getPriorityLabel(selectedRequest.priority) }}
            </a-tag>
          </a-descriptions-item>
          <a-descriptions-item label="Fecha de Solicitud">
            {{ formatDate(selectedRequest.created_at) }}
          </a-descriptions-item>
          <a-descriptions-item label="Última Actualización">
            {{ formatDate(selectedRequest.updated_at) }}
          </a-descriptions-item>
          <a-descriptions-item label="Estimación" v-if="selectedRequest.estimated_completion">
            {{ formatDate(selectedRequest.estimated_completion) }}
          </a-descriptions-item>
          <a-descriptions-item label="Proveedor" v-if="selectedRequest.assigned_to">
            <a-space>
              <a-avatar :src="selectedRequest.assigned_to.avatar">
                {{ selectedRequest.assigned_to.name?.charAt(0) }}
              </a-avatar>
              {{ selectedRequest.assigned_to.name }}
            </a-space>
          </a-descriptions-item>
          <a-descriptions-item label="Notas" :span="2" v-if="selectedRequest.notes">
            {{ selectedRequest.notes }}
          </a-descriptions-item>
        </a-descriptions>
        
        <!-- Progress Tracker -->
        <div style="margin-top: 24px">
          <a-typography-title :level="4">Progreso de la Solicitud</a-typography-title>
          <RequestStatusTracker :request="selectedRequest" :detailed="true" />
        </div>
        
        <!-- Comments Section -->
        <div style="margin-top: 24px" v-if="selectedRequest.comments && selectedRequest.comments.length > 0">
          <a-typography-title :level="4">Comentarios</a-typography-title>
          <a-timeline>
            <a-timeline-item 
              v-for="comment in selectedRequest.comments" 
              :key="comment.id"
              :color="comment.type === 'system' ? 'blue' : 'green'"
            >
              <template #dot>
                <component 
                  :is="comment.type === 'system' ? InfoCircleOutlined : MessageOutlined" 
                  style="font-size: 16px"
                />
              </template>
              <div>
                <p><strong>{{ comment.author || 'Sistema' }}</strong> - {{ formatDate(comment.created_at) }}</p>
                <p>{{ comment.message }}</p>
              </div>
            </a-timeline-item>
          </a-timeline>
        </div>
      </template>
    </a-modal>

    <!-- New Request Modal -->
    <ServiceRequestForm
      v-model:visible="showNewRequestModal"
      @success="handleNewRequestSuccess"
    />
  </a-layout-content>
</template>

<script setup>
import { ref, reactive, computed, onMounted, h } from 'vue'
import {
  UnorderedListOutlined,
  PlusOutlined,
  FileTextOutlined,
  ClockCircleOutlined,
  SyncOutlined,
  CheckCircleOutlined,
  SearchOutlined,
  ReloadOutlined,
  EyeOutlined,
  MessageOutlined,
  DeleteOutlined,
  InfoCircleOutlined,
  BookOutlined,
  LaptopOutlined,
  ToolOutlined,
  HeartFilled,
  CarOutlined,
  ReadOutlined,
  CoffeeOutlined,
  SafetyCertificateOutlined,
  MoreOutlined
} from '@ant-design/icons-vue'
import RequestStatusTracker from '@/components/RequestStatusTracker.vue'
import ServiceRequestForm from '@/components/ServiceRequestForm.vue'
import {
  getStatusConfig,
  showSuccess,
  showError,
  showWarning
} from '@/utils/helpers'
import api, { apiEndpoints } from '@/utils/api'
import { mockRequests } from '@/utils/mockData'

const loading = ref(false)
const requests = ref([])
const selectedRequest = ref(null)
const showRequestDetails = ref(false)
const showNewRequestModal = ref(false)

// Filters
const filters = reactive({
  search: '',
  status: '',
  priority: '',
  dateRange: null,
  sortBy: 'recent'
})

// Pagination
const pagination = reactive({
  current: 1,
  pageSize: 10
})

// Stats
const stats = reactive({
  total: 0,
  pending: 0,
  inProgress: 0,
  completed: 0
})

// Computed
const filteredRequests = computed(() => {
  let filtered = [...requests.value]

  // Search filter
  if (filters.search) {
    const searchTerm = filters.search.toLowerCase()
    filtered = filtered.filter(request => 
      request.service?.name.toLowerCase().includes(searchTerm) ||
      request.id.toString().includes(searchTerm) ||
      request.notes?.toLowerCase().includes(searchTerm)
    )
  }

  // Status filter
  if (filters.status) {
    filtered = filtered.filter(request => request.status === filters.status)
  }

  // Priority filter
  if (filters.priority) {
    filtered = filtered.filter(request => request.priority === filters.priority)
  }

  // Date range filter
  if (filters.dateRange && filters.dateRange.length === 2) {
    const [startDate, endDate] = filters.dateRange
    filtered = filtered.filter(request => {
      const requestDate = new Date(request.created_at)
      return requestDate >= startDate && requestDate <= endDate
    })
  }

  // Sorting
  switch (filters.sortBy) {
    case 'recent':
      filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
      break
    case 'oldest':
      filtered.sort((a, b) => new Date(a.created_at) - new Date(b.created_at))
      break
    case 'priority':
      const priorityOrder = { urgent: 4, high: 3, medium: 2, low: 1 }
      filtered.sort((a, b) => (priorityOrder[b.priority] || 2) - (priorityOrder[a.priority] || 2))
      break
    case 'status':
      filtered.sort((a, b) => a.status.localeCompare(b.status))
      break
  }

  return filtered
})

const paginatedRequests = computed(() => {
  const start = (pagination.current - 1) * pagination.pageSize
  const end = start + pagination.pageSize
  return filteredRequests.value.slice(start, end)
})

// Methods
const loadRequests = async () => {
  try {
    loading.value = true
    // For demonstration, use mock data. In production, uncomment the API call below
    // const response = await api.get(apiEndpoints.requests.list)
    // requests.value = response.data.data || []
    
    // Using mock data for demonstration
    await new Promise(resolve => setTimeout(resolve, 500)) // Simulate API delay
    requests.value = mockRequests
    updateStats()
  } catch (error) {
    showError('Error al cargar las solicitudes')
    console.error('Error loading requests:', error)
  } finally {
    loading.value = false
  }
}

const updateStats = () => {
  stats.total = requests.value.length
  stats.pending = requests.value.filter(r => r.status === 'pending').length
  stats.inProgress = requests.value.filter(r => ['in_review', 'approved', 'in_progress'].includes(r.status)).length
  stats.completed = requests.value.filter(r => r.status === 'completed').length
}

const handleSearch = () => {
  pagination.current = 1
}

const handleFilterChange = () => {
  pagination.current = 1
}

const handlePaginationChange = () => {
  // Pagination handled by reactivity
}

const handleViewRequest = (request) => {
  selectedRequest.value = request
  showRequestDetails.value = true
}

const handleViewComments = (request) => {
  selectedRequest.value = request
  showRequestDetails.value = true
  // Could scroll to comments section
}

const handleCancelRequest = async (request) => {
  try {
    // TODO: Implement cancel request API call
    request.status = 'cancelled'
    showSuccess('Solicitud cancelada exitosamente')
    updateStats()
  } catch (error) {
    showError('Error al cancelar la solicitud')
  }
}

const handleNewRequestSuccess = () => {
  showSuccess('Nueva solicitud creada exitosamente')
  loadRequests()
}

// Helper functions
const formatDate = (dateString) => {
  if (!dateString) return 'No especificado'
  return new Date(dateString).toLocaleDateString('es-ES', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const getCategoryIcon = (category) => {
  const iconMap = {
    'academic': BookOutlined,
    'technology': LaptopOutlined,
    'maintenance': ToolOutlined,
    'administrative': FileTextOutlined,
    'health': HeartFilled,
    'transport': CarOutlined,
    'library': ReadOutlined,
    'food': CoffeeOutlined,
    'security': SafetyCertificateOutlined,
    'other': MoreOutlined
  }
  return iconMap[category] || MoreOutlined
}

const getCategoryColor = (category) => {
  const colorMap = {
    'academic': '#1890ff',
    'technology': '#722ed1',
    'maintenance': '#fa8c16',
    'administrative': '#13c2c2',
    'health': '#f5222d',
    'transport': '#52c41a',
    'library': '#eb2f96',
    'food': '#faad14',
    'security': '#1890ff',
    'other': '#8c8c8c'
  }
  return colorMap[category] || '#8c8c8c'
}

const getPriorityColor = (priority) => {
  const colorMap = {
    'urgent': 'red',
    'high': 'orange',
    'medium': 'blue',
    'low': 'gray'
  }
  return colorMap[priority] || 'blue'
}

const getPriorityLabel = (priority) => {
  const labelMap = {
    'urgent': 'Urgente',
    'high': 'Alta',
    'medium': 'Media',
    'low': 'Baja'
  }
  return labelMap[priority] || 'Media'
}

// Lifecycle
onMounted(() => {
  loadRequests()
})
</script>

<style scoped>
.page-header {
  margin-bottom: 24px;
}

.stats-row {
  margin-bottom: 24px;
}

.filters-card {
  margin-bottom: 24px;
}

.request-description p {
  margin: 2px 0;
  font-size: 13px;
}

.request-progress {
  margin-top: 16px;
}

:deep(.ant-statistic-title) {
  font-size: 14px;
}

:deep(.ant-statistic-content) {
  font-size: 20px;
}

:deep(.ant-list-item-meta-description) {
  color: #666;
}

:deep(.ant-timeline-item-content) {
  margin-left: 8px;
}
</style>