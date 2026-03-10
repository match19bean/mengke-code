import '@/Libs/web_component.js';
import { delMany, get, keys } from 'idb-keyval';
import { ReaderShield } from './reader-shield.js';

const storageKeys = {
  apiBase: 'app_api_base_url',
  token: 'app_access_token',
  syncQueue: 'app_sync_queue',
  user: 'app_user_profile',
  bookshelf: 'app_cached_bookshelf',
  readers: 'app_cached_readers',
};

window.__APP_TOKEN_STORAGE_KEY__ = storageKeys.token;

const state = {
  apiBaseUrl: '',
  token: '',
  user: null,
  currentReader: null,
  currentPayload: null,
  isOffline: false,
  currentView: 'login',
  captureProtection: null,
  watermarkProtection: null,
  bookshelfItems: [],
  bookshelfSummary: null,
  bookshelfOfflineStates: {},
  bookshelfQuery: '',
  bookshelfScope: 'all',
  bookshelfSort: 'recent',
  bookshelfSections: null,
  bookshelfRefreshState: 'idle',
};

const readerPackageStrategy = {
  maxPackageBytes: 30 * 1024 * 1024,
  minDownlinkMbps: 8,
  maxRttMs: 250,
  blockedNetworkTypes: ['slow-2g', '2g', '3g'],
};

const readerSyncState = {
  debounceMs: 1200,
  locationMinIntervalMs: 6000,
  debounceTimer: null,
  inFlight: false,
  pendingEnvelope: null,
  lastFingerprint: '',
  lastLocation: '',
  lastLocationAt: 0,
};

const defaultCaptureProtection = {
  enabled: false,
  mode: 'strict',
  readerOnly: true,
};

const defaultWatermarkProtection = {
  enabled: true,
  mode: 'traceable',
  readerOnly: true,
  template: 'UID:{userHash} SID:{sessionFragment} T:{timestampBucket} PID:{productId}',
  opacity: 0.16,
  rotationSeconds: 90,
  gridGap: 160,
  text: '',
  trace: null,
};

const readerShieldState = {
  listenersBound: false,
  listenerHandles: [],
  enabled: false,
  isCaptured: false,
  selectionMenuSuppressed: false,
};

const readerWatermarkState = {
  tick: 0,
  timer: null,
};

const diagnosticsState = {
  enabled:
    Boolean(import.meta.env.DEV) ||
    /(^|\.)(test|localhost)$/.test(window.location.hostname) ||
    window.location.hostname === '127.0.0.1',
  visible: false,
  longPressMs: 900,
  longPressTimer: null,
};

const elements = {
  appStatus: document.getElementById('app-status'),
  loginView: document.getElementById('view-login'),
  bookshelfView: document.getElementById('view-bookshelf'),
  readerView: document.getElementById('view-reader'),
  loginForm: document.getElementById('login-form'),
  loginError: document.getElementById('login-error'),
  apiBase: document.getElementById('apiBase'),
  email: document.getElementById('email'),
  password: document.getElementById('password'),
  bookshelfList: document.getElementById('bookshelf-list'),
  bookshelfEmpty: document.getElementById('bookshelf-empty'),
  bookshelfNotice: document.getElementById('bookshelf-notice'),
  bookshelfConnection: document.getElementById('bookshelf-connection'),
  bookshelfRefresh: document.getElementById('bookshelf-refresh'),
  bookshelfRefreshButton: document.getElementById('bookshelf-refresh-button'),
  bookshelfSummary: document.getElementById('bookshelf-summary'),
  bookshelfOfflineSummary: document.getElementById('bookshelf-offline-summary'),
  continueReading: document.getElementById('continue-reading'),
  bookshelfRecentSection: document.getElementById('bookshelf-recent-section'),
  bookshelfRecentList: document.getElementById('bookshelf-recent-list'),
  bookshelfSearch: document.getElementById('bookshelf-search'),
  bookshelfScope: document.getElementById('bookshelf-scope'),
  bookshelfSort: document.getElementById('bookshelf-sort'),
  logoutButton: document.getElementById('logout-button'),
  readerHost: document.getElementById('reader-host'),
  readerTitle: document.getElementById('reader-title'),
  readerSubtitle: document.getElementById('reader-subtitle'),
  readerSync: document.getElementById('reader-sync'),
  readerError: document.getElementById('reader-error'),
  offlineBanner: document.getElementById('offline-banner'),
  readerWatermark: document.getElementById('reader-watermark'),
  readerWatermarkGrid: document.getElementById('reader-watermark-grid'),
  captureShield: document.getElementById('capture-shield'),
  captureShieldMessage: document.getElementById('capture-shield-message'),
  diagnosticsPanel: document.getElementById('diagnostics-panel'),
  diagnosticsClose: document.getElementById('diagnostics-close'),
  diagnosticsContent: document.getElementById('diagnostics-content'),
};

const getDefaultApiBaseUrl = () => normalizeBaseUrl(import.meta.env.VITE_APP_API_BASE || '');
const setReaderUiVisible = (visible) => {
  document.body.classList.toggle('reader-ui-hidden', !visible);
};

const normalizeCaptureProtectionConfig = (payload) => {
  const config = payload?.captureProtection || {};
  const mode = String(config.mode || 'strict').trim().toLowerCase();

  return {
    enabled: config.enabled !== false,
    mode: mode || 'strict',
    readerOnly: config.readerOnly !== false,
  };
};

const normalizeWatermarkProtectionConfig = (payload) => {
  const config = payload?.watermarkProtection || {};
  const mode = String(config.mode || defaultWatermarkProtection.mode)
    .trim()
    .toLowerCase();
  const template = String(config.template || defaultWatermarkProtection.template).trim();
  const opacity = Number(config.opacity);
  const rotationSeconds = Number(config.rotationSeconds);
  const gridGap = Number(config.gridGap);
  const trace = config.trace && typeof config.trace === 'object' ? config.trace : {};

  return {
    enabled: config.enabled !== false,
    mode: mode === 'brand' ? 'brand' : 'traceable',
    readerOnly: config.readerOnly !== false,
    template: template || defaultWatermarkProtection.template,
    opacity: Number.isFinite(opacity)
      ? Math.min(0.45, Math.max(0.05, opacity))
      : defaultWatermarkProtection.opacity,
    rotationSeconds: Number.isFinite(rotationSeconds)
      ? Math.max(15, Math.round(rotationSeconds))
      : defaultWatermarkProtection.rotationSeconds,
    gridGap: Number.isFinite(gridGap)
      ? Math.max(80, Math.round(gridGap))
      : defaultWatermarkProtection.gridGap,
    text: typeof config.text === 'string' ? config.text.trim() : '',
    trace,
  };
};

const hashWatermarkSeed = (value) => {
  let hash = 0;
  for (let index = 0; index < value.length; index += 1) {
    hash = (hash << 5) - hash + value.charCodeAt(index);
    hash |= 0;
  }

  return Math.abs(hash).toString(36).toUpperCase();
};

const resolveWatermarkText = () => {
  const config = state.watermarkProtection || defaultWatermarkProtection;
  const trace = config.trace || {};
  const timestampBucket = Math.floor(Date.now() / 1000 / Math.max(15, config.rotationSeconds))
    .toString(36)
    .toUpperCase();
  const replacements = {
    userHash: String(trace.userHash || 'ANON'),
    sessionFragment: String(trace.sessionFragment || 'SESSION'),
    timestampBucket,
    productId: String(trace.productId || state.currentPayload?.productId || ''),
  };
  const rawTemplate = config.text || config.template;
  let message = rawTemplate;

  Object.entries(replacements).forEach(([key, replacement]) => {
    message = message.replace(new RegExp(`\\{${key}\\}`, 'g'), replacement);
    message = message.replace(new RegExp(`\\{\\{${key}\\}\\}`, 'g'), replacement);
  });

  const marker = hashWatermarkSeed(`${message}:${readerWatermarkState.tick}`).slice(0, 6);

  return `${message} · ${marker}`;
};

const renderReaderWatermarkMarks = () => {
  if (!elements.readerWatermarkGrid) {
    return;
  }

  elements.readerWatermarkGrid.innerHTML = '';
  const watermarkText = resolveWatermarkText();
  const multilineWatermarkText = watermarkText
    .replace(/\sSID:/g, '\nSID:')
    .replace(/\sT:/g, '\nT:')
    .replace(/\sPID:/g, '\nPID:')
    .replace(/PID:([A-Za-z0-9-]+)/g, (_match, value) => {
      const chunks = String(value).match(/.{1,8}/g) || [String(value)];
      return `PID:${chunks.join('-')}`;
    })
    .replace(/\s·\s([A-Z0-9]{6})$/, '\nMK:$1');
  const markCount = window.matchMedia('(max-width: 640px)').matches ? 3 : 5;
  for (let index = 0; index < markCount; index += 1) {
    const mark = document.createElement('span');
    mark.className = 'reader-watermark-mark';
    const suffix = ((readerWatermarkState.tick + index) % markCount) + 1;
    mark.textContent = `${multilineWatermarkText}\n#${suffix}`;
    elements.readerWatermarkGrid.appendChild(mark);
  }
};

const clearReaderWatermarkTimer = () => {
  if (!readerWatermarkState.timer) {
    return;
  }

  window.clearInterval(readerWatermarkState.timer);
  readerWatermarkState.timer = null;
};

const shouldShowReaderWatermark = (viewName = state.currentView) => {
  const protection = state.watermarkProtection || defaultWatermarkProtection;
  if (!protection.enabled) {
    return false;
  }

  if (!protection.readerOnly) {
    return true;
  }

  return viewName === 'reader';
};

