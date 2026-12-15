import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const target = env.VITE_API_TARGET || 'https://prof.itroom18.ru';
  const mountedAtApi = target.includes('prof.itroom18.ru');
  const apiProxy = {
    target,
    changeOrigin: true,
    secure: true,
    rewrite: mountedAtApi ? (path: string) => `/api${path}` : undefined,
  };

  return {
    plugins: [vue()],
    server: {
      proxy: {
        '/user': apiProxy,
        '/orders': apiProxy,
        '/driver': apiProxy,
        '/drivers': apiProxy,
        '/vehicles': apiProxy,
        '/mode-transports': apiProxy,
        '/price-list': apiProxy,
        '/articles': apiProxy,
        '/reviews': apiProxy,
        '/storage': {
          target,
          changeOrigin: true,
          secure: true,
        },
      },
    },
  };
});
