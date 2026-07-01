<template>
  <div class="qrcode-scanner-page dark-theme">
    <div class="scanner-header">
      <feather-icon
        icon="ChevronLeftIcon"
        class="back-btn"
        @click="$router.back()"
      />
      <span class="header-title">掃描 QRCODE</span>
      <div class="header-placeholder"></div>
    </div>

    <div class="preview-container">
      <video ref="videoEl" class="video-preview" playsinline muted />

      <!-- 掃描中：相機預覽 + 對焦框 -->
      <div class="scanner-overlay">
        <div class="focus-box">
          <div class="corner top-left"></div>
          <div class="corner top-right"></div>
          <div class="corner bottom-left"></div>
          <div class="corner bottom-right"></div>
          <div v-show="scanning" class="scan-line"></div>
        </div>
      </div>
    </div>

    <div class="scanner-footer">
      <div v-if="scanError" class="status-bar error">
        <div class="status-icon">!</div>
        <span class="status-text">掃描失敗，請重新確認</span>
      </div>
      <div v-else-if="scanResult" class="status-bar success">
        <div class="status-icon">✓</div>
        <span class="status-text">{{ successMessage }}</span>
      </div>
      <div v-else class="status-bar info">
        <p class="mb-0">請將 QR Code 對準畫面中央</p>
      </div>

      <template v-if="!scanResult">
        <b-button
          v-if="!scanning"
          class="mt-3 action-btn action-btn-camera"
          @click="startScan"
        >
          <b-spinner v-if="loading" small />
          {{ loading ? "啟動中..." : "開啟相機" }}
        </b-button>
      </template>
    </div>
  </div>
</template>

<script>
import Vue from "vue";
import axios from "@axios";

