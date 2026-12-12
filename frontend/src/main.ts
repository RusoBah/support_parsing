import SitePage from './SitePage.vue'
import { createApp } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import App from './App.vue'
import OverviewPage from './OverviewPage.vue'
import SitesPage from './SitesPage.vue'
import './style.css'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', component: OverviewPage },
    { path: '/sites', component: SitesPage },
    { path: '/sites/new', component: SitePage },
    { path: '/sites/:id(\\d+)', component: SitePage },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})
createApp(App).use(router).mount('#app')