const updateReaderWatermark = (viewName = state.currentView) => {
  if (!elements.readerWatermark || !elements.readerWatermarkGrid) {
    return;
  }

  const visible = shouldShowReaderWatermark(viewName);
  elements.readerWatermark.hidden = !visible;
  if (!visible) {
    return;
  }

  const config = state.watermarkProtection || defaultWatermarkProtection;
  const angles = [-14, -10, -18, -12];
  const offsets = [
    { x: '0px', y: '0px' },
    { x: '12px', y: '10px' },
    { x: '-10px', y: '8px' },
    { x: '14px', y: '-8px' },
  ];
  const index = readerWatermarkState.tick % angles.length;
  elements.readerWatermarkGrid.style.setProperty('--reader-watermark-opacity', `${config.opacity}`);
  elements.readerWatermarkGrid.style.setProperty('--reader-watermark-gap', `${config.gridGap}px`);
  elements.readerWatermarkGrid.style.setProperty('--reader-watermark-angle', `${angles[index]}deg`);
  elements.readerWatermarkGrid.style.setProperty('--reader-watermark-offset-x', offsets[index].x);
  elements.readerWatermarkGrid.style.setProperty('--reader-watermark-offset-y', offsets[index].y);
  renderReaderWatermarkMarks();
};

const syncReaderWatermarkForView = (viewName = state.currentView) => {
  clearReaderWatermarkTimer();
  updateReaderWatermark(viewName);

  if (!shouldShowReaderWatermark(viewName)) {
    return;
  }

  const intervalMs = Math.max(
    15000,
    (state.watermarkProtection?.rotationSeconds || defaultWatermarkProtection.rotationSeconds) * 1000,
  );
  readerWatermarkState.timer = window.setInterval(() => {
    readerWatermarkState.tick += 1;
    updateReaderWatermark(viewName);
  }, intervalMs);
};

const isReaderViewActive = () => Boolean(elements.readerView && elements.readerView.hidden === false);

const updateCaptureShield = (visible, message = '偵測到螢幕錄影，內容已暫時隱藏。') => {
  if (!elements.captureShield) {
    return;
  }

  const shouldShow = Boolean(visible) && isReaderViewActive();
  elements.captureShield.hidden = !shouldShow;
  if (elements.captureShieldMessage) {
    elements.captureShieldMessage.textContent = message;
  }
};

const resolveShouldEnableReaderShield = (viewName = state.currentView) => {
  const protection = state.captureProtection || defaultCaptureProtection;
  if (!protection.enabled) {
    return false;
  }

  if (!protection.readerOnly) {
    return true;
  }

  return viewName === 'reader';
};

const resolveShouldSuppressSelectionMenu = (viewName = state.currentView) => viewName === 'reader';

const setReaderShieldEnabled = async (enabled) => {
  try {
    const response = await ReaderShield.setProtectionEnabled({ enabled });
    readerShieldState.enabled = Boolean(response?.enabled ?? enabled);
    if (enabled && !readerShieldState.enabled) {
      console.warn('[ReaderShield] protection was requested but not applied');
    }
    if (!readerShieldState.enabled) {
      readerShieldState.isCaptured = false;
      updateCaptureShield(false);
    }
  } catch (error) {
    console.warn('[ReaderShield] setProtectionEnabled failed', error);
  }
};

const setReaderSelectionMenuSuppressed = async (enabled) => {
  try {
    const response = await ReaderShield.setSelectionMenuSuppressed({ enabled });
    readerShieldState.selectionMenuSuppressed = Boolean(response?.enabled ?? enabled);
  } catch (error) {
    console.warn('[ReaderShield] setSelectionMenuSuppressed failed', error);
  }
};

const syncReaderShieldForView = async (viewName = state.currentView) => {
  const shouldEnable = resolveShouldEnableReaderShield(viewName);
  if (readerShieldState.enabled === shouldEnable) {
    await syncReaderSelectionMenuForView(viewName);
    return;
  }

  await setReaderShieldEnabled(shouldEnable);
  await syncReaderSelectionMenuForView(viewName);
};

const syncReaderSelectionMenuForView = async (viewName = state.currentView) => {
  const shouldSuppress = resolveShouldSuppressSelectionMenu(viewName);
  if (readerShieldState.selectionMenuSuppressed === shouldSuppress) {
    return;
  }

  await setReaderSelectionMenuSuppressed(shouldSuppress);
};

const bindReaderShieldListeners = async () => {
  if (readerShieldState.listenersBound) {
    return;
  }

  readerShieldState.listenersBound = true;

  const captureHandle = await ReaderShield.addListener('captureStateChanged', (event) => {
    const isCaptured = Boolean(event?.isCaptured);
    readerShieldState.isCaptured = isCaptured;
    if (!isReaderViewActive()) {
      updateCaptureShield(false);
      return;
    }

    const shieldEnabled = resolveShouldEnableReaderShield();
    updateCaptureShield(shieldEnabled && isCaptured);

    if (state.currentView === 'reader' && shieldEnabled && isCaptured) {
      setReaderError('偵測到螢幕錄影，閱讀內容已暫時隱藏。');
      return;
    }

    if (state.currentView === 'reader' && !isCaptured) {
      setReaderError('');
    }
  });

  const screenshotHandle = await ReaderShield.addListener('screenshotTaken', () => {
    if (state.currentView === 'reader' && resolveShouldEnableReaderShield()) {
      setReaderError('偵測到截圖，閱讀內容受保護。');
    }
  });

  readerShieldState.listenerHandles.push(captureHandle, screenshotHandle);

  const protectionState = await ReaderShield.getProtectionState();
  readerShieldState.enabled = Boolean(protectionState?.enabled);
  readerShieldState.isCaptured = Boolean(protectionState?.isCaptured);
  updateCaptureShield(resolveShouldEnableReaderShield() && readerShieldState.isCaptured);
};

const normalizeBaseUrl = (value) => {
  if (!value) return '';
  return value.replace(/\/$/, '');
};

const escapeHtml = (value) =>
  String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');

const formatBytes = (value) => {
  const bytes = Number(value || 0);
  if (!Number.isFinite(bytes) || bytes <= 0) {
    return '未知大小';
  }

  if (bytes < 1024 * 1024) {
    return `${Math.round(bytes / 1024)} KB`;
  }

  if (bytes < 1024 * 1024 * 1024) {
    return `${(bytes / 1024 / 1024).toFixed(bytes >= 100 * 1024 * 1024 ? 0 : 1)} MB`;
  }

  return `${(bytes / 1024 / 1024 / 1024).toFixed(1)} GB`;
};

