<template>
  <a-card
    :hoverable="true"
    :bordered="false"
    class="service-card"
    @click="$emit('click', service)"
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
        <a-tag
          :color="getStatusConfig(service.status).color"
          class="status-tag"
        >
          {{ getStatusConfig(service.status).label }}
        </a-tag>
      </div>
    </template>

    <a-card-meta>
      <template #title>
        <a-typography-text :ellipsis="{ tooltip: true }">
          {{ service.name }}
        </a-typography-text>
      </template>
      
      <template #description>
        <a-typography-paragraph
          :ellipsis="{ rows: 2, tooltip: true }"
          type="secondary"
        >
          {{ service.description }}
        </a-typography-paragraph>
      </template>
    </a-card-meta>

    <template #actions>
      <a-tooltip title="Ver detalles">
        <EyeOutlined @click.stop="$emit('view', service)" />
      </a-tooltip>
      
      <a-tooltip title="Solicitar servicio">
        <PlusOutlined @click.stop="$emit('request', service)" />
      </a-tooltip>
      
      <a-tooltip title="Favorito">
        <HeartOutlined 
          :style="{ color: service.is_favorite ? '#ff4d4f' : undefined }"
          @click.stop="$emit('favorite', service)" 
        />
      </a-tooltip>
    </template>

    <div class="service-footer">
      <div class="service-provider">
        <a-avatar :size="20" :src="service.provider?.avatar">
          {{ service.provider?.name?.charAt(0) }}
        </a-avatar>
        <span class="provider-name">{{ service.provider?.name }}</span>
      </div>
      
      <div class="service-stats">
        <a-space size="small">
          <span class="stat-item">
            <StarOutlined />
            {{ service.rating || 0 }}
          </span>
          <span class="stat-item">
            <UserOutlined />
            {{ service.requests_count || 0 }}
          </span>
        </a-space>
      </div>
    </div>
  </a-card>
</template>

<script setup>
import {
  EyeOutlined,
  PlusOutlined,
  HeartOutlined,
  StarOutlined,
  UserOutlined,
  BookOutlined,
  LaptopOutlined,
  ToolOutlined,
  FileTextOutlined,
  HeartFilled,
  CarOutlined,
  ReadOutlined,
  CoffeeOutlined,
  SafetyCertificateOutlined,
  MoreOutlined
} from '@ant-design/icons-vue'
import { getStatusConfig, getCategoryConfig } from '@/utils/helpers'

const props = defineProps({
  service: {
    type: Object,
    required: true
  }
})

const emit = defineEmits(['click', 'view', 'request', 'favorite'])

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
</script>

<style scoped>
.service-card {
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.09);
  transition: all 0.3s ease;
  cursor: pointer;
}

.service-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
}

.service-cover {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
}

.status-tag {
  font-size: 12px;
  font-weight: 500;
  border-radius: 12px;
}

.service-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px solid #f0f0f0;
}

.service-provider {
  display: flex;
  align-items: center;
  gap: 8px;
}

.provider-name {
  font-size: 12px;
  color: #666;
  font-weight: 500;
}

.service-stats {
  display: flex;
  gap: 12px;
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #666;
}

.stat-item .anticon {
  font-size: 12px;
}
</style>