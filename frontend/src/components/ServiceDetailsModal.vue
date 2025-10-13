<template>
  <a-modal
    :visible="props.visible"
    title="Detalles del Servicio"
    :width="1000"
    :footer="null"
    @cancel="handleCancel"
    destroyOnClose
  >
    <div v-if="service" class="service-details">
      <!-- Header del servicio -->
      <div class="service-header">
        <div class="service-header-content">
          <h2>{{ service.name }}</h2>
          <div class="service-meta">
            <a-tag :color="getStatusColor(service.status)" class="status-tag">
              {{ getStatusText(service.status) }}
            </a-tag>
            <a-tag color="blue">
              v{{ service.version }}
            </a-tag>
            <span class="creation-date">
              Creado: {{ formatDate(service.created_at) }}
            </span>
          </div>
        </div>
        <div class="service-actions">
          <a-space>
            <a-button type="primary" @click="editService" :icon="h(EditOutlined)">
              Editar
            </a-button>
            <a-button @click="viewDocumentation" :icon="h(FileTextOutlined)">
              Documentación
            </a-button>
            <a-dropdown>
              <template #overlay>
                <a-menu>
                  <a-menu-item key="duplicate" @click="duplicateService">
                    <CopyOutlined />
                    Duplicar
                  </a-menu-item>
                  <a-menu-item key="export" @click="exportService">
                    <ExportOutlined />
                    Exportar
                  </a-menu-item>
                  <a-menu-divider />
                  <a-menu-item key="delete" @click="confirmDelete" danger>
                    <DeleteOutlined />
                    Eliminar
                  </a-menu-item>
                </a-menu>
              </template>
              <a-button :icon="h(MoreOutlined)">
                Más
              </a-button>
            </a-dropdown>
          </a-space>
        </div>
      </div>

      <!-- Contenido en tabs -->
      <a-tabs v-model:activeKey="activeTab" class="service-tabs">
        
        <!-- Información General -->
        <a-tab-pane key="general" tab="Información General">
          <div class="tab-content">
            <a-row :gutter="24">
              <a-col :span="12">
                <a-card title="Detalles Básicos" size="small">
                  <div class="detail-item">
                    <strong>Descripción:</strong>
                    <p>{{ service.description }}</p>
                  </div>
                  
                  <div class="detail-item">
                    <strong>URL del Endpoint:</strong>
                    <div class="endpoint-url">
                      <a-tag :color="getMethodColor(service.method)">{{ service.method }}</a-tag>
                      <code>{{ service.url }}</code>
                      <a-button 
                        type="text" 
                        size="small" 
                        :icon="h(CopyOutlined)" 
                        @click="copyToClipboard(service.url)"
                        title="Copiar URL"
                      />
                    </div>
                  </div>

                  <div class="detail-item">
                    <strong>Estado:</strong>
                    <a-tag :color="getStatusColor(service.status)">
                      {{ getStatusText(service.status) }}
                    </a-tag>
                  </div>

                  <div class="detail-item">
                    <strong>Versión Actual:</strong>
                    <a-tag color="blue">v{{ service.version }}</a-tag>
                  </div>
                </a-card>
              </a-col>

              <a-col :span="12">
                <a-card title="Configuración" size="small">
                  <div class="detail-item">
                    <strong>Autenticación:</strong>
                    <div v-if="service.auth_config">
                      <a-tag color="green">{{ service.auth_config.type }}</a-tag>
                      <div class="auth-details" v-if="service.auth_config.type === 'api_key'">
                        Header: <code>{{ service.auth_config.header_name || 'X-API-Key' }}</code>
                      </div>
                    </div>
                    <a-tag v-else color="default">Sin autenticación</a-tag>
                  </div>

                  <div class="detail-item">
                    <strong>Métricas:</strong>
                    <a-tag :color="service.enable_metrics ? 'green' : 'default'">
                      {{ service.enable_metrics ? 'Habilitadas' : 'Deshabilitadas' }}
                    </a-tag>
                  </div>

                  <div class="detail-item">
                    <strong>Demo Disponible:</strong>
                    <a-tag :color="service.has_demo ? 'green' : 'default'">
                      {{ service.has_demo ? 'Sí' : 'No' }}
                    </a-tag>
                    <div v-if="service.has_demo && service.demo_url" class="demo-url">
                      <a :href="service.demo_url" target="_blank">{{ service.demo_url }}</a>
                    </div>
                  </div>

                  <div class="detail-item">
                    <strong>Público:</strong>
                    <a-tag :color="service.is_public ? 'blue' : 'orange'">
                      {{ service.is_public ? 'Público' : 'Privado' }}
                    </a-tag>
                  </div>
                </a-card>
              </a-col>
            </a-row>
          </div>
        </a-tab-pane>

        <!-- Parámetros -->
        <a-tab-pane key="parameters" tab="Parámetros">
          <div class="tab-content">
            <a-card title="Parámetros del Endpoint" size="small">
              <div v-if="service.parameters && service.parameters.length > 0">
                <a-table 
                  :dataSource="service.parameters" 
                  :columns="parameterColumns"
                  :pagination="false"
                  size="small"
                >
                  <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'required'">
                      <a-tag :color="record.required ? 'red' : 'default'">
                        {{ record.required ? 'Requerido' : 'Opcional' }}
                      </a-tag>
                    </template>
                  </template>
                </a-table>
              </div>
              <div v-else class="empty-state">
                <a-empty description="No hay parámetros definidos" />
              </div>
            </a-card>
          </div>
        </a-tab-pane>

        <!-- Documentación -->
        <a-tab-pane key="documentation" tab="Documentación">
          <div class="tab-content">
            <a-row :gutter="24">
              <a-col :span="24">
                <a-card title="Documentación del Servicio" size="small">
                  <div class="documentation-content">
                    <div v-if="service.documentation" class="documentation-text">
                      <pre>{{ service.documentation }}</pre>
                    </div>
                    <a-empty v-else description="No hay documentación disponible" />
                  </div>
                </a-card>
              </a-col>
            </a-row>

            <a-row :gutter="24" style="margin-top: 16px;">
              <a-col :span="12">
                <a-card title="Ejemplo de Respuesta" size="small">
                  <div v-if="service.response_example" class="code-example">
                    <pre><code>{{ service.response_example }}</code></pre>
                  </div>
                  <a-empty v-else description="No hay ejemplo disponible" size="small" />
                </a-card>
              </a-col>

              <a-col :span="12">
                <a-card title="Códigos de Respuesta" size="small">
                  <div v-if="service.response_codes" class="response-codes">
                    <pre>{{ service.response_codes }}</pre>
                  </div>
                  <a-empty v-else description="No hay códigos definidos" size="small" />
                </a-card>
              </a-col>
            </a-row>
          </div>
        </a-tab-pane>

        <!-- Validaciones -->
        <a-tab-pane key="validations" tab="Validaciones">
          <div class="tab-content">
            <a-row :gutter="24">
              <a-col :span="12">
                <a-card title="Reglas de Validación" size="small">
                  <div v-if="service.validation_rules" class="validation-content">
                    <pre>{{ service.validation_rules }}</pre>
                  </div>
                  <a-empty v-else description="No hay reglas definidas" />
                </a-card>
              </a-col>

              <a-col :span="12">
                <a-card title="Manejo de Errores" size="small">
                  <div v-if="service.error_handling" class="error-handling-content">
                    <pre>{{ service.error_handling }}</pre>
                  </div>
                  <a-empty v-else description="No hay manejo de errores definido" />
                </a-card>
              </a-col>
            </a-row>
          </div>
        </a-tab-pane>

        <!-- Versiones -->
        <a-tab-pane key="versions" tab="Versiones">
          <div class="tab-content">
            <a-card title="Historial de Versiones" size="small">
              <template #extra>
                <a-button type="primary" @click="createNewVersion" :icon="h(PlusOutlined)">
                  Nueva Versión
                </a-button>
              </template>

              <div v-if="service.versions && service.versions.length > 0">
                <a-timeline>
                  <a-timeline-item 
                    v-for="version in sortedVersions" 
                    :key="version.id"
                    :color="version.is_active ? 'green' : 'gray'"
                  >
                    <template #dot>
                      <CheckCircleOutlined v-if="version.is_active" style="color: green" />
                      <ClockCircleOutlined v-else style="color: gray" />
                    </template>
                    
                    <div class="version-item">
                      <div class="version-header">
                        <span class="version-number">v{{ version.version }}</span>
                        <a-tag v-if="version.is_active" color="green">Activa</a-tag>
                        <span class="version-date">{{ formatDate(version.created_at) }}</span>
                      </div>
                      <p v-if="version.description" class="version-description">
                        {{ version.description }}
                      </p>
                      <div class="version-actions">
                        <a-space size="small">
                          <a-button 
                            v-if="!version.is_active" 
                            size="small" 
                            type="link" 
                            @click="activateVersion(version.id)"
                          >
                            Activar
                          </a-button>
                          <a-button size="small" type="link" @click="viewVersionDetails(version)">
                            Ver Detalles
                          </a-button>
                        </a-space>
                      </div>
                    </div>
                  </a-timeline-item>
                </a-timeline>
              </div>
              <div v-else class="empty-state">
                <a-empty description="No hay versiones registradas" />
              </div>
            </a-card>
          </div>
        </a-tab-pane>

        <!-- Métricas -->
        <a-tab-pane key="metrics" tab="Métricas" v-if="service.enable_metrics">
          <div class="tab-content">
            <a-row :gutter="24">
              <a-col :span="8">
                <a-card title="Estadísticas Generales" size="small">
                  <a-statistic title="Total de Requests" :value="serviceStats.total_requests || 0" />
                  <a-statistic title="Requests Exitosos" :value="serviceStats.successful_requests || 0" />
                  <a-statistic 
                    title="Tasa de Éxito" 
                    :value="successRate" 
                    suffix="%" 
                    :precision="1"
                  />
                </a-card>
              </a-col>

              <a-col :span="8">
                <a-card title="Performance" size="small">
                  <a-statistic title="Tiempo Promedio" :value="serviceStats.avg_response_time || 0" suffix="ms" />
                  <a-statistic title="Último Request" :value="lastRequestTime" />
                </a-card>
              </a-col>

              <a-col :span="8">
                <a-card title="Usuarios" size="small">
                  <a-statistic title="Usuarios Únicos" :value="serviceStats.unique_users || 0" />
                  <a-statistic title="Requests Hoy" :value="serviceStats.today_requests || 0" />
                </a-card>
              </a-col>
            </a-row>
          </div>
        </a-tab-pane>

      </a-tabs>
    </div>
  </a-modal>
