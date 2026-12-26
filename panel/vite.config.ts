import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// Hasil jadinya disimpan di repo (server/admin/web) supaya VPS tidak perlu Node.
export default defineConfig({
  plugins: [react()],
  build: { outDir: '../server/admin/web', emptyOutDir: true, modulePreload: { polyfill: false } },
  server: { proxy: { '/api': 'http://127.0.0.1:38090' } },
})
