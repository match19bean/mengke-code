import { GetObjectCommand, S3Client } from '@aws-sdk/client-s3';
import AdmZip from 'adm-zip';
import { parseString } from 'xml2js';
import { promisify } from 'util';

const parseXML = promisify(parseString);

/**
 * 處理從 S3 讀取 EPUB 並計算 locations 的核心函式
 *
 * @param {Object} options - 配置選項
 * @param {string} options.bucket - S3 bucket 名稱
 * @param {string} options.key - S3 object key
 * @param {string} options.region - AWS region
 * @param {number} options.locationsBreak - EPUB locations 分段粒度（每個 location 的字符數）
 * @param {string} options.accessKeyId - AWS access key ID
 * @param {string} options.secretAccessKey - AWS secret access key
 * @param {string} [options.endpoint] - 自訂 S3 endpoint（選填）
 * @returns {Promise<{totalPages: number|null, location: string|null, error: string, _debug?: object}>}
 */
export async function processEpubFromS3(options) {
  const { bucket, key, region, locationsBreak, accessKeyId, secretAccessKey, endpoint } = options;

  const debugInfo = {
    bucket,
    key,
    region,
    locationsBreak,
    hasAccessKey: !!accessKeyId,
    hasSecretKey: !!secretAccessKey,
  };

  try {
    // 建立 S3 client
    const s3Config = {
      region,
      credentials: {
        accessKeyId,
        secretAccessKey,
      },
    };

    if (endpoint) {
      s3Config.endpoint = endpoint;
    }

    const s3 = new S3Client(s3Config);

    // 從 S3 下載 EPUB 檔案
    let epubBuffer;
    try {
      const getObjectCommand = new GetObjectCommand({ Bucket: bucket, Key: key });
      const response = await s3.send(getObjectCommand);

      const chunks = [];
      for await (const chunk of response.Body) {
        chunks.push(chunk);
      }
      epubBuffer = Buffer.concat(chunks);

      debugInfo.epubSize = epubBuffer.length;
    } catch (s3Error) {
      return {
        totalPages: null,
        location: null,
        error: `S3 read error: ${s3Error?.message || 'Unknown error'}`,
        _debug: { ...debugInfo, s3Error: s3Error?.message },
      };
    }

    // 使用 AdmZip 解析 EPUB
    try {
      const zip = new AdmZip(epubBuffer);
      const zipEntries = zip.getEntries();

      // 讀取 META-INF/container.xml 找到 .opf 檔案
      const containerEntry = zipEntries.find(
        (entry) => entry.entryName === 'META-INF/container.xml',
      );
      if (!containerEntry) {
        return {
          totalPages: null,
          location: null,
          error: 'Invalid EPUB: META-INF/container.xml not found',
          _debug: debugInfo,
        };
      }

      const containerXml = containerEntry.getData().toString('utf8');
      const containerData = await parseXML(containerXml);

      const rootfilePath =
        containerData?.container?.rootfiles?.[0]?.rootfile?.[0]?.$?.['full-path'];
      if (!rootfilePath) {
        return {
          totalPages: null,
          location: null,
          error: 'Invalid EPUB: rootfile path not found in container.xml',
          _debug: debugInfo,
        };
      }

      debugInfo.rootfilePath = rootfilePath;

      // 讀取 .opf 檔案（package document）
      const opfEntry = zipEntries.find((entry) => entry.entryName === rootfilePath);
      if (!opfEntry) {
        return {
          totalPages: null,
          location: null,
          error: `Invalid EPUB: ${rootfilePath} not found`,
          _debug: debugInfo,
        };
      }

      const opfXml = opfEntry.getData().toString('utf8');
      const opfData = await parseXML(opfXml);

      // 從 spine 取得閱讀順序
      const spine = opfData?.package?.spine?.[0]?.itemref || [];
      const manifest = opfData?.package?.manifest?.[0]?.item || [];

      if (!spine.length) {
        return {
          totalPages: null,
          location: null,
          error: 'Invalid EPUB: spine is empty',
          _debug: debugInfo,
        };
      }

      debugInfo.spineLength = spine.length;

      // 建立 manifest id -> href 的映射
      const manifestMap = {};
      manifest.forEach((item) => {
        const id = item.$?.id;
        const href = item.$?.href;
        if (id && href) {
          manifestMap[id] = href;
        }
      });

      // 計算所有內容的總字符數
      const opfDir = rootfilePath.substring(0, rootfilePath.lastIndexOf('/') + 1);
      let totalCharacters = 0;
      const contentFiles = [];

      for (const itemref of spine) {
        const idref = itemref.$?.idref;
        if (!idref) continue;

        const href = manifestMap[idref];
        if (!href) continue;

        const fullPath = opfDir + href;
        const contentEntry = zipEntries.find((entry) => entry.entryName === fullPath);

        if (contentEntry) {
          const content = contentEntry.getData().toString('utf8');
          const textContent = extractTextFromHTML(content);
          const charCount = textContent.length;

          totalCharacters += charCount;
          contentFiles.push({
            path: fullPath,
            charCount,
            id: idref,
            href,
          });
        }
      }

      debugInfo.totalCharacters = totalCharacters;
      debugInfo.contentFiles = contentFiles.length;

      if (totalCharacters === 0) {
        return {
          totalPages: null,
          location: null,
          error: 'EPUB has no readable content',
          _debug: debugInfo,
        };
      }

      // 計算 totalPages（locations 數量）
      // locationsBreak 是每個 location 的字符數
      const totalPages = Math.ceil(totalCharacters / locationsBreak);

      // CFI Format: epubcfi(/2/{spineIndex*2}[{spineId}]!/4/2)
      // Using /2/ prefix for EPUB 2 compatibility (epub.js default)
      const locations = [];
      let cumulativeChars = 0;

      contentFiles.forEach((file, index) => {
        const itemChars = file.charCount;
        const itemStart = cumulativeChars;
        const locationsInItem = Math.ceil(itemChars / locationsBreak);

        for (let i = 0; i < locationsInItem; i++) {
          const locationCharStart = itemStart + i * locationsBreak;

          if (locationCharStart < totalCharacters) {
            const spineIndex = (index + 1) * 2;
            const spineId = file.id;
            const cfi = `epubcfi(/2/${spineIndex}[${spineId}]!/4/2)`;
            locations.push(cfi);
          }
        }

        cumulativeChars += itemChars;
      });

      while (locations.length < totalPages) {
        const lastFile = contentFiles[contentFiles.length - 1];
        const lastSpineIndex = contentFiles.length * 2;
        const spineId = lastFile.id;
        const cfi = `epubcfi(/2/${lastSpineIndex}[${spineId}]!/4/2)`;
        locations.push(cfi);
      }

      debugInfo.calculationMethod = 'character-based';
      debugInfo.locationsBreakUsed = locationsBreak;
      debugInfo.locationsCount = locations.length;

      return {
        totalPages: locations.length, // 使用實際 locations 數量，而非理論計算值
        location: JSON.stringify(locations), // 返回 JSON 字串格式的陣列
        error: '',
        _debug: debugInfo,
      };
    } catch (epubError) {
      return {
        totalPages: null,
        location: null,
        error: `EPUB processing error: ${epubError?.message || 'Unknown error'}`,
        _debug: { ...debugInfo, epubError: epubError?.message, stack: epubError?.stack },
      };
    }
  } catch (error) {
    return {
      totalPages: null,
      location: null,
      error: error?.message || 'Unknown error',
      _debug: { ...debugInfo, generalError: error?.message, stack: error?.stack },
    };
  }
}

/**
 * 從 HTML 中提取純文字內容（移除標籤）
 * @param {string} html
 * @returns {string}
 */
function extractTextFromHTML(html) {
  // 移除 script 和 style 標籤
  let text = html.replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '');
  text = text.replace(/<style\b[^<]*(?:(?!<\/style>)<[^<]*)*<\/style>/gi, '');

  // 移除所有 HTML 標籤
  text = text.replace(/<[^>]+>/g, ' ');

  // 解碼 HTML entities
  text = text
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#(\d+);/g, (match, dec) => String.fromCharCode(dec));

  // 移除多餘空白
  text = text.replace(/\s+/g, ' ').trim();

  return text;
}