</template>

<script setup>
import { ref, computed, watch, h } from 'vue'
import { message } from 'ant-design-vue'
import {
  EditOutlined,
  FileTextOutlined,
  CopyOutlined,
  MoreOutlined,
  DeleteOutlined,
  ExportOutlined,
  PlusOutlined,
  CheckCircleOutlined,
  ClockCircleOutlined
} from '@ant-design/icons-vue'
import { publisherServiceAPI } from '../services/publisherApi.js'

const props = defineProps({
  visible: {
    type: Boolean,
    default: false
  },
  service: {
    type: Object,
    default: null
  }
})

const emit = defineEmits(['update:visible', 'edit', 'delete'])

// Estado reactivo
const activeTab = ref('general')
const serviceStats = ref({})

// Columnas para la tabla de parámetros
const parameterColumns = [
  { title: 'Nombre', dataIndex: 'name', key: 'name' },
  { title: 'Tipo', dataIndex: 'type', key: 'type' },
  { title: 'Requerido', key: 'required' },
  { title: 'Valor por Defecto', dataIndex: 'default_value', key: 'default_value' },
  { title: 'Descripción', dataIndex: 'description', key: 'description' }
]

// Computed
const sortedVersions = computed(() => {
  if (!props.service?.versions) return []
  return [...props.service.versions].sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
})

