<template>
  <a-layout style="min-height: 100vh">
    <!-- Header -->
    <a-layout-header class="header">
      <div class="header-content">
        <div class="logo">
          <a-avatar :size="32" style="background-color: #1890ff">
            <template #icon>
              <AppstoreOutlined />
            </template>
          </a-avatar>
          <span class="logo-text">Universidad - Servicios</span>
        </div>
        
        <div class="header-actions">
          <a-space :size="24">
            <a-badge :count="notificationsCount" :offset="[10, 0]">
              <a-button 
                type="text" 
                :icon="h(BellOutlined)" 
                @click="showNotifications = true"
              />
            </a-badge>
            
            <a-dropdown>
              <a-space class="user-profile">
                <a-avatar :src="user.avatar" :size="32">
                  {{ user.name?.charAt(0) }}
                </a-avatar>
                <span class="user-name">{{ user.name }}</span>
                <DownOutlined />
              </a-space>
              
              <template #overlay>
                <a-menu>
                  <a-menu-item key="profile">
                    <UserOutlined />
                    Mi Perfil
                  </a-menu-item>
                  <a-menu-item key="settings">
                    <SettingOutlined />
                    Configuración
                  </a-menu-item>
                  <a-menu-divider />
                  <a-menu-item key="logout" @click="handleLogout">
                    <LogoutOutlined />
                    Cerrar Sesión
                  </a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>
          </a-space>
        </div>
      </div>
    </a-layout-header>

    <a-layout>
      <!-- Sidebar -->
      <a-layout-sider 
        v-model:collapsed="collapsed" 
        :trigger="null" 
        collapsible
        width="280"
        theme="light"
        class="sidebar"
      >
        <div class="sidebar-content">
          <!-- Menu -->
          <a-menu
            v-model:selectedKeys="selectedKeys"
            mode="inline"
            :inline-collapsed="collapsed"
            @select="handleMenuSelect"
          >
            <a-menu-item key="catalogo">
              <template #icon>
                <AppstoreOutlined />
              </template>
              <span>Catálogo de Servicios</span>
            </a-menu-item>
            
            <a-menu-item key="solicitudes">
              <template #icon>
                <a-badge :count="pendingRequestsCount" size="small" :offset="[8, -8]">
                  <UnorderedListOutlined />
                </a-badge>
              </template>
              <span>Mis Solicitudes</span>
            </a-menu-item>
            
            <a-menu-divider />
            
            <a-menu-item key="favoritos">
              <template #icon>
                <HeartOutlined />
              </template>
              <span>Favoritos</span>
            </a-menu-item>
            
            <a-menu-item key="historial">
              <template #icon>
                <HistoryOutlined />
              </template>
              <span>Historial</span>
            </a-menu-item>
            
            <a-menu-divider />
            
            <a-menu-item key="ayuda">
              <template #icon>
                <QuestionCircleOutlined />
              </template>
              <span>Ayuda y Soporte</span>
            </a-menu-item>
          </a-menu>
          
          <!-- Quick Actions -->
          <div class="quick-actions" v-if="!collapsed">
            <a-typography-title :level="5">Acciones Rápidas</a-typography-title>
            <a-space direction="vertical" style="width: 100%">
              <a-button 
                type="primary" 
                block 
                @click="$router.push('/consumidor/dashboard')"
              >
                <PlusOutlined />
                Nueva Solicitud
              </a-button>
              <a-button 
                block 
                @click="$router.push('/consumidor/pagina1')"
              >
                <EyeOutlined />
                Ver Mis Solicitudes
              </a-button>
            </a-space>
          </div>
          
          <!-- Stats Summary -->
          <div class="stats-summary" v-if="!collapsed">
            <a-typography-title :level="5">Resumen</a-typography-title>
            <a-row :gutter="8">
              <a-col :span="12">
                <a-statistic 
                  title="Activas" 
                  :value="stats.active" 
                  :value-style="{ fontSize: '16px', color: '#1890ff' }"
                />
              </a-col>
              <a-col :span="12">
                <a-statistic 
                  title="Completadas" 
                  :value="stats.completed" 
                  :value-style="{ fontSize: '16px', color: '#52c41a' }"
                />
              </a-col>
            </a-row>
          </div>
        </div>
        
        <!-- Collapse Button -->
        <div class="collapse-trigger">
          <a-button 
            type="text" 
            :icon="collapsed ? h(MenuUnfoldOutlined) : h(MenuFoldOutlined)" 
            @click="collapsed = !collapsed"
          />
        </div>
      </a-layout-sider>

      <!-- Main Content -->
      <a-layout class="main-layout">
        <a-layout-content class="main-content">
          <router-view />
        </a-layout-content>
        
        <!-- Footer -->
        <a-layout-footer class="footer">
          <div class="footer-content">
            <span>&copy; 2024 Universidad - Plataforma de Servicios</span>
            <a-space>
              <a href="#">Términos de Uso</a>
              <a href="#">Privacidad</a>
              <a href="#">Contacto</a>
            </a-space>
          </div>
        </a-layout-footer>
      </a-layout>
    </a-layout>
    
    <!-- Notifications Drawer -->
    <a-drawer
      v-model:open="showNotifications"
      title="Notificaciones"
      placement="right"
      width="400"
    >
      <a-list
        :data-source="notifications"
        :locale="{ emptyText: 'No hay notificaciones' }"
      >
        <template #renderItem="{ item }">
          <a-list-item
            :actions="[
              { icon: h(CheckOutlined), text: 'Marcar como leída', click: () => markAsRead(item) }
            ]"
          >
            <a-list-item-meta>
              <template #avatar>
                <a-avatar :style="{ backgroundColor: getNotificationColor(item.type) }">
                  <template #icon>
                    <component :is="getNotificationIcon(item.type)" />
                  </template>
                </a-avatar>
              </template>
              <template #title>
                {{ item.title }}
              </template>
              <template #description>
                {{ item.message }}
              </template>
            </a-list-item-meta>
          </a-list-item>
        </template>
      </a-list>
    </a-drawer>
  </a-layout>
