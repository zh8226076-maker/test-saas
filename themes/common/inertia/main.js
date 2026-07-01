import Vue from 'vue'
import BootstrapVue, { ToastPlugin, ModalPlugin, BootstrapVueIcons } from 'bootstrap-vue'
import { createInertiaApp } from '@inertiajs/vue2'
import Ripple from 'vue-ripple-directive'

// Layout Registration
import Layout from './Layout/Default.vue'

// 3rd party plugins
import '@inertia/sweet-alerts'
import '@inertia/axios'

// BSV Plugin Registration
Vue.use(BootstrapVue)
Vue.use(ToastPlugin)
Vue.use(ModalPlugin)
Vue.use(BootstrapVueIcons)

// Ripple
Vue.directive('ripple', Ripple)

// Moment Locale Registration
import 'moment/dist/locale/zh-tw'

// Import Core Styles
import './core.scss'

// Inertia Routing Registration
Vue.prototype.$route = route

// Inertia App Registration
createInertiaApp({
  resolve: name => {
    const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })
    let page = pages[`./Pages/${name}.vue`]
    page.default.layout = page.default.layout || Layout
    return page
  },
  setup({ el, App, props, plugin }) {
    Vue.use(plugin)

    new Vue({
      render: h => h(App, props),
    }).$mount(el)
  },
})
