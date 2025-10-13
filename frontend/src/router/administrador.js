import Dashboard from "../Pages/Admin/dashboard.vue";
import Tarifas from "../Pages/Admin/tarifas.vue";
import Servicios from "../Pages/Admin/servicios.vue";

const adminRoutes = [
  {
    path: "/admin",
    children: [
      { path: "", name: "home", component: Dashboard },
      { path: "dashboard", name: "admin.dashboard", component: Dashboard },
      { path: "servicios", name: "admin.servicios", component: Servicios },
      { path: "tarifas", name: "admin.tarifas", component: Tarifas },
    ],
  },
];

export default adminRoutes;