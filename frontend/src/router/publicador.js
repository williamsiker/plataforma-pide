import Dashboard from "../Pages/Publicador/dashboard.vue";
import ServiciosRegistro from "../Pages/Publicador/ServiciosRegistro.vue";
import ServiciosConfiguracion from "../Pages/Publicador/ServiciosConfiguracion.vue";
import ServiciosDocumentacion from "../Pages/Publicador/ServiciosDocumentacion.vue";
import Solicitudes from "../Pages/Publicador/Solicitudes.vue";
import AuditoriaServicios from "../Pages/Publicador/AuditoriaServicios.vue";

const publicadorRoutes = [
  {
    path: "/publicador",
    children: [
      { path: "", name: "publicador.dashboard", component: Dashboard },
      {
        path: "servicios/registro",
        name: "publicador.servicios.registro",
        component: ServiciosRegistro,
      },
      {
        path: "servicios/configuracion",
        name: "publicador.servicios.configuracion",
        component: ServiciosConfiguracion,
      },
      {
        path: "servicios/documentacion",
        name: "publicador.servicios.documentacion",
        component: ServiciosDocumentacion,
      },
      {
        path: "solicitudes",
        name: "publicador.solicitudes",
        component: Solicitudes,
      },
      {
        path: "auditoria",
        name: "publicador.auditoria",
        component: AuditoriaServicios,
      },
    ],
  },
];

export default publicadorRoutes;