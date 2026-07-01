import axios from '@axios'
import { defineStore } from 'pinia'

export const useTenantSettingStore = defineStore('TenantSettingStore', {
  state: () => ({
    //
  }),
  actions: {
    // 列表
    fetchList(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/tenant-settings', { params, headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    // 更新
    updateData(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/tenant-settings', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
