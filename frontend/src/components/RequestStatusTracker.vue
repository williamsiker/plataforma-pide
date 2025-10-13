<template>
  <a-card class="request-tracker">
    <template #title>
      <a-space>
        <ClockCircleOutlined />
        Estado de la Solicitud
        <a-tag :color="getStatusConfig(request.status).color">
          {{ getStatusConfig(request.status).label }}
        </a-tag>
      </a-space>
    </template>

    <template #extra>
      <a-space>
        <a-tooltip title="Actualizar">
          <a-button 
            type="text" 
            :icon="h(ReloadOutlined)" 
            @click="$emit('refresh')"
            :loading="loading"
          />
        </a-tooltip>
        
        <a-dropdown v-if="showActions">
          <a-button type="text" :icon="h(MoreOutlined)" />
          <template #overlay>
            <a-menu @click="handleAction">
              <a-menu-item key="cancel" v-if="canCancel">
                <DeleteOutlined />
                Cancelar solicitud
              </a-menu-item>
              <a-menu-item key="edit" v-if="canEdit">
                <EditOutlined />
                Editar solicitud
              </a-menu-item>
              <a-menu-item key="duplicate">
                <CopyOutlined />
                Duplicar solicitud
              </a-menu-item>
            </a-menu>
          </template>
        </a-dropdown>
      </a-space>
    </template>

    <!-- Progress Steps -->
    <a-steps
      :current="getCurrentStep(request.status)"
      :status="getStepsStatus(request.status)"
      direction="vertical"
      size="small"
    >
      <a-step
        title="Solicitud Enviada"
        :description="formatDate(request.created_at, 'DD/MM/YYYY HH:mm')"
      >
        <template #icon>
          <SendOutlined />
        </template>
      </a-step>

      <a-step
        title="En Revisión"
        :description="request.reviewed_at ? formatDate(request.reviewed_at, 'DD/MM/YYYY HH:mm') : 'Pendiente'"
      >
        <template #icon>
          <EyeOutlined />
        </template>
      </a-step>

      <a-step
        title="Aprobada"
        :description="request.approved_at ? formatDate(request.approved_at, 'DD/MM/YYYY HH:mm') : 'Pendiente'"
      >
        <template #icon>
          <CheckOutlined />
        </template>
      </a-step>

      <a-step
        title="En Progreso"
        :description="request.started_at ? formatDate(request.started_at, 'DD/MM/YYYY HH:mm') : 'Pendiente'"
      >
        <template #icon>
          <PlayCircleOutlined />
        </template>
      </a-step>

      <a-step
        title="Completada"
        :description="request.completed_at ? formatDate(request.completed_at, 'DD/MM/YYYY HH:mm') : 'Pendiente'"
      >
        <template #icon>
          <CheckCircleOutlined />
        </template>
      </a-step>
    </a-steps>

    <!-- Request Details -->
    <a-divider />
    
    <a-descriptions :column="2" size="small" bordered>
      <a-descriptions-item label="ID de Solicitud" :span="2">
        <a-typography-text copyable>#{{ request.id }}</a-typography-text>
      </a-descriptions-item>
      
      <a-descriptions-item label="Servicio">
        <a-space>
          <component :is="getCategoryIcon(request.service?.category)" />
          {{ request.service?.name }}
        </a-space>
      </a-descriptions-item>
      
      <a-descriptions-item label="Proveedor">
        <a-space>
          <a-avatar :size="20" :src="request.service?.provider?.avatar">
            {{ request.service?.provider?.name?.charAt(0) }}
          </a-avatar>
          {{ request.service?.provider?.name }}
        </a-space>
      </a-descriptions-item>
      
      <a-descriptions-item label="Prioridad">
        <a-tag :color="getPriorityConfig(request.priority).color">
          {{ getPriorityConfig(request.priority).label }}
        </a-tag>
      </a-descriptions-item>
      
      <a-descriptions-item label="Fecha requerida">
        {{ request.required_date ? formatDate(request.required_date) : 'No especificada' }}
      </a-descriptions-item>
      
      <a-descriptions-item label="Tiempo transcurrido" :span="2">
        {{ getElapsedTime(request.created_at) }}
      </a-descriptions-item>
    </a-descriptions>

    <!-- Comments/Updates Section -->
    <template v-if="request.comments && request.comments.length > 0">
      <a-divider />
      <h4>Actualizaciones</h4>
      <a-timeline size="small">
        <a-timeline-item 
          v-for="comment in request.comments" 
          :key="comment.id"
          :color="comment.type === 'system' ? 'blue' : 'green'"
        >
          <template #dot>
            <MessageOutlined v-if="comment.type === 'comment'" />
            <InfoCircleOutlined v-else />
          </template>
          
          <div class="comment-content">
            <div class="comment-header">
              <a-space>
                <a-avatar :size="20" :src="comment.user?.avatar">
                  {{ comment.user?.name?.charAt(0) }}
                </a-avatar>
                <strong>{{ comment.user?.name }}</strong>
                <span class="comment-time">
                  {{ formatDate(comment.created_at, 'DD/MM/YYYY HH:mm') }}
                </span>
              </a-space>
            </div>
            <p class="comment-text">{{ comment.content }}</p>
          </div>
        </a-timeline-item>
      </a-timeline>
    </template>

    <!-- Estimated completion -->
    <template v-if="request.estimated_completion">
      <a-alert
        type="info"
        :message="`Tiempo estimado de completación: ${request.estimated_completion}`"
        show-icon
        style="margin-top: 16px"
      />
    </template>
  </a-card>