const formatTimeLabel = (value) => {
  if (!value) {
    return '未記錄';
  }

  const timestamp = new Date(value);
  if (Number.isNaN(timestamp.getTime())) {
    return String(value);
  }

  return timestamp.toLocaleString('zh-TW', {
    hour12: false,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const formatRelativeTimeLabel = (value) => {
  if (!value) {
    return '尚未閱讀';
  }

  const timestamp = new Date(value);
  if (Number.isNaN(timestamp.getTime())) {
    return '尚未閱讀';
  }

  const diffMs = Date.now() - timestamp.getTime();
  if (diffMs < 60 * 1000) {
    return '剛剛閱讀';
  }

  const diffMinutes = Math.round(diffMs / (60 * 1000));
  if (diffMinutes < 60) {
    return `${diffMinutes} 分鐘前`;
  }

  const diffHours = Math.round(diffMs / (60 * 60 * 1000));
  if (diffHours < 24) {
    return `${diffHours} 小時前`;
  }

  const diffDays = Math.round(diffMs / (24 * 60 * 60 * 1000));
  if (diffDays < 30) {
    return `${diffDays} 天前`;
  }

  return formatTimeLabel(value);
};

const normalizeReadPercentage = (value) => {
  const percentage = Number(value || 0);
  if (!Number.isFinite(percentage)) {
    return 0;
  }

  return Math.min(1, Math.max(0, percentage));
};

const normalizePositiveInt = (value, fallback = 1) => {
  const normalized = Number(value || 0);
  if (!Number.isFinite(normalized) || normalized <= 0) {
    return fallback;
  }

  return Math.max(1, Math.round(normalized));
};

const formatProgressLabel = (value) => `${Math.round(normalizeReadPercentage(value) * 100)}%`;

const bookshelfTitleCollator = new Intl.Collator('zh-Hant', {
  numeric: true,
  sensitivity: 'base',
});

const defaultBookshelfSummary = () => ({
  totalBooks: 0,
  inProgressCount: 0,
  completedCount: 0,
  lastOpenedBookId: null,
});

const formatSyncQueueLength = () => {
  const queue = loadSyncQueue();
  return `${queue.length} 筆`;
};

const offlineArtifactPrefixes = [
  'epub-pkg',
  'epub-key',
  'epub-meta',
  'epub-manifest',
  'epub-chunk',
  'epub-chunk-meta',
];

const isOfflineArtifactKey = (productId, key) => {
  if (!productId || typeof key !== 'string') {
    return false;
  }

  return offlineArtifactPrefixes.some((prefix) => {
    if (key === `${prefix}:${productId}`) {
      return true;
    }

    return key.startsWith(`${prefix}:${productId}:`);
  });
};

const resolveOfflineBookStatus = async (productId) => {
  if (!productId) {
    return {
      state: 'not-downloaded',
      label: '未下載',
      detail: '尚未建立離線快取',
      sizeLabel: '',
      modeLabel: '',
      hasReadableOffline: false,
      cleanupLabel: '',
    };
  }

  const [pkg, key, meta, allKeys] = await Promise.all([
    get(`epub-pkg:${productId}`),
    get(`epub-key:${productId}`),
    get(`epub-meta:${productId}`),
    keys(),
  ]);
  const relatedKeys = allKeys.filter((entry) => isOfflineArtifactKey(productId, entry));
  const hasChunkArtifacts = relatedKeys.some(
    (entry) =>
      typeof entry === 'string' &&
      (entry.startsWith(`epub-manifest:${productId}:`) ||
        entry.startsWith(`epub-chunk:${productId}:`) ||
        entry.startsWith(`epub-chunk-meta:${productId}:`)),
  );
  const sizeBytes = Number(meta?.totalBytes || meta?.cipherLength || 0);
  const downloadMode = String(meta?.downloadMode || '').trim();
  const downloadedAt = meta?.downloadedAt || meta?.completedAt || null;
  const hasReadableOffline = Boolean((pkg && key) || meta);

  if (hasReadableOffline) {
    return {
      state: 'downloaded',
      label: '已下載',
      detail: downloadedAt ? `最後更新 ${formatTimeLabel(downloadedAt)}` : '可離線閱讀',
      sizeLabel: sizeBytes > 0 ? formatBytes(sizeBytes) : '',
      modeLabel: downloadMode === 'chunk' ? '分段快取' : '單檔快取',
      hasReadableOffline: true,
      cleanupLabel: '移除離線',
      relatedKeys,
      meta,
    };
  }

  if (pkg || key || hasChunkArtifacts) {
    return {
      state: 'partial',
      label: '下載未完成',
      detail: '偵測到離線殘留，可先清除再重試',
      sizeLabel: '',
      modeLabel: hasChunkArtifacts ? '分段殘留' : '暫存殘留',
      hasReadableOffline: false,
      cleanupLabel: '清除殘留',
      relatedKeys,
      meta,
    };
  }

  return {
    state: 'not-downloaded',
    label: '未下載',
    detail: '尚未建立離線快取',
    sizeLabel: '',
    modeLabel: '',
    hasReadableOffline: false,
    cleanupLabel: '',
    relatedKeys,
    meta,
  };
};

const removeOfflineArtifacts = async (productId) => {
  const allKeys = await keys();
  const relatedKeys = allKeys.filter((entry) => isOfflineArtifactKey(productId, entry));
  if (relatedKeys.length === 0) {
    return;
  }

  await delMany(relatedKeys);
};

const setApiBaseUrl = (value) => {
  const normalized = normalizeBaseUrl(value);
  state.apiBaseUrl = normalized;
  window.__APP_API_BASE__ = normalized;
  if (normalized) {
    localStorage.setItem(storageKeys.apiBase, normalized);
  } else {
    localStorage.removeItem(storageKeys.apiBase);
  }
};

const setToken = (token) => {
  state.token = token;
  if (token) {
    localStorage.setItem(storageKeys.token, token);
  } else {
    localStorage.removeItem(storageKeys.token);
  }
};

const setUser = (user) => {
  state.user = user || null;
  if (state.user) {
    localStorage.setItem(storageKeys.user, JSON.stringify(state.user));
  } else {
    localStorage.removeItem(storageKeys.user);
  }
};

const loadCachedUser = () => {
  const stored = localStorage.getItem(storageKeys.user);
  if (!stored) return null;
  try {
    return JSON.parse(stored);
  } catch (error) {
    return null;
  }
};

const normalizeBookshelfPayload = (payload) => {
  if (Array.isArray(payload)) {
    return {
      books: payload,
      summary: {
        ...defaultBookshelfSummary(),
        totalBooks: payload.length,
      },
    };
  }

  const books = Array.isArray(payload?.ebooks)
    ? payload.ebooks
    : Array.isArray(payload?.books)
      ? payload.books
      : [];
  const summary =
    payload?.summary && typeof payload.summary === 'object'
      ? {
          totalBooks: Number(payload.summary.totalBooks || books.length),
          inProgressCount: Number(payload.summary.inProgressCount || 0),
          completedCount: Number(payload.summary.completedCount || 0),
          lastOpenedBookId: payload.summary.lastOpenedBookId ? String(payload.summary.lastOpenedBookId) : null,
        }
      : defaultBookshelfSummary();

  return {
    books,
    summary,
  };
};

const saveCachedBookshelf = (books, summary = null) => {
  const payload = {
    books,
    summary,
    savedAt: new Date().toISOString(),
  };
  localStorage.setItem(storageKeys.bookshelf, JSON.stringify(payload));
};

const loadCachedBookshelf = () => {
  const stored = localStorage.getItem(storageKeys.bookshelf);
  if (!stored) return null;
  try {
    const parsed = JSON.parse(stored);
    if (!parsed || !Array.isArray(parsed.books)) return null;
    return normalizeBookshelfPayload(parsed);
  } catch (error) {
    return null;
  }
};

const saveCachedReader = (productId, payload) => {
  if (!productId || !payload) return;
  const stored = localStorage.getItem(storageKeys.readers);
  const cache = stored ? JSON.parse(stored) : {};
  cache[productId] = {
    payload,
    savedAt: new Date().toISOString(),
  };
  localStorage.setItem(storageKeys.readers, JSON.stringify(cache));
};

const loadCachedReader = (productId) => {
  const stored = localStorage.getItem(storageKeys.readers);
  if (!stored) return null;
  try {
    const parsed = JSON.parse(stored);
    return parsed?.[productId]?.payload || null;
  } catch (error) {
    return null;
  }
};

const buildApiUrl = (path) => {
  const base = state.apiBaseUrl;
  if (!base) return path;
  const normalizedPath = path.startsWith('/') ? path : `/${path}`;
  return `${base}${normalizedPath}`;
};

const resolveNetworkProfile = () => {
  const connection =
    navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;

  return {
    effectiveType: String(connection?.effectiveType || '').toLowerCase(),
    downlinkMbps: Number(connection?.downlink || 0),
    rttMs: Number(connection?.rtt || 0),
    saveData: Boolean(connection?.saveData),
  };
};

const shouldUseForcePackage = (payload) => {
  const packageSizeBytes = Number(payload?.packageSizeBytes || 0);
  if (!Number.isFinite(packageSizeBytes) || packageSizeBytes <= 0) {
    return false;
  }

  if (packageSizeBytes > readerPackageStrategy.maxPackageBytes) {
    return false;
  }

  const network = resolveNetworkProfile();
  if (network.saveData) {
    return false;
  }

  if (readerPackageStrategy.blockedNetworkTypes.includes(network.effectiveType)) {
    return false;
  }

  if (network.downlinkMbps > 0 && network.downlinkMbps < readerPackageStrategy.minDownlinkMbps) {
    return false;
  }

  if (network.rttMs > 0 && network.rttMs > readerPackageStrategy.maxRttMs) {
    return false;
  }

  return true;
};

const buildNetworkFailureMessage = (url) => {
  const origin = typeof window !== 'undefined' ? window.location?.origin || 'unknown-origin' : 'unknown-origin';

  return `無法連線到 API（${url}）。請檢查 API Base URL、Laravel 是否啟動，並確認 ${origin} 已被允許存取。Android 模擬器請使用 10.0.2.2。`;
};

const buildUnexpectedApiResponseMessage = (response, url) => {
  return `API 回應格式異常（HTTP ${response.status}，${url}）。可能被導向到網站首頁或登入頁，請檢查 API 路由、中介層與 APP_URL。`;
};

const buildApiErrorMessage = (response, payload, url) => {
  if (payload?.message) {
    return payload.message;
  }

  if (response.status === 401) {
    return '登入已失效，請重新登入。';
  }

  if (response.status === 403) {
    return '目前帳號沒有權限執行這個操作。';
  }

  if (response.status === 404) {
    return `找不到 API 路徑（${url}）。請檢查 API Base URL 與後端路由。`;
  }

  if (response.status === 422) {
    return '送出的資料格式不正確，請重新確認後再試。';
  }

  if (response.status >= 500) {
    return `伺服器發生錯誤（HTTP ${response.status}）。請稍後再試。`;
  }

  return `請求失敗（HTTP ${response.status}）。`;
};

const apiRequest = async (path, options = {}) => {
  const url = buildApiUrl(path);
  const config = {
    method: options.method || 'GET',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      ...(options.headers || {}),
    },
  };

  if (state.token) {
    config.headers.Authorization = `Bearer ${state.token}`;
  }

  if (options.body) {
    config.body = JSON.stringify(options.body);
  }

  let response;
  try {
    response = await fetch(url, config);
  } catch (error) {
    throw new Error(buildNetworkFailureMessage(url), { cause: error });
  }

  const contentType = response.headers.get('content-type') || '';
  const payload = await response.json().catch(() => null);

  if (!contentType.includes('application/json') && payload === null) {
    throw new Error(buildUnexpectedApiResponseMessage(response, url));
  }

  if (!response.ok) {
    throw new Error(buildApiErrorMessage(response, payload, url));
  }

  if (payload?.status === false) {
    throw new Error(payload?.message || '請求失敗');
  }

  return payload?.data ?? payload;
};

const setView = (viewName) => {
  state.currentView = viewName;
  document.body.classList.toggle('app-reader-view', viewName === 'reader');
  const views = [elements.loginView, elements.bookshelfView, elements.readerView];
  views.forEach((view) => {
    if (!view) return;
    view.hidden = view.id !== `view-${viewName}`;
  });
  if (viewName !== 'reader') {
    readerShieldState.isCaptured = false;
    updateCaptureShield(false);
    setReaderError('');
    setReaderUiVisible(true);
  }
  if (viewName === 'bookshelf') {
    void refreshOfflineBadges();
  }

  void syncReaderShieldForView(viewName);
  syncReaderWatermarkForView(viewName);
  if (diagnosticsState.visible) {
    void renderDiagnosticsPanel();
  }
};

const setLoginError = (message) => {
  if (!elements.loginError) return;
  if (!message) {
    elements.loginError.textContent = '';
    elements.loginError.hidden = true;
    return;
  }
  elements.loginError.textContent = message;
  elements.loginError.hidden = false;
};

const setReaderError = (message) => {
  if (!elements.readerError) return;
  if (!message) {
    elements.readerError.textContent = '';
    elements.readerError.hidden = true;
    return;
  }
  elements.readerError.textContent = message;
  elements.readerError.hidden = false;
};

const setBookshelfNotice = (message) => {
  if (!elements.bookshelfNotice) return;
  if (!message) {
    elements.bookshelfNotice.textContent = '';
    elements.bookshelfNotice.hidden = true;
    return;
  }
  elements.bookshelfNotice.textContent = message;
  elements.bookshelfNotice.hidden = false;
};

const setBookshelfRefresh = (message, loading = false) => {
  if (!elements.bookshelfRefresh) return;
  state.bookshelfRefreshState = loading ? 'loading' : message ? 'ready' : 'idle';
  if (elements.bookshelfRefreshButton) {
    elements.bookshelfRefreshButton.classList.toggle('is-loading', loading);
    elements.bookshelfRefreshButton.disabled = loading;
  }
  if (!message) {
    elements.bookshelfRefresh.textContent = '';
    elements.bookshelfRefresh.hidden = true;
    elements.bookshelfRefresh.classList.remove('is-loading');
    return;
  }
  const textNode = elements.bookshelfRefresh.querySelector('.refresh-text');
  if (textNode) {
    textNode.textContent = message;
  } else {
    elements.bookshelfRefresh.textContent = message;
  }
  elements.bookshelfRefresh.hidden = false;
  elements.bookshelfRefresh.classList.toggle('is-loading', loading);
};

const updateBookshelfConnection = () => {
  if (!elements.bookshelfConnection) return;
  const isOffline = state.isOffline || !navigator.onLine;
  elements.bookshelfConnection.textContent = isOffline ? '離線' : '上線';
  elements.bookshelfConnection.classList.toggle('offline', isOffline);
  elements.bookshelfConnection.classList.toggle('online', !isOffline);
};

const probeConnection = async () => {
  if (!state.apiBaseUrl) return navigator.onLine;
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 4000);
  try {
    const response = await fetch(buildApiUrl('/api/v1/app/bookshelf'), {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        ...(state.token ? { Authorization: `Bearer ${state.token}` } : {}),
      },
      signal: controller.signal,
    });
    clearTimeout(timeout);
    return Boolean(response);
  } catch (error) {
    clearTimeout(timeout);
    return false;
  }
};

