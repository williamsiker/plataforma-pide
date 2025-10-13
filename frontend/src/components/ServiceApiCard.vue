<template>
  <a-card
    :hoverable="true"
    :bordered="false"
    class="service-api-card"
    @click="$emit('view', service)"
  >
    <template #cover>
      <div class="service-cover">
        <a-avatar
          :size="48"
          :style="{ backgroundColor: getCategoryColor(service.category) }"
        >
          <template #icon>
            <component :is="getCategoryIcon(service.category)" />
          </template>
        </a-avatar>
        <div class="service-badges">
          <a-tag
            :color="getStatusConfig(service.status).color"
            class="status-tag"
          >
            {{ getStatusConfig(service.status).label }}
          </a-tag>
          <a-tag v-if="service.base_price === 0" color="green">
            FREE
          </a-tag>
        </div>
      </div>
    </template>

    <a-card-meta>
      <template #title>
        <a-tooltip :title="service.name">
          <a-typography-text :ellipsis="{ tooltip: true }" strong>
            {{ service.name }}
          </a-typography-text>
        </a-tooltip>
      </template>
      
      <template #description>
        <a-space direction="vertical" size="small" style="width: 100%">
          <a-typography-paragraph
            :ellipsis="{ rows: 2, tooltip: true }"
            type="secondary"
            style="margin: 0"
          >
            {{ service.description }}
          </a-typography-paragraph>
          
          <a-space wrap size="small">
            <a-tag size="small" color="blue">
              {{ service.category }}
            </a-tag>
            <span class="service-limit">
              <ThunderboltOutlined />
              {{ formatNumber(service.max_requests_per_day) }}/día
            </span>
          </a-space>
        </a-space>
      </template>
    </a-card-meta>

    <template #actions>
      <a-tooltip title="Ver detalles">
        <EyeOutlined @click.stop="$emit('view', service)" />
      </a-tooltip>
      
      <a-tooltip title="Solicitar servicio">
        <PlusOutlined 
          @click.stop="$emit('request', service)"
          :class="{ 'action-disabled': service.status === 'inactive' }"
        />
      </a-tooltip>
      
      <a-tooltip title="Ver documentación">
        <FileTextOutlined 
          @click.stop="openDocumentation(service)" 
          :class="{ 'action-disabled': !service.documentation_url }"
        />
      </a-tooltip>
    </template>

    <div class="service-footer">
      <div class="service-pricing">
        <a-space align="center">
          <DollarOutlined />
          <span class="price-text">
            <span v-if="service.base_price === 0" class="free-price">
              Gratis
            </span>
            <span v-else class="paid-price">
              ${{ service.base_price }}
            </span>
          </span>
        </a-space>
      </div>
      
      <div class="service-features">
        <a-tooltip 
          v-if="service.features && service.features.length > 0"
          :title="service.features.slice(0, 3).join(', ')"
        >
          <a-tag size="small" color="processing">
            {{ service.features.length }} características
          </a-tag>
        </a-tooltip>
      </div>
    </div>

    <!-- Pricing tiers indicator -->
    <div 
      v-if="service.pricing_tiers && service.pricing_tiers.length > 1" 
      class="pricing-indicator"
    >
      <a-tooltip title="Múltiples planes disponibles">
        <CrownOutlined class="premium-icon" />
      </a-tooltip>
    </div>
  </a-card>
</template>

<script setup>
import {
  EyeOutlined,
  PlusOutlined,
  FileTextOutlined,
  ThunderboltOutlined,
  DollarOutlined,
  CrownOutlined,
  CloudServerOutlined,
  MessageOutlined,
  SafetyOutlined,
  ToolOutlined,
  ApiOutlined
} from '@ant-design/icons-vue'
import { message } from 'ant-design-vue'

const props = defineProps({
  service: {
    type: Object,
    required: true
  }
})

const emit = defineEmits(['view', 'request'])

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

const getStatusConfig = (status) => {
  const statusMap = {
    'active': { color: 'green', label: 'Activo' },
    'maintenance': { color: 'orange', label: 'Mantenimiento' },
    'inactive': { color: 'red', label: 'Inactivo' }
  }
  return statusMap[status] || { color: 'default', label: status }
}

const formatNumber = (number) => {
  return new Intl.NumberFormat('es-ES').format(number)
}

const openDocumentation = (service) => {
  if (service.documentation_url) {
    window.open(service.documentation_url, '_blank')
  } else {
    message.info('Documentación no disponible')
  }
}
</script>

<style scoped>
.service-api-card {
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.service-api-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.service-cover {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 20px;
  background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
  min-height: 100px;
}

.service-badges {
  display: flex;
  flex-direction: column;
  gap: 4px;
  align-items: flex-end;
}

.status-tag {
  font-size: 11px;
  font-weight: 600;
  border-radius: 12px;
  border: none;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.service-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid #f0f0f0;
}

.service-pricing {
  display: flex;
  align-items: center;
  gap: 4px;
}

.price-text {
  font-size: 14px;
  font-weight: 600;
}

.free-price {
  color: #52c41a;
}

.paid-price {
  color: #1890ff;
}

.service-features {
  font-size: 12px;
}

.service-limit {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #666;
}

.service-limit .anticon {
  font-size: 12px;
}

.pricing-indicator {
  position: absolute;
  top: 8px;
  left: 8px;
  z-index: 1;
}

.premium-icon {
  color: #faad14;
  font-size: 16px;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
}

.action-disabled {
  color: #d9d9d9 !important;
  cursor: not-allowed !important;
}

.action-disabled:hover {
  color: #d9d9d9 !important;
}

/* Card meta customization */
.service-api-card :deep(.ant-card-meta-title) {
  margin-bottom: 8px;
  font-size: 16px;
}

.service-api-card :deep(.ant-card-meta-description) {
  color: rgba(0, 0, 0, 0.65);
}

.service-api-card :deep(.ant-card-actions) {
  background: #fafafa;
  border-top: 1px solid #f0f0f0;
}

.service-api-card :deep(.ant-card-actions > li) {
  margin: 8px 0;
}

.service-api-card :deep(.ant-card-actions > li > span) {
  color: #666;
  font-size: 16px;
  transition: all 0.3s ease;
  cursor: pointer;
}

.service-api-card :deep(.ant-card-actions > li > span:hover) {
  color: #1890ff;
  transform: scale(1.1);
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .service-cover {
    padding: 16px;
    min-height: 80px;
  }
  
  .service-footer {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
}
</style>