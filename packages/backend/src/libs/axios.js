import Vue from 'vue'
import router from '@/router'
import { useFormStore } from '@/stores/useFormStore'

// axios
import axios from 'axios'

const axiosIns = axios.create({
  // You can add your headers here
  // ================================
  // baseURL: 'https://some-domain.com/api/',
  // timeout: 1000,
  // headers: {'X-Custom-Header': 'foobar'}
  // headers: { 'Accept': 'application/json' },
})

// Request Interceptor
axiosIns.interceptors.request.use(
  config => {
    // Do something before request is sent
    config.onStart?.()

    // headers 加上 X-Tenant
    config.headers['X-Tenant'] = localStorage.getItem('current_organization')
    // config.headers['Accept-Language'] = i18n.locale
    return config
  },
  error => Promise.reject(error),
)

axiosIns.interceptors.response.use(
  response => {
    const axiosResponse = response

    // Do something with response data
    response.config.onFinish?.()

    // 表單驗證請求處理
    useFormStore().forgetError(axiosResponse)

    return response
  },
  error => {
    const axiosResponse = error.response

    // Do something with response data
    error.config.onFinish?.()

    // 表單驗證錯誤處理
    useFormStore().setErrors(axiosResponse)

    // 499 處理
    if (axiosResponse.status === 499) {
      localStorage.removeItem('current_organization')

      router.push({ name: 'no-organization-selected', query: { toRoute: router.app.$route.name } })

      return Promise.reject(error)
    }

    // 401 處理
    if (axiosResponse.status === 401) {
      localStorage.removeItem('userData')
      localStorage.removeItem('accessToken')

      router.push({ name: 'auth-login' })

      return
    }

    // 其他錯誤處理
    if (!error.config.headers['Precognition-Validate-Only']) {
      Vue.swal.fire({
        title: '請求錯誤',
        text: axiosResponse?.data?.message || '請求失敗',
        icon: 'error',
        confirmButtonText: '確定'
      })
    }
    return Promise.reject(error)
  },
)

Vue.prototype.$http = axiosIns

export default axiosIns
