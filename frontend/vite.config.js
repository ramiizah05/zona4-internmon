import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

// Saat pengembangan, permintaan API diteruskan ke `php artisan serve`.
const SERVER = 'http://127.0.0.1:8000'

export default defineConfig(({ command }) => ({
  plugins: [react(), tailwindcss()],
  // Hasil build disajikan Laravel dari backend/public/spa.
  base: command === 'build' ? '/spa/' : '/',
  build: { outDir: '../backend/public/spa', emptyOutDir: true },
  server: { proxy: { '/api': SERVER, '/sanctum': SERVER } },
  test: { include: ['tests/**/*.test.js'] },
}))
