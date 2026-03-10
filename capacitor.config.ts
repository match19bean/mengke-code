import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'today.unlocking.ebook',
  appName: 'Unlocking',
  webDir: 'public/build',
  server: {
    androidScheme: 'http',
    cleartext: true,
    // 使用本地 assets，API 請求透過 CORS 發送到 10.0.2.2:38000
  },
};

export default config;
