import axios from 'axios'

// Configure axios base URL
const API_BASE_URL = process.env.NODE_ENV === 'production' 
  ? '/api' 
  : 'http://localhost:8000/api'

const apiClient = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})

// Request interceptor
apiClient.interceptors.request.use(
  (config) => {
    // Add auth token if available
    const token = localStorage.getItem('token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// Response interceptor
apiClient.interceptors.response.use(
  (response) => {
    return response
  },
  (error) => {
    if (error.response?.status === 401) {
      // Handle unauthorized access
      localStorage.removeItem('token')
      // Redirect to login if needed
    }
    return Promise.reject(error)
  }
)

// Service Catalog API
export const serviceCatalogAPI = {
  // Get available filters for the service catalog
  getAvailableFilters() {
    return apiClient.get('/catalog/filters')
  },

  // Get service catalog with filters and pagination
  getServiceCatalog(params = {}) {
    return apiClient.get('/catalog/services', { params })
  },

  // Get service details by ID
  getServiceDetails(id) {
    return apiClient.get(`/catalog/services/${id}`)
  },

  // Load mock services data
  loadMockServices() {
    return apiClient.post('/catalog/load-mock-services')
  }
}

// Solicitudes API
export const solicitudesAPI = {
  getSolicitudes(params = {}) {
    return apiClient.get('/solicitudes', { params })
  },
  approveSolicitud(id) {
    return apiClient.post(`/solicitudes/${id}/approve`)
  },
  rejectSolicitud(id) {
    return apiClient.post(`/solicitudes/${id}/reject`)
  }
}

// Dashboard API (existing)
export const dashboardAPI = {
  getKPIs() {
    return apiClient.get('/dashboard/kpis')
  },

  getUsageAnalytics(params = {}) {
    return apiClient.get('/dashboard/analytics', { params })
  },

  getServicePerformance() {
    return apiClient.get('/dashboard/service-performance')
  },

  getOfficeActivity() {
    return apiClient.get('/dashboard/office-activity')
  },

  getRecentLogs(params = {}) {
    return apiClient.get('/dashboard/recent-logs', { params })
  }
}

// Export the main axios instance for custom requests
export default apiClient