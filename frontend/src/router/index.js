import { createRouter, createWebHistory } from "vue-router";
import publicadorRoutes from "./publicador";
import consumidorRoutes from "./consumidor";
import adminRoutes from "./administrador";

const routes = [
    {
        path: "/",
        redirect: "/consumidor"
    },
    ...publicadorRoutes,
    ...consumidorRoutes,
    ...adminRoutes,
    {
        path: "/:pathMatch(.*)*",
        redirect: "/consumidor"
    }
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

export default router;