export default {
  name: "TenancyQrcodeIndex",
  data() {
    return {
      Instascan: null,
      scanner: null,
      backCamera: null,
      scanning: false,
      loading: false,
      lastResult: null,
      submitting: false,
      scanResult: null,
      scanError: false,
    };
  },
  computed: {
    qrImageSrc() {
      if (!this.scanResult || !this.scanResult.qrcodeContent) return "";
      return `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(
        this.scanResult.qrcodeContent
      )}`;
    },
    successMessage() {
      if (!this.scanResult) return "";
      const tablesDisplay = this.scanResult.tablesDisplay || "—";
      const memberName = this.scanResult.memberName || "—";
      const timeSlotDisplay = this.scanResult.timeSlotDisplay || "—";

      // 格式化時間顯示：只顯示時段（如 21:00），不包含日期
      let timeDisplay = timeSlotDisplay;
      // 如果 timeSlotDisplay 包含日期和時間，只提取時間部分
      if (timeSlotDisplay && timeSlotDisplay.includes(" ")) {
        const parts = timeSlotDisplay.split(" ");
        timeDisplay = parts[parts.length - 1]; // 取最後一部分（時間）
      }

      return `掃描正確，${tablesDisplay}可入場 ${memberName} ${timeDisplay} 訂位`;
    },
  },
  async mounted() {
    try {
      const mod = await import("@vitorpamplona/instascan");
      this.Instascan = mod.default || mod;
      await this.loadCameras();
      this.$nextTick(() => {
        if (this.backCamera) this.startScan();
      });
    } catch (e) {
      console.error("Instascan load error", e);
      Vue.swal.fire({
        icon: "error",
        title: "無法載入掃描模組",
        text: "請確認已安裝 @vitorpamplona/instascan 並使用 HTTPS 或 localhost",
      });
    }
  },
  beforeDestroy() {
    this.stopScan();
  },
  methods: {
    async loadCameras() {
      if (!this.Instascan) return;
      this.loading = true;
      try {
        const cameras = await this.Instascan.Camera.getCameras();
        this.backCamera = this.pickBackCamera(cameras);
        if (!this.backCamera) {
          Vue.swal.fire({
            icon: "warning",
            title: "找不到後鏡頭",
            text: "請允許瀏覽器使用相機權限，或此裝置可能僅有前鏡頭。",
          });
        }
      } catch (e) {
        console.error("getCameras error", e);
        Vue.swal.fire({
          icon: "warning",
          title: "無法取得鏡頭",
          text: "請允許瀏覽器使用相機權限。",
        });
      } finally {
        this.loading = false;
      }
    },
    pickBackCamera(cameras) {
      if (!cameras || cameras.length === 0) return null;
      const backKeywords = ["back", "rear", "environment", "後", "後置", "外"];
      const back = cameras.find((c) => {
        const name = (c.name || "").toLowerCase();
        return backKeywords.some((k) => name.includes(k));
      });
      return back || cameras[0];
    },
    async startScan() {
      if (!this.Instascan || !this.$refs.videoEl || !this.backCamera) return;
      this.stopScan();
      this.scanner = new this.Instascan.Scanner({
        video: this.$refs.videoEl,
        mirror: false,
        continuous: true,
        refractoryPeriod: 1000, // 減少冷卻時間，允許更快繼續掃描
        scanPeriod: 1,
      });
      this.scanner.addListener("scan", (content) => {
        this.lastResult = content;
        this.submitScan(content);
      });
      try {
        await this.scanner.start(this.backCamera);
        this.scanning = true;
      } catch (e) {
        console.error("Scanner start error", e);
        Vue.swal.fire({
          icon: "error",
          title: "無法啟動鏡頭",
          text: e.message || "請檢查權限與連線環境",
        });
      }
    },
    async stopScan() {
      if (!this.scanner) return;
      try {
        await this.scanner.stop();
      } catch (e) {
        console.error("Scanner stop error", e);
      }
      this.scanner = null;
      this.scanning = false;
    },
    isUrl(str) {
      if (!str || typeof str !== "string") return false;
      return /^https?:\/\//i.test(str.trim());
    },
    parseQrcodePayload(content) {
      if (!content || typeof content !== "string")
        return { token: content, line_user_id: null };
      const trimmed = content.trim();
      if (trimmed.startsWith("{")) {
        try {
          const parsed = JSON.parse(trimmed);
          return {
            token: parsed.token ?? trimmed,
            line_user_id: parsed.line_user_id ?? null,
          };
        } catch {
          return { token: trimmed, line_user_id: null };
        }
      }
      return { token: trimmed, line_user_id: null };
    },
    async submitScan(qrcodeContent) {
      if (this.submitting || !qrcodeContent) return;
      this.submitting = true;
      this.scanError = false;
      // 清除舊的掃描結果，準備顯示新結果
      this.scanResult = null;

      Vue.swal.fire({
        title: "處理中…",
        allowOutsideClick: false,
        didOpen: () => {
          Vue.swal.showLoading();
        },
      });

      try {
        // 解析 QR Code 內容（支援 JSON 格式或純 token）
        const { token, line_user_id } = this.parseQrcodePayload(qrcodeContent);

        const payload = {
          qrcode: token,
          guest_name: "訪客",
        };
        if (line_user_id) payload.line_user_id = line_user_id;

        const { data } = await axios.post(
          "/api/backend/qrcode/scan-qrcode",
          payload
        );
        Vue.swal.close();

        // 掃描成功後不停止相機，繼續運行
        const booking = data.data || {};
        this.scanResult = {
          qrcodeContent,
          booking: booking, // 保存完整的 booking 資料
          memberName: booking.member_name || "—",
          tablesDisplay: booking.tables_display || booking.tables_group || "—",
          timeSlotDisplay: booking.booking_time_display || "—",
          dateDisplay: booking.date_display || booking.date || "—",
          partySizeDisplay:
            booking.party_size_display || booking.party_size || "—",
          statusDisplay: booking.status_display || booking.status || "—",
        };
        // 清除 lastResult，允許立即繼續掃描（即使是相同的 QR Code）
        this.lastResult = null;
      } catch (e) {
        Vue.swal.close();
        const msg = e.response?.data?.message || e.message || "掃描失敗";
        Vue.swal.fire({
          icon: "error",
          title: "掃描失敗",
          text: msg,
          timer: 2000, // 2 秒後自動關閉
          showConfirmButton: false,
        });
        this.scanError = true;
        // 失敗時清除 scanResult，避免顯示舊的成功訊息
        this.scanResult = null;
        // 失敗時也清除 lastResult，允許繼續掃描
        this.lastResult = null;
        // 3 秒後自動清除錯誤狀態，恢復正常掃描提示
        setTimeout(() => {
          this.scanError = false;
        }, 3000);
      } finally {
        // 重置 submitting 狀態，允許繼續掃描（成功或失敗都繼續運行相機）
        this.submitting = false;
      }
    },
  },
};
</script>

