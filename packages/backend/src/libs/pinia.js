import Vue from 'vue'
import { createPinia, PiniaVuePlugin } from 'pinia'

Vue.use(PiniaVuePlugin);

// https://pinia.vuejs.org/
const pinia = createPinia();

export default pinia;
