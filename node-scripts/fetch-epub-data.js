import fs from 'node:fs';
import path from 'node:path';

(async () => {
  const cwd = process.cwd();

  const baseConfigDir =
    process.env.XDG_CONFIG_HOME ??
    (process.env.PUPPETEER_CONFIG_DIR
      ? path.dirname(process.env.PUPPETEER_CONFIG_DIR)
      : path.join(cwd, 'storage', 'app'));

  const configDir = process.env.PUPPETEER_CONFIG_DIR ?? path.join(baseConfigDir, 'puppeteer');
  const cacheDir =
    process.env.PUPPETEER_CACHE_DIR ?? path.join(cwd, 'storage', 'app', 'puppeteer-cache');
  const tmpDir = process.env.PUPPETEER_TMP_DIR ?? path.join(cwd, 'storage', 'app', 'puppeteer-tmp');

  const ensureDir = (dir) => {
    if (!dir) return;
    try {
      fs.mkdirSync(dir, { recursive: true });
    } catch (e) {
      console.error(`[ensureDir] Failed to create directory: ${dir}`, e?.message || e);
      throw e;
    }
  };

  // 基本環境變數
  if (!process.env.XDG_CONFIG_HOME) process.env.XDG_CONFIG_HOME = baseConfigDir;
  if (!process.env.XDG_CACHE_HOME) process.env.XDG_CACHE_HOME = path.join(baseConfigDir, '.cache');
  if (!process.env.PUPPETEER_CONFIG_DIR) process.env.PUPPETEER_CONFIG_DIR = configDir;
  if (!process.env.PUPPETEER_CACHE_DIR) process.env.PUPPETEER_CACHE_DIR = cacheDir;
  if (!process.env.PUPPETEER_TMP_DIR) process.env.PUPPETEER_TMP_DIR = tmpDir;

  // 關鍵：強制 HOME，避免 Chrome 去碰 /var/www/.local
  process.env.HOME = baseConfigDir;

  [baseConfigDir, configDir, cacheDir, tmpDir].forEach(ensureDir);

  // Chrome 常用子目錄
  const chromeSubDirs = [
    '.config',
    '.cache',
    '.local',
    '.local/share',
    '.local/share/applications',
    '.pki',
  ].map((subDir) => path.join(baseConfigDir, subDir));
  chromeSubDirs.forEach(ensureDir);

  const { default: puppeteer } = await import('puppeteer');

  const targetUrl = process.argv[2];
  let browser = null;
  let profileDir = null;

  // 統一輸出 schema：PHP 端只要吃這三個
  const output = (payload) => {
    const safe = {
      totalPages: payload?.totalPages ?? null,
      location: payload?.location ?? null,
      error: payload?.error ?? '',
      _debug: payload?._debug ?? undefined,
    };
    console.log(JSON.stringify(safe));
  };

  const fail = (message, extra = {}, exitCode = 1) => {
    output({
      totalPages: null,
      location: null,
      error: message || 'Unknown error',
      _debug: extra,
    });
    process.exitCode = exitCode;
  };

  if (!targetUrl) {
    fail('Missing target URL.');
    return;
  }

  const timeoutMs = Number(process.env.PUPPETEER_TIMEOUT_MS || 120000);
  const protocolTimeoutMs = Number(process.env.PUPPETEER_PROTOCOL_TIMEOUT_MS || 240000);

  // 等 window.resultData 的輪詢參數
  const pollStepTimeoutMs = Number(process.env.PUPPETEER_POLL_STEP_TIMEOUT_MS || 4000);
  const pollIntervalMs = Number(process.env.PUPPETEER_POLL_INTERVAL_MS || 500);
  const pollMaxMs = Number(process.env.PUPPETEER_POLL_MAX_MS || timeoutMs);

  // epubjs locations 生成粒度（數值越小頁數越多；你可依需求調）
  const locationsBreak = Number(process.env.EPUB_LOCATIONS_BREAK || 1024);

  // 正常瀏覽器 UA（避免一些 WAF/規則擋 headless UA）
  const userAgent =
    process.env.PUPPETEER_USER_AGENT ||
    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

  const logs = {
    console: [],
    pageErrors: [],
    failedRequests: [],
    requestFinished: [],
  };

  const recordConsole = (page) => {
    page.on('console', (message) => {
      try {
        logs.console.push({ type: message.type(), text: message.text() });
      } catch {}
    });
    page.on('pageerror', (error) => {
      logs.pageErrors.push({ message: error?.message || 'Unknown page error' });
    });
    page.on('requestfailed', (request) => {
      logs.failedRequests.push({
        url: request.url(),
        errorText: request.failure()?.errorText || 'unknown',
      });
    });
    page.on('requestfinished', (request) => {
      const url = request.url();
      if (
        url.includes('/ebook/internal/location/') ||
        url.endsWith('.epub') ||
        url.includes('epub')
      ) {
        logs.requestFinished.push({ url });
      }
    });
  };

  const tryPollWindowResultData = async (page) => {
    // 避免一次 evaluate 卡死：分段輪詢 + 短 timeout
    const startedAt = Date.now();

    await page.evaluate(() => {
      window.__getResultDataSafe = () => {
        try {
          return window.resultData;
        } catch (e) {
          return { __error: e?.message || 'evaluate error' };
        }
      };
    });

    while (Date.now() - startedAt < pollMaxMs) {
      try {
        const r = await Promise.race([
          page.evaluate(() => window.__getResultDataSafe && window.__getResultDataSafe()),
          new Promise((_, reject) =>
            setTimeout(() => reject(new Error('poll step timeout')), pollStepTimeoutMs),
          ),
        ]);

        if (r !== undefined) return r;
      } catch {
        // ignore
      }
      await new Promise((r) => setTimeout(r, pollIntervalMs));
    }
    return undefined;
  };

  const getInertiaDataPage = async (page) => {
    try {
      await page.waitForSelector('#app', { timeout: Math.min(15000, timeoutMs) });
      const dataPage = await page.$eval('#app', (el) => el.getAttribute('data-page'));
      if (!dataPage) return null;
      return JSON.parse(dataPage);
    } catch {
      return null;
    }
  };

  const resolveLocalScriptPath = (candidates) => {
    for (const p of candidates) {
      try {
        if (fs.existsSync(p)) return p;
      } catch {}
    }
    return null;
  };

  const computeByLocalEpubjs = async ({ epubUrl, debug }) => {
    // 用 about:blank 自己跑 epubjs（不靠 unlocking.today 的 build assets）
    // 使用全新的頁面避免之前頁面狀態的影響
    let computePage = null;
    try {
      computePage = await browser.newPage();
    } catch (pageError) {
      throw new Error(`Failed to create new page: ${pageError?.message || 'Unknown error'}`);
    }

    recordConsole(computePage);

    await computePage.setUserAgent(userAgent);
    await computePage.setViewport({ width: 1280, height: 720 });

    // 降噪：不需要圖片/字型/追蹤可擋掉，讓 epub fetch 更專心
    await computePage.setRequestInterception(true);
    computePage.on('request', (req) => {
      const url = req.url();
      const type = req.resourceType();

      // 放行 document/script/xhr/fetch/stylesheet（epub 會走 fetch/xhr）
      // 擋 image/font/media/analytics
      if (type === 'image' || type === 'font' || type === 'media') return req.abort();
      if (
        url.includes('google-analytics') ||
        url.includes('analytics.google') ||
        url.includes('/g/collect')
      )
        return req.abort();

      req.continue();
    });

    await computePage.goto('about:blank', { waitUntil: 'load', timeout: timeoutMs });

    // 嘗試從專案 node_modules 找 jszip / epubjs 的 dist 檔
    const jszipPath = resolveLocalScriptPath([
      path.join(cwd, 'node_modules', 'jszip', 'dist', 'jszip.min.js'),
      path.join(cwd, 'node_modules', 'jszip', 'dist', 'jszip.js'),
    ]);

    const epubjsPath = resolveLocalScriptPath([
      path.join(cwd, 'node_modules', 'epubjs', 'dist', 'epub.min.js'),
      path.join(cwd, 'node_modules', 'epubjs', 'dist', 'epub.js'),
      path.join(cwd, 'node_modules', 'epubjs', 'dist', 'epub.min.cjs'),
    ]);

    if (!jszipPath || !epubjsPath) {
      throw new Error(
        `Missing local scripts. jszipPath=${jszipPath || 'null'} epubjsPath=${epubjsPath || 'null'}`,
      );
    }

    await computePage.addScriptTag({ path: jszipPath });
    await computePage.addScriptTag({ path: epubjsPath });

    // 在頁面內用 epubjs 計算 locations
    // 使用 exposeFunction 來避免長時間 evaluate 造成 Promise 被回收
    await computePage.exposeFunction('reportProgress', (message) => {
      // 可以在這裡記錄進度，但不輸出到 stdout（避免污染 JSON 輸出）
      if (process.env.PUPPETEER_DEBUG_LOGS === '1') {
        console.error('[Progress]', message);
      }
    });

    // 將計算邏輯拆分，避免單一 evaluate 執行過久
    await computePage.evaluate(
      ({ epubUrl, locationsBreak }) => {
        window.__epubComputeState = {
          epubUrl,
          locationsBreak,
          book: null,
          error: null,
          totalPages: null,
          location: null,
          status: 'initializing',
        };

        (async () => {
          try {
            window.reportProgress('Checking ePub availability');
            if (typeof window.ePub !== 'function') {
              window.__epubComputeState.error = 'window.ePub is not available after injecting epubjs.';
              window.__epubComputeState.status = 'error';
              return;
            }

            window.reportProgress('Creating book instance');
            const book = window.ePub(epubUrl);
            window.__epubComputeState.book = book;
            window.__epubComputeState.status = 'loading';

            // 等 ready
            if (book && book.ready && typeof book.ready.then === 'function') {
              await book.ready;
            } else {
              await new Promise((r) => setTimeout(r, 300));
            }

            window.reportProgress('Generating locations');
            if (!book.locations || typeof book.locations.generate !== 'function') {
              window.__epubComputeState.error = 'book.locations.generate is not available.';
              window.__epubComputeState.status = 'error';
              return;
            }

            window.__epubComputeState.status = 'generating';
            await book.locations.generate(locationsBreak);

            const totalPages =
              typeof book.locations.length === 'function' ? book.locations.length() : null;

            if (!totalPages || totalPages <= 0) {
              window.__epubComputeState.error = `Invalid totalPages=${totalPages}`;
              window.__epubComputeState.status = 'error';
              return;
            }

            const lastIndex = totalPages - 1;
            const location =
              typeof book.locations.cfiFromLocation === 'function'
                ? book.locations.cfiFromLocation(lastIndex)
                : null;

            if (!location || typeof location !== 'string') {
              window.__epubComputeState.error = 'Failed to generate location CFI.';
              window.__epubComputeState.status = 'error';
              return;
            }

            window.__epubComputeState.totalPages = totalPages;
            window.__epubComputeState.location = location;
            window.__epubComputeState.status = 'completed';
            window.reportProgress('Computation completed');
          } catch (e) {
            window.__epubComputeState.error = e?.message || 'Unknown compute error';
            window.__epubComputeState.status = 'error';
          }
        })();
      },
      { epubUrl, locationsBreak },
    );

    // 輪詢等待計算完成
    const maxWaitMs = pollMaxMs;
    const checkIntervalMs = 2000;
    const startTime = Date.now();

    let result = null;
    while (Date.now() - startTime < maxWaitMs) {
      await new Promise((r) => setTimeout(r, checkIntervalMs));

      try {
        const state = await computePage.evaluate(() => {
          if (window.__epubComputeState) {
            return {
              status: window.__epubComputeState.status,
              error: window.__epubComputeState.error,
              totalPages: window.__epubComputeState.totalPages,
              location: window.__epubComputeState.location,
            };
          }
          return null;
        });

        if (!state) {
          continue;
        }

        if (state.status === 'completed') {
          result = {
            totalPages: state.totalPages,
            location: state.location,
            error: '',
          };
          break;
        }

        if (state.status === 'error') {
          result = {
            totalPages: null,
            location: null,
            error: state.error || 'Unknown error',
          };
          break;
        }
      } catch (evalError) {
        // Frame detached 或其他 evaluate 錯誤
        result = {
          totalPages: null,
          location: null,
          error: `Evaluate error: ${evalError?.message || 'Unknown'}`,
        };
        break;
      }
    }

    if (!result) {
      result = {
        totalPages: null,
        location: null,
        error: 'Timeout waiting for epub computation',
      };
    }

    try {
      await computePage.close();
    } catch (closeError) {
      // Ignore close errors
    }

    if (!result || typeof result !== 'object') {
      throw new Error('computeByLocalEpubjs got empty result');
    }
    if (result.error) {
      throw new Error(result.error);
    }
    return {
      totalPages: result.totalPages ?? null,
      location: result.location ?? null,
      _debug: debug,
    };
  };

  try {
    const envPath = process.env.PUPPETEER_EXECUTABLE_PATH;

    const executableCandidates = [];
    if (envPath && envPath.length > 0) executableCandidates.push(envPath);
    executableCandidates.push('/usr/bin/google-chrome');
    ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser']
      .filter((p) => !executableCandidates.includes(p))
      .forEach((p) => executableCandidates.push(p));

    const disableWebSecurity = ['1', 'true', 'yes', 'on'].includes(
      (process.env.PUPPETEER_DISABLE_WEB_SECURITY || '').toLowerCase(),
    );

    // 為每個進程建立獨立的 profile 目錄，避免並行執行時的 SingletonLock 衝突
    const profileId = `profile-${Date.now()}-${Math.random().toString(36).substring(2, 9)}`;
    profileDir = path.join(tmpDir, profileId);
    const crashDir = path.join(tmpDir, 'crashes');
    ensureDir(profileDir);
    ensureDir(crashDir);

    const disabledFeatures = ['VizDisplayCompositor', 'ChromeCrashpadLinux'];

    const args = [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-dev-shm-usage',
      '--disable-gpu',
      '--disable-software-rasterizer',
      `--user-data-dir=${profileDir}`,
      `--crash-dumps-dir=${crashDir}`,
      '--disable-crash-reporter',
      '--disable-breakpad',
      '--no-crash-upload',
      '--disable-background-timer-throttling',
      '--disable-backgrounding-occluded-windows',
      '--disable-renderer-backgrounding',
      // 反自動化痕跡（有些站會用這判斷）
      '--disable-blink-features=AutomationControlled',
    ];

    if (disableWebSecurity) {
      disabledFeatures.push('IsolateOrigins', 'site-per-process');
      args.push('--disable-web-security');
    }
    args.push(`--disable-features=${disabledFeatures.join(',')}`);

    let launchError = null;
    const launchAttempts = [];

    for (const candidate of executableCandidates) {
      try {
        browser = await puppeteer.launch({
          headless: true,
          ignoreHTTPSErrors: true,
          executablePath: candidate,
          args,
          protocolTimeout: protocolTimeoutMs,
        });
        launchError = null;
        break;
      } catch (error) {
        launchAttempts.push({ path: candidate, error: error?.message || 'Unknown error' });
        launchError = error;
      }
    }

    if (!browser && launchError) {
      fail('All Chrome launch attempts failed', {
        attempts: launchAttempts,
        finalError: launchError?.message,
      });
      return;
    }

    const page = await browser.newPage();
    recordConsole(page);

    await page.setUserAgent(userAgent);
    await page.setViewport({ width: 1280, height: 720 });
    page.setDefaultTimeout(timeoutMs);

    await page.goto(targetUrl, { waitUntil: 'domcontentloaded', timeout: timeoutMs });

    // 先抓 inertia（就算 assets 403，這個通常會有）
    const inertia = await getInertiaDataPage(page);

    // 1) 優先走「網站正常跑起來」的路：等 window.resultData
    const windowResultData = await tryPollWindowResultData(page);

    if (windowResultData !== undefined) {
      let dataObj = windowResultData;

      if (typeof dataObj === 'string') {
        try {
          dataObj = JSON.parse(dataObj);
        } catch {}
      }

      if (dataObj && typeof dataObj === 'object' && dataObj.__error) {
        fail(`page evaluate error: ${dataObj.__error}`, { inertia, logs });
        return;
      }

      output({
        totalPages: dataObj?.totalPages ?? null,
        location: dataObj?.location ?? null,
        error: typeof dataObj?.error === 'string' ? dataObj.error : '',
        _debug: {
          mode: 'window.resultData',
          inertia,
          logs: process.env.PUPPETEER_DEBUG_LOGS === '1' ? logs : undefined,
        },
      });
      return;
    }

    // 2) 如果 assets 403 造成 window.resultData 永遠不會出現 → fallback：自己算
    const epubUrl =
      inertia?.props?.epubUrl ||
      inertia?.props?.pageProps?.epubUrl || // 有些 Inertia 結構不同
      inertia?.props?.props?.epubUrl ||
      inertia?.props?.epub_url ||
      null;

    if (!epubUrl) {
      fail(
        'window.resultData not available (timeout) AND cannot find epubUrl in inertia data-page.',
        {
          targetUrl,
          timeoutMs,
          protocolTimeoutMs,
          inertia,
          logs,
        },
      );
      return;
    }

    // 用本機 epubjs 算 totalPages/location（不靠 unlocking.today 的 build assets）
    const computed = await computeByLocalEpubjs({
      epubUrl,
      debug: {
        mode: 'fallback-local-epubjs',
        targetUrl,
        epubUrl,
        locationsBreak,
        timeoutMs,
        protocolTimeoutMs,
        inertia,
        logs: process.env.PUPPETEER_DEBUG_LOGS === '1' ? logs : undefined,
      },
    });

    output({
      totalPages: computed.totalPages,
      location: computed.location,
      error: '',
      _debug: computed._debug,
    });
  } catch (error) {
    fail(error?.message || 'Unknown error', { stack: error?.stack || null, logs });
  } finally {
    if (browser) {
      try {
        await browser.close();
      } catch {}
    }

    // 清理獨立的 profile 目錄以節省磁碟空間
    try {
      const profileId = path.basename(profileDir || '');
      if (profileId && profileId.startsWith('profile-') && profileDir && fs.existsSync(profileDir)) {
        fs.rmSync(profileDir, { recursive: true, force: true });
      }
    } catch (cleanupError) {
      // 靜默失敗 - 清理失敗不應影響主要輸出
    }
  }
})();