<style scoped>
/* 手機版：滿版高度、Safe Area（劉海／Home 列） */
.qrcode-scanner-page {
  max-width: 720px;
  margin: 0 auto;
  min-height: 100vh;
  min-height: 100dvh; /* 動態視窗高度，避免手機網址列縮放造成高度跳動 */
  display: flex;
  flex-direction: column;
  background: #1a1a1f;
  padding-left: env(safe-area-inset-left, 0);
  padding-right: env(safe-area-inset-right, 0);
}

/* Header：深藍色，避開劉海 */
.scanner-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  padding-top: max(12px, env(safe-area-inset-top, 12px));
  padding-left: max(16px, env(safe-area-inset-left, 16px));
  padding-right: max(16px, env(safe-area-inset-right, 16px));
  background: #1e3a5f;
  color: #fff;
  flex-shrink: 0;
}
.scanner-header .back-btn {
  cursor: pointer;
  color: #fff;
}
.scanner-header .header-title {
  font-size: 1.125rem;
  font-weight: 600;
}
.scanner-header .header-placeholder {
  width: 24px;
}

/* 主內容區：相機滿版填滿，不留下方空隙 */
.preview-container {
  flex: 1;
  min-height: 0; /* 讓 flex 子元素可正確縮放 */
  position: relative;
  background: #1a1a1f;
  overflow: hidden;
}
.video-preview {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

/* 掃描對焦框：白色 L 形角 */
.scanner-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
}
.focus-box {
  width: 240px;
  height: 240px;
  position: relative;
}
.focus-box .corner {
  position: absolute;
  width: 28px;
  height: 28px;
  border-color: #fff;
  border-style: solid;
  border-width: 0;
}
.focus-box .corner.top-left {
  top: 0;
  left: 0;
  border-top-width: 4px;
  border-left-width: 4px;
}
.focus-box .corner.top-right {
  top: 0;
  right: 0;
  border-top-width: 4px;
  border-right-width: 4px;
}
.focus-box .corner.bottom-left {
  bottom: 0;
  left: 0;
  border-bottom-width: 4px;
  border-left-width: 4px;
}
.focus-box .corner.bottom-right {
  bottom: 0;
  right: 0;
  border-bottom-width: 4px;
  border-right-width: 4px;
}
.scan-line {
  position: absolute;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(
    90deg,
    transparent,
    rgba(255, 255, 255, 0.8),
    transparent
  );
  animation: scan 2s ease-in-out infinite;
}
@keyframes scan {
  0%,
  100% {
    top: 10%;
  }
  50% {
    top: 90%;
  }
}

