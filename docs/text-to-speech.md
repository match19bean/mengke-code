# 文字轉語音（Text-to-Speech）

本文件說明本專案 `text-to-speech` 套件的設定與使用方式（Google / Azure）。

**目標**
- 以 `TextToSpeechServiceInterface` 進行同步或非同步語音合成
- 支援快取與重用音檔（hash reuse）
- 透過 Queue 避免同步卡住
- 提供日/月彙總與告警

## 功能清單（已完成）
- Google / Azure driver（Azure 已實作、Google parity 持續補齊）
- Queue job + cache lock
- Hash 快取重用 + cache_hit 統計
- 失敗重試統計（retry_count / last_error_code）
- 日/月彙總（daily/monthly metrics）
- 命令列工具：`tts:synthesize` / `tts:retry` / `tts:cleanup` / `tts:stats`
- 允許/禁止 SSML 以及白名單（voice / language / audio_format / SSML tags）

## 快速開始
1. 設定 `.env`（見下方範例）
2. 執行 migration
3. 啟動 queue worker
4. 呼叫 `tts:synthesize` 指令或在程式內注入服務

## 環境變數（通用）
```
TTS_DRIVER=google
TTS_STORAGE_DISK=local
TTS_STORAGE_DIRECTORY=tts
TTS_STORAGE_VISIBILITY=
TTS_TEMPORARY_URL_TTL_MINUTES=15

TTS_QUEUE_CONNECTION=
TTS_QUEUE_NAME=tts
TTS_QUEUE_LOCK_TTL_SECONDS=600
TTS_QUEUE_RETRY_TIMES=3
TTS_QUEUE_RETRY_BACKOFF_SECONDS=30,120,300

TTS_MAX_CHARACTERS=
```

## Google TTS
```
GOOGLE_TTS_CREDENTIALS=/var/www/html/storage/app/google-tts.json
GOOGLE_TTS_LANGUAGE_CODE=cmn-TW
GOOGLE_TTS_VOICE=cmn-TW-Wavenet-A
GOOGLE_TTS_SPEAKING_RATE=1.0
GOOGLE_TTS_PITCH=0.0
GOOGLE_TTS_AUDIO_FORMAT=mp3
GOOGLE_TTS_SAMPLE_RATE_HERTZ=
GOOGLE_TTS_EFFECTS_PROFILE_ID=
GOOGLE_TTS_COST_PER_MILLION_MICROS=
GOOGLE_TTS_PRICING_CURRENCY=USD

# 白名單（可選）
GOOGLE_TTS_ALLOWED_VOICES=
GOOGLE_TTS_ALLOWED_LANGUAGES=
GOOGLE_TTS_ALLOWED_AUDIO_FORMATS=
```

## Azure TTS
```
AZURE_TTS_KEY=
AZURE_TTS_REGION=
AZURE_TTS_ENDPOINT=
AZURE_TTS_USER_AGENT=text-to-speech
AZURE_TTS_OUTPUT_FORMAT=
AZURE_TTS_LANGUAGE_CODE=zh-TW
AZURE_TTS_VOICE=zh-TW-HsiaoChenNeural
AZURE_TTS_SPEAKING_RATE=1.0
AZURE_TTS_PITCH=0.0
AZURE_TTS_AUDIO_FORMAT=mp3

# 白名單（可選）
AZURE_TTS_ALLOWED_VOICES=
AZURE_TTS_ALLOWED_LANGUAGES=
AZURE_TTS_ALLOWED_AUDIO_FORMATS=

# HTTP 設定
AZURE_TTS_TIMEOUT_SECONDS=10
AZURE_TTS_CONNECT_TIMEOUT_SECONDS=5
AZURE_TTS_RETRY_TIMES=2
AZURE_TTS_RETRY_SLEEP_MS=200
AZURE_TTS_RETRY_ON_STATUSES=429,500,502,503,504
```

## 安全與 SSML
```
TTS_ALLOW_SSML=false
TTS_SSML_ALLOWED_TAGS=speak,voice,prosody,break,emphasis,sub,lang
TTS_SSML_DISALLOWED_TAGS=audio,lexicon,mark,metadata,desc
```

## 指令使用
```
# 合成
./vendor/bin/sail artisan tts:synthesize "測試文字" --driver=azure --voice=zh-TW-HsiaoChenNeural --language=zh-TW
./vendor/bin/sail artisan tts:synthesize "測試文字" --driver=azure --voice=zh-TW-HsiaoChenNeural --language=zh-TW --sync
./vendor/bin/sail artisan tts:synthesize "<speak>測試</speak>" --ssml --driver=azure --voice=zh-TW-HsiaoChenNeural --language=zh-TW

# 重試失敗
./vendor/bin/sail artisan tts:retry --limit=50
./vendor/bin/sail artisan tts:retry --id=123

# 清理舊檔
./vendor/bin/sail artisan tts:cleanup --days=30 --dry-run

# 指標彙總
./vendor/bin/sail artisan tts:aggregate-daily --date=2026-02-04
./vendor/bin/sail artisan tts:aggregate-monthly --month=2026-02

# 快速摘要
./vendor/bin/sail artisan tts:stats
./vendor/bin/sail artisan tts:stats --date=2026-02-04
./vendor/bin/sail artisan tts:stats --month=2026-02
```

## 排程（建議）
- Daily: `tts:aggregate-daily`（預設 01:15）
- Monthly: `tts:aggregate-monthly`（每月 1 日 01:30）
- Cleanup: `tts:cleanup`（預設 02:40）

對應設定：
```
TTS_DAILY_METRICS_TIME=01:15
TTS_DAILY_METRICS_TIMEZONE=
TTS_MONTHLY_METRICS_TIME=01:30
TTS_MONTHLY_METRICS_TIMEZONE=
TTS_CLEANUP_TIME=02:40
```

## 告警（可選）
```
TTS_ALERT_CHANNEL=slack
TTS_ALERT_MONTHLY_COST_MICROS=
TTS_ALERT_MONTHLY_CHARACTERS=
```

## 程式內使用
```php
use Lalalili\TextToSpeech\Contracts\TextToSpeechServiceInterface;
use Lalalili\TextToSpeech\Support\TextToSpeechOptions;

public function __construct(
    private readonly TextToSpeechServiceInterface $tts,
) {}

public function store(): void
{
    $options = TextToSpeechOptions::fromConfig('azure');
    $request = $this->tts->queue('測試文字', $options);

    // 同步
    // $request = $this->tts->synthesizeSync('測試文字', $options);
}
```

## 資料表
- `text_to_speech_requests`
  - `retry_count`, `last_error_code`, `cache_hit`
- `text_to_speech_daily_metrics`
  - `retry_requests_count`, `retry_count_sum`, `cache_hit_count`
- `text_to_speech_monthly_metrics`
  - `retry_requests_count`, `retry_count_sum`, `cache_hit_count`

## 重要行為
- `queue()` 會建立記錄並 dispatch job（避免同步阻塞）
- `synthesizeSync()` 會立即生成並回寫 `url`
- 相同文字與參數會用 hash 重用音檔
- 重試時會使用 `meta.input`（已在儲存時寫入）

## 後續規劃（簡要）
- Google driver parity：SSML 進階 tag / 音色白名單範例
- Azure SSML 進階 tag 支援（style/role/break）
- 監控與告警強化（成功率/錯誤碼）
- 清理策略最佳化（孤兒檔案偵測）
