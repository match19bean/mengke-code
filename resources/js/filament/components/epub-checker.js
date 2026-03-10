import { createApp } from 'vue';
import ElEpubCheckList from '../../Components/ElEpubCheckList.ce.vue';

let appInstance = null;
let mountScheduled = false;

const mountEpubChecker = () => {
  const el = document.getElementById('epub-checker');

  if (!el) {
    if (appInstance) {
      appInstance.unmount();
      appInstance = null;
    }
    return;
  }

  if (appInstance) {
    appInstance.unmount();
    appInstance = null;
  }

  const parseDataset = (value, fallback = {}) => {
    if (!value) return fallback;
    try {
      return JSON.parse(value);
    } catch (error) {
      console.warn('epub-checker dataset parse failed', error);
      return fallback;
    }
  };

  const epubCheckConfig = parseDataset(el.dataset.epubCheckConfig, {});
  const livewireId = el.dataset.livewireId ?? null;

  const handleEpubCheckEmit = (data) => {
    console.log('EPUB Check Event:', data);

    if (data?.closeChecklist) {
      console.log('User clicked view ebook button');
    }
  };

  appInstance = createApp(ElEpubCheckList, {
    epubCheckProp: epubCheckConfig,
    onEpubCheckEmit: handleEpubCheckEmit,
  });

  appInstance.mount(el);
};

const scheduleMount = () => {
  if (mountScheduled) {
    return;
  }

  mountScheduled = true;
  requestAnimationFrame(() => {
    mountScheduled = false;
    mountEpubChecker();
  });
};

const registerLivewireHook = () => {
  if (!window.Livewire || window.__epubCheckerLivewireHook) {
    return;
  }

  window.__epubCheckerLivewireHook = true;
  window.Livewire.hook('morph.updated', ({ el }) => {
    if (el?.id === 'epub-checker') {
      scheduleMount();
    }
  });
  window.Livewire.hook('morphed', () => {
    scheduleMount();
  });
};

document.addEventListener('DOMContentLoaded', scheduleMount);
document.addEventListener('livewire:navigated', scheduleMount);
document.addEventListener('livewire:navigating', () => {
  if (appInstance) {
    appInstance.unmount();
    appInstance = null;
  }
});
document.addEventListener('livewire:init', registerLivewireHook);
document.addEventListener('livewire:initialized', registerLivewireHook);
registerLivewireHook();
scheduleMount();
