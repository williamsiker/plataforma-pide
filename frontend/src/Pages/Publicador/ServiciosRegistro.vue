<template>
  <Layout :pagina="'Registro de Servicios'">
    <div class="registro-servicios">
      <!-- Header con acciones -->
      <div class="page-header">
        <div class="header-left">
          <h1>Registro de Servicios</h1>
          <p>Registra y gestiona tus servicios API en la plataforma</p>
        </div>
        <div class="header-right">
          <a-button type="primary" @click="showCreateModal = true" :icon="h(PlusOutlined)">
            Nuevo Servicio
          </a-button>
        </div>
      </div>

      <!-- Lista de servicios existentes -->
      <a-card title="Mis Servicios" class="services-list-card">
        <template #extra>
          <a-space>
            <a-select
              v-model:value="statusFilter"
              placeholder="Filtrar por estado"
              style="width: 150px"
              @change="loadServices"
            >
              <a-select-option value="">Todos</a-select-option>
              <a-select-option value="pending">Pendientes</a-select-option>
              <a-select-option value="approved">Aprobados</a-select-option>
              <a-select-option value="rejected">Rechazados</a-select-option>
              <a-select-option value="inactive">Inactivos</a-select-option>
            </a-select>
            <a-button :icon="h(ReloadOutlined)" @click="loadServices">
              Actualizar
            </a-button>
          </a-space>
        </template>

        <a-spin :spinning="loading">
          <a-table
            :dataSource="services"
            :columns="serviceColumns"
            :pagination="pagination"
            @change="handleTableChange"
            rowKey="id"
          >
            <template #bodyCell="{ column, record }">
              <template v-if="column.key === 'status'">
                <a-tag :color="getStatusColor(record.status)">
                  {{ getStatusText(record.status) }}
                </a-tag>
              </template>
              
              <template v-if="column.key === 'method'">
                <a-tag :color="getMethodColor(record.method)">
                  {{ record.method }}
                </a-tag>
              </template>

              <template v-if="column.key === 'auth_type'">
                <a-tag v-if="record.auth_config" color="blue">
                  {{ record.auth_config.type }}
                </a-tag>
                <span v-else class="text-gray-500">Sin autenticación</span>
              </template>

              <template v-if="column.key === 'versions'">
                <a-space>
                  <a-tag v-for="version in record.versions" :key="version.id" color="cyan">
                    v{{ version.version }}
                  </a-tag>
                </a-space>
              </template>

              <template v-if="column.key === 'actions'">
                <a-space>
                  <a-button 
                    type="link" 
                    size="small" 
                    @click="editService(record)"
                    :icon="h(EditOutlined)"
                  >
                    Editar
                  </a-button>
                  <a-button 
                    type="link" 
                    size="small" 
                    @click="viewService(record)"
                    :icon="h(EyeOutlined)"
                  >
                    Ver
                  </a-button>
                  <a-popconfirm
                    title="¿Estás seguro de eliminar este servicio?"
                    @confirm="deleteService(record.id)"
                  >
                    <a-button 
                      type="link" 
                      danger 
                      size="small"
                      :icon="h(DeleteOutlined)"
                    >
                      Eliminar
                    </a-button>
                  </a-popconfirm>
                </a-space>
              </template>
            </template>
          </a-table>
        </a-spin>
      </a-card>

      <!-- Modal para crear/editar servicio -->
      <ServiceRegistrationModal
        v-model:visible="showCreateModal"
        :service="selectedService"
        @success="handleServiceSaved"
      />

      <!-- Modal para ver detalles del servicio -->
      <ServiceDetailsModal
        v-model:visible="showDetailsModal"
        :service="selectedService"
      />
    </div>
  </Layout>
</template>

<script setup>
import { ref, onMounted, h } from 'vue'
import { message } from 'ant-design-vue'
import Layout from '../../Layouts/LayoutPublicador.vue'
import ServiceRegistrationModal from '../../components/ServiceRegistrationModal.vue'
import ServiceDetailsModal from '../../components/ServiceDetailsModal.vue'
import {
  PlusOutlined,
  ReloadOutlined,
  EditOutlined,
  EyeOutlined,
  DeleteOutlined
} from '@ant-design/icons-vue'
import { publisherServiceAPI } from '../../services/publisherApi.js'