const refreshBookshelf = async () => {
  const online = await probeConnection();
  if (online) {
    setOfflineBanner(false);
  } else {
    setOfflineBanner(true);
  }
  updateBookshelfConnection();

  if (state.isOffline || !navigator.onLine) {
    const cached = loadCachedBookshelf();
    if (cached?.books?.length) {
      await renderBookshelf(cached);
    }
    setBookshelfNotice('離線模式，使用已下載書櫃');
    updateBookshelfConnection();
    return;
  }

  try {
    setBookshelfNotice('');
    setBookshelfRefresh('更新中...', true);
    await loadBookshelf();
  } catch (error) {
    setBookshelfNotice('更新失敗，請稍後再試');
  } finally {
    setBookshelfRefresh('');
    updateBookshelfConnection();
  }
};

const updateAppStatus = (message) => {
  if (!elements.appStatus) return;
  elements.appStatus.textContent = message;
  if (diagnosticsState.visible) {
    void renderDiagnosticsPanel();
  }
};

const updateSyncStatus = (message) => {
  if (!elements.readerSync) return;
  elements.readerSync.textContent = message;
  if (diagnosticsState.visible) {
    void renderDiagnosticsPanel();
  }
};

const setOfflineBanner = (visible) => {
  if (!elements.offlineBanner) return;
  elements.offlineBanner.hidden = !visible;
  state.isOffline = visible;
};

const buildDefaultReaderPayload = (overrides = {}) => ({
  productId: '',
  title: '閱讀器',
  epubUrl: '',
  preview: 0,
  status: 'success',
  errMessage: '',
  totalPages: 1,
  location: '',
  isPlatformStaff: false,
  style: 1,
  type: 1,
  readerProfile: null,
  navLoadingDelayMs: 80,
  navLoadingTimeoutMs: 8000,
  navLoadingContentReadyTimeoutMs: 6000,
  chunkRetryPolicy: {
    maxRetries: 2,
    baseDelayMs: 350,
    maxDelayMs: 2000,
    jitterRatio: 0.2,
  },
  restoreProgress: {
    timeoutMs: 12000,
    strategyOrder: ['cfi', 'chapter', 'percentage', 'page'],
  },
  prefetch: {
    relocatedWindow: { ahead: 2, behind: 1 },
    pageNavigation: {
      nextPage: { depth: 1, behindDepth: 1, includeCurrent: false },
      chapterJump: { depth: 1, behindDepth: 1, includeCurrent: true },
    },
  },
  watermarkProtection: { ...defaultWatermarkProtection },
  endpoints: null,
  settings: {
    fontSize: 18,
    lineHeight: 2,
    themeMode: 1,
    location: '',
    totalPages: 1,
    currentPage: 1,
    currentPercentage: 0,
    readPercentage: 0,
    highlights: [],
  },
  ...overrides,
});

const loadSyncQueue = () => {
  const stored = localStorage.getItem(storageKeys.syncQueue);
  if (!stored) return [];
  try {
    const parsed = JSON.parse(stored);
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    return [];
  }
};

const saveSyncQueue = (queue) => {
  localStorage.setItem(storageKeys.syncQueue, JSON.stringify(queue));
};

const renderDiagnosticsSection = (title, rows) => {
  const resolvedRows = rows
    .filter((row) => row && (row.value !== undefined || row.html !== undefined))
    .map((row) => {
      if (row.html !== undefined) {
        return `
          <div class="diagnostics-row">
            <div class="diagnostics-label">${escapeHtml(row.label)}</div>
            <div class="diagnostics-value diagnostics-value-rich">${row.html}</div>
          </div>
        `;
      }

      return `
        <div class="diagnostics-row">
          <div class="diagnostics-label">${escapeHtml(row.label)}</div>
          <div class="diagnostics-value">${escapeHtml(row.value)}</div>
        </div>
      `;
    })
    .join('');

  return `
    <section class="diagnostics-section">
      <div class="diagnostics-section-title">${escapeHtml(title)}</div>
      ${resolvedRows}
    </section>
  `;
};

const renderDiagnosticsPanel = async () => {
  if (!diagnosticsState.enabled || !elements.diagnosticsContent) {
    return;
  }

  const syncQueue = loadSyncQueue();
  const currentProductId = state.currentPayload?.productId || '';
  const offlineState = currentProductId
    ? await resolveOfflineBookStatus(currentProductId)
    : {
        label: '未開啟書籍',
        detail: '目前不在閱讀頁',
        sizeLabel: '',
        modeLabel: '',
      };
  const transportContext = window.__EPUB_LAST_TRANSPORT_CONTEXT__ || {};
  const network = resolveNetworkProfile();
  const payload = state.currentPayload || {};
  const userLabel = state.user?.email || state.user?.name || '未登入';

  elements.diagnosticsContent.innerHTML = [
    renderDiagnosticsSection('App 狀態', [
      { label: '目前頁面', value: state.currentView },
      { label: '使用者', value: userLabel },
      { label: '同步佇列', value: formatSyncQueueLength() },
      { label: '最後同步狀態', value: elements.readerSync?.textContent || '未開始' },
    ]),
    renderDiagnosticsSection('Reader Transport', [
      { label: 'productId', value: currentProductId || '未開啟書籍' },
      { label: 'transportMode', value: transportContext.transportMode || '未建立' },
      {
        label: 'forcePackage',
        value:
          payload.forcePackage === undefined ? '未下發' : payload.forcePackage ? 'true' : 'false',
      },
      {
        label: 'packageSizeBytes',
        value: payload.packageSizeBytes ? formatBytes(payload.packageSizeBytes) : '未提供',
      },
      {
        label: 'chunk fallback 次數',
        value:
          transportContext.chunkFallbackCount === undefined
            ? '未記錄'
            : String(transportContext.chunkFallbackCount),
      },
      {
        label: 'appShellAction',
        value: payload.appShellAction?.type || '無',
      },
      {
        label: 'transport context',
        html: `<pre>${escapeHtml(JSON.stringify(transportContext, null, 2) || '{}')}</pre>`,
      },
    ]),
    renderDiagnosticsSection('Protection / Watermark', [
      {
        label: 'captureProtection',
        value: state.captureProtection?.enabled ? 'enabled' : 'disabled',
      },
      {
        label: 'ReaderShield',
        value: readerShieldState.enabled ? 'enabled' : 'disabled',
      },
      {
        label: 'selection suppression',
        value: readerShieldState.selectionMenuSuppressed ? 'enabled' : 'disabled',
      },
      {
        label: 'watermark',
        value: state.watermarkProtection?.enabled ? 'enabled' : 'disabled',
      },
    ]),
    renderDiagnosticsSection('網路 / 離線', [
      {
        label: 'network',
        value:
          `${network.effectiveType || 'unknown'} / ${network.downlinkMbps || 0}Mbps / RTT ${network.rttMs || 0}ms`,
      },
      { label: 'saveData', value: network.saveData ? 'true' : 'false' },
      { label: '書籍離線狀態', value: offlineState.label },
      {
        label: '離線細節',
        value:
          [offlineState.modeLabel, offlineState.sizeLabel, offlineState.detail].filter(Boolean).join(' · ') ||
          '未記錄',
      },
    ]),
  ].join('');
};

const setDiagnosticsVisible = async (visible) => {
  if (!diagnosticsState.enabled || !elements.diagnosticsPanel) {
    return;
  }

  diagnosticsState.visible = visible;
  elements.diagnosticsPanel.hidden = !visible;
  document.body.classList.toggle('diagnostics-open', visible);
  if (visible) {
    await renderDiagnosticsPanel();
  }
};

const clearDiagnosticsLongPressTimer = () => {
  if (!diagnosticsState.longPressTimer) {
    return;
  }

  window.clearTimeout(diagnosticsState.longPressTimer);
  diagnosticsState.longPressTimer = null;
};

const bindDiagnosticsPanel = () => {
  if (!diagnosticsState.enabled || !elements.appStatus) {
    return;
  }

  const startLongPress = () => {
    clearDiagnosticsLongPressTimer();
    diagnosticsState.longPressTimer = window.setTimeout(() => {
      diagnosticsState.longPressTimer = null;
      void setDiagnosticsVisible(true);
    }, diagnosticsState.longPressMs);
  };
  const stopLongPress = () => {
    clearDiagnosticsLongPressTimer();
  };

  elements.appStatus.title = '長按查看診斷資訊';
  elements.appStatus.addEventListener('pointerdown', startLongPress);
  elements.appStatus.addEventListener('pointerup', stopLongPress);
  elements.appStatus.addEventListener('pointerleave', stopLongPress);
  elements.appStatus.addEventListener('pointercancel', stopLongPress);
  elements.diagnosticsClose?.addEventListener('click', () => {
    void setDiagnosticsVisible(false);
  });
  elements.diagnosticsPanel?.addEventListener('click', (event) => {
    if (event.target?.dataset?.diagnosticsClose !== 'true') {
      return;
    }

    void setDiagnosticsVisible(false);
  });
};