</template>

<script setup>
import { h, computed } from 'vue'
import {
  ClockCircleOutlined,
  ReloadOutlined,
  MoreOutlined,
  DeleteOutlined,
  EditOutlined,
  CopyOutlined,
  SendOutlined,
  EyeOutlined,
  CheckOutlined,
  PlayCircleOutlined,
  CheckCircleOutlined,
  MessageOutlined,
  InfoCircleOutlined,
  BookOutlined,
  LaptopOutlined,
  ToolOutlined,
  FileTextOutlined,
  HeartFilled,
  CarOutlined,
  ReadOutlined,
  CoffeeOutlined,
  SafetyCertificateOutlined
} from '@ant-design/icons-vue'
import { 
  formatDate, 
  getStatusConfig, 
  getPriorityConfig,
  getRelativeTime 
} from '@/utils/helpers'

const props = defineProps({
  request: {
    type: Object,
    required: true
  },
  loading: {
    type: Boolean,
    default: false
  },
  showActions: {
    type: Boolean,
    default: true
  }
})

const emit = defineEmits(['refresh', 'action'])

const canCancel = computed(() => {
  return ['pending', 'in_review'].includes(props.request.status)
})

const canEdit = computed(() => {
  return props.request.status === 'pending'
})

const getCurrentStep = (status) => {
  const statusSteps = {
    'pending': 0,
    'in_review': 1,
    'approved': 2,
    'in_progress': 3,
    'completed': 4,
    'cancelled': -1,
    'rejected': 1
  }
  return statusSteps[status] || 0
}

const getStepsStatus = (status) => {
  if (status === 'cancelled' || status === 'rejected') {
    return 'error'
  }
  if (status === 'completed') {
    return 'finish'
  }
  return 'process'
}

const getElapsedTime = (createdAt) => {
  const now = new Date()
  const created = new Date(createdAt)
  const diff = now - created
  const days = Math.floor(diff / (1000 * 60 * 60 * 24))
  const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60))
  
  if (days > 0) {
    return `${days} día${days > 1 ? 's' : ''} ${hours}h`
  }
  return `${hours} hora${hours > 1 ? 's' : ''}`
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
    'security': SafetyCertificateOutlined
  }
  return iconMap[category] || InfoCircleOutlined
}

const handleAction = ({ key }) => {
  emit('action', { action: key, request: props.request })
}
</script>

<style scoped>
.request-tracker {
  max-width: 600px;
}

.comment-content {
  background: #f5f5f5;
  padding: 12px;
  border-radius: 8px;
  margin-top: 8px;
}

.comment-header {
  margin-bottom: 8px;
}

.comment-time {
  color: #666;
  font-size: 12px;
}

.comment-text {
  margin: 0;
  color: #333;
}

:deep(.ant-steps-item-content) {
  min-height: auto;
}

:deep(.ant-steps-item-description) {
  color: #666;
  font-size: 12px;
}
</style>