// Estado reactivo
const loading = ref(false)
const services = ref([])
const statusFilter = ref('')
const showCreateModal = ref(false)
const showDetailsModal = ref(false)
const selectedService = ref(null)

// Configuración de paginación
const pagination = ref({
  current: 1,
  pageSize: 10,
  total: 0,
  showSizeChanger: true,
  showQuickJumper: true,
  showTotal: (total, range) => `${range[0]}-${range[1]} de ${total} servicios`
})

// Columnas de la tabla
const serviceColumns = [
  {
    title: 'Nombre',
    dataIndex: 'name',
    key: 'name',
    sorter: true,
  },
  {
    title: 'Descripción',
    dataIndex: 'description',
    key: 'description',
    ellipsis: true,
  },
  {
    title: 'URL',
    dataIndex: 'url',
    key: 'url',
    ellipsis: true,
  },
  {
    title: 'Método',
    key: 'method',
    dataIndex: 'method',
  },
  {
    title: 'Estado',
    key: 'status',
    dataIndex: 'status',
    filters: [
      { text: 'Pendiente', value: 'pending' },
      { text: 'Aprobado', value: 'approved' },
      { text: 'Rechazado', value: 'rejected' },
      { text: 'Inactivo', value: 'inactive' },
    ]
  },
  {
    title: 'Autenticación',
    key: 'auth_type',
  },
  {
    title: 'Versiones',
    key: 'versions',
  },
  {
    title: 'Fecha Creación',
    dataIndex: 'created_at',
    key: 'created_at',
    sorter: true,
    customRender: ({ text }) => new Date(text).toLocaleDateString()
  },
  {
    title: 'Acciones',
    key: 'actions',
    width: 200,
  }
]

// Métodos
const loadServices = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.value.current,
      per_page: pagination.value.pageSize,
      status: statusFilter.value || undefined
    }
    
    const response = await publisherServiceAPI.getMyServices(params)
    services.value = response.data.data
    pagination.value.total = response.data.total
  } catch (error) {
    console.error('Error cargando servicios:', error)
    message.error('Error al cargar los servicios')
  } finally {
    loading.value = false
  }
}

const handleTableChange = (pag, filters, sorter) => {
  pagination.value.current = pag.current
  pagination.value.pageSize = pag.pageSize
  loadServices()
}

const editService = (service) => {
  selectedService.value = service
  showCreateModal.value = true
}

const viewService = (service) => {
  selectedService.value = service
  showDetailsModal.value = true
}

const deleteService = async (id) => {
  try {
    await publisherServiceAPI.deleteService(id)
    message.success('Servicio eliminado correctamente')
    loadServices()
  } catch (error) {
    console.error('Error eliminando servicio:', error)
    message.error('Error al eliminar el servicio')
  }
}

const handleServiceSaved = () => {
  showCreateModal.value = false
  selectedService.value = null
  loadServices()
  message.success('Servicio guardado correctamente')
}

// Utilidades para el display
const getStatusColor = (status) => {
  const colors = {
    pending: 'orange',
    approved: 'green',
    rejected: 'red',
    inactive: 'gray'
  }
  return colors[status] || 'default'
}

const getStatusText = (status) => {
  const texts = {
    pending: 'Pendiente',
    approved: 'Aprobado',
    rejected: 'Rechazado',
    inactive: 'Inactivo'
  }
  return texts[status] || status
}

const getMethodColor = (method) => {
  const colors = {
    GET: 'blue',
    POST: 'green',
    PUT: 'orange',
    DELETE: 'red',
    PATCH: 'purple'
  }
  return colors[method] || 'default'
}

// Lifecycle
onMounted(() => {
  loadServices()
})
</script>

<style scoped>
.registro-servicios {
  padding: 0;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
  padding: 24px 0 0 0;
}

.header-left h1 {
  margin: 0 0 8px 0;
  font-size: 24px;
  font-weight: 600;
  color: #1a1a1a;
}

.header-left p {
  margin: 0;
  color: #666;
  font-size: 14px;
}

.services-list-card {
  box-shadow: 0 2px 8px rgba(0,0,0,0.06);
  border: 1px solid #f0f0f0;
  border-radius: 8px;
}

.text-gray-500 {
  color: #9ca3af;
}

/* Responsivo */
@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    gap: 16px;
    align-items: stretch;
  }
  
  .header-right {
    display: flex;
    justify-content: flex-end;
  }
}
</style>