const upsertSyncQueue = (item) => {
  const queue = loadSyncQueue();
  const filtered = queue.filter(
    (entry) => !(entry.type === item.type && entry.productId === item.productId),
  );
  filtered.push(item);
  saveSyncQueue(filtered);
  updateSyncStatus(navigator.onLine ? '待同步' : '離線');
};

const resolveApiPath = (pathKey) => {
  const paths = state.currentPayload?.endpoints?.apiPaths;
  if (paths && paths[pathKey]) {
    return paths[pathKey];
  }
  const fallbacks = {
    location: '/api/v1/epub-reader/location',
    readingSet: '/api/v1/epub-reader/reading',
    highlights: '/api/v1/epub-reader/highlights',
  };
  return fallbacks[pathKey] || `/api/v1/epub-reader/${pathKey}`;
};

const sendQueueItem = async (item) => {
  if (item.type === 'location') {
    await apiRequest(resolveApiPath('location'), {
      method: 'POST',
      body: item.payload,
    });
    return;
  }

  if (item.type === 'reading') {
    await apiRequest(resolveApiPath('readingSet'), {
      method: 'POST',
      body: item.payload,
    });
    return;
  }

  if (item.type === 'highlights') {
    await apiRequest(resolveApiPath('highlights'), {
      method: 'POST',
      body: item.payload,
    });
  }
};

const buildReaderSyncFingerprint = (productId, detail, settingsData) => {
  const highlightsFingerprint = detail.editHighlights
    ? JSON.stringify(settingsData.highlights || [])
    : '';

  return JSON.stringify({
    productId,
    location: detail.location || '',
    totalPages: Number(detail.totalPages) || 0,
    currentPage: Number(detail.currentPage) || 0,
    currentPercentage: Number(detail.currentPercentage) || 0,
    readPercentage: Number(detail.readPercentage) || 0,
    readingTimeSeconds: Number(settingsData.readingTimeSeconds) || 0,
    themeMode: Number(settingsData.themeMode) || 1,
    scrollMode: Boolean(settingsData.scrollMode),
    lineHeight: Number(settingsData.lineHeight) || 2,
    fontSize: Number(settingsData.fontSize) || 18,
    editHighlights: Boolean(detail.editHighlights),
    highlightsFingerprint,
  });
};

const clearReaderSyncTimer = () => {
  if (!readerSyncState.debounceTimer) {
    return;
  }

  clearTimeout(readerSyncState.debounceTimer);
  readerSyncState.debounceTimer = null;
};

const createReaderSyncEnvelope = (detail, settingsData) => {
  const productId = state.currentPayload?.productId;
  if (!productId) {
    return null;
  }

  const now = Date.now();
  const location = String(detail.location || '');
  const shouldSyncLocation =
    Boolean(location) &&
    (location !== readerSyncState.lastLocation ||
      now - readerSyncState.lastLocationAt >= readerSyncState.locationMinIntervalMs);

  const locationPayload = {
    ebookable_id: productId,
    total_pages: detail.totalPages,
    location,
  };

  const readingPayload = {
    ebookable_id: productId,
    total_pages: detail.totalPages,
    location,
    settings: JSON.stringify(settingsData),
  };

  const highlightPayload = {
    ebookable_id: productId,
    highlights: JSON.stringify(settingsData.highlights || []),
  };

  const queueItems = [{ type: 'reading', productId, payload: readingPayload }];

  if (shouldSyncLocation) {
    queueItems.unshift({ type: 'location', productId, payload: locationPayload });
  }

  if (detail.editHighlights) {
    queueItems.push({ type: 'highlights', productId, payload: highlightPayload });
  }

  return {
    productId,
    location,
    settingsData,
    queueItems,
    fingerprint: buildReaderSyncFingerprint(productId, detail, settingsData),
  };
};

const flushReaderSync = async () => {
  if (readerSyncState.inFlight) {
    return;
  }

  const envelope = readerSyncState.pendingEnvelope;
  if (!envelope) {
    return;
  }

  readerSyncState.pendingEnvelope = null;
  readerSyncState.inFlight = true;
  updateSyncStatus('同步中');

  try {
    if (!navigator.onLine || state.isOffline) {
      envelope.queueItems.forEach((item) => {
        upsertSyncQueue({
          ...item,
          queuedAt: new Date().toISOString(),
        });
      });
      updateSyncStatus('離線');
      return;
    }

    const results = await Promise.allSettled(envelope.queueItems.map((item) => sendQueueItem(item)));
    results.forEach((result, index) => {
      const item = envelope.queueItems[index];
      if (result.status !== 'fulfilled') {
        upsertSyncQueue({
          ...item,
          queuedAt: new Date().toISOString(),
        });
        return;
      }

      if (item.type === 'location') {
        readerSyncState.lastLocation = envelope.location;
        readerSyncState.lastLocationAt = Date.now();
      }
    });

    await flushSyncQueue();
    readerSyncState.lastFingerprint = envelope.fingerprint;
  } finally {
    readerSyncState.inFlight = false;
    if (readerSyncState.pendingEnvelope) {
      clearReaderSyncTimer();
      void flushReaderSync();
    }
  }
};

const scheduleReaderSync = ({ immediate = false } = {}) => {
  if (immediate) {
    clearReaderSyncTimer();
    void flushReaderSync();
    return;
  }

  clearReaderSyncTimer();
  readerSyncState.debounceTimer = setTimeout(() => {
    readerSyncState.debounceTimer = null;
    void flushReaderSync();
  }, readerSyncState.debounceMs);
};

const flushSyncQueue = async () => {
  if (!navigator.onLine) {
    updateSyncStatus('離線');
    return;
  }

  const queue = loadSyncQueue();
  if (queue.length === 0) {
    updateSyncStatus('已同步');
    return;
  }

  updateSyncStatus('同步中');
  const remaining = [];
  for (const item of queue) {
    try {
      await sendQueueItem(item);
    } catch (error) {
      remaining.push(item);
    }
  }
  saveSyncQueue(remaining);
  updateSyncStatus(remaining.length ? '同步失敗' : '已同步');
};

const normalizeBookshelfBook = (book) => {
  const readPercentage = normalizeReadPercentage(book?.readPercentage ?? 0);
  const currentPage = normalizePositiveInt(book?.currentPage, 1);
  const totalPages = Math.max(currentPage, normalizePositiveInt(book?.totalPages, currentPage));

  return {
    id: String(book?.id || ''),
    title: String(book?.title || '').trim() || '未命名電子書',
    coverUrl: typeof book?.coverUrl === 'string' ? book.coverUrl : '',
    readPercentage,
    currentPage,
    totalPages,
    chapterLabel: typeof book?.chapterLabel === 'string' ? book.chapterLabel.trim() : '',
    lastOpenedAt: typeof book?.lastOpenedAt === 'string' ? book.lastOpenedAt : '',
    isCompleted: Boolean(book?.isCompleted) || readPercentage >= 0.99,
  };
};

const getBookshelfBook = (productId) =>
  state.bookshelfItems.find((book) => String(book.id) === String(productId)) || null;

const getOfflineStateForBook = (productId) =>
  state.bookshelfOfflineStates[String(productId)] || {
    state: 'not-downloaded',
    label: '未下載',
    detail: '尚未建立離線快取',
    sizeLabel: '',
    modeLabel: '',
    hasReadableOffline: false,
    cleanupLabel: '',
  };

const resolvePrimaryReadLabel = (book) => {
  if (book.isCompleted) {
    return '重新閱讀';
  }

  return book.readPercentage > 0 ? '繼續閱讀' : '開始閱讀';
};

const resolveOfflineActionConfig = (offlineState) => {
  if (!offlineState || typeof offlineState !== 'object') {
    return { action: '', label: '' };
  }

  if (offlineState.state === 'partial') {
    return {
      action: 'retryOfflineDownload',
      label: '重試下載',
    };
  }

  if (offlineState.state === 'not-downloaded') {
    return {
      action: 'downloadOffline',
      label: '下載離線',
    };
  }

  if (offlineState.cleanupLabel) {
    return {
      action: 'cleanupOffline',
      label: offlineState.cleanupLabel,
    };
  }

  return { action: '', label: '' };
};

const resolveReadableStatusBadge = (book) => {
  if (book.isCompleted) {
    return '<span class="bookshelf-mini-badge is-complete">已完成</span>';
  }

  if (book.readPercentage > 0) {
    return '<span class="bookshelf-mini-badge is-reading">續讀中</span>';
  }

  return '<span class="bookshelf-mini-badge">尚未開始</span>';
};

const resolveBookshelfSearchSource = (book) =>
  [book.title, book.chapterLabel]
    .filter(Boolean)
    .join(' ')
    .toLowerCase();

const resolveBookshelfSortValue = (book) => {
  const timestamp = book.lastOpenedAt ? new Date(book.lastOpenedAt).getTime() : 0;

  return Number.isFinite(timestamp) ? timestamp : 0;
};

const buildBookshelfSummaryFallback = (books) => {
  const summary = defaultBookshelfSummary();
  summary.totalBooks = books.length;
  summary.inProgressCount = books.filter((book) => !book.isCompleted && book.readPercentage > 0).length;
  summary.completedCount = books.filter((book) => book.isCompleted).length;
  const lastOpenedBook = [...books].sort(
    (left, right) => resolveBookshelfSortValue(right) - resolveBookshelfSortValue(left),
  )[0];
  summary.lastOpenedBookId = lastOpenedBook?.id || null;

  return summary;
};

