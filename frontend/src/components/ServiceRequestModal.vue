<template>
  <a-modal
    v-model:open="modalVisible"
    title="Solicitar Servicio"
    :width="600"
    @ok="handleSubmit"
    @cancel="handleCancel"
    :confirm-loading="submitting"
    ok-text="Enviar Solicitud"
    cancel-text="Cancelar"
  >
    <div v-if="service">
      <!-- Service Summary -->
      <div class="service-summary">
        <a-card size="small" :bordered="false" class="summary-card">
          <a-row :gutter="12" align="middle">
            <a-col :span="4">
              <a-avatar
                :size="48"
                :style="{ backgroundColor: getCategoryColor(service.category) }"
              >
                <template #icon>
                  <component :is="getCategoryIcon(service.category)" />
                </template>
              </a-avatar>
            </a-col>
            <a-col :span="20">
              <a-typography-title :level="4" style="margin: 0">
                {{ service.name }}
              </a-typography-title>
              <a-typography-text type="secondary">
                {{ service.category }} • ${{ service.base_price }}
                <span v-if="service.base_price === 0">(Gratis)</span>
              </a-typography-text>
            </a-col>
          </a-row>
        </a-card>
      </div>

      <a-form
        ref="formRef"
        :model="formData"
        :rules="formRules"
        layout="vertical"
        @finish="handleSubmit"
      >
        <!-- Plan Selection (if multiple tiers available) -->
        <a-form-item
          v-if="service.pricing_tiers && service.pricing_tiers.length > 1"
          label="Plan Seleccionado"
          name="selectedPlan"
        >
          <a-radio-group v-model:value="formData.selectedPlan" class="plan-selector">
            <a-space direction="vertical" style="width: 100%">
              <a-radio
                v-for="(tier, index) in service.pricing_tiers"
                :key="index"
                :value="index"
                class="plan-radio"
              >
                <div class="plan-option">
                  <div class="plan-info">
                    <span class="plan-name">{{ tier.name }}</span>
                    <span class="plan-price">${{ tier.price }}</span>
                  </div>
                  <div class="plan-details">
                    {{ formatNumber(tier.requests) }} requests/mes
                    <a-tag v-if="index === 1" color="gold" size="small">Recomendado</a-tag>
                  </div>
                </div>
              </a-radio>
            </a-space>
          </a-radio-group>
        </a-form-item>

        <!-- Organization Info -->
        <a-form-item
          label="Organización/Empresa"
          name="organization"
        >
          <a-input
            v-model:value="formData.organization"
            placeholder="Nombre de tu organización"
            :prefix="h(TeamOutlined)"
          />
        </a-form-item>

        <!-- Contact Email -->
        <a-form-item
          label="Email de Contacto"
          name="contactEmail"
        >
          <a-input
            v-model:value="formData.contactEmail"
            type="email"
            placeholder="tu-email@ejemplo.com"
            :prefix="h(MailOutlined)"
          />
        </a-form-item>

        <!-- Use Case -->
        <a-form-item
          label="Caso de Uso"
          name="useCase"
        >
          <a-textarea
            v-model:value="formData.useCase"
            placeholder="Describe cómo planeas usar este servicio..."
            :rows="3"
            show-count
            :maxlength="500"
          />
        </a-form-item>

        <!-- Expected Usage -->
        <a-form-item
          label="Uso Esperado"
          name="expectedUsage"
        >
          <a-input-group compact>
            <a-input
              v-model:value="formData.expectedUsage"
              type="number"
              placeholder="1000"
              style="width: 70%"
            />
            <a-select
              v-model:value="formData.usagePeriod"
              style="width: 30%"
            >
              <a-select-option value="day">por día</a-select-option>
              <a-select-option value="week">por semana</a-select-option>
              <a-select-option value="month">por mes</a-select-option>
            </a-select>
          </a-input-group>
        </a-form-item>

        <!-- Additional Requirements -->
        <a-form-item
          label="Requerimientos Adicionales"
          name="additionalRequirements"
        >
          <a-checkbox-group
            v-model:value="formData.additionalRequirements"
            :options="requirementOptions"
          />
        </a-form-item>

        <!-- Special Notes -->
        <a-form-item
          label="Notas Especiales (Opcional)"
          name="notes"
        >
          <a-textarea
            v-model:value="formData.notes"
            placeholder="Cualquier información adicional..."
            :rows="2"
            show-count
            :maxlength="300"
          />
        </a-form-item>

        <!-- Terms Agreement -->
        <a-form-item name="agreeTerms">
          <a-checkbox v-model:checked="formData.agreeTerms">
            Acepto los 
            <a-typography-link @click="showTermsModal = true">
              términos y condiciones
            </a-typography-link>
            del servicio
          </a-checkbox>
        </a-form-item>
      </a-form>
    </div>

    <!-- Terms Modal -->
    <a-modal
      v-model:open="showTermsModal"
      title="Términos y Condiciones"
      :footer="null"
      width="700"
    >
      <div class="terms-content">
        <a-typography-paragraph>
          <strong>1. Uso del Servicio:</strong> El servicio debe utilizarse conforme a los límites establecidos y para propósitos legítimos.
        </a-typography-paragraph>
        <a-typography-paragraph>
          <strong>2. Límites de Uso:</strong> Se aplicarán los límites de solicitudes según el plan seleccionado.
        </a-typography-paragraph>
        <a-typography-paragraph>
          <strong>3. Disponibilidad:</strong> El servicio se proporciona "tal como está" y puede tener interrupciones por mantenimiento.
        </a-typography-paragraph>
        <a-typography-paragraph>
          <strong>4. Datos:</strong> Los datos proporcionados a través del servicio son responsabilidad del proveedor.
        </a-typography-paragraph>
        <a-typography-paragraph>
          <strong>5. Cancelación:</strong> Puedes cancelar el servicio en cualquier momento contactando al administrador.
        </a-typography-paragraph>
      </div>
    </a-modal>
  </a-modal>