/* 掃描結果區塊（內邊距考慮 Safe Area） */
.result-panel {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 24px 20px 32px;
  padding-bottom: max(32px, env(safe-area-inset-bottom, 32px));
  padding-left: max(20px, env(safe-area-inset-left, 20px));
  padding-right: max(20px, env(safe-area-inset-right, 20px));
  z-index: 2;
}
.result-bg-pattern {
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, #1a1a1f 0%, #252530 50%, #1e1e28 100%);
  pointer-events: none;
}
.watermark {
  position: absolute;
  font-size: 4rem;
  font-weight: 700;
  color: rgba(201, 162, 39, 0.12);
  text-transform: uppercase;
  letter-spacing: 0.2em;
  pointer-events: none;
  z-index: 0;
}
.close-result-btn {
  position: absolute;
  top: 16px;
  right: 16px;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: none;
  color: #fff;
  cursor: pointer;
  z-index: 3;
  opacity: 0.9;
}
.close-result-btn:hover {
  opacity: 1;
}
.result-qr-wrap {
  position: relative;
  width: 200px;
  height: 200px;
  margin-bottom: 20px;
  z-index: 1;
}
.result-qr-img {
  width: 100%;
  height: 100%;
  display: block;
  background: #fff;
  border-radius: 4px;
}
.result-focus-corners .corner {
  position: absolute;
  width: 24px;
  height: 24px;
  border-color: #fff;
  border-style: solid;
  border-width: 0;
}
.result-focus-corners .corner.top-left {
  top: -2px;
  left: -2px;
  border-top-width: 3px;
  border-left-width: 3px;
}
.result-focus-corners .corner.top-right {
  top: -2px;
  right: -2px;
  border-top-width: 3px;
  border-right-width: 3px;
}
.result-focus-corners .corner.bottom-left {
  bottom: -2px;
  left: -2px;
  border-bottom-width: 3px;
  border-left-width: 3px;
}
.result-focus-corners .corner.bottom-right {
  bottom: -2px;
  right: -2px;
  border-bottom-width: 3px;
  border-right-width: 3px;
}
.result-details {
  width: 100%;
  max-width: 280px;
  margin-bottom: 16px;
  z-index: 1;
}
.result-row {
  color: #fff;
  font-size: 0.9375rem;
  margin: 0 0 6px 0;
}
.result-row:last-child {
  margin-bottom: 0;
}
.result-details .result-row {
  color: #e0e0e0;
}
.share-btn {
  background: #3d3d4a !important;
  border: none !important;
  color: #fff !important;
  padding: 10px 24px;
  border-radius: 8px;
  font-weight: 500;
  z-index: 1;
}
.share-btn:hover {
  background: #4a4a58 !important;
  color: #fff !important;
}

/* Footer：淺灰底，適配不同手機底部（Safe Area） */
.scanner-footer {
  padding: 16px 20px 24px;
  /* 底部留白：兼顧有 Home Indicator / 手勢列的裝置 */
  padding-bottom: max(24px, env(safe-area-inset-bottom, 24px));
  padding-left: max(20px, env(safe-area-inset-left, 20px));
  padding-right: max(20px, env(safe-area-inset-right, 20px));
  background: #e8e8ec;
  border-radius: 20px 20px 0 0;
  position: relative;
  flex-shrink: 0;
}
.status-bar {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: 10px;
}
.status-bar.info {
  color: #333;
  justify-content: center;
  text-align: center;
}
.status-bar.info p {
  color: #333;
  font-size: 0.9375rem;
  margin: 0;
  text-align: center;
}
.status-bar.error {
  background: rgba(255, 255, 255, 0.9);
  color: #333;
}
.status-bar.error .status-icon {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #d32f2f;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  font-weight: 700;
  flex-shrink: 0;
}
.status-bar.error .status-text {
  font-size: 0.9375rem;
  color: #1a1a1a;
}
.status-bar.success {
  background: rgba(76, 175, 80, 0.1);
  border: 1px solid rgba(76, 175, 80, 0.3);
  color: #4caf50;
}
.status-bar.success .status-icon {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #4caf50;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  font-weight: 700;
  flex-shrink: 0;
}
.status-bar.success .status-text {
  font-size: 0.9375rem;
  color: #2e7d32;
  font-weight: 500;
}
.action-btn.action-btn-camera {
  background: #3d3d4a !important;
  border: none !important;
  color: #fff !important;
  border-radius: 8px;
  padding: 10px 24px;
}
.action-btn.action-btn-camera:hover {
  background: #4a4a58 !important;
  color: #fff !important;
}

.break-word {
  word-break: break-all;
}
</style>

<route lang="yaml">
name: qrcode
meta:
  layout: full
</route>