const computeBookshelfSections = () => {
  const summary =
    state.bookshelfSummary && typeof state.bookshelfSummary === 'object'
      ? state.bookshelfSummary
      : buildBookshelfSummaryFallback(state.bookshelfItems);
  const booksWithOffline = state.bookshelfItems.map((book) => ({
    ...book,
    offlineState: getOfflineStateForBook(book.id),
  }));
  const recentBooks = [...booksWithOffline]
    .filter((book) => !book.isCompleted && book.readPercentage > 0)
    .sort((left, right) => resolveBookshelfSortValue(right) - resolveBookshelfSortValue(left));
  const heroBook = recentBooks[0] || [...booksWithOffline].sort(
    (left, right) => resolveBookshelfSortValue(right) - resolveBookshelfSortValue(left),
  )[0] || booksWithOffline[0] || null;
  const recentStripBooks = recentBooks
    .filter((book) => book.id !== heroBook?.id)
    .slice(0, 6);

  const query = state.bookshelfQuery.trim().toLowerCase();
  let libraryBooks = [...booksWithOffline];

  if (query) {
    libraryBooks = libraryBooks.filter((book) => resolveBookshelfSearchSource(book).includes(query));
  }

  if (state.bookshelfScope === 'continue') {
    libraryBooks = libraryBooks.filter((book) => !book.isCompleted && book.readPercentage > 0);
  } else if (state.bookshelfScope === 'downloaded') {
    libraryBooks = libraryBooks.filter((book) => book.offlineState.hasReadableOffline);
  }

  if (state.bookshelfSort === 'progress') {
    libraryBooks.sort((left, right) => {
      if (right.readPercentage !== left.readPercentage) {
        return right.readPercentage - left.readPercentage;
      }

      return bookshelfTitleCollator.compare(left.title, right.title);
    });
  } else if (state.bookshelfSort === 'title') {
    libraryBooks.sort((left, right) => bookshelfTitleCollator.compare(left.title, right.title));
  } else {
    libraryBooks.sort((left, right) => {
      const recentComparison = resolveBookshelfSortValue(right) - resolveBookshelfSortValue(left);
      if (recentComparison !== 0) {
        return recentComparison;
      }

      return bookshelfTitleCollator.compare(left.title, right.title);
    });
  }

  const offlineBooks = booksWithOffline.filter((book) => book.offlineState.hasReadableOffline);
  const partialBooks = booksWithOffline.filter((book) => book.offlineState.state === 'partial');

  return {
    summary,
    heroBook,
    recentStripBooks,
    libraryBooks,
    offlineBooks,
    partialBooks,
  };
};

const renderBookshelfSummary = (sections) => {
  if (!elements.bookshelfSummary) {
    return;
  }

  const cards = [
    {
      label: '總書數',
      value: sections.summary.totalBooks,
      meta: `最近閱讀 ${sections.summary.lastOpenedBookId ? '已記錄' : '尚未開始'}`,
    },
    {
      label: '續讀中',
      value: sections.summary.inProgressCount,
      meta: '最近閱讀與進度會同步更新',
    },
    {
      label: '已完成',
      value: sections.summary.completedCount,
      meta: '可隨時重新打開閱讀',
    },
  ];

  elements.bookshelfSummary.innerHTML = cards
    .map(
      (card) => `
        <article class="bookshelf-summary-card">
          <div class="bookshelf-summary-label">${escapeHtml(card.label)}</div>
          <div class="bookshelf-summary-value">${escapeHtml(card.value)}</div>
          <div class="bookshelf-summary-meta">${escapeHtml(card.meta)}</div>
        </article>
      `,
    )
    .join('');
};

const renderBookshelfOfflineSummary = (sections) => {
  if (!elements.bookshelfOfflineSummary) {
    return;
  }

  const isOffline = state.isOffline || !navigator.onLine;
  elements.bookshelfOfflineSummary.hidden = false;
  elements.bookshelfOfflineSummary.innerHTML = `
    <div class="bookshelf-offline-summary-top">
      <div>
        <div class="bookshelf-offline-summary-title">離線摘要</div>
        <div class="bookshelf-offline-summary-description">${
          isOffline ? '目前離線，可直接閱讀已下載書籍' : '線上時可預先下載常讀電子書'
        }</div>
      </div>
      <span class="status-badge ${isOffline ? 'offline' : 'online'}">${isOffline ? '離線模式' : '可下載'}</span>
    </div>
    <div class="bookshelf-offline-metrics">
      <div class="bookshelf-offline-metric">
        <div class="bookshelf-offline-metric-label">已下載</div>
        <div class="bookshelf-offline-metric-value">${sections.offlineBooks.length}</div>
      </div>
      <div class="bookshelf-offline-metric">
        <div class="bookshelf-offline-metric-label">下載未完成</div>
        <div class="bookshelf-offline-metric-value">${sections.partialBooks.length}</div>
      </div>
      <div class="bookshelf-offline-metric">
        <div class="bookshelf-offline-metric-label">可離線閱讀</div>
        <div class="bookshelf-offline-metric-value">${sections.offlineBooks.length > 0 ? '可用' : '尚無'}</div>
      </div>
    </div>
  `;
};

const renderBookshelfHero = (sections) => {
  if (!elements.continueReading) {
    return;
  }

  const heroBook = sections.heroBook;
  if (!heroBook) {
    elements.continueReading.hidden = true;
    elements.continueReading.innerHTML = '';
    return;
  }

  const offlineAction = resolveOfflineActionConfig(heroBook.offlineState);
  const progressLabel = formatProgressLabel(heroBook.readPercentage);
  const pageLabel = `第 ${heroBook.currentPage} / ${heroBook.totalPages} 頁`;
  const chapterLabel = heroBook.chapterLabel || '尚未建立章節紀錄';
  const lastOpenedLabel = formatRelativeTimeLabel(heroBook.lastOpenedAt);

  elements.continueReading.hidden = false;
  elements.continueReading.innerHTML = `
    <div class="bookshelf-hero-cover-wrap" data-product-id="${escapeHtml(heroBook.id)}" data-bookshelf-action="open">
      <img class="bookshelf-hero-cover" src="${escapeHtml(heroBook.coverUrl)}" alt="${escapeHtml(heroBook.title)}" />
      <div class="offline-badge" ${heroBook.offlineState.hasReadableOffline ? '' : 'hidden'}>已下載</div>
    </div>
    <div class="bookshelf-hero-content" data-product-id="${escapeHtml(heroBook.id)}" data-bookshelf-action="open">
      <div class="bookshelf-hero-label">${heroBook.readPercentage > 0 && !heroBook.isCompleted ? '繼續閱讀' : '開始閱讀'}</div>
      <h2 class="bookshelf-hero-title">${escapeHtml(heroBook.title)}</h2>
      <div class="bookshelf-badge-row">
        ${resolveReadableStatusBadge(heroBook)}
        <span class="book-offline-state is-${escapeHtml(heroBook.offlineState.state)}">${escapeHtml(heroBook.offlineState.label)}</span>
      </div>
      <div class="bookshelf-hero-meta">
        <span>${escapeHtml(chapterLabel)}</span>
        <span>·</span>
        <span>${escapeHtml(pageLabel)}</span>
        <span>·</span>
        <span>${escapeHtml(lastOpenedLabel)}</span>
      </div>
      <p class="bookshelf-hero-description">${escapeHtml(
        heroBook.readPercentage > 0
          ? `目前進度 ${progressLabel}，可直接回到上次閱讀位置。`
          : '尚未開始閱讀，可直接開啟並建立離線快取。',
      )}</p>
      <div class="bookshelf-progress-track">
        <div class="bookshelf-progress-fill" style="width: ${escapeHtml(progressLabel)}"></div>
      </div>
      <div class="bookshelf-progress-caption">
        <span>閱讀進度 ${escapeHtml(progressLabel)}</span>
        <span>${escapeHtml(pageLabel)}</span>
      </div>
      <div class="bookshelf-hero-actions">
        <button class="book-primary-action" type="button" data-bookshelf-action="open" data-product-id="${escapeHtml(heroBook.id)}">
          ${escapeHtml(resolvePrimaryReadLabel(heroBook))}
        </button>
        ${
          offlineAction.action
            ? `<button class="${offlineAction.action === 'cleanupOffline' ? 'book-offline-action ghost' : 'book-download-action'}" type="button" data-bookshelf-action="${escapeHtml(offlineAction.action)}" data-product-id="${escapeHtml(heroBook.id)}">
                ${escapeHtml(offlineAction.label)}
              </button>`
            : ''
        }
      </div>
    </div>
  `;
};

const renderBookshelfRecent = (sections) => {
  if (!elements.bookshelfRecentSection || !elements.bookshelfRecentList) {
    return;
  }

  if (sections.recentStripBooks.length === 0) {
    elements.bookshelfRecentSection.hidden = true;
    elements.bookshelfRecentList.innerHTML = '';
    return;
  }

  elements.bookshelfRecentSection.hidden = false;
  elements.bookshelfRecentList.innerHTML = sections.recentStripBooks
    .map((book) => {
      const progressLabel = formatProgressLabel(book.readPercentage);

      return `
        <article class="book-card bookshelf-recent-card" data-product-id="${escapeHtml(book.id)}" data-bookshelf-action="open">
          <div class="book-cover-wrap">
            <img class="book-cover" src="${escapeHtml(book.coverUrl)}" alt="${escapeHtml(book.title)}" />
            <div class="offline-badge" ${book.offlineState.hasReadableOffline ? '' : 'hidden'}>已下載</div>
          </div>
          <div class="book-title-row">
            <div class="book-title">${escapeHtml(book.title)}</div>
          </div>
          <div class="bookshelf-badge-row">
            <span class="book-offline-state is-${escapeHtml(book.offlineState.state)}">${escapeHtml(book.offlineState.label)}</span>
          </div>
          <div class="book-progress">${escapeHtml(book.chapterLabel || '持續閱讀中')}</div>
          <div class="bookshelf-progress-track">
            <div class="bookshelf-progress-fill" style="width: ${escapeHtml(progressLabel)}"></div>
          </div>
          <div class="bookshelf-progress-caption">
            <span>${escapeHtml(progressLabel)}</span>
            <span>${escapeHtml(formatRelativeTimeLabel(book.lastOpenedAt))}</span>
          </div>
        </article>
      `;
    })
    .join('');
};