const successRate = computed(() => {
  if (!serviceStats.value.total_requests || serviceStats.value.total_requests === 0) return 0
  return (serviceStats.value.successful_requests / serviceStats.value.total_requests) * 100
})

const lastRequestTime = computed(() => {
  return serviceStats.value.last_request_at 
    ? formatDate(serviceStats.value.last_request_at) 
    : 'Nunca'
})

// Watchers
watch(() => props.visible, (newValue) => {
  if (newValue && props.service) {
    activeTab.value = 'general'
    if (props.service.enable_metrics) {
      loadServiceStats()
    }
  }
})

// Métodos
const handleCancel = () => {
  emit('update:visible', false)
}

const editService = () => {
  emit('edit', props.service)
}

const viewDocumentation = () => {
  // Implementar vista de documentación
  activeTab.value = 'documentation'
}

const duplicateService = () => {
  // Implementar duplicación de servicio
  message.info('Función de duplicación en desarrollo')
}

const exportService = () => {
  // Implementar exportación de servicio
  message.info('Función de exportación en desarrollo')
}

const confirmDelete = () => {
  emit('delete', props.service)
  handleCancel()
}

const createNewVersion = () => {
  // Implementar creación de nueva versión
  message.info('Función de nueva versión en desarrollo')
}

const activateVersion = async (versionId) => {
  try {
    await publisherServiceAPI.toggleServiceVersion(props.service.id, versionId, 'active')
    message.success('Versión activada correctamente')
    // Recargar datos del servicio
  } catch (error) {
    console.error('Error activando versión:', error)
    message.error('Error al activar la versión')
  }
}

