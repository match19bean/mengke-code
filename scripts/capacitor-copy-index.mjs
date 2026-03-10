import { promises as fs } from 'node:fs';
import path from 'node:path';

const candidates = [
  'public/build/resources/capacitor/index.html',
  'public/build/capacitor/index.html',
];

const target = 'public/build/index.html';

const findSource = async () => {
  for (const candidate of candidates) {
    try {
      await fs.access(candidate);
      return candidate;
    } catch (error) {
      continue;
    }
  }

  return null;
};

const run = async () => {
  const source = await findSource();

  if (!source) {
    throw new Error('Capacitor index.html not found in build output.');
  }

  const rawHtml = await fs.readFile(source, 'utf-8');
  const normalizedHtml = rawHtml.replace(/(=["'])\/build\//g, '$1./');

  await fs.mkdir(path.dirname(target), { recursive: true });
  await fs.writeFile(target, normalizedHtml);
};

run().catch((error) => {
  console.error(error.message);
  process.exit(1);
});
