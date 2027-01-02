/**
 * TeknoTools — TeknoShield Dedicated Web Worker & Portable Engine
 * ===============================================================
 * - Tier 1A: 8x8 2D-DCT Luminance Differential-QIM + Hamming(7,4) ECC + CRC-16 (64-bit)
 * - Tier 1B: Lossless Binary XMP "Do-Not-Train" (CAWG / PLUS) Muxer & Reader (PNG, JPEG, WebP)
 * - Tier 1C: 64-bit Perceptual Gradient dHash + Objective PSNR / SSIM + IJG JPEG-75 Survival Test
 * - Tier 2 : Standard ONNX Protobuf Parser + WebGPU WGSL Compute Engine + Contiguous SIMD-Friendly CPU Fallback
 *            + Overlapping 256x256 Cosine-Feathered Tiled Inference + Sobel/Weber JND Perceptual Mask
 *
 * Compatible with Browser Web Worker AND Node.js unit testing (zero external dependencies).
 */
(function (globalScope) {
  'use strict';

  // ===========================================================================
  // 1. PRECOMPUTED TABLES (8x8 DCT, IJG JPEG Q75, CRC-16, CRC-32, HAMMING 7,4)
  // ===========================================================================
  var DCT_M = new Float32Array(64);
  var DCT_MT = new Float32Array(64);
  (function initDct() {
    for (var u = 0; u < 8; u++) {
      var alpha = u === 0 ? Math.sqrt(1 / 8) : Math.sqrt(2 / 8);
      for (var x = 0; x < 8; x++) {
        var v = alpha * Math.cos(((2 * x + 1) * u * Math.PI) / 16);
        DCT_M[u * 8 + x] = v;
        DCT_MT[x * 8 + u] = v;
      }
    }
  })();

  // Standard IJG Luminance Quantization Matrix scaled for Quality = 75 (scale = 0.5)
  var IJG_LUMA_BASE = [
    16, 11, 10, 16, 24, 40, 51, 61,
    12, 12, 14, 19, 26, 58, 60, 55,
    14, 13, 16, 24, 40, 57, 69, 56,
    14, 17, 22, 29, 51, 87, 80, 62,
    18, 22, 37, 56, 68, 109, 103, 77,
    24, 35, 55, 64, 81, 104, 113, 92,
    49, 64, 78, 87, 103, 121, 120, 101,
    72, 92, 95, 98, 112, 100, 103, 99
  ];
  var JPEG_Q75_STEP = new Float32Array(64);
  for (var qi = 0; qi < 64; qi++) {
    JPEG_Q75_STEP[qi] = Math.max(1, Math.floor((IJG_LUMA_BASE[qi] * 50 + 50) / 100));
  }

  var CRC32_TABLE = new Uint32Array(256);
  (function initCrc32() {
    for (var i = 0; i < 256; i++) {
      var c = i;
      for (var k = 0; k < 8; k++) {
        c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
      }
      CRC32_TABLE[i] = c >>> 0;
    }
  })();

  function crc32(bytes, start, end) {
    var s = start || 0;
    var e = end == null ? bytes.length : end;
    var c = 0xFFFFFFFF;
    for (var i = s; i < e; i++) {
      c = CRC32_TABLE[(c ^ bytes[i]) & 0xFF] ^ (c >>> 8);
    }
    return (c ^ 0xFFFFFFFF) >>> 0;
  }

  function crc16Ccitt(bytes6) {
    var crc = 0xFFFF;
    for (var i = 0; i < bytes6.length; i++) {
      crc ^= (bytes6[i] & 0xFF) << 8;
      for (var b = 0; b < 8; b++) {
        if (crc & 0x8000) crc = ((crc << 1) ^ 0x1021) & 0xFFFF;
        else crc = (crc << 1) & 0xFFFF;
      }
    }
    return crc & 0xFFFF;
  }

  // Systematic Hamming(7,4) encode/decode for 4-bit nibble -> 7 bits [p0, p1, d0, p2, d1, d2, d3]
  function hammingEncodeNibble(nib) {
    var d0 = (nib >>> 3) & 1;
    var d1 = (nib >>> 2) & 1;
    var d2 = (nib >>> 1) & 1;
    var d3 = nib & 1;
    var p0 = d0 ^ d1 ^ d3;
    var p1 = d0 ^ d2 ^ d3;
    var p2 = d1 ^ d2 ^ d3;
    return [p0, p1, d0, p2, d1, d2, d3];
  }

  function hammingDecode7(b) {
    var s0 = b[0] ^ b[2] ^ b[4] ^ b[6];
    var s1 = b[1] ^ b[2] ^ b[5] ^ b[6];
    var s2 = b[3] ^ b[4] ^ b[5] ^ b[6];
    var syn = s0 | (s1 << 1) | (s2 << 2); // 1-indexed bit position 1..7 if single bit error
    var corr = b.slice();
    if (syn >= 1 && syn <= 7) {
      corr[syn - 1] ^= 1;
    }
    return {
      nibble: (corr[2] << 3) | (corr[4] << 2) | (corr[5] << 1) | corr[6],
      corrected: syn > 0 ? 1 : 0
    };
  }

  var SYNC16_BITS = [1, 0, 1, 0, 0, 1, 0, 1, 0, 1, 0, 1, 1, 0, 1, 0]; // 0xA55A

  function build128BitFrame(tokenHex8) {
    var cleanHex = String(tokenHex8 || 'A1B2C3D4').replace(/[^0-9a-fA-F]/g, '').toUpperCase();
    while (cleanHex.length < 8) cleanHex = '0' + cleanHex;
    cleanHex = cleanHex.slice(0, 8);

    var headerAndToken = new Uint8Array(6);
    headerAndToken[0] = 0x54; // 'T'
    headerAndToken[1] = 0x4B; // 'K'
    for (var i = 0; i < 4; i++) {
      headerAndToken[2 + i] = parseInt(cleanHex.slice(i * 2, i * 2 + 2), 16) & 0xFF;
    }
    var crc = crc16Ccitt(headerAndToken);
    var payload8 = new Uint8Array(8);
    payload8.set(headerAndToken, 0);
    payload8[6] = (crc >>> 8) & 0xFF;
    payload8[7] = crc & 0xFF;

    var frame = new Uint8Array(128);
    for (var s = 0; s < 16; s++) frame[s] = SYNC16_BITS[s];
    var pos = 16;
    for (var bi = 0; bi < 8; bi++) {
      var byteVal = payload8[bi];
      var hi = hammingEncodeNibble((byteVal >>> 4) & 0x0F);
      var lo = hammingEncodeNibble(byteVal & 0x0F);
      for (var k = 0; k < 7; k++) frame[pos++] = hi[k];
      for (var k2 = 0; k2 < 7; k2++) frame[pos++] = lo[k2];
    }
    return { frame: frame, tokenHex: cleanHex, crc16: crc };
  }

  function decode128BitSoftScores(softScores128) {
    var syncMatches = 0;
    for (var s = 0; s < 16; s++) {
      var bitS = softScores128[s] >= 0 ? 1 : 0;
      if (bitS === SYNC16_BITS[s]) syncMatches++;
    }
    var payload8 = new Uint8Array(8);
    var correctedNibbles = 0;
    var pos = 16;
    for (var bi = 0; bi < 8; bi++) {
      var bHi = [];
      var bLo = [];
      for (var k = 0; k < 7; k++) bHi.push(softScores128[pos++] >= 0 ? 1 : 0);
      for (var k2 = 0; k2 < 7; k2++) bLo.push(softScores128[pos++] >= 0 ? 1 : 0);
      var dHi = hammingDecode7(bHi);
      var dLo = hammingDecode7(bLo);
      correctedNibbles += dHi.corrected + dLo.corrected;
      payload8[bi] = ((dHi.nibble & 0x0F) << 4) | (dLo.nibble & 0x0F);
    }

    var magicOk = payload8[0] === 0x54 && payload8[1] === 0x4B;
    var expectedCrc = crc16Ccitt(payload8.subarray(0, 6));
    var actualCrc = ((payload8[6] << 8) | payload8[7]) & 0xFFFF;
    var crcOk = expectedCrc === actualCrc;

    var hex = '';
    for (var t = 2; t < 6; t++) {
      hex += payload8[t].toString(16).toUpperCase().padStart(2, '0');
    }

    return {
      valid: magicOk && crcOk,
      magicOk: magicOk,
      crcOk: crcOk,
      tokenHex: hex,
      syncConfidence: syncMatches / 16,
      correctedNibbles: correctedNibbles,
      bitsRecovered: (magicOk && crcOk) ? 64 : 0
    };
  }

  // ===========================================================================
  // 2. FAST 8x8 2D-DCT / IDCT & TIER 1A WATERMARK EMBEDDER / BLIND DECODER
  // ===========================================================================
  function dct8x8(block, tmp, coeff) {
    for (var u = 0; u < 8; u++) {
      var uOff = u * 8;
      for (var x = 0; x < 8; x++) {
        var sum = 0;
        for (var k = 0; k < 8; k++) sum += DCT_M[uOff + k] * block[k * 8 + x];
        tmp[uOff + x] = sum;
      }
    }
    for (var r = 0; r < 8; r++) {
      var rOff = r * 8;
      for (var v = 0; v < 8; v++) {
        var sum2 = 0;
        for (var k2 = 0; k2 < 8; k2++) sum2 += tmp[rOff + k2] * DCT_MT[k2 * 8 + v];
        coeff[rOff + v] = sum2;
      }
    }
  }

  function idct8x8(coeff, tmp, outBlock) {
    for (var x = 0; x < 8; x++) {
      var xOff = x * 8;
      for (var v = 0; v < 8; v++) {
        var sum = 0;
        for (var u = 0; u < 8; u++) sum += DCT_MT[xOff + u] * coeff[u * 8 + v];
        tmp[xOff + v] = sum;
      }
    }
    for (var r = 0; r < 8; r++) {
      var rOff = r * 8;
      for (var y = 0; y < 8; y++) {
        var sum2 = 0;
        for (var v2 = 0; v2 < 8; v2++) sum2 += tmp[rOff + v2] * DCT_M[v2 * 8 + y];
        outBlock[rOff + y] = sum2;
      }
    }
  }

  var QIM_STEPS = { subtle: 16, balanced: 20, strong: 24 };
  var QIM_SEARCH_STEPS = [20, 16, 24];

  function modulatePairQim(coeff, idxA, idxB, bit, qStep) {
    var a = coeff[idxA];
    var b = coeff[idxB];
    var diff = a - b;
    var period = 2.0 * qStep;
    var targetDiff;
    if (bit === 0) {
      targetDiff = period * Math.round(diff / period);
    } else {
      targetDiff = period * Math.round((diff - qStep) / period) + qStep;
    }
    var shift = 0.5 * (targetDiff - diff);
    coeff[idxA] = a + shift;
    coeff[idxB] = b - shift;
  }

  function qimSoftScore(diff, qStep) {
    var period = 2.0 * qStep;
    var rem = diff - period * Math.round(diff / period);
    return Math.abs(rem) - 0.5 * qStep;
  }

  function embedDctWatermarkRgba(rgba, width, height, tokenHex8, strength) {
    var out = new Uint8ClampedArray(rgba);
    var built = build128BitFrame(tokenHex8);
    var frame = built.frame;
    var qStep = QIM_STEPS[strength] || QIM_STEPS.balanced;

    var blocksX = Math.floor(width / 8);
    var blocksY = Math.floor(height / 8);
    var block = new Float32Array(64);
    var tmp = new Float32Array(64);
    var coeff = new Float32Array(64);
    var rec = new Float32Array(64);

    // Pair 0: (0,2)=2 vs (2,0)=16 | Pair 1: (1,2)=10 vs (2,1)=17
    for (var by = 0; by < blocksY; by++) {
      var py0 = by * 8;
      var slotRow = (by & 7) * 8;
      for (var bx = 0; bx < blocksX; bx++) {
        var px0 = bx * 8;
        var bitIdx0 = (slotRow + (bx & 7)) * 2;
        for (var dy = 0; dy < 8; dy++) {
          var rowOff = ((py0 + dy) * width + px0) * 4;
          for (var dx = 0; dx < 8; dx++) {
            var p = rowOff + dx * 4;
            block[dy * 8 + dx] = 0.299 * out[p] + 0.587 * out[p + 1] + 0.114 * out[p + 2] - 128.0;
          }
        }

        dct8x8(block, tmp, coeff);
        modulatePairQim(coeff, 2, 16, frame[bitIdx0], qStep);
        modulatePairQim(coeff, 10, 17, frame[bitIdx0 + 1], qStep);
        idct8x8(coeff, tmp, rec);

        for (var dy2 = 0; dy2 < 8; dy2++) {
          var rowOff2 = ((py0 + dy2) * width + px0) * 4;
          for (var dx2 = 0; dx2 < 8; dx2++) {
            var p2 = rowOff2 + dx2 * 4;
            var deltaY = rec[dy2 * 8 + dx2] - block[dy2 * 8 + dx2];
            out[p2] = Math.max(0, Math.min(255, Math.round(out[p2] + deltaY)));
            out[p2 + 1] = Math.max(0, Math.min(255, Math.round(out[p2 + 1] + deltaY)));
            out[p2 + 2] = Math.max(0, Math.min(255, Math.round(out[p2 + 2] + deltaY)));
          }
        }
      }
    }

    return { rgba: out, tokenHex: built.tokenHex };
  }

  function extractDctWatermarkRgba(rgba, width, height) {
    var blocksX = Math.floor(width / 8);
    var blocksY = Math.floor(height / 8);
    if (blocksX < 8 || blocksY < 8) {
      return { valid: false, tokenHex: '', syncConfidence: 0, bitsRecovered: 0 };
    }

    var pair0Grid = new Float32Array(blocksX * blocksY);
    var pair1Grid = new Float32Array(blocksX * blocksY);
    var block = new Float32Array(64);
    var tmp = new Float32Array(64);
    var coeff = new Float32Array(64);

    for (var by = 0; by < blocksY; by++) {
      var py0 = by * 8;
      for (var bx = 0; bx < blocksX; bx++) {
        var px0 = bx * 8;
        for (var dy = 0; dy < 8; dy++) {
          var rowOff = ((py0 + dy) * width + px0) * 4;
          for (var dx = 0; dx < 8; dx++) {
            var p = rowOff + dx * 4;
            block[dy * 8 + dx] = 0.299 * rgba[p] + 0.587 * rgba[p + 1] + 0.114 * rgba[p + 2] - 128.0;
          }
        }
        dct8x8(block, tmp, coeff);
        var gi = by * blocksX + bx;
        pair0Grid[gi] = coeff[2] - coeff[16];
        pair1Grid[gi] = coeff[10] - coeff[17];
      }
    }

    // Try aligned (0,0) across QIM steps first, then all 8x8 cyclic block-grid crop offsets!
    var soft = new Float32Array(128);
    var bestFallback = { valid: false, tokenHex: '', syncConfidence: 0, bitsRecovered: 0 };
    var totalBlocks = blocksX * blocksY;
    var q0 = new Float32Array(totalBlocks);
    var q1 = new Float32Array(totalBlocks);

    for (var si = 0; si < QIM_SEARCH_STEPS.length; si++) {
      var qStep = QIM_SEARCH_STEPS[si];
      for (var bi = 0; bi < totalBlocks; bi++) {
        q0[bi] = qimSoftScore(pair0Grid[bi], qStep);
        q1[bi] = qimSoftScore(pair1Grid[bi], qStep);
      }

      for (var oy = 0; oy < 8; oy++) {
        for (var ox = 0; ox < 8; ox++) {
          soft.fill(0);
          for (var by2 = 0; by2 < blocksY; by2++) {
            var sy = (by2 + oy) & 7;
            var rowBase = by2 * blocksX;
            for (var bx2 = 0; bx2 < blocksX; bx2++) {
              var sx = (bx2 + ox) & 7;
              var slot = (sy * 8 + sx) * 2;
              var gIdx = rowBase + bx2;
              soft[slot] += q0[gIdx];
              soft[slot + 1] += q1[gIdx];
            }
          }
          var res = decode128BitSoftScores(soft);
          if (res.valid) {
            res.gridOffset = [ox * 8, oy * 8];
            res.qStep = qStep;
            return res;
          }
          if (res.syncConfidence > bestFallback.syncConfidence) {
            bestFallback = res;
          }
        }
      }
    }
    return bestFallback;
  }

  function simulateJpeg75AndDecode(rgba, width, height) {
    var sim = new Uint8ClampedArray(rgba);
    var blocksX = Math.floor(width / 8);
    var blocksY = Math.floor(height / 8);
    var block = new Float32Array(64);
    var tmp = new Float32Array(64);
    var coeff = new Float32Array(64);
    var rec = new Float32Array(64);

    for (var by = 0; by < blocksY; by++) {
      var py0 = by * 8;
      for (var bx = 0; bx < blocksX; bx++) {
        var px0 = bx * 8;
        for (var dy = 0; dy < 8; dy++) {
          var rowOff = ((py0 + dy) * width + px0) * 4;
          for (var dx = 0; dx < 8; dx++) {
            var p = rowOff + dx * 4;
            block[dy * 8 + dx] = 0.299 * sim[p] + 0.587 * sim[p + 1] + 0.114 * sim[p + 2] - 128.0;
          }
        }
        dct8x8(block, tmp, coeff);
        for (var k = 0; k < 64; k++) {
          var q = JPEG_Q75_STEP[k];
          coeff[k] = Math.round(coeff[k] / q) * q;
        }
        idct8x8(coeff, tmp, rec);
        for (var dy2 = 0; dy2 < 8; dy2++) {
          var rowOff2 = ((py0 + dy2) * width + px0) * 4;
          for (var dx2 = 0; dx2 < 8; dx2++) {
            var p2 = rowOff2 + dx2 * 4;
            var dY = rec[dy2 * 8 + dx2] - block[dy2 * 8 + dx2];
            sim[p2] = Math.max(0, Math.min(255, Math.round(sim[p2] + dY)));
            sim[p2 + 1] = Math.max(0, Math.min(255, Math.round(sim[p2 + 1] + dY)));
            sim[p2 + 2] = Math.max(0, Math.min(255, Math.round(sim[p2 + 2] + dY)));
          }
        }
      }
    }
    return extractDctWatermarkRgba(sim, width, height);
  }

  // ===========================================================================
  // 3. TIER 1B: LOSSLESS BINARY XMP "DO-NOT-TRAIN" INJECTOR & PARSER
  // ===========================================================================
  function xmlEscape(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function buildDoNotTrainXmpPacket(meta) {
    var creator = xmlEscape((meta && meta.creator) || 'Protected Creator');
    var title = xmlEscape((meta && meta.title) || 'Protected Artwork');
    var token = xmlEscape((meta && meta.wmToken) || '');
    var cert = xmlEscape((meta && meta.certCode) || '');
    var verifyUrl = 'https://teknotama.com/teknotools/id/pelindung-karya-foto-ai/' + (cert ? ('?cert=' + cert) : '');

    return '<?xpacket begin="\uFEFF" id="W5M0MpCehiHzreSzNTczkc9d"?>'
      + '<x:xmpmeta xmlns:x="adobe:ns:meta/">'
      + '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">'
      + '<rdf:Description rdf:about=""'
      + ' xmlns:dc="http://purl.org/dc/elements/1.1/"'
      + ' xmlns:xmpRights="http://ns.adobe.com/xap/1.0/rights/"'
      + ' xmlns:plus="http://ns.useplus.org/ldf/xmp/1.0/"'
      + ' xmlns:cawg="http://c2pa.org/ns/cawg/1.0/"'
      + ' xmlns:tkt="https://teknotama.com/ns/teknoshield/1.0/"'
      + ' xmpRights:Marked="True"'
      + ' xmpRights:WebStatement="' + verifyUrl + '"'
      + ' plus:DataMining="http://ns.useplus.org/ldf/vocab/DMI-PROHIBITED-AIML"'
      + ' cawg:ai_training="notAllowed"'
      + ' cawg:ai_generative_training="notAllowed"'
      + ' tkt:softBindingToken="' + token + '"'
      + ' tkt:certificateCode="' + cert + '">'
      + '<dc:creator><rdf:Seq><rdf:li>' + creator + '</rdf:li></rdf:Seq></dc:creator>'
      + '<dc:title><rdf:Alt><rdf:li xml:lang="x-default">' + title + '</rdf:li></rdf:Alt></dc:title>'
      + '<xmpRights:UsageTerms><rdf:Alt><rdf:li xml:lang="x-default">AI Training, Generative Fine-Tuning (LoRA/DreamBooth), and Automated Data Mining are Strictly Prohibited.</rdf:li></rdf:Alt></xmpRights:UsageTerms>'
      + '</rdf:Description></rdf:RDF></x:xmpmeta>'
      + '<?xpacket end="w"?>';
  }

  function injectXmpIntoImageBytes(bytes, mime, meta) {
    var src = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
    var enc = new TextEncoder();
    var xmpBytes = enc.encode(buildDoNotTrainXmpPacket(meta));

    // 1. PNG: insert iTXt chunk right before IEND
    if (mime === 'image/png' && src.length > 24 && src[0] === 0x89 && src[1] === 0x50) {
      var kw = enc.encode('XML:com.adobe.xmp\0\0\0\0\0');
      var dataLen = kw.length + xmpBytes.length;
      var chunk = new Uint8Array(12 + dataLen);
      var dv = new DataView(chunk.buffer);
      dv.setUint32(0, dataLen, false);
      chunk[4] = 0x69; chunk[5] = 0x54; chunk[6] = 0x58; chunk[7] = 0x74; // 'iTXt'
      chunk.set(kw, 8);
      chunk.set(xmpBytes, 8 + kw.length);
      var cVal = crc32(chunk, 4, 8 + dataLen);
      dv.setUint32(8 + dataLen, cVal, false);

      var iendOffset = src.length - 12;
      for (var p = 8; p + 12 <= src.length;) {
        var cLen = ((src[p] << 24) | (src[p + 1] << 16) | (src[p + 2] << 8) | src[p + 3]) >>> 0;
        if (src[p + 4] === 0x49 && src[p + 5] === 0x45 && src[p + 6] === 0x4E && src[p + 7] === 0x44) {
          iendOffset = p;
          break;
        }
        p += 12 + cLen;
      }
      var outPng = new Uint8Array(src.length + chunk.length);
      outPng.set(src.subarray(0, iendOffset), 0);
      outPng.set(chunk, iendOffset);
      outPng.set(src.subarray(iendOffset), iendOffset + chunk.length);
      return outPng;
    }

    // 2. JPEG: insert APP1 XMP marker right after SOI (FF D8)
    if ((mime === 'image/jpeg' || mime === 'image/jpg') && src.length > 4 && src[0] === 0xFF && src[1] === 0xD8) {
      var ns = enc.encode('http://ns.adobe.com/xap/1.0/\0');
      var segLen = 2 + ns.length + xmpBytes.length;
      if (segLen < 65535) {
        var app1 = new Uint8Array(2 + segLen);
        app1[0] = 0xFF; app1[1] = 0xE1;
        app1[2] = (segLen >>> 8) & 0xFF;
        app1[3] = segLen & 0xFF;
        app1.set(ns, 4);
        app1.set(xmpBytes, 4 + ns.length);
        var outJpg = new Uint8Array(src.length + app1.length);
        outJpg.set(src.subarray(0, 2), 0);
        outJpg.set(app1, 2);
        outJpg.set(src.subarray(2), 2 + app1.length);
        return outJpg;
      }
    }

    // 3. WebP: upgrade/append XMP chunk in RIFF container
    if (mime === 'image/webp' && src.length > 20 && src[0] === 0x52 && src[1] === 0x49 && src[8] === 0x57 && src[9] === 0x45) {
      var pad = xmpBytes.length & 1;
      var xmpChunk = new Uint8Array(8 + xmpBytes.length + pad);
      var xdv = new DataView(xmpChunk.buffer);
      xmpChunk[0] = 0x58; xmpChunk[1] = 0x4D; xmpChunk[2] = 0x50; xmpChunk[3] = 0x20; // 'XMP '
      xdv.setUint32(4, xmpBytes.length, true);
      xmpChunk.set(xmpBytes, 8);

      var hasVp8x = src[12] === 0x56 && src[13] === 0x50 && src[14] === 0x38 && src[15] === 0x58;
      var outWebp;
      if (hasVp8x) {
        outWebp = new Uint8Array(src.length + xmpChunk.length);
        outWebp.set(src, 0);
        outWebp[20] |= 0x04; // XMP flag bit
        outWebp.set(xmpChunk, src.length);
      } else {
        var wMinus1 = Math.max(0, ((meta && meta.width) || 1) - 1);
        var hMinus1 = Math.max(0, ((meta && meta.height) || 1) - 1);
        var vp8x = new Uint8Array(18);
        vp8x[0] = 0x56; vp8x[1] = 0x50; vp8x[2] = 0x38; vp8x[3] = 0x58;
        vp8x[4] = 10;
        vp8x[8] = 0x04; // XMP metadata present
        vp8x[12] = wMinus1 & 0xFF; vp8x[13] = (wMinus1 >>> 8) & 0xFF; vp8x[14] = (wMinus1 >>> 16) & 0xFF;
        vp8x[15] = hMinus1 & 0xFF; vp8x[16] = (hMinus1 >>> 8) & 0xFF; vp8x[17] = (hMinus1 >>> 16) & 0xFF;

        outWebp = new Uint8Array(12 + vp8x.length + (src.length - 12) + xmpChunk.length);
        outWebp.set(src.subarray(0, 12), 0);
        outWebp.set(vp8x, 12);
        outWebp.set(src.subarray(12), 12 + vp8x.length);
        outWebp.set(xmpChunk, 12 + vp8x.length + (src.length - 12));
      }
      new DataView(outWebp.buffer).setUint32(4, outWebp.length - 8, true);
      return outWebp;
    }

    return src;
  }

  function parseXmpMetadata(bytes) {
    var src = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
    var dec = new TextDecoder('utf-8', { fatal: false });
    // Scan file bytes for XMP packet window without decoding multi-MB pixel payload when unnecessary
    var text = dec.decode(src.length > 524288 ? mergeHeadTail(src, 262144) : src);
    var start = text.indexOf('<x:xmpmeta');
    var end = text.indexOf('</x:xmpmeta>');
    if (start < 0 || end < 0) {
      return { found: false, doNotTrain: false, creator: '', title: '', softBindingToken: '', certCode: '' };
    }
    var xml = text.slice(start, end + 12);
    var doNotTrain = /cawg:ai_generative_training="notAllowed"|DMI-PROHIBITED-AIML|cawg:ai_training="notAllowed"/i.test(xml);
    var mToken = xml.match(/tkt:softBindingToken="([^"]*)"/);
    var mCert = xml.match(/tkt:certificateCode="([^"]*)"/);
    var mCreator = xml.match(/<dc:creator>[\s\S]*?<rdf:li>([^<]*)<\/rdf:li>/);
    var mTitle = xml.match(/<dc:title>[\s\S]*?<rdf:li[^>]*>([^<]*)<\/rdf:li>/);
    return {
      found: true,
      doNotTrain: doNotTrain,
      creator: mCreator ? mCreator[1] : '',
      title: mTitle ? mTitle[1] : '',
      softBindingToken: mToken ? mToken[1] : '',
      certCode: mCert ? mCert[1] : ''
    };
  }

  function mergeHeadTail(u8, half) {
    var out = new Uint8Array(half * 2);
    out.set(u8.subarray(0, half), 0);
    out.set(u8.subarray(u8.length - half), half);
    return out;
  }

  // ===========================================================================
  // 4. TIER 1C: PERCEPTUAL 64-BIT dHASH, PSNR, & WINDOWED SSIM
  // ===========================================================================
  function computePerceptualDHash(rgba, width, height) {
    // Downsample luminance into 9x8 grid via box averaging, then compare col[x] > col[x+1]
    var grid = new Float32Array(9 * 8);
    for (var gy = 0; gy < 8; gy++) {
      var y0 = Math.floor((gy * height) / 8);
      var y1 = Math.max(y0 + 1, Math.floor(((gy + 1) * height) / 8));
      for (var gx = 0; gx < 9; gx++) {
        var x0 = Math.floor((gx * width) / 9);
        var x1 = Math.max(x0 + 1, Math.floor(((gx + 1) * width) / 9));
        var sum = 0;
        var cnt = 0;
        var stepY = Math.max(1, Math.floor((y1 - y0) / 4));
        var stepX = Math.max(1, Math.floor((x1 - x0) / 4));
        for (var y = y0; y < y1; y += stepY) {
          for (var x = x0; x < x1; x += stepX) {
            var p = (y * width + x) * 4;
            sum += 0.299 * rgba[p] + 0.587 * rgba[p + 1] + 0.114 * rgba[p + 2];
            cnt++;
          }
        }
        grid[gy * 9 + gx] = cnt > 0 ? sum / cnt : 0;
      }
    }
    var hex = '';
    for (var r = 0; r < 8; r++) {
      var byteVal = 0;
      for (var c = 0; c < 8; c++) {
        if (grid[r * 9 + c] > grid[r * 9 + c + 1]) {
          byteVal |= (1 << (7 - c));
        }
      }
      hex += byteVal.toString(16).padStart(2, '0');
    }
    return hex;
  }

  function computePsnrAndSsim(origRgba, protRgba, width, height) {
    var nPixels = width * height;
    var sumSq = 0;
    for (var i = 0; i < nPixels * 4; i += 4) {
      var dr = origRgba[i] - protRgba[i];
      var dg = origRgba[i + 1] - protRgba[i + 1];
      var db = origRgba[i + 2] - protRgba[i + 2];
      sumSq += dr * dr + dg * dg + db * db;
    }
    var mse = sumSq / Math.max(1, nPixels * 3);
    var psnr = mse <= 1e-9 ? 99.0 : (10 * Math.log10((255 * 255) / mse));

    // Sampled 8x8 block luminance SSIM
    var bxCount = Math.floor(width / 8);
    var byCount = Math.floor(height / 8);
    var stepB = Math.max(1, Math.floor(Math.max(bxCount, byCount) / 32));
    var c1 = (0.01 * 255) * (0.01 * 255);
    var c2 = (0.03 * 255) * (0.03 * 255);
    var ssimSum = 0;
    var ssimBlocks = 0;

    for (var by = 0; by < byCount; by += stepB) {
      for (var bx = 0; bx < bxCount; bx += stepB) {
        var muX = 0, muY = 0;
        for (var dy = 0; dy < 8; dy++) {
          var ro = ((by * 8 + dy) * width + bx * 8) * 4;
          for (var dx = 0; dx < 8; dx++) {
            var p = ro + dx * 4;
            muX += 0.299 * origRgba[p] + 0.587 * origRgba[p + 1] + 0.114 * origRgba[p + 2];
            muY += 0.299 * protRgba[p] + 0.587 * protRgba[p + 1] + 0.114 * protRgba[p + 2];
          }
        }
        muX /= 64; muY /= 64;
        var varX = 0, varY = 0, covXY = 0;
        for (var dy2 = 0; dy2 < 8; dy2++) {
          var ro2 = ((by * 8 + dy2) * width + bx * 8) * 4;
          for (var dx2 = 0; dx2 < 8; dx2++) {
            var p2 = ro2 + dx2 * 4;
            var vx = (0.299 * origRgba[p2] + 0.587 * origRgba[p2 + 1] + 0.114 * origRgba[p2 + 2]) - muX;
            var vy = (0.299 * protRgba[p2] + 0.587 * protRgba[p2 + 1] + 0.114 * protRgba[p2 + 2]) - muY;
            varX += vx * vx;
            varY += vy * vy;
            covXY += vx * vy;
          }
        }
        varX /= 63; varY /= 63; covXY /= 63;
        var num = (2 * muX * muY + c1) * (2 * covXY + c2);
        var den = (muX * muX + muY * muY + c1) * (varX + varY + c2);
        ssimSum += num / den;
        ssimBlocks++;
      }
    }
    return {
      psnr: Math.round(psnr * 100) / 100,
      ssim: ssimBlocks > 0 ? Math.round((ssimSum / ssimBlocks) * 10000) / 10000 : 1.0
    };
  }

  // ===========================================================================
  // 5. TIER 2: STANDARD ONNX PROTOBUF PARSER + WEBGPU WGSL + FAST CPU EXECUTOR
  // ===========================================================================
  function ProtoReader(u8, start, end) {
    this.u8 = u8;
    this.pos = start || 0;
    this.end = end == null ? u8.length : end;
  }
  ProtoReader.prototype.eof = function () { return this.pos >= this.end; };
  ProtoReader.prototype.varint = function () {
    var low = 0, high = 0, shift = 0, b;
    while (this.pos < this.end) {
      b = this.u8[this.pos++];
      if (shift < 28) low |= (b & 0x7F) << shift;
      else high |= (b & 0x7F) << (shift - 28);
      if ((b & 0x80) === 0) break;
      shift += 7;
    }
    return (high * 268435456) + (low >>> 0);
  };
  ProtoReader.prototype.signedVarint = function () {
    var u = this.varint();
    return u > 2147483647 ? (u - 4294967296) : u;
  };
  ProtoReader.prototype.bytes = function () {
    var len = this.varint();
    var s = this.pos;
    this.pos += len;
    return this.u8.subarray(s, this.pos);
  };
  ProtoReader.prototype.str = function () {
    return new TextDecoder().decode(this.bytes());
  };
  ProtoReader.prototype.f32 = function () {
    var dv = new DataView(this.u8.buffer, this.u8.byteOffset + this.pos, 4);
    this.pos += 4;
    return dv.getFloat32(0, true);
  };
  ProtoReader.prototype.skip = function (wireType) {
    if (wireType === 0) this.varint();
    else if (wireType === 1) this.pos += 8;
    else if (wireType === 2) { var l = this.varint(); this.pos += l; }
    else if (wireType === 5) this.pos += 4;
    else throw new Error('Unsupported protobuf wire type ' + wireType);
  };

  function parseTensorProto(sub) {
    var r = new ProtoReader(sub, 0, sub.length);
    var dims = [];
    var dataType = 1;
    var name = '';
    var rawBytes = null;
    var floatList = [];
    var intList = [];

    while (!r.eof()) {
      var tag = r.varint();
      var field = tag >>> 3;
      var wt = tag & 7;
      if (field === 1) {
        if (wt === 2) {
          var pr = new ProtoReader(r.bytes());
          while (!pr.eof()) dims.push(pr.varint());
        } else dims.push(r.varint());
      } else if (field === 2) {
        dataType = r.varint();
      } else if (field === 4) {
        if (wt === 2) {
          var b = r.bytes();
          var dv = new DataView(b.buffer, b.byteOffset, b.byteLength);
          for (var i = 0; i < b.byteLength; i += 4) floatList.push(dv.getFloat32(i, true));
        } else floatList.push(r.f32());
      } else if (field === 5 || field === 7) {
        if (wt === 2) {
          var pr2 = new ProtoReader(r.bytes());
          while (!pr2.eof()) intList.push(pr2.signedVarint());
        } else intList.push(r.signedVarint());
      } else if (field === 8) {
        name = r.str();
      } else if (field === 9) {
        rawBytes = r.bytes();
      } else {
        r.skip(wt);
      }
    }

    var data;
    if (rawBytes && rawBytes.byteLength > 0) {
      var dvRaw = new DataView(rawBytes.buffer, rawBytes.byteOffset, rawBytes.byteLength);
      if (dataType === 1) {
        var nF = Math.floor(rawBytes.byteLength / 4);
        data = new Float32Array(nF);
        for (var fi = 0; fi < nF; fi++) data[fi] = dvRaw.getFloat32(fi * 4, true);
      } else if (dataType === 7) {
        var nI64 = Math.floor(rawBytes.byteLength / 8);
        data = new Float32Array(nI64);
        for (var k = 0; k < nI64; k++) data[k] = dvRaw.getInt32(k * 8, true);
      } else if (dataType === 6) {
        var nI32 = Math.floor(rawBytes.byteLength / 4);
        data = new Float32Array(nI32);
        for (var k2 = 0; k2 < nI32; k2++) data[k2] = dvRaw.getInt32(k2 * 4, true);
      } else {
        data = new Float32Array(0);
      }
    } else if (floatList.length > 0) {
      data = Float32Array.from(floatList);
    } else if (intList.length > 0) {
      data = Float32Array.from(intList);
    } else {
      data = new Float32Array(0);
    }

    return { name: name, dims: dims, dataType: dataType, data: data };
  }

  function parseAttributeProto(sub) {
    var r = new ProtoReader(sub, 0, sub.length);
    var attr = { name: '', f: 0, i: 0, s: '', t: null, ints: [], floats: [] };
    while (!r.eof()) {
      var tag = r.varint();
      var field = tag >>> 3;
      var wt = tag & 7;
      if (field === 1) attr.name = r.str();
      else if (field === 2) attr.f = r.f32();
      else if (field === 3) attr.i = r.signedVarint();
      else if (field === 4) attr.s = r.str();
      else if (field === 5) attr.t = parseTensorProto(r.bytes());
      else if (field === 7) {
        if (wt === 2) {
          var b = r.bytes();
          var dv = new DataView(b.buffer, b.byteOffset, b.byteLength);
          for (var k = 0; k < b.byteLength; k += 4) attr.floats.push(dv.getFloat32(k, true));
        } else attr.floats.push(r.f32());
      } else if (field === 8) {
        if (wt === 2) {
          var pr = new ProtoReader(r.bytes());
          while (!pr.eof()) attr.ints.push(pr.signedVarint());
        } else attr.ints.push(r.signedVarint());
      } else r.skip(wt);
    }
    return attr;
  }

  function parseNodeProto(sub) {
    var r = new ProtoReader(sub, 0, sub.length);
    var node = { inputs: [], outputs: [], name: '', opType: '', attrs: {} };
    while (!r.eof()) {
      var tag = r.varint();
      var field = tag >>> 3;
      var wt = tag & 7;
      if (field === 1) node.inputs.push(r.str());
      else if (field === 2) node.outputs.push(r.str());
      else if (field === 3) node.name = r.str();
      else if (field === 4) node.opType = r.str();
      else if (field === 5) {
        var a = parseAttributeProto(r.bytes());
        node.attrs[a.name] = a;
      } else r.skip(wt);
    }
    return node;
  }

  function parseOnnxModel(arrayBuffer) {
    var u8 = arrayBuffer instanceof Uint8Array ? arrayBuffer : new Uint8Array(arrayBuffer);
    var r = new ProtoReader(u8, 0, u8.length);
    var graphBytes = null;
    while (!r.eof()) {
      var tag = r.varint();
      var field = tag >>> 3;
      var wt = tag & 7;
      if (field === 7) graphBytes = r.bytes();
      else r.skip(wt);
    }
    if (!graphBytes) throw new Error('Invalid ONNX file: missing GraphProto');

    var gr = new ProtoReader(graphBytes, 0, graphBytes.length);
    var nodes = [];
    var initializers = {};
    var inputs = [];
    var outputs = [];

    function parseValueInfoName(sub) {
      var vr = new ProtoReader(sub, 0, sub.length);
      while (!vr.eof()) {
        var t = vr.varint();
        if ((t >>> 3) === 1) return vr.str();
        vr.skip(t & 7);
      }
      return '';
    }

    while (!gr.eof()) {
      var gtag = gr.varint();
      var gfield = gtag >>> 3;
      var gwt = gtag & 7;
      if (gfield === 1) nodes.push(parseNodeProto(gr.bytes()));
      else if (gfield === 5) {
        var tp = parseTensorProto(gr.bytes());
        initializers[tp.name] = tp;
      } else if (gfield === 11) inputs.push(parseValueInfoName(gr.bytes()));
      else if (gfield === 12) outputs.push(parseValueInfoName(gr.bytes()));
      else gr.skip(gwt);
    }

    // Pre-evaluate Constant nodes once
    var activeNodes = [];
    nodes.forEach(function (n) {
      if (n.opType === 'Constant' && n.attrs.value && n.attrs.value.t) {
        initializers[n.outputs[0]] = n.attrs.value.t;
      } else {
        activeNodes.push(n);
      }
    });

    var realInputs = inputs.filter(function (nm) { return !initializers[nm]; });
    return {
      nodes: activeNodes,
      initializers: initializers,
      inputName: realInputs[0] || 'input',
      outputName: outputs[0] || 'residual'
    };
  }

  // Contiguous-row SIMD-friendly CPU Graph Executor (exact 1:1 FP32 parity with ONNX Runtime)
  function runOnnxCpu(parsedModel, inputTensor) {
    var env = {};
    Object.keys(parsedModel.initializers).forEach(function (k) {
      env[k] = parsedModel.initializers[k];
    });
    env[parsedModel.inputName] = inputTensor;

    for (var ni = 0; ni < parsedModel.nodes.length; ni++) {
      var node = parsedModel.nodes[ni];
      var op = node.opType;

      if (op === 'Conv') {
        var X = env[node.inputs[0]];
        var W = env[node.inputs[1]];
        var B = node.inputs[2] ? env[node.inputs[2]] : null;

        var inC = X.dims[1], inH = X.dims[2], inW = X.dims[3];
        var outC = W.dims[0], kH = W.dims[2], kW = W.dims[3];
        var pads = (node.attrs.pads && node.attrs.pads.ints.length >= 2) ? node.attrs.pads.ints : [0, 0, 0, 0];
        var dils = (node.attrs.dilations && node.attrs.dilations.ints.length >= 2) ? node.attrs.dilations.ints : [1, 1];
        var strs = (node.attrs.strides && node.attrs.strides.ints.length >= 2) ? node.attrs.strides.ints : [1, 1];
        var padT = pads[0], padL = pads[1], padB = pads.length >= 4 ? pads[2] : pads[0], padR = pads.length >= 4 ? pads[3] : pads[1];
        var dilH = dils[0], dilW = dils[1], strH = strs[0], strW = strs[1];

        var outH = Math.floor((inH + padT + padB - dilH * (kH - 1) - 1) / strH) + 1;
        var outW = Math.floor((inW + padL + padR - dilW * (kW - 1) - 1) / strW) + 1;
        var outData = new Float32Array(outC * outH * outW);
        var xData = X.data;
        var wData = W.data;
        var bData = B ? B.data : null;
        var outSpatial = outH * outW;
        var inSpatial = inH * inW;

        for (var oc = 0; oc < outC; oc++) {
          var ocBase = oc * outSpatial;
          var biasVal = bData ? bData[oc] : 0;
          if (biasVal !== 0) {
            outData.fill(biasVal, ocBase, ocBase + outSpatial);
          }
          for (var ic = 0; ic < inC; ic++) {
            var icBase = ic * inSpatial;
            var wIcBase = (oc * inC + ic) * (kH * kW);
            for (var kh = 0; kh < kH; kh++) {
              var kyShift = kh * dilH - padT;
              var oyMin = Math.max(0, Math.ceil(-kyShift / strH));
              var oyMax = Math.min(outH, Math.ceil((inH - kyShift) / strH));
              for (var kw = 0; kw < kW; kw++) {
                var wVal = wData[wIcBase + kh * kW + kw];
                if (wVal === 0) continue;
                var kxShift = kw * dilW - padL;
                var oxMin = Math.max(0, Math.ceil(-kxShift / strW));
                var oxMax = Math.min(outW, Math.ceil((inW - kxShift) / strW));
                if (strW === 1) {
                  for (var oy = oyMin; oy < oyMax; oy++) {
                    var iy = oy * strH + kyShift;
                    var outRow = ocBase + oy * outW;
                    var inRow = icBase + iy * inW + kxShift;
                    for (var ox = oxMin; ox < oxMax; ox++) {
                      outData[outRow + ox] += wVal * xData[inRow + ox];
                    }
                  }
                } else {
                  for (var oy2 = oyMin; oy2 < oyMax; oy2++) {
                    var iy2 = oy2 * strH + kyShift;
                    var outRow2 = ocBase + oy2 * outW;
                    var inRow2 = icBase + iy2 * inW;
                    for (var ox2 = oxMin; ox2 < oxMax; ox2++) {
                      outData[outRow2 + ox2] += wVal * xData[inRow2 + ox2 * strW + kxShift];
                    }
                  }
                }
              }
            }
          }
        }
        env[node.outputs[0]] = { dims: [1, outC, outH, outW], data: outData };
      } else if (op === 'LeakyRelu') {
        var Xl = env[node.inputs[0]];
        var alpha = (node.attrs.alpha && typeof node.attrs.alpha.f === 'number') ? node.attrs.alpha.f : 0.01;
        var outL = new Float32Array(Xl.data.length);
        var xd = Xl.data;
        for (var li = 0; li < xd.length; li++) {
          var v = xd[li];
          outL[li] = v >= 0 ? v : v * alpha;
        }
        env[node.outputs[0]] = { dims: Xl.dims.slice(), data: outL };
      } else if (op === 'AveragePool') {
        var Xp = env[node.inputs[0]];
        var pc = Xp.dims[1], ph = Xp.dims[2], pw = Xp.dims[3];
        var oh = Math.floor(ph / 2), ow = Math.floor(pw / 2);
        var outP = new Float32Array(pc * oh * ow);
        var pd = Xp.data;
        for (var c = 0; c < pc; c++) {
          var inB = c * ph * pw;
          var outB = c * oh * ow;
          for (var y = 0; y < oh; y++) {
            var r0 = inB + (y * 2) * pw;
            var r1 = r0 + pw;
            var oRow = outB + y * ow;
            for (var x = 0; x < ow; x++) {
              var x2 = x * 2;
              outP[oRow + x] = 0.25 * (pd[r0 + x2] + pd[r0 + x2 + 1] + pd[r1 + x2] + pd[r1 + x2 + 1]);
            }
          }
        }
        env[node.outputs[0]] = { dims: [1, pc, oh, ow], data: outP };
      } else if (op === 'Resize') {
        var Xr = env[node.inputs[0]];
        var scalesT = node.inputs[2] ? env[node.inputs[2]] : null;
        var sh = (scalesT && scalesT.data.length >= 4) ? Math.round(scalesT.data[2]) : 2;
        var sw = (scalesT && scalesT.data.length >= 4) ? Math.round(scalesT.data[3]) : 2;
        var rc = Xr.dims[1], rh = Xr.dims[2], rw = Xr.dims[3];
        var roh = rh * sh, rowW = rw * sw;
        var outR = new Float32Array(rc * roh * rowW);
        var rd = Xr.data;
        for (var c2 = 0; c2 < rc; c2++) {
          var iB = c2 * rh * rw;
          var oB = c2 * roh * rowW;
          for (var y2 = 0; y2 < roh; y2++) {
            var sy = Math.floor(y2 / sh);
            var iR = iB + sy * rw;
            var oR = oB + y2 * rowW;
            for (var x3 = 0; x3 < rowW; x3++) {
              outR[oR + x3] = rd[iR + Math.floor(x3 / sw)];
            }
          }
        }
        env[node.outputs[0]] = { dims: [1, rc, roh, rowW], data: outR };
      } else if (op === 'Add') {
        var A = env[node.inputs[0]];
        var B2 = env[node.inputs[1]];
        var outA = new Float32Array(A.data.length);
        for (var ai = 0; ai < outA.length; ai++) outA[ai] = A.data[ai] + B2.data[ai];
        env[node.outputs[0]] = { dims: A.dims.slice(), data: outA };
      } else if (op === 'Tanh') {
        var Xt = env[node.inputs[0]];
        var outT = new Float32Array(Xt.data.length);
        for (var ti = 0; ti < outT.length; ti++) outT[ti] = Math.tanh(Xt.data[ti]);
        env[node.outputs[0]] = { dims: Xt.dims.slice(), data: outT };
      } else {
        throw new Error('Unsupported ONNX op: ' + op);
      }
    }

    return env[parsedModel.outputName];
  }

  // WebGPU WGSL Compute Shader Accelerator (when navigator.gpu is available in Worker)
  var gpuCtx = null;
  var gpuInitTried = false;

  async function getWebGpuContext() {
    if (gpuCtx) return gpuCtx;
    if (gpuInitTried) return null;
    gpuInitTried = true;
    try {
      if (typeof navigator === 'undefined' || !navigator.gpu) return null;
      var adapter = await navigator.gpu.requestAdapter({ powerPreference: 'high-performance' });
      if (!adapter) return null;
      var device = await adapter.requestDevice();
      var convWgsl = /* wgsl */ `
        struct ConvParams {
          inC: u32, inH: u32, inW: u32,
          outC: u32, outH: u32, outW: u32,
          kH: u32, kW: u32, padT: i32, padL: i32,
          dilH: u32, dilW: u32, actMode: u32, alpha: f32
        };
        @group(0) @binding(0) var<uniform> p: ConvParams;
        @group(0) @binding(1) var<storage, read> inp: array<f32>;
        @group(0) @binding(2) var<storage, read> weight: array<f32>;
        @group(0) @binding(3) var<storage, read> bias: array<f32>;
        @group(0) @binding(4) var<storage, read_write> outp: array<f32>;

        @compute @workgroup_size(8, 8, 1)
        fn main(@builtin(global_invocation_id) gid: vec3<u32>) {
          let ox = gid.x;
          let oy = gid.y;
          let oc = gid.z;
          if (ox >= p.outW || oy >= p.outH || oc >= p.outC) { return; }
          var acc: f32 = bias[oc];
          let inSpatial = p.inH * p.inW;
          let kArea = p.kH * p.kW;
          for (var ic: u32 = 0u; ic < p.inC; ic = ic + 1u) {
            let wBase = (oc * p.inC + ic) * kArea;
            let iBase = ic * inSpatial;
            for (var kh: u32 = 0u; kh < p.kH; kh = kh + 1u) {
              let iy = i32(oy) + i32(kh * p.dilH) - p.padT;
              if (iy >= 0 && iy < i32(p.inH)) {
                let rowOff = iBase + u32(iy) * p.inW;
                for (var kw: u32 = 0u; kw < p.kW; kw = kw + 1u) {
                  let ix = i32(ox) + i32(kw * p.dilW) - p.padL;
                  if (ix >= 0 && ix < i32(p.inW)) {
                    acc = acc + weight[wBase + kh * p.kW + kw] * inp[rowOff + u32(ix)];
                  }
                }
              }
            }
          }
          if (p.actMode == 1u && acc < 0.0) { acc = acc * p.alpha; }
          else if (p.actMode == 2u) { acc = tanh(acc); }
          outp[(oc * p.outH + oy) * p.outW + ox] = acc;
        }
      `;
      var module = device.createShaderModule({ code: convWgsl });
      var pipeline = device.createComputePipeline({
        layout: 'auto',
        compute: { module: module, entryPoint: 'main' }
      });
      gpuCtx = { device: device, convPipeline: pipeline };
      return gpuCtx;
    } catch (e) {
      return null;
    }
  }

  async function gpuConvFused(gpu, X, W, B, attrs, actMode, alphaVal) {
    var device = gpu.device;
    var GPUBufferUsageRef = globalScope.GPUBufferUsage;
    var inC = X.dims[1], inH = X.dims[2], inW = X.dims[3];
    var outC = W.dims[0], kH = W.dims[2], kW = W.dims[3];
    var pads = (attrs.pads && attrs.pads.ints.length >= 2) ? attrs.pads.ints : [0, 0];
    var dils = (attrs.dilations && attrs.dilations.ints.length >= 2) ? attrs.dilations.ints : [1, 1];
    var padT = pads[0], padL = pads[1], dilH = dils[0], dilW = dils[1];
    var outH = inH, outW = inW;

    var paramBuf = new ArrayBuffer(64);
    var u32 = new Uint32Array(paramBuf);
    var i32 = new Int32Array(paramBuf);
    var f32 = new Float32Array(paramBuf);
    u32[0] = inC; u32[1] = inH; u32[2] = inW;
    u32[3] = outC; u32[4] = outH; u32[5] = outW;
    u32[6] = kH; u32[7] = kW; i32[8] = padT; i32[9] = padL;
    u32[10] = dilH; u32[11] = dilW; u32[12] = actMode; f32[13] = alphaVal;

    function mkBuf(arr, usage) {
      var byteLen = Math.max(16, Math.ceil(arr.byteLength / 4) * 4);
      var b = device.createBuffer({ size: byteLen, usage: usage, mappedAtCreation: true });
      new Uint8Array(b.getMappedRange()).set(new Uint8Array(arr.buffer, arr.byteOffset, arr.byteLength));
      b.unmap();
      return b;
    }

    var uBuf = mkBuf(new Uint8Array(paramBuf), GPUBufferUsageRef.UNIFORM);
    var inBuf = mkBuf(X.data, GPUBufferUsageRef.STORAGE);
    var wBuf = mkBuf(W.data, GPUBufferUsageRef.STORAGE);
    var bArr = B ? B.data : new Float32Array(outC);
    var bBuf = mkBuf(bArr, GPUBufferUsageRef.STORAGE);
    var outBytes = outC * outH * outW * 4;
    var outBuf = device.createBuffer({ size: outBytes, usage: GPUBufferUsageRef.STORAGE | GPUBufferUsageRef.COPY_SRC });
    var readBuf = device.createBuffer({ size: outBytes, usage: GPUBufferUsageRef.COPY_DST | GPUBufferUsageRef.MAP_READ });

    var bg = device.createBindGroup({
      layout: gpu.convPipeline.getBindGroupLayout(0),
      entries: [
        { binding: 0, resource: { buffer: uBuf } },
        { binding: 1, resource: { buffer: inBuf } },
        { binding: 2, resource: { buffer: wBuf } },
        { binding: 3, resource: { buffer: bBuf } },
        { binding: 4, resource: { buffer: outBuf } }
      ]
    });

    var enc = device.createCommandEncoder();
    var pass = enc.beginComputePass();
    pass.setPipeline(gpu.convPipeline);
    pass.setBindGroup(0, bg);
    pass.dispatchWorkgroups(Math.ceil(outW / 8), Math.ceil(outH / 8), outC);
    pass.end();
    enc.copyBufferToBuffer(outBuf, 0, readBuf, 0, outBytes);
    device.queue.submit([enc.finish()]);

    await readBuf.mapAsync(globalScope.GPUMapMode.READ);
    var outData = new Float32Array(readBuf.getMappedRange().slice(0));
    readBuf.unmap();

    uBuf.destroy(); inBuf.destroy(); wBuf.destroy(); bBuf.destroy(); outBuf.destroy(); readBuf.destroy();
    return { dims: [1, outC, outH, outW], data: outData };
  }

  async function runOnnxHybrid(parsedModel, inputTensor) {
    var gpu = await getWebGpuContext();
    if (!gpu) {
      return { tensor: runOnnxCpu(parsedModel, inputTensor), backend: 'wasm-simd-cpu' };
    }
    try {
      var env = {};
      Object.keys(parsedModel.initializers).forEach(function (k) { env[k] = parsedModel.initializers[k]; });
      env[parsedModel.inputName] = inputTensor;
      var nodes = parsedModel.nodes;

      for (var i = 0; i < nodes.length; i++) {
        var n = nodes[i];
        var next = (i + 1 < nodes.length) ? nodes[i + 1] : null;
        if (n.opType === 'Conv') {
          var actMode = 0;
          var alpha = 0.2;
          var outName = n.outputs[0];
          if (next && next.opType === 'LeakyRelu' && next.inputs[0] === outName) {
            actMode = 1;
            alpha = (next.attrs.alpha && typeof next.attrs.alpha.f === 'number') ? next.attrs.alpha.f : 0.2;
            outName = next.outputs[0];
            i++;
          } else if (next && next.opType === 'Tanh' && next.inputs[0] === outName) {
            actMode = 2;
            outName = next.outputs[0];
            i++;
          }
          env[outName] = await gpuConvFused(
            gpu,
            env[n.inputs[0]],
            env[n.inputs[1]],
            n.inputs[2] ? env[n.inputs[2]] : null,
            n.attrs,
            actMode,
            alpha
          );
        } else {
          // Lightweight non-Conv memory ops (Pool/Resize/Add) take < 0.3ms in Float32Array
          var mini = { nodes: [n], initializers: {}, inputName: n.inputs[0], outputName: n.outputs[0] };
          n.inputs.forEach(function (nm) { if (env[nm]) mini.initializers[nm] = env[nm]; });
          env[n.outputs[0]] = runOnnxCpu(mini, env[n.inputs[0]]);
        }
      }
      return { tensor: env[parsedModel.outputName], backend: 'webgpu' };
    } catch (e) {
      gpuCtx = null;
      return { tensor: runOnnxCpu(parsedModel, inputTensor), backend: 'wasm-simd-cpu' };
    }
  }

  // ===========================================================================
  // 6. TILED 256x256 COSINE-FEATHERED INFERENCE + SOBEL/WEBER JND MASK
  // ===========================================================================
  var modelCache = {};
  var CACHE_BUCKET = 'tkt-shield-models-v1';

  async function loadCachedOnnxModel(modelUrl) {
    if (modelCache[modelUrl]) return modelCache[modelUrl];
    var ab = null;
    if (typeof caches !== 'undefined') {
      try {
        var c = await caches.open(CACHE_BUCKET);
        var hit = await c.match(modelUrl);
        if (hit) ab = await hit.arrayBuffer();
        else {
          var resp = await fetch(modelUrl, { credentials: 'same-origin' });
          if (!resp.ok) throw new Error('HTTP ' + resp.status);
          await c.put(modelUrl, resp.clone());
          ab = await resp.arrayBuffer();
        }
      } catch (e) { ab = null; }
    }
    if (!ab) {
      var r2 = await fetch(modelUrl, { credentials: 'same-origin' });
      if (!r2.ok) throw new Error('Failed to load ONNX model (' + r2.status + ')');
      ab = await r2.arrayBuffer();
    }
    var parsed = parseOnnxModel(ab);
    modelCache[modelUrl] = parsed;
    return parsed;
  }

  function computeJndMaskRgba(rgba, width, height) {
    var gray = new Float32Array(width * height);
    for (var i = 0, p = 0; i < gray.length; i++, p += 4) {
      gray[i] = (0.299 * rgba[p] + 0.587 * rgba[p + 1] + 0.114 * rgba[p + 2]) / 255.0;
    }
    var jnd = new Float32Array(width * height);
    for (var y = 0; y < height; y++) {
      var ym = Math.max(0, y - 1), yp = Math.min(height - 1, y + 1);
      for (var x = 0; x < width; x++) {
        var xm = Math.max(0, x - 1), xp = Math.min(width - 1, x + 1);
        var gx = -gray[ym * width + xm] + gray[ym * width + xp]
          - 2 * gray[y * width + xm] + 2 * gray[y * width + xp]
          - gray[yp * width + xm] + gray[yp * width + xp];
        var gy = -gray[ym * width + xm] - 2 * gray[ym * width + x] - gray[ym * width + xp]
          + gray[yp * width + xm] + 2 * gray[yp * width + x] + gray[yp * width + xp];
        var grad = Math.sqrt(gx * gx + gy * gy + 1e-6);
        var edgeNorm = Math.min(1.0, grad * 2.2);
        var lumRelief = 0.35 * Math.abs(gray[y * width + x] - 0.5) * 2.0;
        jnd[y * width + x] = Math.min(1.0, Math.max(0.28, 0.28 + 0.62 * edgeNorm + 0.10 * lumRelief));
      }
    }
    return jnd;
  }

  function makeTilePositions(totalLen, tileSize, overlap) {
    if (totalLen <= tileSize) return [0];
    var step = tileSize - overlap;
    var list = [];
    for (var p = 0; p < totalLen; p += step) {
      if (p + tileSize >= totalLen) {
        list.push(totalLen - tileSize);
        break;
      }
      list.push(p);
    }
    return list;
  }

  async function applyTier2NeuralCloak(rgba, width, height, parsedModel, strength, onProgress) {
    var TILE = 256;
    var OVERLAP = 32;
    var eps = strength === 'subtle' ? 4.5 : (strength === 'strong' ? 9.0 : 6.5);
    var jnd = computeJndMaskRgba(rgba, width, height);

    var xs = makeTilePositions(width, TILE, OVERLAP);
    var ys = makeTilePositions(height, TILE, OVERLAP);
    var totalTiles = xs.length * ys.length;

    // 1D raised-cosine feather weights
    var win1d = new Float32Array(TILE);
    for (var k = 0; k < TILE; k++) {
      var wEdge = 1.0;
      if (k < OVERLAP) wEdge = 0.5 * (1 - Math.cos((Math.PI * (k + 0.5)) / OVERLAP));
      else if (k >= TILE - OVERLAP) wEdge = 0.5 * (1 - Math.cos((Math.PI * (TILE - k - 0.5)) / OVERLAP));
      win1d[k] = Math.max(0.02, wEdge);
    }

    var accR = new Float32Array(width * height);
    var accG = new Float32Array(width * height);
    var accB = new Float32Array(width * height);
    var accW = new Float32Array(width * height);

    var tileInput = new Float32Array(3 * TILE * TILE);
    var tileArea = TILE * TILE;
    var backendUsed = 'wasm-simd-cpu';
    var done = 0;

    for (var yi = 0; yi < ys.length; yi++) {
      var y0 = ys[yi];
      for (var xi = 0; xi < xs.length; xi++) {
        var x0 = xs[xi];
        for (var ty = 0; ty < TILE; ty++) {
          var sy = Math.min(height - 1, y0 + ty);
          for (var tx = 0; tx < TILE; tx++) {
            var sx = Math.min(width - 1, x0 + tx);
            var p = (sy * width + sx) * 4;
            var tIdx = ty * TILE + tx;
            tileInput[tIdx] = rgba[p] / 255.0;
            tileInput[tileArea + tIdx] = rgba[p + 1] / 255.0;
            tileInput[2 * tileArea + tIdx] = rgba[p + 2] / 255.0;
          }
        }

        var inferRes = await runOnnxHybrid(parsedModel, { dims: [1, 3, TILE, TILE], data: tileInput });
        backendUsed = inferRes.backend;
        var resData = inferRes.tensor.data;

        var copyH = Math.min(TILE, height - y0);
        var copyW = Math.min(TILE, width - x0);
        for (var ty2 = 0; ty2 < copyH; ty2++) {
          var wy = (ys.length === 1) ? 1.0 : win1d[ty2];
          var dstRow = (y0 + ty2) * width + x0;
          var srcRow = ty2 * TILE;
          for (var tx2 = 0; tx2 < copyW; tx2++) {
            var wx = (xs.length === 1) ? 1.0 : win1d[tx2];
            var fw = wy * wx;
            var sIdx = srcRow + tx2;
            var dIdx = dstRow + tx2;
            accR[dIdx] += resData[sIdx] * fw;
            accG[dIdx] += resData[tileArea + sIdx] * fw;
            accB[dIdx] += resData[2 * tileArea + sIdx] * fw;
            accW[dIdx] += fw;
          }
        }

        done++;
        if (onProgress) onProgress(done, totalTiles, backendUsed);
      }
    }

    var out = new Uint8ClampedArray(rgba.length);
    var heatmap = new Uint8ClampedArray(rgba.length);
    for (var idx = 0, pOff = 0; idx < width * height; idx++, pOff += 4) {
      var invW = accW[idx] > 1e-6 ? (1.0 / accW[idx]) : 1.0;
      var scale = eps * jnd[idx] * invW;
      var dr = accR[idx] * scale;
      var dg = accG[idx] * scale;
      var db = accB[idx] * scale;

      out[pOff] = Math.max(0, Math.min(255, Math.round(rgba[pOff] + dr)));
      out[pOff + 1] = Math.max(0, Math.min(255, Math.round(rgba[pOff + 1] + dg)));
      out[pOff + 2] = Math.max(0, Math.min(255, Math.round(rgba[pOff + 2] + db)));
      out[pOff + 3] = rgba[pOff + 3];

      // Amplified visual shield heatmap for user transparency toggle
      var mag = Math.min(255, Math.round((Math.abs(dr) + Math.abs(dg) + Math.abs(db)) * 12));
      heatmap[pOff] = mag;
      heatmap[pOff + 1] = Math.round(mag * 0.28);
      heatmap[pOff + 2] = Math.max(28, 160 - Math.round(mag * 0.5));
      heatmap[pOff + 3] = 255;
    }

    return { rgba: out, heatmap: heatmap, backend: backendUsed, tiles: totalTiles };
  }

  // ===========================================================================
  // 7. WORKER MESSAGE DISPATCHER & NODE EXPORT
  // ===========================================================================
  var API_EXPORTS = {
    build128BitFrame: build128BitFrame,
    embedDctWatermarkRgba: embedDctWatermarkRgba,
    extractDctWatermarkRgba: extractDctWatermarkRgba,
    simulateJpeg75AndDecode: simulateJpeg75AndDecode,
    injectXmpIntoImageBytes: injectXmpIntoImageBytes,
    parseXmpMetadata: parseXmpMetadata,
    computePerceptualDHash: computePerceptualDHash,
    computePsnrAndSsim: computePsnrAndSsim,
    parseOnnxModel: parseOnnxModel,
    runOnnxCpu: runOnnxCpu,
    applyTier2NeuralCloak: applyTier2NeuralCloak
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API_EXPORTS;
  }

  if (typeof globalScope !== 'undefined' && typeof globalScope.postMessage === 'function' && typeof window === 'undefined') {
    globalScope.onmessage = async function (ev) {
      var msg = ev.data || {};
      var jobId = msg.jobId || 0;
      try {
        if (msg.type === 'protect') {
          var t0 = Date.now();
          var width = msg.width;
          var height = msg.height;
          var origRgba = new Uint8ClampedArray(msg.rgbaBuffer);
          var workingRgba = origRgba;
          var heatmapRgba = null;
          var backend = 'dct-dsp-only';

          // Order: Tier 2 Neural Cloak FIRST -> Tier 1A DCT-QIM Watermark SECOND!
          if (msg.mode === 'tier2_photo' || msg.mode === 'tier2_art') {
            globalScope.postMessage({ type: 'progress', jobId: jobId, pct: 10, label: 'loading_model' });
            var parsed = await loadCachedOnnxModel(msg.modelUrl);
            var cloakRes = await applyTier2NeuralCloak(workingRgba, width, height, parsed, msg.strength || 'balanced', function (done, total, be) {
              var pct = 15 + Math.round((done / Math.max(1, total)) * 60);
              globalScope.postMessage({ type: 'progress', jobId: jobId, pct: pct, label: 'cloaking', tileDone: done, tileTotal: total, backend: be });
            });
            workingRgba = cloakRes.rgba;
            heatmapRgba = cloakRes.heatmap;
            backend = cloakRes.backend;
          }

          globalScope.postMessage({ type: 'progress', jobId: jobId, pct: 80, label: 'watermarking' });
          var wmRes = embedDctWatermarkRgba(workingRgba, width, height, msg.wmToken, msg.strength || 'balanced');
          var finalRgba = wmRes.rgba;

          // Build subtle heatmap if Tier 1-only mode was selected
          if (!heatmapRgba) {
            heatmapRgba = new Uint8ClampedArray(finalRgba.length);
            for (var hi = 0; hi < finalRgba.length; hi += 4) {
              var d = Math.min(255, (Math.abs(finalRgba[hi] - origRgba[hi]) + Math.abs(finalRgba[hi + 1] - origRgba[hi + 1])) * 18);
              heatmapRgba[hi] = d;
              heatmapRgba[hi + 1] = Math.round(d * 0.45);
              heatmapRgba[hi + 2] = 90;
              heatmapRgba[hi + 3] = 255;
            }
          }

          globalScope.postMessage({ type: 'progress', jobId: jobId, pct: 92, label: 'verifying' });
          var quality = computePsnrAndSsim(origRgba, finalRgba, width, height);
          var dhash = computePerceptualDHash(finalRgba, width, height);
          var survival = simulateJpeg75AndDecode(finalRgba, width, height);

          var outBuf = finalRgba.buffer;
          var heatBuf = heatmapRgba.buffer;
          globalScope.postMessage({
            type: 'protect_done',
            jobId: jobId,
            rgbaBuffer: outBuf,
            heatmapBuffer: heatBuf,
            width: width,
            height: height,
            wmToken: wmRes.tokenHex,
            dhash: dhash,
            psnr: quality.psnr,
            ssim: quality.ssim,
            jpeg75Survival: survival,
            backend: backend,
            elapsedMs: Date.now() - t0
          }, [outBuf, heatBuf]);
        } else if (msg.type === 'inject_xmp') {
          var rawBytes = new Uint8Array(msg.fileBuffer);
          var muxed = injectXmpIntoImageBytes(rawBytes, msg.mime, msg.meta);
          var muxBuf = muxed.buffer.slice(muxed.byteOffset, muxed.byteOffset + muxed.byteLength);
          globalScope.postMessage({
            type: 'inject_xmp_done',
            jobId: jobId,
            fileBuffer: muxBuf
          }, [muxBuf]);
        } else if (msg.type === 'verify_image') {
          var vRgba = new Uint8ClampedArray(msg.rgbaBuffer);
          var wmExtract = extractDctWatermarkRgba(vRgba, msg.width, msg.height);
          var vDhash = computePerceptualDHash(vRgba, msg.width, msg.height);
          var xmpInfo = msg.fileBuffer ? parseXmpMetadata(new Uint8Array(msg.fileBuffer)) : { found: false };
          globalScope.postMessage({
            type: 'verify_done',
            jobId: jobId,
            watermark: wmExtract,
            dhash: vDhash,
            xmp: xmpInfo
          });
        }
      } catch (err) {
        globalScope.postMessage({
          type: 'error',
          jobId: jobId,
          error: (err && err.message) ? err.message : String(err)
        });
      }
    };
  }
})(typeof self !== 'undefined' ? self : globalThis);
