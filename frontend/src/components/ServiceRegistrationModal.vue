<template>
  <a-modal
    v-model:visible="props.visible"
    :title="isEditing ? 'Editar Servicio' : 'Registrar Nuevo Servicio'"
    :width="900"
    :confirmLoading="loading"
    @ok="handleSubmit"
    @cancel="handleCancel"
    destroyOnClose
  >
    <a-spin :spinning="loading">
      <a-form
        ref="formRef"
        :model="formData"
        :rules="formRules"
        layout="vertical"
        @finish="handleSubmit"
      >
        <!-- Información básica -->
        <a-card title="Información Básica" class="form-section">
          <a-row :gutter="16">
            <a-col :span="12">
              <a-form-item label="Nombre del Servicio" name="name" required>
                <a-input v-model:value="formData.name" placeholder="Ingrese el nombre del servicio" />
              </a-form-item>
            </a-col>
            <a-col :span="12">
              <a-form-item label="Versión" name="version" required>
                <a-input v-model:value="formData.version" placeholder="1.0" />
              </a-form-item>
            </a-col>
          </a-row>

          <a-row :gutter="16">
            <a-col :span="24">
              <a-form-item label="Descripción" name="description" required>
                <a-textarea 
                  v-model:value="formData.description" 
                  placeholder="Descripción detallada del servicio"
                  :rows="3"
                />
              </a-form-item>
            </a-col>
          </a-row>

          <a-row :gutter="16">
            <a-col :span="12">
              <a-form-item label="URL del Endpoint" name="url" required>
                <a-input v-model:value="formData.url" placeholder="https://api.ejemplo.com/endpoint" />
              </a-form-item>
            </a-col>
            <a-col :span="6">
              <a-form-item label="Método HTTP" name="method" required>
                <a-select v-model:value="formData.method" placeholder="Seleccionar">
                  <a-select-option value="GET">GET</a-select-option>
                  <a-select-option value="POST">POST</a-select-option>
                  <a-select-option value="PUT">PUT</a-select-option>
                  <a-select-option value="DELETE">DELETE</a-select-option>
                  <a-select-option value="PATCH">PATCH</a-select-option>
                </a-select>
              </a-form-item>
            </a-col>
            <a-col :span="6">
              <a-form-item label="Estado Inicial" name="status">
                <a-select v-model:value="formData.status" placeholder="Seleccionar">
                  <a-select-option value="active">Activo</a-select-option>
                  <a-select-option value="inactive">Inactivo</a-select-option>
                </a-select>
              </a-form-item>
            </a-col>
          </a-row>
        </a-card>

        <!-- Configuración de Autenticación -->
        <a-card title="Configuración de Autenticación" class="form-section">
          <a-row :gutter="16">
            <a-col :span="8">
              <a-form-item label="Requiere Autenticación" name="requires_auth">
                <a-switch v-model:checked="formData.requires_auth" @change="onAuthChange" />
              </a-form-item>
            </a-col>
          </a-row>

          <div v-if="formData.requires_auth">
            <a-row :gutter="16">
              <a-col :span="8">
                <a-form-item label="Tipo de Autenticación" name="auth_type" required>
                  <a-select v-model:value="formData.auth_type" placeholder="Seleccionar tipo">
                    <a-select-option value="token">Token Bearer</a-select-option>
                    <a-select-option value="api_key">API Key</a-select-option>
                    <a-select-option value="oauth">OAuth 2.0</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
            </a-row>

            <!-- Configuración específica por tipo de auth -->
            <div v-if="formData.auth_type === 'api_key'">
              <a-row :gutter="16">
                <a-col :span="12">
                  <a-form-item label="Nombre del Header" name="auth_header">
                    <a-input v-model:value="formData.auth_config.header_name" placeholder="X-API-Key" />
                  </a-form-item>
                </a-col>
              </a-row>
            </div>

            <div v-if="formData.auth_type === 'oauth'">
              <a-row :gutter="16">
                <a-col :span="12">
                  <a-form-item label="URL de Autorización" name="oauth_auth_url">
                    <a-input v-model:value="formData.auth_config.auth_url" placeholder="https://oauth.ejemplo.com/authorize" />
                  </a-form-item>
                </a-col>
                <a-col :span="12">
                  <a-form-item label="URL de Token" name="oauth_token_url">
                    <a-input v-model:value="formData.auth_config.token_url" placeholder="https://oauth.ejemplo.com/token" />
                  </a-form-item>
                </a-col>
              </a-row>
            </div>
          </div>
        </a-card>

        <!-- Parámetros del Endpoint -->
        <a-card title="Parámetros del Endpoint" class="form-section">
          <div class="parameters-section">
            <div class="section-header">
              <h4>Parámetros de Entrada</h4>
              <a-button type="dashed" @click="addParameter" :icon="h(PlusOutlined)">
                Agregar Parámetro
              </a-button>
            </div>

            <div v-if="formData.parameters.length === 0" class="empty-state">
              No hay parámetros definidos. Haga clic en "Agregar Parámetro" para comenzar.
            </div>

            <div v-for="(param, index) in formData.parameters" :key="index" class="parameter-row">
              <a-row :gutter="16" align="middle">
                <a-col :span="5">
                  <a-input v-model:value="param.name" placeholder="Nombre" />
                </a-col>
                <a-col :span="4">
                  <a-select v-model:value="param.type" placeholder="Tipo">
                    <a-select-option value="string">String</a-select-option>
                    <a-select-option value="integer">Integer</a-select-option>
                    <a-select-option value="boolean">Boolean</a-select-option>
                    <a-select-option value="array">Array</a-select-option>
                    <a-select-option value="object">Object</a-select-option>
                  </a-select>
                </a-col>
                <a-col :span="3">
                  <a-checkbox v-model:checked="param.required">Requerido</a-checkbox>
                </a-col>
                <a-col :span="4">
                  <a-input v-model:value="param.default_value" placeholder="Valor por defecto" />
                </a-col>
                <a-col :span="6">
                  <a-input v-model:value="param.description" placeholder="Descripción" />
                </a-col>
                <a-col :span="2">
                  <a-button danger type="text" @click="removeParameter(index)" :icon="h(DeleteOutlined)" />
                </a-col>
              </a-row>
            </div>
          </div>
        </a-card>

        <!-- Validaciones y Manejo de Errores -->
        <a-card title="Validaciones y Manejo de Errores" class="form-section">
          <a-row :gutter="16">
            <a-col :span="24">
              <a-form-item label="Reglas de Validación" name="validation_rules">
                <a-textarea 
                  v-model:value="formData.validation_rules" 
                  placeholder="Describir las reglas de validación del servicio"
                  :rows="2"
                />
              </a-form-item>
            </a-col>
          </a-row>

          <a-row :gutter="16">
            <a-col :span="24">
              <a-form-item label="Manejo de Errores" name="error_handling">
                <a-textarea 
                  v-model:value="formData.error_handling" 
                  placeholder="Describir cómo maneja los errores el servicio"
                  :rows="2"
                />
              </a-form-item>
            </a-col>
          </a-row>
        </a-card>

        <!-- Documentación -->
        <a-card title="Documentación del Servicio" class="form-section">
          <a-row :gutter="16">
            <a-col :span="24">
              <a-form-item label="Documentación Detallada" name="documentation">
                <a-textarea 
                  v-model:value="formData.documentation" 
                  placeholder="Documentación detallada del servicio (formato Markdown soportado)"
                  :rows="4"
                />
              </a-form-item>
            </a-col>
          </a-row>

          <a-row :gutter="16">
            <a-col :span="12">
              <a-form-item label="Ejemplo de Respuesta" name="response_example">
                <a-textarea 
                  v-model:value="formData.response_example" 
                  placeholder="Ejemplo de respuesta en formato JSON"
                  :rows="3"
                />
              </a-form-item>
            </a-col>
            <a-col :span="12">
              <a-form-item label="Códigos de Respuesta" name="response_codes">
                <a-textarea 
                  v-model:value="formData.response_codes" 
                  placeholder="200: Éxito, 400: Error de validación, etc."
                  :rows="3"
                />
              </a-form-item>
            </a-col>
          </a-row>
        </a-card>

        <!-- Configuración Adicional -->
        <a-card title="Configuración Adicional" class="form-section">
          <a-row :gutter="16">
            <a-col :span="8">
              <a-form-item label="Habilitar Métricas" name="enable_metrics">
                <a-switch v-model:checked="formData.enable_metrics" />
              </a-form-item>
            </a-col>
            <a-col :span="8">
              <a-form-item label="Tiene Demo" name="has_demo">
                <a-switch v-model:checked="formData.has_demo" />
              </a-form-item>
            </a-col>
            <a-col :span="8">
              <a-form-item label="Es Público" name="is_public">
                <a-switch v-model:checked="formData.is_public" />
              </a-form-item>
            </a-col>
          </a-row>

          <div v-if="formData.has_demo">
            <a-row :gutter="16">
              <a-col :span="24">
                <a-form-item label="URL de Demo" name="demo_url">
                  <a-input v-model:value="formData.demo_url" placeholder="https://demo.ejemplo.com" />
                </a-form-item>
              </a-col>
            </a-row>
          </div>
        </a-card>

        <!-- Términos y Condiciones -->
        <a-card title="Términos y Condiciones" class="form-section">
          <a-row :gutter="16">
            <a-col :span="24">
              <a-form-item name="accept_terms" :rules="[{ required: true, message: 'Debe aceptar los términos y condiciones' }]">
                <a-checkbox v-model:checked="formData.accept_terms">
                  Acepto los <a href="#" @click.prevent="showTerms = true">términos y condiciones</a> de publicación de servicios
                </a-checkbox>
              </a-form-item>
            </a-col>
          </a-row>

          <a-alert
            v-if="!isEditing"
            message="Proceso de Aprobación"
            description="Una vez enviado, su servicio será revisado por un administrador antes de ser publicado en la plataforma."
            type="info"
            show-icon
            class="approval-notice"
          />
        </a-card>
      </a-form>
    </a-spin>

    <!-- Modal de términos y condiciones -->
    <a-modal
      v-model:visible="showTerms"
      title="Términos y Condiciones de Publicación"
      :footer="null"
      width="700"
    >
      <div class="terms-content">
        <h3>Términos y Condiciones para Publicadores de Servicios</h3>
        <p>Al registrar un servicio en esta plataforma, usted acepta:</p>
        <ol>
          <li>Proporcionar información precisa y actualizada sobre su servicio</li>
          <li>Mantener la documentación actualizada</li>
          <li>Garantizar la disponibilidad del servicio según los horarios especificados</li>
          <li>Notificar cambios importantes en el servicio</li>
          <li>Cumplir con las políticas de seguridad de la plataforma</li>
          <li>Respetar los límites de uso establecidos</li>
        </ol>
      </div>
    </a-modal>
  </a-modal>
