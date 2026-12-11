## Cakupan Pengujian & Matriks Perangkat Keras

Sistem *predictive maintenance* industri memerlukan penilaian anomali yang konsisten pada laju sampling sensor getaran `1 kHz` hingga `4 kHz`. Mengirimkan gelombang mentah terus-menerus ke cloud cepat terganggu saat jaringan seluler atau Wi-Fi mengalami gangguan. Tim kami menguji tiga kelas gateway ARM64 tanpa kipas di ruang uji suhu `45°C`.

| Kelas Gateway | Arsitektur CPU | RAM | Mesin Runtime | Daya Puncak |
| :--- | :--- | :--- | :--- | :--- |
| Tier A | Quad Cortex-A55 1,8 GHz | 2 GB LPDDR4 | ONNX Runtime CPU | 7,5 W |
| Tier B | Quad Cortex-A72 1,5 GHz | 4 GB LPDDR4 | ONNX Runtime + NEON | 11,2 W |
| Tier C | Octa Cortex-A76 + NPU | 8 GB LPDDR4X | TFLite Delegate | 14,8 W |

## Hasil Latensi & Kuantisasi

Menggunakan dataset mesin berputar 60 hari diuji pada `100.000` jendela berurutan 250 ms:

1. **FP32 Baseline (Tier B):** median `18,4 ms`, p99 `29,1 ms`, F1 `96,4%`.
2. **INT8 Static Quantization (Tier B):** median `5,2 ms`, p99 `8,5 ms`, F1 `95,9%`.
3. **NPU Delegate (Tier C):** median `2,1 ms`, p99 `3,4 ms`, F1 `95,8%`.

## Rekomendasi Implementasi

Untuk pabrik yang memperbarui sistem lama tanpa chip NPU khusus, **Tier B (Cortex-A72)** dengan model INT8 statis memberikan keseimbangan terbaik antara biaya perangkat, kestabilan suhu, dan determinisme di bawah `10 ms`.