</template>

<script setup>
import { ref, h, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import {
  AppstoreOutlined,
  BellOutlined,
  DownOutlined,
  UserOutlined,
  SettingOutlined,
  LogoutOutlined,
  UnorderedListOutlined,
  HeartOutlined,
  HistoryOutlined,
  QuestionCircleOutlined,
  PlusOutlined,
  EyeOutlined,
  MenuUnfoldOutlined,
  MenuFoldOutlined,
  CheckOutlined,
  InfoCircleOutlined,
  WarningOutlined,
  CheckCircleOutlined
} from '@ant-design/icons-vue'

const router = useRouter()
const route = useRoute()

const collapsed = ref(false)
const selectedKeys = ref([])
const showNotifications = ref(false)

// User data
const user = ref({
  name: 'Juan Pérez',
  avatar: null
})

// Stats
const stats = ref({
  active: 3,
  completed: 12
})

// Notifications
const notifications = ref([
  {
    id: 1,
    type: 'info',
    title: 'Solicitud Aprobada',
    message: 'Tu solicitud de certificado académico ha sido aprobada',
    timestamp: new Date(),
    read: false
  },
  {
    id: 2,
    type: 'warning',
    title: 'Documentos Requeridos',
    message: 'Se requieren documentos adicionales para tu solicitud',
    timestamp: new Date(Date.now() - 24*60*60*1000),
    read: false
  },
  {
    id: 3,
    type: 'success',
    title: 'Proceso Completado',
    message: 'Tu constancia de estudios está lista para recoger',
    timestamp: new Date(Date.now() - 2*24*60*60*1000),
    read: true
  }
])

const notificationsCount = computed(() => 
  notifications.value.filter(n => !n.read).length
)

const pendingRequestsCount = ref(2)

// Methods
const handleMenuSelect = ({ key }) => {
  selectedKeys.value = [key]
  
  switch (key) {
    case 'catalogo':
      router.push('/consumidor/dashboard')
      break
    case 'solicitudes':
      router.push('/consumidor/pagina1')
      break
    case 'favoritos':
      // TODO: Navigate to favorites
      break
    case 'historial':
      // TODO: Navigate to history
      break
    case 'ayuda':
      // TODO: Navigate to help
      break
  }
}

const handleLogout = () => {
  // TODO: Implement logout
  console.log('Logout')
}

const markAsRead = (notification) => {
  notification.read = true
}

const getNotificationColor = (type) => {
  const colors = {
    info: '#1890ff',
    warning: '#faad14',
    success: '#52c41a',
    error: '#ff4d4f'
  }
  return colors[type] || '#1890ff'
}

const getNotificationIcon = (type) => {
  const icons = {
    info: InfoCircleOutlined,
    warning: WarningOutlined,
    success: CheckCircleOutlined,
    error: WarningOutlined
  }
  return icons[type] || InfoCircleOutlined
}

// Initialize selected menu item based on current route
onMounted(() => {
  const path = route.path
  if (path.includes('dashboard')) {
    selectedKeys.value = ['catalogo']
  } else if (path.includes('pagina1')) {
    selectedKeys.value = ['solicitudes']
  }
})
</script>

<style scoped>
/* Header */
.header {
  background: #fff;
  border-bottom: 1px solid #f0f0f0;
  padding: 0 24px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  height: 100%;
}

.logo {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-text {
  font-size: 18px;
  font-weight: 600;
  color: #1890ff;
}

.header-actions {
  display: flex;
  align-items: center;
}

.user-profile {
  cursor: pointer;
  padding: 8px 12px;
  border-radius: 6px;
  transition: background-color 0.3s;
}

.user-profile:hover {
  background-color: #f0f0f0;
}

.user-name {
  font-weight: 500;
  color: #262626;
}

/* Sidebar */
.sidebar {
  box-shadow: 2px 0 8px rgba(0, 0, 0, 0.06);
}

.sidebar-content {
  height: calc(100vh - 64px);
  display: flex;
  flex-direction: column;
}

.quick-actions, .stats-summary {
  padding: 16px;
  border-top: 1px solid #f0f0f0;
  margin-top: auto;
}

.stats-summary {
  border-top: 1px solid #f0f0f0;
}

.collapse-trigger {
  position: absolute;
  bottom: 16px;
  left: 50%;
  transform: translateX(-50%);
}

/* Main Layout */
.main-layout {
  background: #f0f2f5;
}

.main-content {
  background: #f0f2f5;
  min-height: calc(100vh - 64px - 70px);
}

.footer {
  background: #fff;
  border-top: 1px solid #f0f0f0;
  padding: 12px 24px;
}

.footer-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: #666;
  font-size: 12px;
}

:deep(.ant-menu-item) {
  margin: 4px 8px;
  border-radius: 6px;
}

:deep(.ant-menu-item-selected) {
  background-color: #e6f7ff !important;
  border-color: #1890ff;
}

:deep(.ant-statistic-title) {
  font-size: 12px;
  margin-bottom: 4px;
}

:deep(.ant-statistic-content) {
  line-height: 1;
}
</style>