</template>

<script setup>
import { ref, computed, watch, h } from 'vue'
import { message } from 'ant-design-vue'
import { PlusOutlined, DeleteOutlined } from '@ant-design/icons-vue'
import { publisherServiceAPI } from '../services/publisherApi.js'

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

// Estado reactivo
const loading = ref(false)
const formRef = ref()
const showTerms = ref(false)

// Computed
const isEditing = computed(() => !!props.service)

// Datos del formulario
const defaultFormData = {
  name: '',
  description: '',
  url: '',
  method: 'GET',
  status: 'active',
  version: '1.0',
  requires_auth: false,
  auth_type: '',
  auth_config: {
    header_name: '',
    auth_url: '',
    token_url: ''
  },
  parameters: [],
  validation_rules: '',
  error_handling: '',
  documentation: '',
  response_example: '',
  response_codes: '',
  enable_metrics: false,
  has_demo: false,
  is_public: true,
  demo_url: '',
  accept_terms: false
}

const formData = ref({ ...defaultFormData })

// Reglas de validación
const formRules = {
  name: [
    { required: true, message: 'El nombre del servicio es requerido' },
    { min: 3, max: 100, message: 'El nombre debe tener entre 3 y 100 caracteres' }
  ],
  description: [
    { required: true, message: 'La descripción es requerida' },
    { min: 10, max: 500, message: 'La descripción debe tener entre 10 y 500 caracteres' }
  ],
  url: [
    { required: true, message: 'La URL del endpoint es requerida' },
    { type: 'url', message: 'Debe ser una URL válida' }
  ],
  method: [
    { required: true, message: 'El método HTTP es requerido' }
  ],
  version: [
    { required: true, message: 'La versión es requerida' }
  ],
  auth_type: [
    { required: true, message: 'El tipo de autenticación es requerido', trigger: 'change' }
  ],
  documentation: [
    { required: true, message: 'La documentación es requerida' },
    { min: 50, message: 'La documentación debe tener al menos 50 caracteres' }
  ]
}

