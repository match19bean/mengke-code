import { processEpubFromS3 } from './lib/epub-s3-processor.js';

const args = process.argv.slice(2);

const output = (payload) => {
  const safe = {
    totalPages: payload?.totalPages ?? null,
    location: payload?.location ?? null,
    error: payload?.error ?? '',
    _debug: payload?._debug ?? undefined,
  };
  console.log(JSON.stringify(safe));
};

const fail = (message, extra = {}) => {
  output({
    totalPages: null,
    location: null,
    error: message || 'Unknown error',
    _debug: extra,
  });
  process.exitCode = 1;
};

if (args.includes('--help') || args.includes('-h')) {
  console.log(`
Usage: node compute-epub-locations.js [OPTIONS]

從 S3 讀取 EPUB 檔案並計算 locations，輸出 JSON 格式結果

Options:
  --bucket <name>          S3 bucket 名稱
  --key <path>             S3 object key
  --region <region>        AWS region
  --locations-break <num>  EPUB locations 分段粒度 (預設: 1024)
  --access-key <key>       AWS access key ID
  --secret-key <secret>    AWS secret access key
  --endpoint <url>         自訂 S3 endpoint (選填)
  --help, -h               顯示此說明

環境變數（可替代參數）:
  AWS_ACCESS_KEY_ID        AWS access key
  AWS_SECRET_ACCESS_KEY    AWS secret access key
  AWS_DEFAULT_REGION       AWS region
  EPUB_LOCATIONS_BREAK     locations 分段粒度

輸出格式 (JSON):
  {
    "totalPages": number | null,
    "location": string | null,
    "error": string,
    "_debug": object (選填)
  }

範例:
  node compute-epub-locations.js \\
    --bucket my-bucket \\
    --key path/to/book.epub \\
    --region us-east-1 \\
    --access-key AKIAXXXXXXX \\
    --secret-key SECRET
`);
  process.exit(0);
}

const getArg = (name, envVar = null) => {
  // 支援 --key=value 格式
  const equalPattern = `--${name}=`;
  const equalArg = args.find((arg) => arg.startsWith(equalPattern));
  if (equalArg) {
    return equalArg.substring(equalPattern.length);
  }

  // 支援 --key value 格式
  const index = args.indexOf(`--${name}`);
  if (index !== -1 && args[index + 1]) {
    return args[index + 1];
  }

  // 回退到環境變數
  if (envVar && process.env[envVar]) {
    return process.env[envVar];
  }
  return null;
};

const bucket = getArg('bucket');
const key = getArg('key');
const region = getArg('region', 'AWS_DEFAULT_REGION');
const locationsBreak = Number(getArg('locations-break', 'EPUB_LOCATIONS_BREAK') || 1024);
const accessKeyId = getArg('access-key', 'AWS_ACCESS_KEY_ID');
const secretAccessKey = getArg('secret-key', 'AWS_SECRET_ACCESS_KEY');
const endpoint = getArg('endpoint');

if (!bucket) {
  fail('Missing required parameter: --bucket', { receivedArgs: args });
  process.exit(1);
}

if (!key) {
  fail('Missing required parameter: --key', { receivedArgs: args });
  process.exit(1);
}

if (!region) {
  fail('Missing required parameter: --region (or AWS_DEFAULT_REGION env)', { receivedArgs: args });
  process.exit(1);
}

if (!accessKeyId) {
  fail('Missing required parameter: --access-key (or AWS_ACCESS_KEY_ID env)', {
    receivedArgs: args,
  });
  process.exit(1);
}

if (!secretAccessKey) {
  fail('Missing required parameter: --secret-key (or AWS_SECRET_ACCESS_KEY env)', {
    receivedArgs: args,
  });
  process.exit(1);
}

(async () => {
  try {
    const result = await processEpubFromS3({
      bucket,
      key,
      region,
      locationsBreak,
      accessKeyId,
      secretAccessKey,
      endpoint,
    });

    output(result);
    process.exitCode = result.error ? 1 : 0;
  } catch (error) {
    fail(error?.message || 'Unknown error', {
      stack: error?.stack || null,
    });
  }
})();
