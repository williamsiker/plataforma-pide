<template>
  <a-modal
    :open="visible"
    :title="`Solicitar: ${service?.name}`"
    :width="600"
    @ok="handleSubmit"
    @cancel="handleCancel"
    :confirm-loading="loading"
    ok-text="Enviar Solicitud"
    cancel-text="Cancelar"
  >
    <a-form
      :model="form"
      :rules="rules"
      layout="vertical"
      ref="formRef"
    >
      <a-row :gutter="16">
        <a-col :span="12">
          <a-form-item label="Prioridad" name="priority">
            <a-select v-model:value="form.priority" placeholder="Seleccionar prioridad">
              <a-select-option value="low">
                <a-tag color="green">Baja</a-tag>
              </a-select-option>
              <a-select-option value="medium">
                <a-tag color="orange">Media</a-tag>
              </a-select-option>
              <a-select-option value="high">
                <a-tag color="red">Alta</a-tag>
              </a-select-option>
              <a-select-option value="urgent">
                <a-tag color="purple">Urgente</a-tag>
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        
        <a-col :span="12">
          <a-form-item label="Fecha requerida" name="required_date">
            <a-date-picker
              v-model:value="form.required_date"
              style="width: 100%"
              format="DD/MM/YYYY"
              :disabled-date="disabledDate"
            />
          </a-form-item>
        </a-col>
      </a-row>

      <a-form-item label="Título de la solicitud" name="title">
        <a-input 
          v-model:value="form.title" 
          placeholder="Breve descripción de lo que necesita"
          :maxlength="100"
          show-count
        />
      </a-form-item>

      <a-form-item label="Descripción detallada" name="description">
        <a-textarea
          v-model:value="form.description"
          placeholder="Proporcione todos los detalles necesarios para procesar su solicitud"
          :rows="4"
          :maxlength="500"
          show-count
        />
      </a-form-item>

      <a-form-item label="Información de contacto" name="contact_info">
        <a-input
          v-model:value="form.contact_info"
          placeholder="Teléfono, email adicional, ubicación, etc."
        />
      </a-form-item>

      <a-form-item label="Archivos adjuntos">
        <a-upload
          v-model:file-list="fileList"
          :before-upload="beforeUpload"
          :remove="handleRemove"
          multiple
          :max-count="5"
        >
          <a-button>
            <UploadOutlined />
            Adjuntar archivos
          </a-button>
        </a-upload>
        <div class="upload-info">
          <InfoCircleOutlined />
          Máximo 5 archivos, 10MB cada uno
        </div>
      </a-form-item>

      <a-form-item name="terms">
        <a-checkbox v-model:checked="form.terms">
          Acepto los términos y condiciones del servicio
        </a-checkbox>
      </a-form-item>
    </a-form>

    <!-- Service Info Card -->
    <a-card size="small" class="service-info-card">
      <template #title>
        <a-space>
          <component :is="getCategoryIcon(service?.category)" />
          Información del Servicio
        </a-space>
      </template>
      
      <a-descriptions :column="1" size="small">
        <a-descriptions-item label="Proveedor">
          <a-space>
            <a-avatar :size="24" :src="service?.provider?.avatar">
              {{ service?.provider?.name?.charAt(0) }}
            </a-avatar>
            {{ service?.provider?.name }}
          </a-space>
        </a-descriptions-item>
        <a-descriptions-item label="Categoría">
          <a-tag :color="getCategoryColor(service?.category)">
            {{ getCategoryConfig(service?.category)?.label }}
          </a-tag>
        </a-descriptions-item>
        <a-descriptions-item label="Tiempo estimado">
          {{ service?.estimated_time || 'No especificado' }}
        </a-descriptions-item>
        <a-descriptions-item label="Disponibilidad">
          {{ service?.availability || 'Según horario laboral' }}
        </a-descriptions-item>
      </a-descriptions>
    </a-card>
  </a-modal>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import dayjs from 'dayjs'
import { 
  UploadOutlined, 
  InfoCircleOutlined,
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
import { getCategoryConfig } from '@/utils/helpers'
import api, { apiEndpoints } from '@/utils/api'
import { showSuccess, showError } from '@/utils/helpers'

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

const emit = defineEmits(['update:visible', 'success'])

const formRef = ref()
const loading = ref(false)
const fileList = ref([])

const form = reactive({
  service_id: null,
  title: '',
  description: '',
  priority: 'medium',
  required_date: null,
  contact_info: '',
  terms: false
})

const rules = {
  title: [
    { required: true, message: 'El título es requerido' },
    { min: 5, message: 'El título debe tener al menos 5 caracteres' }
  ],
  description: [
    { required: true, message: 'La descripción es requerida' },
    { min: 10, message: 'La descripción debe tener al menos 10 caracteres' }
  ],
  priority: [
    { required: true, message: 'La prioridad es requerida' }
  ],
  terms: [
    { required: true, message: 'Debe aceptar los términos y condiciones' }
  ]
}

// Watch for service changes
watch(() => props.service, (newService) => {
  if (newService) {
    form.service_id = newService.id
  }
})

const disabledDate = (current) => {
  return current && current < dayjs().startOf('day')
}

const beforeUpload = (file) => {
  const isValidSize = file.size / 1024 / 1024 < 10
  if (!isValidSize) {
    showError('El archivo debe ser menor a 10MB')
    return false
  }
  return false // Prevent automatic upload
}

const handleRemove = (file) => {
  const index = fileList.value.indexOf(file)
  const newFileList = fileList.value.slice()
  newFileList.splice(index, 1)
  fileList.value = newFileList
}

const handleSubmit = async () => {
  try {
    await formRef.value.validate()
    loading.value = true

    const formData = new FormData()
    Object.keys(form).forEach(key => {
      if (form[key] !== null && form[key] !== undefined) {
        if (key === 'required_date' && form[key]) {
          formData.append(key, dayjs(form[key]).format('YYYY-MM-DD'))
        } else {
          formData.append(key, form[key])
        }
      }
    })

    // Append files
    fileList.value.forEach(file => {
      formData.append('files[]', file.originFileObj || file)
    })

    await api.post(apiEndpoints.requests.create, formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    showSuccess('Solicitud enviada exitosamente')
    emit('success')
    handleCancel()
  } catch (error) {
    console.error('Error submitting request:', error)
  } finally {
    loading.value = false
  }
}

const handleCancel = () => {
  emit('update:visible', false)
  // Reset form
  Object.assign(form, {
    service_id: null,
    title: '',
    description: '',
    priority: 'medium',
    required_date: null,
    contact_info: '',
    terms: false
  })
  fileList.value = []
  formRef.value?.resetFields()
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
.service-info-card {
  margin-top: 16px;
  background: #f8f9fa;
}

.upload-info {
  margin-top: 8px;
  font-size: 12px;
  color: #666;
  display: flex;
  align-items: center;
  gap: 4px;
}
</style>