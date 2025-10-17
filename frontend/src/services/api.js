import axios from 'axios'

const resolveBaseUrl = (override) => {
  if (override) {
    return override
  }

  return process.env.NODE_ENV === 'production' ? '/api' : 'http://localhost:8000/api'
}

export const createApiClient = (axiosInstance = axios, options = {}) => {
  const client = axiosInstance.create({
    baseURL: resolveBaseUrl(options.baseURL),
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...options.headers
    }
  })

  client.interceptors.request.use(
    (config) => {
      if (typeof localStorage !== 'undefined' && typeof localStorage.getItem === 'function') {
        const token = localStorage.getItem('token')
        if (token) {
          config.headers = config.headers ?? {}
          config.headers.Authorization = `Bearer ${token}`
        }
      }

      return config
    },
    (error) => Promise.reject(error)
  )

  client.interceptors.response.use(
    (response) => response,
    (error) => {
      if (
        error.response?.status === 401 &&
        typeof localStorage !== 'undefined' &&
        typeof localStorage.removeItem === 'function'
      ) {
        localStorage.removeItem('token')
      }

      return Promise.reject(error)
    }
  )

  return client
}

export const createServiceCatalogAPI = (client) => ({
  getAvailableFilters() {
    return client.get('/catalog/filters')
  },
  getServiceCatalog(params = {}) {
    return client.get('/catalog/services', { params })
  },
  getServiceDetails(id) {
    return client.get(`/catalog/services/${id}`)
  },
  loadMockServices() {
    return client.post('/catalog/load-mock-services')
  }
})

export const createSolicitudesAPI = (client) => ({
  getSolicitudes(params = {}) {
    return client.get('/solicitudes', { params })
  },
  approveSolicitud(id) {
    return client.post(`/solicitudes/${id}/approve`)
  },
  rejectSolicitud(id) {
    return client.post(`/solicitudes/${id}/reject`)
  }
})

export const createDashboardAPI = (client) => ({
  getKPIs() {
    return client.get('/dashboard/kpis')
  },
  getUsageAnalytics(params = {}) {
    return client.get('/dashboard/analytics', { params })
  },
  getServicePerformance() {
    return client.get('/dashboard/service-performance')
  },
  getOfficeActivity() {
    return client.get('/dashboard/office-activity')
  },
  getRecentLogs(params = {}) {
    return client.get('/dashboard/recent-logs', { params })
  }
})

const apiClient = createApiClient()

export const serviceCatalogAPI = createServiceCatalogAPI(apiClient)
export const solicitudesAPI = createSolicitudesAPI(apiClient)
export const dashboardAPI = createDashboardAPI(apiClient)

export default apiClient