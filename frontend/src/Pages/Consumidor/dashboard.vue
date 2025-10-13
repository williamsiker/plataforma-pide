<template>
  <a-layout-content style="padding: 24px">
    <!-- Header Section -->
    <div class="dashboard-header">
      <a-row :gutter="24" align="middle">
        <a-col :span="18">
          <a-typography-title :level="2">
            <AppstoreOutlined />
            Catálogo de Servicios Universitarios
          </a-typography-title>
          <a-typography-paragraph type="secondary">
            Explora y solicita servicios disponibles en tu universidad
          </a-typography-paragraph>
        </a-col>
        <a-col :span="6">
          <a-statistic
            title="Mis Solicitudes"
            :value="userStats.totalRequests"
            :prefix="h(FileTextOutlined)"
          />
        </a-col>
      </a-row>
    </div>

    <!-- Filters and Search -->
    <a-card class="filters-card" :bordered="false">
      <a-row :gutter="24">
        <a-col :span="8">
          <a-input-search
            v-model:value="filters.search"
            placeholder="Buscar servicios..."
            enter-button
            @search="handleSearch"
            size="large"
          >
            <template #prefix>
              <SearchOutlined />
            </template>
          </a-input-search>
        </a-col>
        
        <a-col :span="4">
          <a-select
            v-model:value="filters.category"
            placeholder="Categoría"
            size="large"
            style="width: 100%"
            @change="handleFilterChange"
          >
            <a-select-option value="">Todas las categorías</a-select-option>
            <a-select-option 
              v-for="category in serviceCategories" 
              :key="category.key" 
              :value="category.key"
            >
              {{ category.label }}
            </a-select-option>
          </a-select>
        </a-col>
        
        <a-col :span="4">
          <a-select
            v-model:value="filters.sortBy"
            placeholder="Ordenar por"
            size="large"
            style="width: 100%"
            @change="handleFilterChange"
          >
            <a-select-option value="popular">Más populares</a-select-option>
            <a-select-option value="rating">Mejor valorados</a-select-option>
            <a-select-option value="recent">Más recientes</a-select-option>
            <a-select-option value="name">Nombre A-Z</a-select-option>
          </a-select>
        </a-col>
        
        <a-col :span="4">
          <a-switch
            v-model:checked="filters.onlyAvailable"
            checked-children="Disponibles"
            un-checked-children="Todos"
            @change="handleFilterChange"
          />
        </a-col>
        
        <a-col :span="4">
          <a-space>
            <a-tooltip title="Vista de grilla">
              <a-button 
                :type="viewMode === 'grid' ? 'primary' : 'default'"
                :icon="h(AppstoreOutlined)"
                @click="viewMode = 'grid'"
              />
            </a-tooltip>
            <a-tooltip title="Vista de lista">
              <a-button 
                :type="viewMode === 'list' ? 'primary' : 'default'"
                :icon="h(UnorderedListOutlined)"
                @click="viewMode = 'list'"
              />
            </a-tooltip>
          </a-space>
        </a-col>
      </a-row>
    </a-card>

    <!-- Quick Stats -->
    <a-row :gutter="24" class="stats-row">
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Servicios Disponibles"
            :value="stats.totalServices"
            :prefix="h(AppstoreOutlined)"
            :value-style="{ color: '#1890ff' }"
          />
        </a-card>
      </a-col>
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Solicitudes Activas"
            :value="stats.activeRequests"
            :prefix="h(ClockCircleOutlined)"
            :value-style="{ color: '#faad14' }"
          />
        </a-card>
      </a-col>
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Servicios Completados"
            :value="stats.completedRequests"
            :prefix="h(CheckCircleOutlined)"
            :value-style="{ color: '#52c41a' }"
          />
        </a-card>
      </a-col>
      <a-col :span="6">
        <a-card>
          <a-statistic
            title="Favoritos"
            :value="stats.favoriteServices"
            :prefix="h(HeartOutlined)"
            :value-style="{ color: '#ff4d4f' }"
          />
        </a-card>
      </a-col>
    </a-row>

    <!-- Services Grid/List -->
    <a-spin :spinning="loading">
      <!-- Grid View -->
      <div v-if="viewMode === 'grid'">
        <a-row :gutter="[24, 24]">
          <a-col 
            v-for="service in paginatedServices" 
            :key="service.id"
            :xs="24" 
            :sm="12" 
            :md="8" 
            :lg="6"
          >
            <ServiceCard
              :service="service"
              @click="handleServiceClick"
              @view="handleViewService"
              @request="handleRequestService"
              @favorite="handleToggleFavorite"
            />
          </a-col>
        </a-row>
      </div>

      <!-- List View -->
      <div v-else>
        <a-list
          :data-source="paginatedServices"
          item-layout="vertical"
          size="large"
        >
          <template #renderItem="{ item }">
            <a-list-item
              key="item.id"
              :actions="[
                { icon: h(EyeOutlined), text: 'Ver', click: () => handleViewService(item) },
                { icon: h(PlusOutlined), text: 'Solicitar', click: () => handleRequestService(item) },
                { icon: h(HeartOutlined), text: 'Favorito', click: () => handleToggleFavorite(item) }
              ]"
            >
              <template #extra>
                <a-avatar
                  :size="64"
                  :style="{ backgroundColor: getCategoryColor(item.category) }"
                >
                  <template #icon>
                    <component :is="getCategoryIcon(item.category)" />
                  </template>
                </a-avatar>
              </template>
              
              <a-list-item-meta
                :title="item.name"
                :description="item.description"
              >
                <template #avatar>
                  <a-space>
                    <a-rate :value="item.rating || 0" disabled />
                    <a-tag :color="getCategoryColor(item.category)">
                      {{ getCategoryConfig(item.category)?.label }}
                    </a-tag>
                  </a-space>
                </template>
              </a-list-item-meta>
            </a-list-item>
          </template>
        </a-list>
      </div>
    </a-spin>

    <!-- Pagination -->
    <div class="pagination-wrapper">
      <a-pagination
        v-model:current="pagination.current"
        v-model:page-size="pagination.pageSize"
        :total="filteredServices.length"
        :show-size-changer="true"
        :show-quick-jumper="true"
        :show-total="(total, range) => `${range[0]}-${range[1]} de ${total} servicios`"
        @change="handlePaginationChange"
        @showSizeChange="handlePaginationChange"
      />
    </div>

    <!-- Service Request Modal -->
    <ServiceRequestForm
      v-model:visible="showRequestForm"
      :service="selectedService"
      @success="handleRequestSuccess"
    />

    <!-- Service Details Modal -->
    <a-modal
      v-model:open="showServiceDetails"
      :title="selectedService?.name"
      :footer="null"
      width="800px"
    >
      <template v-if="selectedService">
        <a-descriptions :column="2" bordered>
          <a-descriptions-item label="Categoría" :span="2">
            <a-tag :color="getCategoryColor(selectedService.category)">
              {{ getCategoryConfig(selectedService.category)?.label }}
            </a-tag>
          </a-descriptions-item>
          <a-descriptions-item label="Proveedor">
            <a-space>
              <a-avatar :src="selectedService.provider?.avatar">
                {{ selectedService.provider?.name?.charAt(0) }}
              </a-avatar>
              {{ selectedService.provider?.name }}
            </a-space>
          </a-descriptions-item>
          <a-descriptions-item label="Estado">
            <a-tag :color="getStatusConfig(selectedService.status).color">
              {{ getStatusConfig(selectedService.status).label }}
            </a-tag>
          </a-descriptions-item>
          <a-descriptions-item label="Calificación">
            <a-rate :value="selectedService.rating || 0" disabled />
          </a-descriptions-item>
          <a-descriptions-item label="Solicitudes">
            {{ selectedService.requests_count || 0 }}
          </a-descriptions-item>
          <a-descriptions-item label="Tiempo Estimado" :span="2">
            {{ selectedService.estimated_time || 'No especificado' }}
          </a-descriptions-item>
          <a-descriptions-item label="Disponibilidad" :span="2">
            {{ selectedService.availability || 'Según horario laboral' }}
          </a-descriptions-item>
          <a-descriptions-item label="Descripción" :span="2">
            {{ selectedService.description }}
          </a-descriptions-item>
          <a-descriptions-item label="Requisitos" :span="2" v-if="selectedService.requirements">
            {{ selectedService.requirements }}
          </a-descriptions-item>
        </a-descriptions>
        
        <div style="margin-top: 24px; text-align: center">
          <a-space>
            <a-button 
              type="primary" 
              size="large"
              @click="handleRequestService(selectedService)"
            >
              <PlusOutlined />
              Solicitar Servicio
            </a-button>
            <a-button 
              @click="handleToggleFavorite(selectedService)"
              :style="{ color: selectedService.is_favorite ? '#ff4d4f' : undefined }"
            >
              <HeartOutlined />
              {{ selectedService.is_favorite ? 'Remover' : 'Agregar' }} Favorito
            </a-button>
          </a-space>
        </div>
      </template>
    </a-modal>
  </a-layout-content>
