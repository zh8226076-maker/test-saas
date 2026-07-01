import axios from '@axios'
import { defineStore } from 'pinia'
import ability from '@/libs/acl/ability'

export const useAuthStore = defineStore('AuthStore', {
  state: () => ({
    user: null,
  }),
  actions: {
    loginUser(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/auth/login', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    sendVerification(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/auth/verification-notification', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    verifyUser(params, headers) {
      return new Promise((resolve, reject) => {
        axios
          .post('/api/backend/auth/verify-user', params, { headers })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
    fetchUser() {
      return new Promise((resolve, reject) => {
        axios
          .get('/api/backend/auth/user')
          .then(response => {
            const { data } = response.data

            const permissions = data.permissions.map(permission => typeof permission === 'string' ? { action: permission } : permission)

            localStorage.setItem('userAbilities', JSON.stringify(permissions))

            if (permissions) ability.update(permissions)

            this.user = data.user

            return resolve(response)
          })
          .then(response => resolve(response))
          .catch(error => reject(error))
      })
    },
  },
})
