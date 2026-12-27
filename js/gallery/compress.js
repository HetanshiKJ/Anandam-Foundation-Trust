// Shrinks a photo in the browser. Drawing to a canvas also drops all metadata, including GPS.
const TARGET = 100 * 1024;
const QUALITIES = [0.82, 0.76, 0.7, 0.65]; // never lower than 0.65
const EDGES = [1600, 1400, 1200, 1000];    // long edge in pixels; never smaller than 1000
const THUMB_EDGE = 480;

export const ACCEPT = 'image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif';
export const MAX_INPUT_BYTES = 50 * 1024 * 1024;

/** Reads the first bytes, because browsers often give HEIC files no type. */
export async function sniff(file) {
  const b = new Uint8Array(await file.slice(0, 12).arrayBuffer());
  const text = String.fromCharCode(...b);
  if (b[0] === 0xff && b[1] === 0xd8 && b[2] === 0xff) return 'jpeg';
  if (b[0] === 0x89 && text.slice(1, 4) === 'PNG') return 'png';
  if (text.startsWith('RIFF') && text.slice(8) === 'WEBP') return 'webp';
  if (text.slice(4, 8) === 'ftyp' && /^(heic|heix|hevc|hevx|heim|heis|mif1|msf1)$/.test(text.slice(8))) return 'heic';
  return null;
}

async function decode(file) {
  const kind = await sniff(file);
  if (!kind) throw new Error('Only JPG, PNG, WebP and HEIC photos are accepted.');
  try {
    // 'from-image' turns the photo the right way up using its EXIF orientation.
    return await createImageBitmap(file, { imageOrientation: 'from-image' });
  } catch (error) {
    if (kind !== 'heic') throw new Error('This photo is damaged or cannot be read.');
    const { heicTo } = await import('../vendor/heic/heic-to.min.js'); // only Safari reads HEIC itself
    return heicTo({ blob: file, type: 'bitmap' });
  }
}

function draw(source, edge) {
  const scale = Math.min(1, edge / Math.max(source.width, source.height));
  const width = Math.max(1, Math.round(source.width * scale));
  const height = Math.max(1, Math.round(source.height * scale));

  // Halving in steps first keeps fine detail much sharper than one big jump.
  let current = source;
  while (current.width / 2 > width) {
    const half = document.createElement('canvas');
    half.width = Math.round(current.width / 2);
    half.height = Math.round(current.height / 2);
    half.getContext('2d').drawImage(current, 0, 0, half.width, half.height);
    current = half;
  }
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const context = canvas.getContext('2d');
  context.imageSmoothingQuality = 'high';
  context.drawImage(current, 0, 0, width, height);
  return canvas;
}

let wasmEncoder = null;

async function encode(canvas, quality) {
  const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
  if (blob?.type === 'image/webp') return blob;

  // Safari cannot write WebP, so use the bundled encoder.
  wasmEncoder ??= import('../vendor/webp/webp_enc.js').then((m) => m.default());
  const encoder = await wasmEncoder;
  const { data, width, height } = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height);
  const result = encoder.encode(data, width, height, {
    quality: Math.round(quality * 100), target_size: 0, target_PSNR: 0, method: 4, sns_strength: 50,
    filter_strength: 60, filter_sharpness: 0, filter_type: 1, partitions: 0, segments: 4, pass: 1,
    show_compressed: 0, preprocessing: 0, autofilter: 0, partition_limit: 0, alpha_compression: 1,
    alpha_filtering: 1, alpha_quality: 100, lossless: 0, exact: 0, image_hint: 0, emulate_jpeg_size: 0,
    thread_level: 0, low_memory: 0, near_lossless: 100, use_delta_palette: 0, use_sharp_yuv: 0,
  });
  if (!result) throw new Error('This photo could not be compressed.');
  return new Blob([result], { type: 'image/webp' });
}

/** Returns { photo, thumb, width, height, overTarget, quality }. */
export async function compress(file) {
  const bitmap = await decode(file);
  try {
    let canvas, photo, quality;
    search: for (const [step, edge] of EDGES.entries()) {
      canvas = draw(bitmap, edge);
      // Full quality ladder at 1600px; smaller sizes are only tried at the floor quality or just above.
      for (quality of step === 0 ? QUALITIES : [0.7, 0.65]) {
        photo = await encode(canvas, quality);
        if (photo.size <= TARGET) break search;
      }
    }
    const thumb = await encode(draw(canvas, THUMB_EDGE), 0.72);
    return { photo, thumb, width: canvas.width, height: canvas.height, overTarget: photo.size > TARGET, quality };
  } finally {
    bitmap.close?.();
  }
}
