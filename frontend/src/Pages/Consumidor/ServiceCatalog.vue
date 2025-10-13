<template>
  <a-layout-content style="padding: 24px">
    <!-- Header Section -->
    <div class="catalog-header">
      <a-row :gutter="24" align="middle">
        <a-col :span="18">
          <a-typography-title :level="2">
            <AppstoreOutlined />
            Catálogo de Servicios API
          </a-typography-title>
          <a-typography-paragraph type="secondary">
            Explora y descubre servicios API disponibles para integrar en tus aplicaciones
          </a-typography-paragraph>
        </a-col>
        <a-col :span="6">
          <a-statistic
            title="Servicios Disponibles"
            :value="pagination.total"
            :prefix="h(ApiOutlined)"
          />
        </a-col>
      </a-row>
    </div>

    <!-- Filters Section -->
    <a-card class="filters-card" :bordered="false" style="margin-bottom: 24px">
      <a-row :gutter="[16, 16]">
        <!-- Search Bar -->
        <a-col :xs="24" :sm="12" :md="8">
          <a-input-search
            v-model:value="filters.search"
            placeholder="Buscar servicios..."
            enter-button
            @search="applyFilters"
            size="large"
            allow-clear
          >
            <template #prefix>
              <SearchOutlined />
            </template>
          </a-input-search>
        </a-col>
        
        <!-- Category Filter -->
        <a-col :xs="24" :sm="6" :md="4">
          <a-select
            v-model:value="filters.category"
            placeholder="Categoría"
            size="large"
            style="width: 100%"
            @change="applyFilters"
            allow-clear
          >
            <a-select-option value="">Todas las categorías</a-select-option>
            <a-select-option 
              v-for="category in availableFilters.categories" 
              :key="category" 
              :value="category"
            >
              {{ category }}
            </a-select-option>
          </a-select>
        </a-col>
        
        <!-- Status Filter -->
        <a-col :xs="24" :sm="6" :md="4">
          <a-select
            v-model:value="filters.status"
            placeholder="Estado"
            size="large"
            style="width: 100%"
            @change="applyFilters"
            allow-clear
          >
            <a-select-option 
              v-for="status in availableFilters.status_options" 
              :key="status.value" 
              :value="status.value"
            >
              {{ status.label }}
            </a-select-option>
          </a-select>
        </a-col>
        
        <!-- Price Range Filter -->
        <a-col :xs="24" :sm="6" :md="4">
          <a-select
            v-model:value="filters.priceRange"
            placeholder="Rango de precio"
            size="large"
            style="width: 100%"
            @change="applyFilters"
            allow-clear
          >
            <a-select-option 
              v-for="range in availableFilters.price_ranges" 
              :key="range.label" 
              :value="range"
            >
              ${{ range.label }}
            </a-select-option>
          </a-select>
        </a-col>
        
        <!-- Sort Options -->
        <a-col :xs="24" :sm="6" :md="4">
          <a-select
            v-model:value="filters.sortBy"
            placeholder="Ordenar por"
            size="large"
            style="width: 100%"
            @change="applyFilters"
          >
            <a-select-option value="name">Nombre A-Z</a-select-option>
            <a-select-option value="base_price">Precio</a-select-option>
            <a-select-option value="created_at">Más recientes</a-select-option>
            <a-select-option value="category">Categoría</a-select-option>
          </a-select>
        </a-col>
      </a-row>
      
      <!-- Advanced Filters Toggle -->
      <a-divider />
      <a-row justify="space-between" align="middle">
        <a-col>
          <a-space>
            <a-button @click="resetFilters" :icon="h(ReloadOutlined)">
              Limpiar Filtros
            </a-button>
            <a-button @click="loadMockData" type="dashed" :icon="h(DatabaseOutlined)">
              Cargar Datos Mock
            </a-button>
          </a-space>
        </a-col>
        <a-col>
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

    <!-- Services Display -->
    <a-spin :spinning="loading">
      <!-- Grid View -->
      <div v-if="viewMode === 'grid' && services.length > 0">
        <a-row :gutter="[24, 24]">
          <a-col 
            v-for="service in services" 
            :key="service.id"
            :xs="24" 
            :sm="12" 
            :md="8" 
            :lg="6"
            :xl="4"
          >
            <ServiceApiCard
              :service="service"
              @view="handleViewService"
              @request="handleRequestService"
            />
          </a-col>
        </a-row>
      </div>

      <!-- List View -->
      <div v-else-if="viewMode === 'list' && services.length > 0">
        <a-list
          :data-source="services"
          item-layout="vertical"
          size="large"
        >
          <template #renderItem="{ item }">
            <a-list-item
              :key="item.id"
              :actions="[
                { text: 'Ver Detalles', icon: h(EyeOutlined), click: () => handleViewService(item) },
                { text: 'Solicitar', icon: h(PlusOutlined), click: () => handleRequestService(item) }
              ]"
            >
              <template #extra>
                <div style="width: 120px">
                  <a-tag 
                    :color="getStatusColor(item.status)"
                    style="margin-bottom: 8px"
                  >
                    {{ getStatusLabel(item.status) }}
                  </a-tag>
                  <div style="text-align: center">
                    <a-typography-text strong>
                      ${{ item.base_price }}
                    </a-typography-text>
                  </div>
                </div>
              </template>
              
              <a-list-item-meta>
                <template #title>
                  <a-typography-link @click="handleViewService(item)">
                    {{ item.name }}
                  </a-typography-link>
                </template>
                <template #description>
                  <a-space direction="vertical" size="small">
                    <a-typography-paragraph 
                      :ellipsis="{ rows: 2 }" 
                      type="secondary"
                      style="margin: 0"
                    >
                      {{ item.description }}
                    </a-typography-paragraph>
                    <a-space>
                      <a-tag>{{ item.category }}</a-tag>
                      <span>
                        <CalendarOutlined />
                        {{ formatDate(item.created_at) }}
                      </span>
                      <span>
                        <ThunderboltOutlined />
                        {{ formatNumber(item.max_requests_per_day) }}/día
                      </span>
                    </a-space>
                  </a-space>
                </template>
                <template #avatar>
                  <a-avatar
                    :size="64"
                    :style="{ backgroundColor: getCategoryColor(item.category) }"
                  >
                    <template #icon>
                      <component :is="getCategoryIcon(item.category)" />
                    </template>
                  </a-avatar>
                </template>
              </a-list-item-meta>
            </a-list-item>
          </template>
        </a-list>
      </div>

      <!-- Empty State -->
      <a-empty
        v-else-if="!loading"
        description="No se encontraron servicios"
        :image="Empty.PRESENTED_IMAGE_SIMPLE"
      >
        <template #description>
          <span>No se encontraron servicios con los filtros aplicados</span>
        </template>
        <a-button type="primary" @click="resetFilters">
          Ver todos los servicios
        </a-button>
      </a-empty>
    </a-spin>

    <!-- Pagination -->
    <div v-if="services.length > 0" style="text-align: center; margin-top: 32px">
      <a-pagination
        v-model:current="pagination.current_page"
        v-model:page-size="pagination.per_page"
        :total="pagination.total"
        :show-size-changer="true"
        :show-quick-jumper="true"
        :show-total="(total, range) => `${range[0]}-${range[1]} de ${total} servicios`"
        @change="handlePageChange"
        @show-size-change="handlePageSizeChange"
      />
    </div>

    <!-- Service Details Modal -->
    <ServiceDetailsModal
      v-model:visible="modals.serviceDetails"
      :service="selectedService"
      @request="handleRequestService"
    />

    <!-- Service Request Modal -->
    <ServiceRequestModal
      v-model:visible="modals.serviceRequest"
      :service="selectedService"
      @submit="handleSubmitRequest"
    />
  </a-layout-content>
