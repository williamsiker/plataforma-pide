import Dashboard from "../Pages/Consumidor/dashboard.vue";
import ServiceCatalog from "../Pages/Consumidor/ServiceCatalog.vue";
import MisSolicitudes from "../Pages/Consumidor/pagina1.vue";
import LayoutConsumidor from "../Layouts/LayoutConsumidor.vue";

const consumidorRoutes = [
  {
    path: "/consumidor",
    component: LayoutConsumidor,
    children: [
       { path: "", name: "consumidor.dashboard", component: Dashboard },
       { path: "catalogo", name: "consumidor.catalogo", component: ServiceCatalog },
      { path: "solicitudes", name: "consumidor.solicitudes", component: MisSolicitudes },
    ],
  },
];

export default consumidorRoutes;