const viewVersionDetails = (version) => {
  // Implementar vista de detalles de versión
  message.info('Función de detalles de versión en desarrollo')
}

const loadServiceStats = async () => {
  try {
    const response = await publisherServiceAPI.getServiceUsageStats(props.service.id)
    serviceStats.value = response.data
  } catch (error) {
    console.error('Error cargando estadísticas:', error)
  }
}

const copyToClipboard = async (text) => {
  try {
    await navigator.clipboard.writeText(text)
    message.success('Copiado al portapapeles')
  } catch (error) {
    message.error('Error al copiar al portapapeles')
  }
}

// Utilidades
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

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('es-ES', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>

<style scoped>
.service-details {
  padding: 0;
}

.service-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid #f0f0f0;
}

.service-header-content h2 {
  margin: 0 0 8px 0;
  color: #1a1a1a;
  font-size: 20px;
  font-weight: 600;
}

.service-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.creation-date {
  color: #666;
  font-size: 13px;
}

.service-tabs {
  margin-top: 16px;
}

.tab-content {
  padding: 0;
}

.detail-item {
  margin-bottom: 16px;
}

.detail-item:last-child {
  margin-bottom: 0;
}

.detail-item strong {
  display: block;
  margin-bottom: 4px;
  color: #1a1a1a;
}

.detail-item p {
  margin: 0;
  color: #666;
  white-space: pre-wrap;
}

.endpoint-url {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.endpoint-url code {
  background: #f5f5f5;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
}

.auth-details {
  margin-top: 4px;
  font-size: 12px;
  color: #666;
}

.demo-url {
  margin-top: 4px;
  font-size: 12px;
}

.documentation-content {
  margin-top: 16px;
}

.documentation-text pre {
  background: #f5f5f5;
  padding: 16px;
  border-radius: 6px;
  white-space: pre-wrap;
  font-size: 13px;
  line-height: 1.5;
}

.code-example pre code {
  background: #f5f5f5;
  padding: 16px;
  border-radius: 6px;
  display: block;
  white-space: pre-wrap;
  font-size: 13px;
  line-height: 1.5;
}

.response-codes pre {
  background: #f5f5f5;
  padding: 16px;
  border-radius: 6px;
  white-space: pre-wrap;
  font-size: 13px;
  line-height: 1.5;
}

.validation-content pre,
.error-handling-content pre {
  background: #f5f5f5;
  padding: 16px;
  border-radius: 6px;
  white-space: pre-wrap;
  font-size: 13px;
  line-height: 1.5;
}

.version-item {
  padding: 8px 0;
}

.version-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
}

.version-number {
  font-weight: 600;
  color: #1a1a1a;
}

.version-date {
  color: #666;
  font-size: 12px;
}

.version-description {
  margin: 4px 0;
  color: #666;
  font-size: 13px;
}

.version-actions {
  margin-top: 8px;
}

.empty-state {
  text-align: center;
  padding: 40px;
}

/* Responsive */
@media (max-width: 768px) {
  .service-header {
    flex-direction: column;
    gap: 16px;
    align-items: stretch;
  }
  
  .service-actions {
    display: flex;
    justify-content: flex-end;
  }
  
  .endpoint-url {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
