import { createRouter, createWebHistory } from "vue-router"

import Dashboard from "../views/Dashboard.vue"
import Patients from "../views/Patients.vue"
import Medecins from "../views/Medecins.vue"
import Rdv from "../views/Rdv.vue"
import Factures from "../views/Factures.vue"

const routes = [
  { path: "/", component: Dashboard },
  { path: "/patients", component: Patients },
  { path: "/medecins", component: Medecins },
  { path: "/rdv", component: Rdv },
  { path: "/factures", component: Factures }
]

export default createRouter({
  history: createWebHistory(),
  routes
})
