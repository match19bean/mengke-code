import { Capacitor, registerPlugin } from '@capacitor/core';

const readerShieldPlugin = registerPlugin('ReaderShield');

const createNoopHandle = () => ({
  remove: async () => undefined,
});

const isNativePlatform = () => Capacitor.isNativePlatform();

const safeCall = async (callback, fallback) => {
  if (!isNativePlatform()) {
    return fallback;
  }

  try {
    return await callback();
  } catch (error) {
    console.warn('[ReaderShield] native call failed', error);
    return fallback;
  }
};

export const ReaderShield = {
  isNativePlatform,
  async setProtectionEnabled({ enabled }) {
    const requestedEnabled = Boolean(enabled);
    return safeCall(
      () => readerShieldPlugin.setProtectionEnabled({ enabled: requestedEnabled }),
      {
        enabled: false,
        isCaptured: null,
      },
    );
  },
  async getProtectionState() {
    return safeCall(
      () => readerShieldPlugin.getProtectionState(),
      {
        enabled: false,
        isCaptured: null,
      },
    );
  },
  async setSelectionMenuSuppressed({ enabled }) {
    const requestedEnabled = Boolean(enabled);
    return safeCall(
      () => readerShieldPlugin.setSelectionMenuSuppressed({ enabled: requestedEnabled }),
      {
        enabled: false,
      },
    );
  },
  async addListener(eventName, listener) {
    if (!isNativePlatform()) {
      return createNoopHandle();
    }

    try {
      return await readerShieldPlugin.addListener(eventName, listener);
    } catch (error) {
      console.warn('[ReaderShield] addListener failed', error);
      return createNoopHandle();
    }
  },
};