</template>

<script setup>
import { ref, reactive, onMounted, h, computed } from 'vue'
import { message, Empty } from 'ant-design-vue'
import {
  AppstoreOutlined,
  ApiOutlined,
  SearchOutlined,
  ReloadOutlined,
  DatabaseOutlined,
  UnorderedListOutlined,
  EyeOutlined,
  PlusOutlined,
  CalendarOutlined,
  ThunderboltOutlined,
  CloudServerOutlined,
  MessageOutlined,
  DollarOutlined,
  ToolOutlined,
  SafetyOutlined,
  FileTextOutlined
} from '@ant-design/icons-vue'

// Import components (we'll create these)
import ServiceApiCard from '@/components/ServiceApiCard.vue'
import ServiceDetailsModal from '@/components/ServiceDetailsModal.vue'
import ServiceRequestModal from '@/components/ServiceRequestModal.vue'

// API service
import { serviceCatalogAPI } from '@/services/api'

// State
const loading = ref(false)
const viewMode = ref('grid')
const services = ref([])
const selectedService = ref(null)

// Filters
const filters = reactive({
  search: '',
  category: '',
  status: '',
  priceRange: null,
  sortBy: 'name',
  sortOrder: 'asc'
})

// Available filters from API
const availableFilters = ref({
  categories: [],
  price_ranges: [],
  status_options: [],
  request_limits: []
})

