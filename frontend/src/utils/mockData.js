// Mock data for demonstration purposes
export const mockServices = [
  {
    id: 1,
    name: 'Mantenimiento de Equipos de Cómputo',
    description: 'Servicio de mantenimiento preventivo y correctivo para equipos de cómputo de la universidad',
    category: 'technology',
    status: 'active',
    provider: {
      id: 1,
      name: 'Centro de Tecnología',
      avatar: '',
      department: 'IT'
    },
    rating: 4.5,
    requests_count: 125,
    estimated_time: '2-3 días hábiles',
    availability: 'Lunes a Viernes 8:00 AM - 5:00 PM',
    requirements: 'Traer equipo con identificación estudiantil',
    created_at: '2024-01-15T10:00:00Z',
    is_favorite: false
  },
  {
    id: 2,
    name: 'Certificados Académicos',
    description: 'Expedición de certificados de notas, constancias de estudio y diplomas',
    category: 'academic',
    status: 'active',
    provider: {
      id: 2,
      name: 'Registro Académico',
      avatar: '',
      department: 'Academic Affairs'
    },
    rating: 4.8,
    requests_count: 350,
    estimated_time: '5-7 días hábiles',
    availability: 'Lunes a Viernes 9:00 AM - 4:00 PM',
    requirements: 'Documento de identidad y comprobante de pago',
    created_at: '2024-01-10T08:00:00Z',
    is_favorite: true
  },
  {
    id: 3,
    name: 'Reserva de Auditorios',
    description: 'Sistema de reserva para auditorios y salones de eventos de la universidad',
    category: 'administrative',
    status: 'active',
    provider: {
      id: 3,
      name: 'Servicios Generales',
      avatar: '',
      department: 'General Services'
    },
    rating: 4.2,
    requests_count: 89,
    estimated_time: '1-2 días hábiles',
    availability: '24/7 online, aprobación en horario laboral',
    requirements: 'Justificación del evento y responsable identificado',
    created_at: '2024-01-20T14:00:00Z',
    is_favorite: false
  },
  {
    id: 4,
    name: 'Atención Médica Estudiantil',
    description: 'Servicios de salud general, medicina preventiva y primeros auxilios para estudiantes',
    category: 'health',
    status: 'active',
    provider: {
      id: 4,
      name: 'Centro Médico Universitario',
      avatar: '',
      department: 'Health Services'
    },
    rating: 4.7,
    requests_count: 280,
    estimated_time: 'Cita inmediata o programada',
    availability: 'Lunes a Viernes 7:00 AM - 6:00 PM',
    requirements: 'Carné estudiantil vigente',
    created_at: '2024-01-05T09:00:00Z',
    is_favorite: true
  },
  {
    id: 5,
    name: 'Préstamo de Libros Biblioteca',
    description: 'Servicio de préstamo de material bibliográfico físico y digital',
    category: 'library',
    status: 'active',
    provider: {
      id: 5,
      name: 'Biblioteca Central',
      avatar: '',
      department: 'Library Services'
    },
    rating: 4.6,
    requests_count: 450,
    estimated_time: 'Inmediato',
    availability: 'Lunes a Sábado 6:00 AM - 10:00 PM',
    requirements: 'Carné estudiantil al día en pagos',
    created_at: '2024-01-08T11:00:00Z',
    is_favorite: false
  },
  {
    id: 6,
    name: 'Mantenimiento de Infraestructura',
    description: 'Reportes y solicitudes de mantenimiento para aulas, baños y espacios comunes',
    category: 'maintenance',
    status: 'active',
    provider: {
      id: 6,
      name: 'Mantenimiento Campus',
      avatar: '',
      department: 'Facilities'
    },
    rating: 4.0,
    requests_count: 167,
    estimated_time: '1-5 días según prioridad',
    availability: 'Lunes a Viernes 7:00 AM - 4:00 PM',
    requirements: 'Descripción detallada del problema y ubicación',
    created_at: '2024-01-12T15:30:00Z',
    is_favorite: false
  }
]