const renderBookshelfLibrary = (sections) => {
  if (!elements.bookshelfList || !elements.bookshelfEmpty) {
    return;
  }

  if (state.bookshelfItems.length === 0) {
    elements.bookshelfEmpty.textContent = '目前沒有可閱讀的電子書';
    elements.bookshelfEmpty.hidden = false;
    elements.bookshelfList.innerHTML = '';
    return;
  }

  if (sections.libraryBooks.length === 0) {
    elements.bookshelfEmpty.textContent = '找不到符合條件的書籍';
    elements.bookshelfEmpty.hidden = false;
    elements.bookshelfList.innerHTML = '';
    return;
  }

  elements.bookshelfEmpty.hidden = true;
  elements.bookshelfList.innerHTML = sections.libraryBooks
    .map((book) => {
      const progressLabel = formatProgressLabel(book.readPercentage);
      const offlineAction = resolveOfflineActionConfig(book.offlineState);
      const openDisabled = (state.isOffline || !navigator.onLine) && !book.offlineState.hasReadableOffline;

      return `
        <article class="book-card bookshelf-library-card ${openDisabled ? 'is-disabled' : ''}" data-product-id="${escapeHtml(book.id)}" data-bookshelf-action="open">
          <div class="book-cover-wrap">
            <img class="book-cover" src="${escapeHtml(book.coverUrl)}" alt="${escapeHtml(book.title)}" />
            <div class="offline-badge" ${book.offlineState.hasReadableOffline ? '' : 'hidden'}>已下載</div>
          </div>
          <div class="bookshelf-library-body">
            <div class="book-title-row">
              <div class="book-title">${escapeHtml(book.title)}</div>
            </div>
            <div class="bookshelf-badge-row">
              ${resolveReadableStatusBadge(book)}
              <span class="book-offline-state is-${escapeHtml(book.offlineState.state)}">${escapeHtml(book.offlineState.label)}</span>
            </div>
            <div class="bookshelf-library-meta">
              <div class="bookshelf-library-meta-row">
                <span>${escapeHtml(book.chapterLabel || '尚未建立章節紀錄')}</span>
                <span>·</span>
                <span>第 ${escapeHtml(book.currentPage)} / ${escapeHtml(book.totalPages)} 頁</span>
              </div>
              <div class="bookshelf-library-meta-row">
                <span>${escapeHtml(book.offlineState.modeLabel || '線上閱讀')}</span>
                <span>·</span>
                <span>${escapeHtml(book.offlineState.sizeLabel || '尚未下載')}</span>
              </div>
              <div class="book-offline-meta">${escapeHtml(book.offlineState.detail || '可直接開啟閱讀')}</div>
            </div>
            <div class="bookshelf-progress-track">
              <div class="bookshelf-progress-fill" style="width: ${escapeHtml(progressLabel)}"></div>
            </div>
            <div class="bookshelf-progress-caption">
              <span>閱讀進度 ${escapeHtml(progressLabel)}</span>
              <span>${escapeHtml(formatRelativeTimeLabel(book.lastOpenedAt))}</span>
            </div>
            <div class="book-library-actions">
              <button class="book-primary-action" type="button" data-bookshelf-action="open" data-product-id="${escapeHtml(book.id)}" ${openDisabled ? 'disabled' : ''}>
                ${escapeHtml(resolvePrimaryReadLabel(book))}
              </button>
              ${
                offlineAction.action
                  ? `<button class="${offlineAction.action === 'cleanupOffline' ? 'book-offline-action ghost' : 'book-download-action'}" type="button" data-bookshelf-action="${escapeHtml(offlineAction.action)}" data-product-id="${escapeHtml(book.id)}">
                      ${escapeHtml(offlineAction.label)}
                    </button>`
                  : ''
              }
            </div>
          </div>
        </article>
      `;
    })
    .join('');
};

const renderBookshelfPresentation = () => {
  updateBookshelfConnection();
  state.bookshelfSections = computeBookshelfSections();
  renderBookshelfSummary(state.bookshelfSections);
  renderBookshelfOfflineSummary(state.bookshelfSections);
  renderBookshelfHero(state.bookshelfSections);
  renderBookshelfRecent(state.bookshelfSections);
  renderBookshelfLibrary(state.bookshelfSections);
};

const rebuildBookshelfPresentation = async () => {
  const offlineEntries = await Promise.all(
    state.bookshelfItems.map(async (book) => [String(book.id), await resolveOfflineBookStatus(book.id)]),
  );
  state.bookshelfOfflineStates = Object.fromEntries(offlineEntries);
  renderBookshelfPresentation();
};

const renderBookshelf = async (payload) => {
  const normalizedPayload = normalizeBookshelfPayload(payload);
  setBookshelfNotice('');
  state.bookshelfItems = normalizedPayload.books.map((book) => normalizeBookshelfBook(book));
  state.bookshelfSummary =
    normalizedPayload.summary && typeof normalizedPayload.summary === 'object'
      ? {
          ...defaultBookshelfSummary(),
          ...normalizedPayload.summary,
        }
      : buildBookshelfSummaryFallback(state.bookshelfItems);

  await rebuildBookshelfPresentation();
};

const handleBookshelfOpenAction = async (book, offlineState) => {
  setBookshelfNotice('');
  if ((state.isOffline || !navigator.onLine) && !offlineState.hasReadableOffline) {
    setBookshelfNotice('無可用離線檔案，請先下載');
    return;
  }

  await openReader(book.id);
};

const handleBookshelfDownloadAction = async (book, offlineState, retry = false) => {
  if (state.isOffline || !navigator.onLine) {
    setBookshelfNotice('目前離線，無法開始下載');
    return;
  }

  const actionType =
    retry || offlineState.state === 'partial' ? 'retryOfflineDownload' : 'downloadOffline';
  setBookshelfNotice(actionType === 'downloadOffline' ? '準備離線下載…' : '準備重新下載…');
  await openReader(book.id, {
    type: actionType,
    source: 'bookshelfCard',
  });
};

const handleBookshelfCleanupAction = async (book) => {
  await removeOfflineArtifacts(book.id);
  setBookshelfNotice('已清除本書離線資料');
  await rebuildBookshelfPresentation();
  if (state.currentPayload?.productId === book.id) {
    await renderDiagnosticsPanel();
  }
};

const executeBookshelfAction = async (productId, action) => {
  const book = getBookshelfBook(productId);
  if (!book) {
    return;
  }

  const offlineState = getOfflineStateForBook(productId);

  if (action === 'open') {
    await handleBookshelfOpenAction(book, offlineState);
    return;
  }

  if (action === 'downloadOffline') {
    await handleBookshelfDownloadAction(book, offlineState, false);
    return;
  }

  if (action === 'retryOfflineDownload') {
    await handleBookshelfDownloadAction(book, offlineState, true);
    return;
  }

  if (action === 'cleanupOffline') {
    await handleBookshelfCleanupAction(book);
  }
};

const bindBookshelfCollectionInteraction = (container) => {
  container?.addEventListener('click', async (event) => {
    const actionNode = event.target?.closest?.('[data-bookshelf-action]');
    const productId =
      actionNode?.dataset?.productId ||
      event.target?.closest?.('[data-product-id]')?.dataset?.productId ||
      '';
    const action = actionNode?.dataset?.bookshelfAction || 'open';

    if (!productId) {
      return;
    }

    if (actionNode?.tagName === 'BUTTON') {
      event.stopPropagation();
    }

    await executeBookshelfAction(productId, action);
  });
};

const hasOfflinePackage = async (productId) => {
  if (!productId) return false;
  const offlineState = await resolveOfflineBookStatus(productId);
  return offlineState.hasReadableOffline;
};

const refreshOfflineBadges = async () => {
  await rebuildBookshelfPresentation();
};

const loadOfflineReaderPayload = async (productId) => {
  if (!(await hasOfflinePackage(productId))) {
    throw new Error('離線模式無可用離線檔案，請先下載');
  }

  let payload = loadCachedReader(productId);
  if (!payload) {
    const cachedBookshelf = loadCachedBookshelf();
    const fallbackBook = cachedBookshelf?.books?.find((book) => book.id === productId);
    if (fallbackBook) {
      payload = buildDefaultReaderPayload({
        productId,
        title: fallbackBook.title || '閱讀器',
      });
    }
  }

  return payload || buildDefaultReaderPayload({ productId });
};

const loadBookshelf = async () => {
  const data = await apiRequest('/api/v1/app/bookshelf');
  const payload = normalizeBookshelfPayload(data);
  await renderBookshelf(payload);
  saveCachedBookshelf(payload.books, payload.summary);
  return payload;
};

const handleReaderEmit = (event) => {
  const detail = event.detail?.[0];
  if (!detail || !state.currentPayload) return;
  const readingTimeSeconds = Number.isFinite(detail?.readingTimeSeconds)
    ? detail.readingTimeSeconds
    : (state.currentPayload.settings?.readingTimeSeconds ?? 0);
  const readingTimeUpdatedAt =
    detail?.readingTimeUpdatedAt ?? state.currentPayload.settings?.readingTimeUpdatedAt ?? null;

  const settingsData = {
    fontSize: detail.fontSize,
    lineHeight: detail.lineHeight,
    themeMode: detail.themeMode,
    scrollMode: detail.scrollMode ?? false,
    location: detail.location,
    totalPages: detail.totalPages,
    currentPage: detail.currentPage,
    currentPercentage: detail.currentPercentage,
    readPercentage: detail.readPercentage,
    currentLocationCfi: detail.currentLocationCfi || '',
    chapterHref: detail.chapterHref || '',
    chapterLabel: typeof detail.chapterLabel === 'string' ? detail.chapterLabel : '',
    scrollPercentage: detail.scrollPercentage ?? null,
    overallPercentage: detail.overallPercentage ?? null,
    readingTimeSeconds,
    readingTimeUpdatedAt,
    highlights: [],
  };

  if (detail.editHighlights) {
    settingsData.highlights = detail.highlights;
  } else if (state.currentPayload.settings?.highlights) {
    settingsData.highlights = state.currentPayload.settings.highlights;
  }

  const envelope = createReaderSyncEnvelope(detail, settingsData);
  if (!envelope) {
    return;
  }

  if (
    envelope.fingerprint === readerSyncState.lastFingerprint &&
    !detail.editHighlights &&
    !readerSyncState.pendingEnvelope
  ) {
    return;
  }

  state.currentPayload.settings = settingsData;
  saveCachedReader(envelope.productId, state.currentPayload);
  readerSyncState.pendingEnvelope = envelope;
  scheduleReaderSync({ immediate: Boolean(detail.editHighlights) });
};

const handleReaderAction = (event) => {
  const detail = event.detail?.[0] ?? event.detail;
  if (!detail || typeof detail !== 'object') {
    return;
  }

  if (detail.type === 'backToBookshelf') {
    setView('bookshelf');
  }
};

