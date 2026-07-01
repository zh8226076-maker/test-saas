import Vue from 'vue'
import { BootstrapVue, ToastPlugin, ModalPlugin, IconsPlugin } from 'bootstrap-vue'
import Ripple from 'vue-ripple-directive'

import pinia from '@/libs/pinia'
import router from './router'
import store from './store'
import App from './App.vue'

// Global Components
import './global-components'

// 3rd party plugins
import '@/libs/acl'
import '@/libs/portal-vue'
import '@/libs/toastification'
import '@/libs/sweet-alerts'
import '@/libs/vue-select'

// custom 3rd party plugins
import '@/libs/utils'

// Axios Mock Adapter
// import '@/@fake-db/db'

// BSV Plugin Registration
Vue.use(BootstrapVue)
Vue.use(ToastPlugin)
Vue.use(ModalPlugin)
Vue.use(IconsPlugin)

// Ripple
Vue.directive('ripple', Ripple)

// Socket Plugin Registration

// Moment Locale Registration
import 'moment/dist/locale/zh-tw'

// import core styles
import '@core/scss/core.scss'

// import assets styles
import '@/assets/scss/style.scss'

Vue.config.productionTip = false

new Vue({
  router,
  store,
  pinia,
  render: h => h(App),
}).$mount('#app')
