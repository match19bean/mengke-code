import { createApp } from 'vue';
import SalesChartHomepage from '../../Templates/SalesChartHomepage.vue';

let appInstance = null;
let mountScheduled = false;

const mountSalesChart = () => {
  const el = document.getElementById('sales-chart-homepage');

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

  const useRealData = el.dataset.useRealData === '1';
  const totalReadingHours = Number(el.dataset.totalReadingHours ?? 0);
  const parseDataset = (value, fallback = []) => {
    if (!value) return fallback;
    try {
      return JSON.parse(value);
    } catch (error) {
      console.warn('sales-chart dataset parse failed', error);
      return fallback;
    }
  };
  const topBooks = parseDataset(el.dataset.topBooks, []);
  const bookReadingTotals = parseDataset(el.dataset.bookReadingTotals, []);
  const overviewData = parseDataset(el.dataset.overviewData, {});
  const analysisData = parseDataset(el.dataset.analysisData, {});
  const behaviorData = parseDataset(el.dataset.behaviorData, {});
  const readerInsight = parseDataset(el.dataset.readerInsight, {});
  const bookProfile = parseDataset(el.dataset.bookProfile, {});
  const overviewTotals = parseDataset(el.dataset.overviewTotals, {});
  const canSelectCompany = el.dataset.canSelectCompany === '1';
  const companyOptions = parseDataset(el.dataset.companyOptions, {});
  const companyId = Number(el.dataset.companyId ?? 0);
  const livewireId = el.dataset.livewireId ?? null;

  appInstance = createApp(SalesChartHomepage, {
    useRealData,
    totalReadingHours: Number.isFinite(totalReadingHours) ? totalReadingHours : 0,
    topBooks,
    bookReadingTotals,
    overviewData,
    analysisData,
    behaviorData,
    readerInsight,
    bookProfile,
    overviewTotals,
    canSelectCompany,
    companyOptions,
    companyId: Number.isFinite(companyId) ? companyId : null,
    livewireId,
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
    mountSalesChart();
  });
};

const registerLivewireHook = () => {
  if (!window.Livewire || window.__salesChartLivewireHook) {
    return;
  }

  window.__salesChartLivewireHook = true;
  window.Livewire.hook('morph.updated', ({ el }) => {
    if (el?.id === 'sales-chart-homepage') {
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