// Watchers
watch(() => props.visible, (newValue) => {
  if (newValue) {
    resetForm()
    if (props.service) {
      loadServiceData(props.service)
    }
  }
})

watch(() => props.service, (newService) => {
  if (newService && props.visible) {
    loadServiceData(newService)
  }
})

// Métodos
const resetForm = () => {
  formData.value = { ...defaultFormData }
  if (formRef.value) {
    formRef.value.resetFields()
  }
}

const loadServiceData = (service) => {
  formData.value = {
    ...defaultFormData,
    ...service,
    auth_config: service.auth_config || defaultFormData.auth_config,
    parameters: service.parameters || [],
    accept_terms: true // Siempre true para edición
  }
}

const handleCancel = () => {
  emit('update:visible', false)
}

const handleSubmit = async () => {
  try {
    await formRef.value.validate()
    loading.value = true

    const submitData = {
      ...formData.value,
      // Limpiar auth_config si no requiere autenticación
      auth_config: formData.value.requires_auth ? formData.value.auth_config : null
    }

    if (isEditing.value) {
      await publisherServiceAPI.updateService(props.service.id, submitData)
      message.success('Servicio actualizado correctamente')
    } else {
      await publisherServiceAPI.createService(submitData)
      message.success('Servicio registrado correctamente. Pendiente de aprobación.')
    }

    emit('success')
  } catch (error) {
    console.error('Error al guardar servicio:', error)
    if (error.response?.data?.errors) {
      // Mostrar errores de validación específicos
      const errors = error.response.data.errors
      Object.keys(errors).forEach(field => {
        message.error(`${field}: ${errors[field][0]}`)
      })
    } else {
      message.error('Error al guardar el servicio')
    }
  } finally {
    loading.value = false
  }
}

