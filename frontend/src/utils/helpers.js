import { message } from 'ant-design-vue'

// Date formatting
export const formatDate = (date, format = 'DD/MM/YYYY') => {
  if (!date) return '-'
  const d = new Date(date)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  const hours = String(d.getHours()).padStart(2, '0')
  const minutes = String(d.getMinutes()).padStart(2, '0')

  switch (format) {
    case 'DD/MM/YYYY':
      return `${day}/${month}/${year}`
    case 'DD/MM/YYYY HH:mm':
      return `${day}/${month}/${year} ${hours}:${minutes}`
    case 'relative':
      return getRelativeTime(d)
    default:
      return d.toLocaleDateString()
  }
}

// Relative time formatting
export const getRelativeTime = (date) => {
  const now = new Date()
  const diff = now - new Date(date)
  const seconds = Math.floor(diff / 1000)
  const minutes = Math.floor(seconds / 60)
  const hours = Math.floor(minutes / 60)
  const days = Math.floor(hours / 24)

  if (days > 0) return `hace ${days} día${days > 1 ? 's' : ''}`
  if (hours > 0) return `hace ${hours} hora${hours > 1 ? 's' : ''}`
  if (minutes > 0) return `hace ${minutes} minuto${minutes > 1 ? 's' : ''}`
  return 'hace un momento'
}

// Service status colors and labels
export const getStatusConfig = (status) => {
  const configs = {
    'pending': { color: 'orange', label: 'Pendiente' },
    'in_progress': { color: 'blue', label: 'En Progreso' },
    'completed': { color: 'green', label: 'Completado' },
    'cancelled': { color: 'red', label: 'Cancelado' },
    'approved': { color: 'green', label: 'Aprobado' },
    'rejected': { color: 'red', label: 'Rechazado' },
    'active': { color: 'green', label: 'Activo' },
    'inactive': { color: 'gray', label: 'Inactivo' }
  }
  return configs[status] || { color: 'gray', label: status }
}

// Priority levels
export const getPriorityConfig = (priority) => {
  const configs = {
    'low': { color: 'green', label: 'Baja' },
    'medium': { color: 'orange', label: 'Media' },
    'high': { color: 'red', label: 'Alta' },
    'urgent': { color: 'purple', label: 'Urgente' }
  }
  return configs[priority] || { color: 'gray', label: priority }
}

// Validation helpers
export const validateEmail = (email) => {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return re.test(email)
}

export const validatePhone = (phone) => {
  const re = /^[\+]?[\d\s\-\(\)]{8,15}$/
  return re.test(phone)
}

// File size formatting
export const formatFileSize = (bytes) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

// Currency formatting
export const formatCurrency = (amount, currency = 'COP') => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: currency
  }).format(amount)
}

// Text truncation
export const truncateText = (text, maxLength = 100) => {
  if (!text) return ''
  if (text.length <= maxLength) return text
  return text.substring(0, maxLength) + '...'
}

// Success message helper
export const showSuccess = (msg) => {
  message.success(msg)
}

// Error message helper
export const showError = (msg) => {
  message.error(msg)
}

// Warning message helper
export const showWarning = (msg) => {
  message.warning(msg)
}

// Info message helper
export const showInfo = (msg) => {
  message.info(msg)
}

// Handle API errors
export const handleApiError = (error) => {
  if (error.response?.data?.message) {
    showError(error.response.data.message)
  } else if (error.message) {
    showError(error.message)
  } else {
    showError('Ha ocurrido un error inesperado')
  }
  console.error('API Error:', error)
}

// Generate random ID
export const generateId = () => {
  return Date.now().toString(36) + Math.random().toString(36).substr(2)
}

// Service categories with icons
export const serviceCategories = [
  { key: 'academic', label: 'Académicos', icon: 'book' },
  { key: 'technology', label: 'Tecnología', icon: 'laptop' },
  { key: 'maintenance', label: 'Mantenimiento', icon: 'tool' },
  { key: 'administrative', label: 'Administrativos', icon: 'file-text' },
  { key: 'health', label: 'Salud', icon: 'heart' },
  { key: 'transport', label: 'Transporte', icon: 'car' },
  { key: 'library', label: 'Biblioteca', icon: 'read' },
  { key: 'food', label: 'Alimentación', icon: 'coffee' },
  { key: 'security', label: 'Seguridad', icon: 'shield' },
  { key: 'other', label: 'Otros', icon: 'more' }
]

// Get category config
export const getCategoryConfig = (categoryKey) => {
  return serviceCategories.find(cat => cat.key === categoryKey) || 
         { key: categoryKey, label: categoryKey, icon: 'more' }
}