export const mockRequests = [
  {
    id: 1,
    title: 'Mantenimiento computador portátil',
    description: 'Mi laptop presenta problemas de lentitud y se apaga de forma inesperada. Requiere revisión técnica urgente.',
    service: mockServices[0],
    priority: 'high',
    status: 'in_progress',
    required_date: '2024-10-15',
    contact_info: 'juan.perez@universidad.edu, 3001234567',
    created_at: '2024-10-08T10:30:00Z',
    reviewed_at: '2024-10-08T15:45:00Z',
    approved_at: '2024-10-09T09:00:00Z',
    started_at: '2024-10-09T14:20:00Z',
    estimated_completion: '2-3 días hábiles',
    comments: [
      {
        id: 1,
        type: 'system',
        content: 'Solicitud recibida y asignada al técnico Juan Carlos',
        user: { name: 'Sistema', avatar: '' },
        created_at: '2024-10-08T15:45:00Z'
      },
      {
        id: 2,
        type: 'comment',
        content: 'Equipo recibido. Se encontraron problemas de hardware en disco duro y memoria RAM.',
        user: { name: 'Juan Carlos - Técnico', avatar: '' },
        created_at: '2024-10-09T16:30:00Z'
      }
    ]
  },
  {
    id: 2,
    title: 'Certificado de notas pregrado',
    description: 'Necesito certificado de notas de todo mi pregrado para aplicar a una maestría.',
    service: mockServices[1],
    priority: 'medium',
    status: 'completed',
    required_date: '2024-10-20',
    contact_info: 'maria.rodriguez@universidad.edu, 3109876543',
    created_at: '2024-10-01T09:15:00Z',
    reviewed_at: '2024-10-01T11:30:00Z',
    approved_at: '2024-10-01T14:00:00Z',
    started_at: '2024-10-02T08:00:00Z',
    completed_at: '2024-10-05T16:30:00Z',
    comments: [
      {
        id: 3,
        type: 'system',
        content: 'Certificado generado y disponible para recoger',
        user: { name: 'Sistema', avatar: '' },
        created_at: '2024-10-05T16:30:00Z'
      }
    ]
  },
  {
    id: 3,
    title: 'Cita médica general',
    description: 'Solicito cita con médico general por malestar estomacal recurrente.',
    service: mockServices[3],
    priority: 'urgent',
    status: 'approved',
    required_date: '2024-10-12',
    contact_info: 'carlos.lopez@universidad.edu, 3201122334',
    created_at: '2024-10-10T14:20:00Z',
    reviewed_at: '2024-10-10T16:00:00Z',
    approved_at: '2024-10-10T16:15:00Z',
    estimated_completion: 'Cita programada para mañana 10:00 AM',
    comments: [
      {
        id: 4,
        type: 'comment',
        content: 'Cita programada para mañana 12 de octubre a las 10:00 AM. Traer carné estudiantil.',
        user: { name: 'Dr. Andrea Martínez', avatar: '' },
        created_at: '2024-10-10T16:15:00Z'
      }
    ]
  },
  {
    id: 4,
    title: 'Reserva auditorio para conferencia',
    description: 'Necesito reservar el auditorio principal para una conferencia sobre IA el 25 de octubre.',
    service: mockServices[2],
    priority: 'medium',
    status: 'pending',
    required_date: '2024-10-25',
    contact_info: 'ana.garcia@universidad.edu, 3157890123',
    created_at: '2024-10-10T11:45:00Z',
    comments: []
  }
]

export const mockStats = {
  totalServices: mockServices.length,
  activeRequests: mockRequests.filter(r => ['pending', 'in_review', 'approved', 'in_progress'].includes(r.status)).length,
  completedRequests: mockRequests.filter(r => r.status === 'completed').length,
  favoriteServices: mockServices.filter(s => s.is_favorite).length,
  pending_requests: mockRequests.filter(r => r.status === 'pending').length,
  active_requests: mockRequests.filter(r => ['in_progress', 'approved'].includes(r.status)).length,
  total_requests: mockRequests.length
}