const buildEmbeddedReaderPayload = (payload) => {
  const watermarkProtection =
    payload?.watermarkProtection && typeof payload.watermarkProtection === 'object'
      ? { ...payload.watermarkProtection, enabled: false }
      : payload?.watermarkProtection;

  return {
    ...payload,
    watermarkProtection,
  };
};

const mountReader = (payload) => {
  if (!elements.readerHost) return;
  elements.readerHost.innerHTML = '';
  const embeddedPayload = buildEmbeddedReaderPayload(payload);
  const reader = document.createElement('epub-reader');
  reader.setAttribute('epub-reader-prop', JSON.stringify(embeddedPayload));
  reader.addEventListener('epub-reader-emit', handleReaderEmit);
  reader.addEventListener('epub-reader-action', handleReaderAction);
  reader.addEventListener('epub-reader-ui', (event) => {
    const detail = event.detail?.[0] ?? event.detail;
    if (detail && typeof detail.visible === 'boolean') {
      if (state.currentView === 'reader') {
        return;
      }

      setReaderUiVisible(detail.visible);
    }
  });
  elements.readerHost.appendChild(reader);
  state.currentReader = reader;
};

const openReader = async (productId, appShellAction = null) => {
  setReaderError('');
  updateSyncStatus('');
  setBookshelfNotice('');

  try {
    let payload = null;
    let shouldCache = false;

    if (state.isOffline || !navigator.onLine) {
      payload = await loadOfflineReaderPayload(productId);
    } else {
      try {
        const data = await apiRequest(`/api/v1/app/reader/${productId}`);
        payload = data.reader;
        if (!payload) {
          throw new Error('無法取得閱讀器資料');
        }
        shouldCache = true;
      } catch (error) {
        const reachable = await probeConnection();
        if (!reachable) {
          payload = await loadOfflineReaderPayload(productId);
          const userLabel = state.user?.name || state.user?.email || '已登入';
          updateAppStatus(`${userLabel}（離線）`);
          setOfflineBanner(true);
        } else {
          setBookshelfNotice(error.message || '讀取失敗');
          setView('bookshelf');
          return;
        }
      }
    }

    payload.authKey = state.token;
    payload.apiBaseUrl = state.apiBaseUrl;
    payload.forcePackage = Boolean(payload.forcePackage) || shouldUseForcePackage(payload);
    payload.appShellAction =
      appShellAction && typeof appShellAction === 'object' ? { ...appShellAction } : null;
    state.captureProtection = normalizeCaptureProtectionConfig(payload);
    state.watermarkProtection = normalizeWatermarkProtectionConfig(payload);
    state.currentPayload = payload;
    if (shouldCache) {
      saveCachedReader(productId, {
        ...payload,
        appShellAction: null,
      });
    }
    if (elements.readerTitle) elements.readerTitle.textContent = payload.title || '閱讀器';
    if (elements.readerSubtitle) {
      elements.readerSubtitle.textContent = `書號 ${payload.productId}`;
    }
    setView('reader');
    setReaderUiVisible(false);
    mountReader(payload);
    await syncReaderShieldForView('reader');
    await flushSyncQueue();
    if (diagnosticsState.visible) {
      await renderDiagnosticsPanel();
    }
  } catch (error) {
    setBookshelfNotice(error.message || '讀取失敗');
    setView('bookshelf');
  }
};

const handleLogin = async (event) => {
  event.preventDefault();
  setLoginError('');

  const apiBase = normalizeBaseUrl(state.apiBaseUrl || getDefaultApiBaseUrl());
  const email = elements.email?.value.trim() || '';
  const password = elements.password?.value || '';

  if (!email || !password) {
    setLoginError('請填寫 Email、Password');
    return;
  }

  if (!navigator.onLine) {
    setLoginError('目前離線，無法登入');
    return;
  }

  try {
    if (!apiBase) {
      setLoginError('API Base URL 尚未設定');
      return;
    }
    setApiBaseUrl(apiBase);
    const data = await apiRequest('/api/v1/app/login', {
      method: 'POST',
      body: { email, password },
    });
    setToken(data.token);
    setUser(data.user || null);
    updateAppStatus(state.user ? `${state.user.name || state.user.email} 已登入` : '已登入');
    await loadBookshelf();
    setView('bookshelf');
  } catch (error) {
    setLoginError(error.message || '登入失敗');
  }
};

const handleLogout = async () => {
  try {
    await apiRequest('/api/v1/app/logout', { method: 'POST' });
  } catch (error) {
    // ignore
  } finally {
    state.captureProtection = { ...defaultCaptureProtection };
    state.watermarkProtection = { ...defaultWatermarkProtection };
    state.currentPayload = null;
    setToken('');
    setUser(null);
    updateAppStatus('尚未登入');
    setView('login');
  }
};

const init = async () => {
  state.captureProtection = { ...defaultCaptureProtection };
  state.watermarkProtection = { ...defaultWatermarkProtection };
  await bindReaderShieldListeners();
  bindDiagnosticsPanel();

  const storedApiBase = getDefaultApiBaseUrl();
  const storedToken = localStorage.getItem(storageKeys.token) || '';
  const storedUser = loadCachedUser();

  if (elements.apiBase) {
    elements.apiBase.value = storedApiBase;
    elements.apiBase.readOnly = true;
  }
  if (elements.bookshelfSearch) {
    elements.bookshelfSearch.value = state.bookshelfQuery;
  }
  if (elements.bookshelfScope) {
    elements.bookshelfScope.value = state.bookshelfScope;
  }
  if (elements.bookshelfSort) {
    elements.bookshelfSort.value = state.bookshelfSort;
  }
  setApiBaseUrl(storedApiBase);
  setToken(storedToken);
  setUser(storedUser);

  if (storedToken && storedApiBase) {
    const userLabel = state.user?.name || state.user?.email || '已登入';
    const cachedBookshelf = loadCachedBookshelf();
    if (!navigator.onLine) {
      if (cachedBookshelf?.books?.length) {
        await renderBookshelf(cachedBookshelf);
        setView('bookshelf');
        updateAppStatus(`${userLabel}（離線）`);
        setOfflineBanner(true);
      } else {
        updateAppStatus(`${userLabel}（離線）`);
        setView('login');
        setLoginError('目前離線，請連線後重新整理');
      }
      return;
    }

    try {
      if (cachedBookshelf?.books?.length) {
        await renderBookshelf(cachedBookshelf);
        setView('bookshelf');
        updateAppStatus(`${userLabel}（同步中）`);
      } else {
        updateAppStatus('載入書櫃中...');
      }
      await loadBookshelf();
      setView('bookshelf');
      updateAppStatus(userLabel);
      setOfflineBanner(false);
    } catch (error) {
      const cachedBookshelf = loadCachedBookshelf();
      if (cachedBookshelf?.books?.length) {
        await renderBookshelf(cachedBookshelf);
        setView('bookshelf');
        updateAppStatus(`${userLabel}（離線）`);
        setOfflineBanner(true);
      } else {
        setToken('');
        setUser(null);
        updateAppStatus('尚未登入');
        setView('login');
      }
    }
  } else {
    updateAppStatus('尚未登入');
    setView('login');
    setOfflineBanner(false);
  }
};

elements.loginForm?.addEventListener('submit', handleLogin);
elements.logoutButton?.addEventListener('click', handleLogout);
elements.bookshelfRefreshButton?.addEventListener('click', async () => {
  await refreshBookshelf();
});
elements.bookshelfSearch?.addEventListener('input', (event) => {
  state.bookshelfQuery = String(event.target?.value || '');
  renderBookshelfPresentation();
});
elements.bookshelfScope?.addEventListener('change', (event) => {
  state.bookshelfScope = String(event.target?.value || 'all');
  renderBookshelfPresentation();
});
elements.bookshelfSort?.addEventListener('change', (event) => {
  state.bookshelfSort = String(event.target?.value || 'recent');
  renderBookshelfPresentation();
});
bindBookshelfCollectionInteraction(elements.continueReading);
bindBookshelfCollectionInteraction(elements.bookshelfRecentList);
bindBookshelfCollectionInteraction(elements.bookshelfList);
window.addEventListener('online', async () => {
  updateSyncStatus('同步中');
  await flushSyncQueue();
  if (state.token && state.apiBaseUrl) {
    try {
      await loadBookshelf();
      const userLabel = state.user?.name || state.user?.email || '已登入';
      updateAppStatus(userLabel);
      setOfflineBanner(false);
      updateBookshelfConnection();
    } catch (error) {
      updateAppStatus('連線中，書櫃載入失敗');
    }
  }
});
window.addEventListener('offline', () => {
  updateSyncStatus('離線');
  const userLabel = state.user?.name || state.user?.email || '已登入';
  updateAppStatus(`${userLabel}（離線）`);
  setOfflineBanner(true);
  updateBookshelfConnection();
});

let pullActive = false;
let pullStartY = 0;
let pullTriggered = false;
const pullThreshold = 60;

window.addEventListener(
  'touchstart',
  (event) => {
    if (elements.bookshelfView?.hidden) return;
    if (window.scrollY > 0) return;
    const touch = event.touches?.[0];
    if (!touch) return;
    pullActive = true;
    pullTriggered = false;
    pullStartY = touch.clientY;
    setBookshelfRefresh('下拉更新');
  },
  { passive: true },
);

window.addEventListener(
  'touchmove',
  (event) => {
    if (!pullActive) return;
    const touch = event.touches?.[0];
    if (!touch) return;
    const delta = touch.clientY - pullStartY;
    if (delta > pullThreshold) {
      pullTriggered = true;
      setBookshelfRefresh('放開更新');
    } else if (delta > 10) {
      pullTriggered = false;
      setBookshelfRefresh('下拉更新');
    }
  },
  { passive: true },
);

window.addEventListener(
  'touchend',
  async () => {
    if (!pullActive) return;
    const shouldRefresh = pullTriggered;
    pullActive = false;
    pullTriggered = false;
    pullStartY = 0;
    if (shouldRefresh) {
      await refreshBookshelf();
    } else {
      setBookshelfRefresh('');
    }
  },
  { passive: true },
);

init();
