import { defineStore } from 'pinia'

export const toSimpleValidationErrors = errors => {
  return Object.keys(errors).reduce((carry, key) => ({
    ...carry,
    [key]: Array.isArray(errors[key])
      ? errors[key][0]
      : errors[key],
  }), {})
}

export const errorsColumn = 'errors'

export const messageColumn = 'message'

export const useFormStore = defineStore('FormStore', {
  state: () => ({
    callback: null,
    processing: false, // 您可以透過檢查表單的屬性來確定表單提交請求是否正在進行中 processing：
    validating: false, // 當驗證請求正在進行時，表單的validating屬性將為true：
    errors: {},
    message: null,
  }),
  getters: {
    hasErrors: state => Object.keys(state.errors).length > 0,
  },
  actions: {
    install(callback) {
      this.$reset()

      this.callback = callback
    },
    valid(column) {
      return !this.invalid(column)
    },
    invalid(column) {
      return typeof this.errors[column] === 'undefined' ? null : false
    },
    setErrors(axiosResponse) {
      this.processing = false
      this.validating = false

      if (axiosResponse.status === 422 && !axiosResponse.config.headers['Precognition-Validate-Only']) {
        this.errors = toSimpleValidationErrors(axiosResponse.data[errorsColumn])
        this.message = axiosResponse.data[messageColumn]
      } else if (axiosResponse.status === 422 && axiosResponse.config.headers['Precognition-Validate-Only']) {
        this.errors = Object.assign({}, this.errors, toSimpleValidationErrors(axiosResponse.data[errorsColumn]))
      }
    },
    forgetError(axiosResponse) {
      this.processing = false
      this.validating = false

      const newErrors = { ...this.errors }
      this.message = null
      if ((axiosResponse.status === 200 || axiosResponse.status === 204) && axiosResponse.config.headers['Precognition-Validate-Only']) {
        axiosResponse.config.headers['Precognition-Validate-Only'].split(',').forEach(name => {
          delete newErrors[name]
          delete this.errors[name]
        })
      }
      this.errors = Object.assign({}, this.errors)
    },
    validate(params, field) {
      this.validating = true

      this
        ?.callback?.(params, { 'Precognition-Validate-Only': field })
        ?.finally(() => this.validating = false)
    },
    submit(params) {
      return new Promise((resolve, reject) => {
        this.processing = true

        this
          ?.callback?.(params)
          ?.then(response => resolve(response))
          ?.catch(error => reject(error))
          ?.finally(() => this.processing = false)
      })
    },
  },
})
