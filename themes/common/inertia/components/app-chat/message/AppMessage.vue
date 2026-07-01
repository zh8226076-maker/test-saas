<template>
  <div :class="['flex items-start mb-2 text-sm', direction === 'left' ? 'flex-row' : 'flex-row-reverse pr-[5px]' ]">
    <div class="inline-block relative">
      <div>
        <div :class="['flex flex-nowrap items-start', direction === 'right' ? 'flex-row-reverse' : '']">
          <div :class="['self-end', direction === 'right' ? 'ml-3' : 'mr-3']">
            <div class="w-10 h-10 rounded-full m-auto bg-white relative flex items-center justify-center border border-black">
              <div class="overflow-hidden rounded-full flex justify-center relative w-full h-full">
                <b-avatar
                  v-b-tooltip.hover.top="sender === null ? `系統回覆` : `${sender?.name}`"
                  :src="sender?.picture_url"
                  :icon="sender === null ? 'gear' : null"
                  class="w-full h-full object-contain"
                />
              </div>
            </div>
          </div>

          <div :class="['flex items-end self-end flex-nowrap', direction === 'right' ? 'flex-row-reverse' : '']">
            <div
              v-if="messageType === 'text'"
              :class="['relative flex items-center rounded-2xl mt-1', direction === 'left' ? 'bg-[#f2f3f5]' : 'bg-[#4ed869]']"
            >
              <div class="py-2 px-3 leading-5 text-left text-[#495057] relative break-words whitespace-pre-wrap">
                <span>{{ value?.text }}</span>
              </div>
            </div>

            <div
              v-else-if="messageType === 'file'"
              :class="['relative flex items-center rounded-2xl mt-1', direction === 'left' ? 'bg-[#f2f3f5]' : 'bg-[#4ed869]']"
            >
              <a
                :href="value.url"
                target="_blank"
                class="py-2 px-3 leading-5 text-left text-[#495057] relative flex items-center"
              >
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  xmlns:xlink="http://www.w3.org/1999/xlink"
                  width="17"
                  height="18"
                  viewBox="0 0 17 18"
                  version="1.1"
                  class="mr-1"
                  data-src="/assets/file-f8d436cb.svg"
                  style="width: 16px; height: 16px;"
                  aria-label="file"
                >
                  <g
                    id="file"
                    stroke="none"
                    stroke-width="1"
                    fill="none"
                    fill-rule="evenodd"
                  >
                    <path
                      d="M5.7941 14.2536C6.32585 14.2536 6.80923 14.0537 7.17616 13.7241L7.18165 13.7296L15.0851 5.82053L15.084 5.81944C15.6684 5.2031 16.0267 4.36815 16.0267 3.45079C16.0267 1.54576 14.4831 0 12.5791 0C11.5728 0 10.6687 0.431767 10.0381 1.11951L1.41174 9.75252L1.41283 9.75474C0.540508 10.6292 0 11.8366 0 13.1715C0 15.8368 2.16094 18 4.82618 18C6.19833 18 7.43429 17.4276 8.31322 16.508L14.828 9.98987L13.8502 9.01204L9.65131 13.2132C9.65131 13.2121 7.24528 15.6214 7.24528 15.6214L7.2475 15.6247C6.62458 16.2399 5.77096 16.6201 4.82614 16.6201C2.92224 16.6201 1.37869 15.0754 1.37869 13.1715C1.37869 12.2168 1.7643 11.3555 2.3883 10.7315L11.0949 2.0182L11.0905 2.01381C11.4662 1.62381 11.9936 1.38101 12.5791 1.38101C13.7216 1.38101 14.6478 2.30716 14.6478 3.45083C14.6478 3.98807 14.4435 4.47696 14.1084 4.8439L14.1073 4.84281L6.26098 12.6958L6.25877 12.6935C6.13681 12.8056 5.97312 12.8737 5.79406 12.8737C5.41285 12.8737 5.10522 12.5661 5.10522 12.1849C5.10522 12.042 5.14699 11.9114 5.22057 11.8003L10.9224 6.09634L9.94455 5.11746L4.18133 10.8852L4.18242 10.8863C3.89676 11.2412 3.72537 11.6927 3.72537 12.1849C3.72541 13.3275 4.65152 14.2536 5.7941 14.2536Z"
                      fill="#FFFFFF"
                    ></path>
                  </g>
                </svg>
                <span>{{ value.filename }}</span>
              </a>
            </div>

            <a
              v-else-if="messageType === 'image'"
              :href="value.url"
              target="_blank"
            >
              <b-img
                :src="value.url"
                :width="250"
              />
            </a>

            <div
              v-else-if="messageType === 'video'"
              class="max-w-[250px]"
            >
              <video
                controls
                class="max-h-[200px]"
              >
                <source :src="value.url">
              </video>
            </div>

            <b-icon
              v-else
              v-b-tooltip.hover
              title="未知的訊息"
              icon="question-circle-fill"
              font-scale="2.5"
            />

            <div class="ml-1.5 mr-2 flex-none text-[#7c858e] text-xs flex flex-col justify-end">
              <span
                v-if="read"
                class="text-right"
              >
                已讀
              </span>

              <div
                v-b-tooltip.hover
                :title="error"
                class="cursor-default"
              >
                <b-icon
                  v-if="Boolean(error)"
                  icon="exclamation-circle-fill"
                  variant="danger"
                  class="mr-1"
                />
                <b-icon
                  v-if="loading"
                  icon="clock"
                  class="text-gray-500 mr-1"
                />
                <span>{{ moment(time).format('A HH:mm') }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import moment from 'moment'

const props = defineProps({
  loading: Boolean,
  messageType: String,
  sender: Object,
  time: String,
  value: null,
  direction: String,
  read: Boolean,
  error: String,
})
</script>
