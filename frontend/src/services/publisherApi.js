import apiClient from './api.js'

// API para funcionalidades del Publicador
export const publisherServiceAPI = {
  // ==================== SERVICIOS ====================
  
  // Obtener todos los servicios del publicador actual
  getMyServices(params = {}) {
    return apiClient.get('/publisher/services', { params })
  },

  // Crear un nuevo servicio
  createService(serviceData) {
    return apiClient.post('/publisher/services', serviceData)
  },

  // Obtener detalles de un servicio específico
  getService(id) {
    return apiClient.get(`/publisher/services/${id}`)
  },

  // Actualizar un servicio existente
  updateService(id, serviceData) {
    return apiClient.put(`/publisher/services/${id}`, serviceData)
  },

  // Eliminar un servicio
  deleteService(id) {
    return apiClient.delete(`/publisher/services/${id}`)
  },

  // Crear nueva versión de un servicio
  createServiceVersion(serviceId, versionData) {
    return apiClient.post(`/publisher/services/${serviceId}/versions`, versionData)
  },

  // Obtener todas las versiones de un servicio
  getServiceVersions(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/versions`)
  },

  // Actualizar una versión específica
  updateServiceVersion(serviceId, versionId, versionData) {
    return apiClient.put(`/publisher/services/${serviceId}/versions/${versionId}`, versionData)
  },

  // Activar/desactivar una versión
  toggleServiceVersion(serviceId, versionId, status) {
    return apiClient.patch(`/publisher/services/${serviceId}/versions/${versionId}/status`, { status })
  },

  // ==================== SOLICITUDES DE ACCESO ====================

  // Obtener solicitudes pendientes para mis servicios
  getPendingRequests(params = {}) {
    return apiClient.get('/publisher/requests', { params })
  },

  // Aprobar una solicitud de acceso
  approveRequest(requestId, approvalData) {
    return apiClient.post(`/publisher/requests/${requestId}/approve`, approvalData)
  },

  // Rechazar una solicitud de acceso  
  rejectRequest(requestId, rejectionData) {
    return apiClient.post(`/publisher/requests/${requestId}/reject`, rejectionData)
  },

  // Obtener detalles de una solicitud específica
  getRequest(requestId) {
    return apiClient.get(`/publisher/requests/${requestId}`)
  },

  // Configurar restricciones para una solicitud aprobada
  configureRequestRestrictions(requestId, restrictions) {
    return apiClient.put(`/publisher/requests/${requestId}/restrictions`, restrictions)
  },

  // ==================== DOCUMENTACIÓN ====================

  // Obtener documentación de un servicio
  getServiceDocumentation(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/documentation`)
  },

  // Actualizar documentación de un servicio
  updateServiceDocumentation(serviceId, documentation) {
    return apiClient.put(`/publisher/services/${serviceId}/documentation`, documentation)
  },

  // Generar documentación automática (estilo OpenAPI)
  generateServiceDocumentation(serviceId) {
    return apiClient.post(`/publisher/services/${serviceId}/documentation/generate`)
  },

  // Vista previa de la documentación
  previewDocumentation(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/documentation/preview`)
  },

  // ==================== CONFIGURACIÓN DE SERVICIOS ====================

  // Obtener configuración actual de un servicio
  getServiceConfiguration(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/configuration`)
  },

  // Actualizar configuración de un servicio (horarios, límites, etc.)
  updateServiceConfiguration(serviceId, configuration) {
    return apiClient.put(`/publisher/services/${serviceId}/configuration`, configuration)
  },

  // Obtener plantillas de horarios disponibles
  getScheduleTemplates() {
    return apiClient.get('/publisher/schedule-templates')
  },

  // Crear plantilla de horario personalizada
  createScheduleTemplate(template) {
    return apiClient.post('/publisher/schedule-templates', template)
  },

  // ==================== AUDITORÍA Y LOGS ====================

  // Obtener logs de uso de mis servicios
  getServiceLogs(params = {}) {
    return apiClient.get('/publisher/audit/logs', { params })
  },

  // Exportar logs a Excel
  exportServiceLogs(params = {}) {
    return apiClient.get('/publisher/audit/logs/export', { 
      params,
      responseType: 'blob'
    })
  },

  // Obtener estadísticas de uso de un servicio específico
  getServiceUsageStats(serviceId, params = {}) {
    return apiClient.get(`/publisher/services/${serviceId}/usage-stats`, { params })
  },

  // Obtener histórico de cambios de un servicio
  getServiceChangeHistory(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/change-history`)
  },

  // ==================== DASHBOARD Y MÉTRICAS ====================

  // Obtener métricas del dashboard del publicador
  getDashboardMetrics(params = {}) {
    return apiClient.get('/publisher/dashboard/metrics', { params })
  },

  // Obtener KPIs principales
  getDashboardKPIs() {
    return apiClient.get('/publisher/dashboard/kpis')
  },

  // Obtener gráficas de uso por servicio
  getUsageCharts(serviceId = null, params = {}) {
    const endpoint = serviceId 
      ? `/publisher/services/${serviceId}/usage-charts`
      : '/publisher/dashboard/usage-charts'
    return apiClient.get(endpoint, { params })
  },

  // Obtener alertas y notificaciones
  getAlerts(params = {}) {
    return apiClient.get('/publisher/alerts', { params })
  },

  // Marcar alerta como leída
  markAlertAsRead(alertId) {
    return apiClient.patch(`/publisher/alerts/${alertId}/read`)
  },

  // ==================== NOTIFICACIONES Y ALERTAS ====================

  // Configurar umbrales de notificación
  configureNotificationThresholds(serviceId, thresholds) {
    return apiClient.put(`/publisher/services/${serviceId}/notification-thresholds`, thresholds)
  },

  // Obtener configuración actual de notificaciones
  getNotificationConfiguration(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/notification-configuration`)
  },

  // Enviar notificación manual a consumidores
  sendNotificationToConsumers(serviceId, notification) {
    return apiClient.post(`/publisher/services/${serviceId}/notify-consumers`, notification)
  },

  // Obtener histórico de notificaciones enviadas
  getNotificationHistory(params = {}) {
    return apiClient.get('/publisher/notifications/history', { params })
  },

  // ==================== CONTROL DE CUOTAS ====================

  // Obtener configuración de cuotas para un servicio
  getServiceQuotas(serviceId) {
    return apiClient.get(`/publisher/services/${serviceId}/quotas`)
  },

  // Configurar cuotas de uso para un servicio
  configureServiceQuotas(serviceId, quotas) {
    return apiClient.put(`/publisher/services/${serviceId}/quotas`, quotas)
  },

  // Obtener uso actual vs cuotas asignadas
  getQuotaUsage(serviceId, params = {}) {
    return apiClient.get(`/publisher/services/${serviceId}/quota-usage`, { params })
  },

  // Resetear cuotas de un consumidor específico
  resetConsumerQuota(serviceId, consumerId) {
    return apiClient.post(`/publisher/services/${serviceId}/reset-quota/${consumerId}`)
  },

  // Obtener métricas de consumo por consumidor
  getConsumerUsageMetrics(serviceId, params = {}) {
    return apiClient.get(`/publisher/services/${serviceId}/consumer-usage`, { params })
  },

  // ==================== UTILIDADES ====================

  // Validar URL de endpoint
  validateEndpointUrl(url) {
    return apiClient.post('/publisher/validate-endpoint', { url })
  },

  // Test de conectividad del endpoint
  testEndpointConnectivity(url, method = 'GET', headers = {}) {
    return apiClient.post('/publisher/test-endpoint', { url, method, headers })
  },

  // Obtener estadísticas generales del publicador
  getPublisherStats() {
    return apiClient.get('/publisher/stats')
  },

  // Exportar reporte completo
  exportFullReport(params = {}) {
    return apiClient.get('/publisher/export-report', { 
      params,
      responseType: 'blob'
    })
  },

  // Obtener opciones de configuración disponibles
  getConfigurationOptions() {
    return apiClient.get('/publisher/configuration-options')
  }
}

// Exportar también funciones específicas para casos de uso comunes
export const publisherDashboardAPI = {
  // Dashboard específico
  getDashboard() {
    return publisherServiceAPI.getDashboardMetrics()
  },

  // Resumen rápido
  getQuickSummary() {
    return publisherServiceAPI.getDashboardKPIs()
  },

  // Servicios más utilizados
  getTopServices(limit = 5) {
    return publisherServiceAPI.getDashboardMetrics({ 
      include: 'top_services',
      limit 
    })
  }
}

export const publisherAuditAPI = {
  // Logs con filtros comunes
  getTodayLogs() {
    const today = new Date().toISOString().split('T')[0]
    return publisherServiceAPI.getServiceLogs({ 
      date_from: today,
      date_to: today 
    })
  },

  getLastWeekLogs() {
    const today = new Date()
    const lastWeek = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000)
    return publisherServiceAPI.getServiceLogs({
      date_from: lastWeek.toISOString().split('T')[0],
      date_to: today.toISOString().split('T')[0]
    })
  },

  getErrorLogs() {
    return publisherServiceAPI.getServiceLogs({ 
      status: 'error' 
    })
  }
}

export default publisherServiceAPI