// Pagination
const pagination = reactive({
  current_page: 1,
  per_page: 12,
  total: 0,
  last_page: 1,
  has_next_page: false,
  has_prev_page: false
})

// Modals
const modals = reactive({
  serviceDetails: false,
  serviceRequest: false
})

// Methods
const loadAvailableFilters = async () => {
  try {
    const response = await serviceCatalogAPI.getAvailableFilters()
    if (response.data.status === 'success') {
      availableFilters.value = response.data.data
    }
  } catch (error) {
    console.error('Error loading filters:', error)
    message.error('Error al cargar filtros')
  }
}

const loadServices = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.current_page,
      per_page: pagination.per_page,
      search: filters.search,
      category: filters.category,
      status: filters.status,
      sort_by: filters.sortBy,
      sort_order: filters.sortOrder
    }

    // Add price range filters
    if (filters.priceRange) {
      params.min_price = filters.priceRange.min
      if (filters.priceRange.max !== null) {
        params.max_price = filters.priceRange.max
      }
    }

    const response = await serviceCatalogAPI.getServiceCatalog(params)
    
    if (response.data.status === 'success') {
      services.value = response.data.data.services
      Object.assign(pagination, response.data.data.pagination)
    } else {
      throw new Error(response.data.message)
    }
  } catch (error) {
    console.error('Error loading services:', error)
    message.error('Error al cargar servicios')
    services.value = []
  } finally {
    loading.value = false
  }
}

const loadMockData = async () => {
  loading.value = true
  try {
    const response = await serviceCatalogAPI.loadMockServices()
    if (response.data.status === 'success') {
      message.success('Datos mock cargados exitosamente')
      await loadServices()
    } else {
      throw new Error(response.data.message)
    }
  } catch (error) {
    console.error('Error loading mock data:', error)
    message.error('Error al cargar datos mock')
  } finally {
    loading.value = false
  }
}

const applyFilters = () => {
  pagination.current_page = 1
  loadServices()
}

const resetFilters = () => {
  Object.assign(filters, {
    search: '',
    category: '',
    status: '',
    priceRange: null,
    sortBy: 'name',
    sortOrder: 'asc'
  })
  pagination.current_page = 1
  loadServices()
}

const handlePageChange = (page, pageSize) => {
  pagination.current_page = page
  pagination.per_page = pageSize
  loadServices()
}

const handlePageSizeChange = (current, size) => {
  pagination.current_page = 1
  pagination.per_page = size
  loadServices()
}

const handleViewService = (service) => {
  selectedService.value = service
  modals.serviceDetails = true
}

const handleRequestService = (service) => {
  selectedService.value = service
  modals.serviceRequest = true
}

const handleSubmitRequest = (requestData) => {
  // Handle service request submission
  message.success('Solicitud de servicio enviada')
  modals.serviceRequest = false
}

// Utility functions
const getCategoryIcon = (category) => {
  const iconMap = {
    'Weather': CloudServerOutlined,
    'Communication': MessageOutlined,
    'Financial': DollarOutlined,
    'Validation': SafetyOutlined,
    'Utility': ToolOutlined,
    'Media': FileTextOutlined
  }
  return iconMap[category] || ApiOutlined
}

const getCategoryColor = (category) => {
  const colorMap = {
    'Weather': '#1890ff',
    'Communication': '#52c41a',
    'Financial': '#faad14',
    'Validation': '#722ed1',
    'Utility': '#13c2c2',
    'Media': '#fa8c16'
  }
  return colorMap[category] || '#8c8c8c'
}

const getStatusColor = (status) => {
  const colorMap = {
    'active': 'green',
    'maintenance': 'orange',
    'inactive': 'red'
  }
  return colorMap[status] || 'default'
}

const getStatusLabel = (status) => {
  const labelMap = {
    'active': 'Activo',
    'maintenance': 'Mantenimiento',
    'inactive': 'Inactivo'
  }
  return labelMap[status] || status
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('es-ES')
}

const formatNumber = (number) => {
  return new Intl.NumberFormat('es-ES').format(number)
}

// Lifecycle
onMounted(() => {
  loadAvailableFilters()
  loadServices()
})
</script>

<style scoped>
.catalog-header {
  margin-bottom: 24px;
}

.filters-card {
  background: #fafafa;
  border-radius: 8px;
}

.filters-card .ant-card-body {
  padding: 20px;
}

.ant-statistic {
  text-align: center;
}

.service-grid {
  margin-top: 24px;
}

.ant-pagination {
  margin-top: 32px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .catalog-header {
    text-align: center;
  }
  
  .filters-card .ant-row {
    justify-content: center;
  }
}
</style>