</template>

<script setup>
import { ref, reactive, computed, h } from 'vue'
import { message } from 'ant-design-vue'
import {
  TeamOutlined,
  MailOutlined,
  CloudServerOutlined,
  MessageOutlined,
  DollarOutlined,
  SafetyOutlined,
  ToolOutlined,
  ApiOutlined,
  FileTextOutlined
} from '@ant-design/icons-vue'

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

const emit = defineEmits(['update:visible', 'submit'])

// State
const submitting = ref(false)
const showTermsModal = ref(false)
const formRef = ref()

const modalVisible = computed({
  get: () => props.visible,
  set: (value) => emit('update:visible', value)
})

// Form data
const formData = reactive({
  selectedPlan: 0,
  organization: '',
  contactEmail: '',
  useCase: '',
  expectedUsage: '',
  usagePeriod: 'month',
  additionalRequirements: [],
  notes: '',
  agreeTerms: false
})

// Form validation rules
const formRules = {
  organization: [
    { required: true, message: 'La organización es requerida', trigger: 'blur' }
  ],
  contactEmail: [
    { required: true, message: 'El email es requerido', trigger: 'blur' },
    { type: 'email', message: 'Formato de email inválido', trigger: 'blur' }
  ],
  useCase: [
    { required: true, message: 'El caso de uso es requerido', trigger: 'blur' },
    { min: 20, message: 'Describe tu caso de uso con más detalle (mín. 20 caracteres)', trigger: 'blur' }
  ],
  expectedUsage: [
    { required: true, message: 'El uso esperado es requerido', trigger: 'blur' }
  ],
  agreeTerms: [
    { 
      validator: (rule, value) => {
        if (!value) {
          return Promise.reject('Debes aceptar los términos y condiciones')
        }
        return Promise.resolve()
      },
      trigger: 'change'
    }
  ]
}

// Requirement options
const requirementOptions = [
  { label: 'Soporte técnico prioritario', value: 'priority_support' },
  { label: 'Documentación personalizada', value: 'custom_docs' },
  { label: 'Webhook notifications', value: 'webhooks' },
  { label: 'Límites personalizados', value: 'custom_limits' },
  { label: 'Ambiente de pruebas', value: 'sandbox' }
]

// Methods
const handleSubmit = async () => {
  try {
    await formRef.value.validate()
    submitting.value = true
    
    const requestData = {
      service_id: props.service.id,
      service_name: props.service.name,
      selected_plan: props.service.pricing_tiers?.[formData.selectedPlan] || null,
      organization: formData.organization,
      contact_email: formData.contactEmail,
      use_case: formData.useCase,
      expected_usage: formData.expectedUsage,
      usage_period: formData.usagePeriod,
      additional_requirements: formData.additionalRequirements,
      notes: formData.notes,
      requested_at: new Date().toISOString()
    }

    // Emit the request data
    emit('submit', requestData)
    
    // Reset form
    resetForm()
    
    message.success('Solicitud enviada exitosamente')
  } catch (error) {
    console.error('Form validation failed:', error)
  } finally {
    submitting.value = false
  }
}

const handleCancel = () => {
  resetForm()
  modalVisible.value = false
}

const resetForm = () => {
  Object.assign(formData, {
    selectedPlan: 0,
    organization: '',
    contactEmail: '',
    useCase: '',
    expectedUsage: '',
    usagePeriod: 'month',
    additionalRequirements: [],
    notes: '',
    agreeTerms: false
  })
  formRef.value?.resetFields()
}

// Utility functions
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

const formatNumber = (number) => {
  return new Intl.NumberFormat('es-ES').format(number)
}
</script>

<style scoped>
.service-summary {
  margin-bottom: 24px;
}

.summary-card {
  background: #f8f9fa;
  border-radius: 8px;
}

.plan-selector .plan-radio {
  width: 100%;
  padding: 12px;
  border: 1px solid #f0f0f0;
  border-radius: 6px;
  margin-bottom: 8px;
}

.plan-selector .plan-radio:hover {
  border-color: #1890ff;
  background: #f6ffed;
}

.plan-option {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  margin-left: 8px;
}

.plan-info {
  display: flex;
  flex-direction: column;
}

.plan-name {
  font-weight: 600;
  color: #333;
}

.plan-price {
  font-size: 18px;
  font-weight: bold;
  color: #1890ff;
}

.plan-details {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: #666;
}

.terms-content {
  max-height: 400px;
  overflow-y: auto;
}

/* Form customizations */
:deep(.ant-form-item-label) {
  font-weight: 600;
}

:deep(.ant-checkbox-group) {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

:deep(.ant-checkbox-group .ant-checkbox-wrapper) {
  margin-left: 0;
}

/* Responsive */
@media (max-width: 768px) {
  .plan-option {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
  
  .plan-details {
    width: 100%;
    justify-content: space-between;
  }
}
</style>