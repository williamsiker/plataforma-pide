import axios from 'axios'

// Create axios instance
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  timeout: 10000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})

// Request interceptor
api.interceptors.request.use(
  config => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  error => Promise.reject(error)
)

// Response interceptor
api.interceptors.response.use(
  response => response,
  error => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)

// API endpoints
export const apiEndpoints = {
  // Authentication
  auth: {
    login: '/auth/login',
    logout: '/auth/logout',
    register: '/auth/register',
    profile: '/auth/profile'
  },

  // Services
  services: {
    list: '/services',
    create: '/services',
    show: (id) => `/services/${id}`,
    update: (id) => `/services/${id}`,
    delete: (id) => `/services/${id}`,
    categories: '/services/categories',
    search: '/services/search'
  },

  // Service Requests
  requests: {
    list: '/requests',
    create: '/requests',
    show: (id) => `/requests/${id}`,
    update: (id) => `/requests/${id}`,
    approve: (id) => `/requests/${id}/approve`,
    reject: (id) => `/requests/${id}/reject`,
    complete: (id) => `/requests/${id}/complete`,
    consumer: '/requests/consumer',
    provider: '/requests/provider'
  },

  // Users
  users: {
    list: '/users',
    create: '/users',
    show: (id) => `/users/${id}`,
    update: (id) => `/users/${id}`,
    delete: (id) => `/users/${id}`
  },

  // Analytics
  analytics: {
    dashboard: '/analytics/dashboard',
    services: '/analytics/services',
    requests: '/analytics/requests'
  }
}

export default api