</template>

<script setup>
import { ref, reactive, computed, onMounted, h } from 'vue'
import {
  AppstoreOutlined,
  SearchOutlined,
  FileTextOutlined,
  UnorderedListOutlined,
  ClockCircleOutlined,
  CheckCircleOutlined,
  HeartOutlined,
  EyeOutlined,
  PlusOutlined,
  UserOutlined,
  StarOutlined,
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
import ServiceCard from '@/components/ServiceCard.vue'
import ServiceRequestForm from '@/components/ServiceRequestForm.vue'
import {
  serviceCategories,
  getCategoryConfig,
  getStatusConfig,
  showSuccess,
  showError
} from '@/utils/helpers'
import api, { apiEndpoints } from '@/utils/api'
import { mockServices, mockStats } from '@/utils/mockData'

const loading = ref(false)
const viewMode = ref('grid')
const services = ref([])
const selectedService = ref(null)
const showRequestForm = ref(false)
const showServiceDetails = ref(false)

// Filters
const filters = reactive({
  search: '',
  category: '',
  sortBy: 'popular',
  onlyAvailable: true
})

// Pagination
const pagination = reactive({
  current: 1,
  pageSize: 12
})

// Stats
const stats = reactive({
  totalServices: 0,
  activeRequests: 0,
  completedRequests: 0,
  favoriteServices: 0
})

const userStats = reactive({
  totalRequests: 0
})

// Computed
const filteredServices = computed(() => {
  let filtered = [...services.value]

  // Search filter
  if (filters.search) {
    const searchTerm = filters.search.toLowerCase()
    filtered = filtered.filter(service => 
      service.name.toLowerCase().includes(searchTerm) ||
      service.description.toLowerCase().includes(searchTerm) ||
      service.provider?.name.toLowerCase().includes(searchTerm)
    )
  }

  // Category filter
  if (filters.category) {
    filtered = filtered.filter(service => service.category === filters.category)
  }

  // Availability filter
  if (filters.onlyAvailable) {
    filtered = filtered.filter(service => service.status === 'active')
  }

  // Sorting
  switch (filters.sortBy) {
    case 'popular':
      filtered.sort((a, b) => (b.requests_count || 0) - (a.requests_count || 0))
      break
    case 'rating':
      filtered.sort((a, b) => (b.rating || 0) - (a.rating || 0))
      break
    case 'recent':
      filtered.sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0))
      break
    case 'name':
      filtered.sort((a, b) => a.name.localeCompare(b.name))
      break
  }

  return filtered
})

