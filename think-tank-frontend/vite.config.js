import dns from 'node:dns'
import http from 'node:http'
import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig(({ mode }) => {
  const envDirectory = fileURLToPath(new URL('.', import.meta.url))
  const env = loadEnv(mode, envDirectory, '')
  const proxyTarget = env.VITE_API_PROXY_TARGET || 'http://localhost'
  const ipv4ProxyAgent = new http.Agent({
    keepAlive: true,
    lookup(hostname, options, callback) {
      return dns.lookup(hostname, { ...options, family: 4 }, callback)
    },
  })

  return {
    plugins: [react(), tailwindcss()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      proxy: {
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
          secure: false,
          agent: ipv4ProxyAgent,
        },
        '/ai': {
          target: proxyTarget,
          changeOrigin: true,
          secure: false,
          agent: ipv4ProxyAgent,
        },
        '/storage': {
          target: proxyTarget,
          changeOrigin: true,
          secure: false,
          agent: ipv4ProxyAgent,
        },
      },
    },
  }
})
