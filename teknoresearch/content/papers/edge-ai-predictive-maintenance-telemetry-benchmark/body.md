## Experimental Scope & Hardware Matrix

Industrial predictive maintenance pipelines require deterministic anomaly scoring at `1 kHz` to `4 kHz` accelerometer sampling rates. Transmitting raw waveform frames directly across cellular or multi-hop Wi-Fi backhaul degrades quickly under packet loss. We benchmarked three compact ARM64 industrial gateways inside an environmental test chamber stabilized at `45C`.

| Gateway Class | CPU Architecture | RAM | Runtime Engine | Peak Envelope |
| :--- | :--- | :--- | :--- | :--- |
| Node Tier A | Quad Cortex-A55 1.8 GHz | 2 GB LPDDR4 | ONNX Runtime CPU | 7.5 W |
| Node Tier B | Quad Cortex-A72 1.5 GHz | 4 GB LPDDR4 | ONNX Runtime + NEON | 11.2 W |
| Node Tier C | Octa Cortex-A76 + NPU | 8 GB LPDDR4X | TFLite Delegate | 14.8 W |

## Quantization vs. Latency Results

Using a 60-day rotating machinery dataset (bearings, induction pumps, and HVAC chillers), models were evaluated across `100,000` consecutive 250 ms feature windows:

1. **FP32 Baseline (Tier B):** `18.4 ms` median, `29.1 ms` p99 latency, `96.4%` macro F1.
2. **INT8 Static Quantization (Tier B):** `5.2 ms` median, `8.5 ms` p99 latency, `95.9%` macro F1.
3. **NPU Delegate (Tier C):** `2.1 ms` median, `3.4 ms` p99 latency, `95.8%` macro F1.

## Bandwidth Reduction Policy

Instead of publishing raw sensor telemetry continuously, gateways store rolling 60-second ring buffers locally in volatile memory and transmit only:

- Periodic 5-minute health summaries (`~420 bytes` compressed JSON).
- Full 10-second pre/post anomaly waveform slices exclusively when score exceeds `0.78` confidence threshold.

## Deployment Guidance

For retrofitting existing production lines without dedicated NPU silicon, **Tier B (Cortex-A72)** running static INT8 ONNX models provides the optimal balance of cost, thermal stability, and sub-10 ms p99 determinism.
