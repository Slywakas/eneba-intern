import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    strictPort: true,
    // Same origin for the browser in development, so no CORS setup is needed.
    proxy: { '/api': 'http://127.0.0.1:8000' },
  },
})