const paginatedServices = computed(() => {
  const start = (pagination.current - 1) * pagination.pageSize
  const end = start + pagination.pageSize
  return filteredServices.value.slice(start, end)
})

// Methods
const loadServices = async () => {
  try {
    loading.value = true
    // For demonstration, use mock data. In production, uncomment the API call below
    // const response = await api.get(apiEndpoints.services.list)
    // services.value = response.data.data || []
    
    // Using mock data for demonstration
    await new Promise(resolve => setTimeout(resolve, 500)) // Simulate API delay
    services.value = mockServices
    stats.totalServices = services.value.length
    stats.favoriteServices = services.value.filter(s => s.is_favorite).length
  } catch (error) {
    showError('Error al cargar los servicios')
    console.error('Error loading services:', error)
  } finally {
    loading.value = false
  }
}

const loadUserStats = async () => {
  try {
    // For demonstration, use mock data. In production, uncomment the API call below
    // const response = await api.get(apiEndpoints.analytics.dashboard)
    // const data = response.data
    
    // Using mock data for demonstration
    const data = mockStats
    stats.activeRequests = data.active_requests || 0
    stats.completedRequests = data.completedRequests || 0
    userStats.totalRequests = data.total_requests || 0
  } catch (error) {
    console.error('Error loading user stats:', error)
  }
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

const handleServiceClick = (service) => {
  selectedService.value = service
  showServiceDetails.value = true
}

const handleViewService = (service) => {
  selectedService.value = service
  showServiceDetails.value = true
}

const handleRequestService = (service) => {
  selectedService.value = service
  showRequestForm.value = true
  showServiceDetails.value = false
}

const handleToggleFavorite = async (service) => {
  try {
    // TODO: Implement favorite toggle API call
    service.is_favorite = !service.is_favorite
    stats.favoriteServices = services.value.filter(s => s.is_favorite).length
    showSuccess(service.is_favorite ? 'Agregado a favoritos' : 'Removido de favoritos')
  } catch (error) {
    showError('Error al actualizar favoritos')
  }
}

const handleRequestSuccess = () => {
  showSuccess('Solicitud enviada exitosamente')
  loadUserStats()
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

// Lifecycle
onMounted(() => {
  loadServices()
  loadUserStats()
})
</script>

<style scoped>
.dashboard-header {
  margin-bottom: 24px;
}

.filters-card {
  margin-bottom: 24px;
}

.stats-row {
  margin-bottom: 24px;
}

.pagination-wrapper {
  margin-top: 32px;
  text-align: center;
}

:deep(.ant-statistic-title) {
  font-size: 14px;
}

:deep(.ant-statistic-content) {
  font-size: 20px;
}
</style>