const onAuthChange = (checked) => {
  if (!checked) {
    formData.value.auth_type = ''
    formData.value.auth_config = { ...defaultFormData.auth_config }
  }
}

const addParameter = () => {
  formData.value.parameters.push({
    name: '',
    type: 'string',
    required: false,
    default_value: '',
    description: ''
  })
}

const removeParameter = (index) => {
  formData.value.parameters.splice(index, 1)
}
</script>

<style scoped>
.form-section {
  margin-bottom: 16px;
}

.form-section:last-child {
  margin-bottom: 0;
}

.parameters-section {
  margin-top: 16px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.section-header h4 {
  margin: 0;
  color: #1f2937;
}

.parameter-row {
  margin-bottom: 12px;
  padding: 12px;
  background: #f9fafb;
  border-radius: 6px;
  border: 1px solid #e5e7eb;
}

.empty-state {
  text-align: center;
  color: #6b7280;
  padding: 24px;
  background: #f9fafb;
  border-radius: 6px;
  border: 1px dashed #d1d5db;
}

.approval-notice {
  margin-top: 16px;
}

.terms-content {
  max-height: 400px;
  overflow-y: auto;
}

.terms-content h3 {
  color: #1f2937;
  margin-bottom: 16px;
}

.terms-content ol {
  padding-left: 20px;
}

.terms-content li {
  margin-bottom: 8px;
  color: #4b5563;
}

/* Responsivo */
@media (max-width: 768px) {
  .parameter-row .ant-col {
    margin-bottom: 8px;
  }
}
</style>