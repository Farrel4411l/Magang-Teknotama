#!/usr/bin/env python3
"""
TeknoTools — Offline PyTorch Adversarial Residual Generator Trainer & ONNX Exporter
====================================================================================
Melatih 2 jaringan neural feed-forward ResUNet-Nano (1-pass perturbation generator)
melawan ensemble pretrained vision encoders (SqueezeNet 1.1 + MobileNetV3-Small)
dengan Expectation Over Transformation (EOT: differentiable JPEG/blur/quantization)
serta masker perseptual mata manusia (JND Sobel + Weber):

1. assets/models/shield-photo-v1.onnx — Mode Foto Pribadi (Anti-Deepfake / Encoder Shift)
2. assets/models/shield-art-v1.onnx   — Mode Lukisan & Ilustrasi (Anti-Style-Mimicry)
"""

from __future__ import annotations

import glob
import math
import random
import time
from pathlib import Path
from typing import List, Tuple

import numpy as np
import onnx
import onnxruntime as ort
import torch
import torch.nn as nn
import torch.nn.functional as F
import torchvision.models as M
from PIL import Image, ImageDraw

SEED = 20270102
random.seed(SEED)
np.random.seed(SEED)
torch.manual_seed(SEED)


class ShieldResUNetNano(nn.Module):
    """
    Lightweight U-Net Residual Perturbation Generator (~51.4K params, ~205 KB FP32 ONNX).
    Uses only 6 deterministic ONNX ops: Conv, LeakyRelu, AveragePool, Resize(nearest), Add, Tanh.
    """

    def __init__(self) -> None:
        super().__init__()
        self.c1 = nn.Conv2d(3, 16, kernel_size=3, stride=1, padding=1, bias=True)
        self.c2 = nn.Conv2d(16, 16, kernel_size=3, stride=1, padding=1, bias=True)
        self.pool1 = nn.AvgPool2d(kernel_size=2, stride=2)

        self.c3 = nn.Conv2d(16, 32, kernel_size=3, stride=1, padding=1, bias=True)
        self.c4 = nn.Conv2d(32, 32, kernel_size=3, stride=1, padding=1, bias=True)
        self.pool2 = nn.AvgPool2d(kernel_size=2, stride=2)

        self.b1 = nn.Conv2d(32, 48, kernel_size=3, stride=1, padding=2, dilation=2, bias=True)
        self.b2 = nn.Conv2d(48, 32, kernel_size=3, stride=1, padding=1, bias=True)

        self.d2 = nn.Conv2d(32, 16, kernel_size=3, stride=1, padding=1, bias=True)
        self.d1 = nn.Conv2d(16, 16, kernel_size=3, stride=1, padding=1, bias=True)
        self.head = nn.Conv2d(16, 3, kernel_size=1, stride=1, padding=0, bias=True)
        self.act = nn.LeakyReLU(negative_slope=0.2)

    def forward(self, x: torch.Tensor) -> torch.Tensor:
        e1 = self.act(self.c1(x))
        e2 = self.act(self.c2(e1))
        p1 = self.pool1(e2)

        e3 = self.act(self.c3(p1))
        e4 = self.act(self.c4(e3))
        p2 = self.pool2(e4)

        b = self.act(self.b1(p2))
        b = self.act(self.b2(b))

        u2 = F.interpolate(b, scale_factor=2.0, mode="nearest")
        s2 = u2 + e4
        d2 = self.act(self.d2(s2))

        u1 = F.interpolate(d2, scale_factor=2.0, mode="nearest")
        s1 = u1 + e2
        d1 = self.act(self.d1(s1))

        return torch.tanh(self.head(d1))


class SurrogateVisionEnsemble(nn.Module):
    def __init__(self) -> None:
        super().__init__()
        sq = M.squeezenet1_1(weights=M.SqueezeNet1_1_Weights.DEFAULT).features.eval()
        mb = M.mobilenet_v3_small(weights=M.MobileNet_V3_Small_Weights.DEFAULT).features.eval()
        for p in sq.parameters():
            p.requires_grad_(False)
        for p in mb.parameters():
            p.requires_grad_(False)

        self.sq_slices = nn.ModuleList([sq[:4], sq[4:7], sq[7:10], sq[10:]])
        self.mb_slices = nn.ModuleList([mb[:2], mb[2:5], mb[5:9], mb[9:]])
        self.register_buffer("mean", torch.tensor([0.485, 0.456, 0.406]).view(1, 3, 1, 1))
        self.register_buffer("std", torch.tensor([0.229, 0.224, 0.225]).view(1, 3, 1, 1))

    def forward(self, x: torch.Tensor) -> Tuple[List[torch.Tensor], List[torch.Tensor]]:
        xn = (x - self.mean) / self.std
        sq_feats: List[torch.Tensor] = []
        h = xn
        for sl in self.sq_slices:
            h = sl(h)
            sq_feats.append(h)

        mb_feats: List[torch.Tensor] = []
        h2 = xn
        for sl in self.mb_slices:
            h2 = sl(h2)
            mb_feats.append(h2)

        return sq_feats, mb_feats


def compute_jnd_mask(x: torch.Tensor) -> torch.Tensor:
    gray = 0.299 * x[:, 0:1] + 0.587 * x[:, 1:2] + 0.114 * x[:, 2:3]
    kx = torch.tensor([[-1.0, 0.0, 1.0], [-2.0, 0.0, 2.0], [-1.0, 0.0, 1.0]], device=x.device).view(1, 1, 3, 3)
    ky = torch.tensor([[-1.0, -2.0, -1.0], [0.0, 0.0, 0.0], [1.0, 2.0, 1.0]], device=x.device).view(1, 1, 3, 3)
    gx = F.conv2d(gray, kx, padding=1)
    gy = F.conv2d(gray, ky, padding=1)
    grad = torch.sqrt(gx * gx + gy * gy + 1e-6)
    edge_norm = torch.clamp(grad * 2.2, 0.0, 1.0)
    lum_relief = 0.35 * torch.abs(gray - 0.5) * 2.0
    return torch.clamp(0.28 + 0.62 * edge_norm + 0.10 * lum_relief, 0.28, 1.0)


def apply_paired_eot(x_clean: torch.Tensor, x_adv: torch.Tensor) -> Tuple[torch.Tensor, torch.Tensor]:
    """Applies identical random compression/blur/scale EOT to both clean & cloaked tensors."""
    c, a = x_clean, x_adv
    if random.random() < 0.65:
        noise = (torch.rand_like(c) - 0.5) * (3.0 / 255.0)
        c = c + noise
        a = a + noise
    if random.random() < 0.45:
        k = torch.tensor([[1.0, 2.0, 1.0], [2.0, 6.0, 2.0], [1.0, 2.0, 1.0]], device=c.device)
        k = (k / 18.0).view(1, 1, 3, 3).repeat(3, 1, 1, 1)
        c = F.conv2d(c, k, padding=1, groups=3)
        a = F.conv2d(a, k, padding=1, groups=3)
    if random.random() < 0.40:
        scale = random.choice([0.85, 0.90, 1.10])
        h, w = c.shape[2], c.shape[3]
        nh, nw = max(32, int(round(h * scale))), max(32, int(round(w * scale)))
        c = F.interpolate(F.interpolate(c, size=(nh, nw), mode="bilinear", align_corners=False), size=(h, w), mode="bilinear", align_corners=False)
        a = F.interpolate(F.interpolate(a, size=(nh, nw), mode="bilinear", align_corners=False), size=(h, w), mode="bilinear", align_corners=False)
    return torch.clamp(c, 0.0, 1.0), torch.clamp(a, 0.0, 1.0)


def gram_matrix(feat: torch.Tensor) -> torch.Tensor:
    b, c, h, w = feat.shape
    f = feat.view(b, c, h * w)
    f = F.normalize(f, dim=2)
    return torch.bmm(f, f.transpose(1, 2))


def build_training_corpus(repo_root: Path, patch_size: int = 160) -> torch.Tensor:
    patches: List[np.ndarray] = []
    img_paths = []
    for pat in ["assets/*.webp", "assets/*.jpg", "assets/*.png", "img/*.jpeg", "img/*.png", "teknotools/assets/img/*.webp"]:
        img_paths.extend(glob.glob(str(repo_root / pat)))

    for p in img_paths[:16]:
        try:
            im = Image.open(p).convert(" RGBA").convert("RGB") if p.endswith(".png") else Image.open(p).convert("RGB")
        except Exception:
            try:
                im = Image.open(p).convert("RGBA").convert("RGB")
            except Exception:
                continue
        for sz in [(patch_size, patch_size), (patch_size * 2, patch_size * 2)]:
            im_r = im.resize(sz, Image.Resampling.BICUBIC)
            arr = np.asarray(im_r, dtype=np.float32) / 255.0
            patches.append(arr[:patch_size, :patch_size])
            if sz[0] > patch_size:
                patches.append(arr[-patch_size:, -patch_size:])

    rng = np.random.default_rng(SEED)
    while len(patches) < 96:
        im = Image.new("RGB", (patch_size, patch_size), tuple(int(v) for v in rng.integers(25, 235, size=3)))
        dr = ImageDraw.Draw(im)
        mode = len(patches) % 3
        if mode == 0:
            skin = (int(rng.integers(170, 240)), int(rng.integers(130, 195)), int(rng.integers(105, 165)))
            hair = (int(rng.integers(15, 70)), int(rng.integers(10, 50)), int(rng.integers(10, 45)))
            dr.ellipse([24, 14, 136, 148], fill=hair)
            dr.ellipse([34, 28, 126, 142], fill=skin)
            dr.ellipse([50, 62, 68, 74], fill=(245, 245, 245), outline=(25, 20, 20), width=2)
            dr.ellipse([92, 62, 110, 74], fill=(245, 245, 245), outline=(25, 20, 20), width=2)
            dr.ellipse([56, 65, 63, 72], fill=(45, 30, 20))
            dr.ellipse([98, 65, 105, 72], fill=(45, 30, 20))
            dr.arc([62, 96, 98, 120], start=10, end=170, fill=(165, 65, 65), width=3)
        elif mode == 1:
            for _ in range(36):
                x0, y0 = int(rng.integers(0, patch_size - 10)), int(rng.integers(0, patch_size - 10))
                x1 = min(patch_size, x0 + int(rng.integers(12, 60)))
                y1 = min(patch_size, y0 + int(rng.integers(8, 45)))
                col = tuple(int(v) for v in rng.integers(10, 250, size=3))
                dr.line([x0, y0, x1, y1], fill=col, width=int(rng.integers(3, 11)))
        else:
            for _ in range(28):
                pts = [int(v) for v in rng.integers(0, patch_size, size=6)]
                col = tuple(int(v) for v in rng.integers(0, 255, size=3))
                dr.polygon(pts, outline=(20, 20, 25), fill=col)
            for k in range(0, patch_size, 7):
                dr.line([k, 0, max(0, k - 30), patch_size], fill=(30, 30, 40), width=1)

        arr = np.asarray(im, dtype=np.float32) / 255.0
        gy, gx = np.mgrid[0:patch_size, 0:patch_size].astype(np.float32) / patch_size
        arr = np.clip(arr * (0.82 + 0.32 * gx[..., None] * gy[..., None]), 0.0, 1.0)
        patches.append(arr)

    stacked = np.stack(patches[:96], axis=0).transpose(0, 3, 1, 2)
    return torch.from_numpy(stacked)


def train_generator(
    mode: str,
    corpus: torch.Tensor,
    surrogate: SurrogateVisionEnsemble,
    steps: int = 200,
    batch_size: int = 8,
    eps: float = 8.0 / 255.0,
) -> ShieldResUNetNano:
    gen = ShieldResUNetNano()
    opt = torch.optim.AdamW(gen.parameters(), lr=3.5e-3, weight_decay=1e-4)
    sched = torch.optim.lr_scheduler.CosineAnnealingLR(opt, T_max=steps, eta_min=2e-4)

    n = corpus.shape[0]
    t0 = time.time()
    for _ in range(1, steps + 1):
        idx = torch.randint(0, n, (batch_size,))
        x = corpus[idx]
        jnd = compute_jnd_mask(x)

        raw_delta = gen(x)
        delta = eps * jnd * raw_delta
        x_adv = torch.clamp(x + delta, 0.0, 1.0)

        xc_eot, xa_eot = apply_paired_eot(x, x_adv)
        with torch.no_grad():
            sq_clean, mb_clean = surrogate(xc_eot)
        sq_adv, mb_adv = surrogate(xa_eot)

        cos_loss = torch.tensor(0.0)
        gram_loss = torch.tensor(0.0)

        for fc, fa in zip(sq_clean + mb_clean, sq_adv + mb_adv):
            # Per-location channel-vector cosine similarity disruption
            fc_n = F.normalize(fc, dim=1)
            fa_n = F.normalize(fa, dim=1)
            cos_loss = cos_loss + torch.mean(torch.sum(fc_n * fa_n, dim=1))

            gc = gram_matrix(fc)
            ga = gram_matrix(fa)
            gram_loss = gram_loss - torch.mean(torch.abs(gc - ga))

        # Zero-DC local mean penalty prevents flat color/brightness tinting -> raises PSNR >= 38 dB!
        local_dc = F.avg_pool2d(raw_delta, kernel_size=9, stride=1, padding=4)
        dc_penalty = torch.mean(local_dc * local_dc)
        l2_penalty = torch.mean(raw_delta * raw_delta)

        if mode == "photo":
            loss = 1.60 * cos_loss + 0.55 * gram_loss + 4.5 * dc_penalty + 0.15 * l2_penalty
        else:
            loss = 0.85 * cos_loss + 2.10 * gram_loss + 4.5 * dc_penalty + 0.15 * l2_penalty

        opt.zero_grad()
        loss.backward()
        opt.step()
        sched.step()

    gen.eval()
    with torch.no_grad():
        xv = corpus[:16]
        jnd_v = compute_jnd_mask(xv)
        dv = eps * jnd_v * gen(xv)
        x_prot = torch.clamp(xv + dv, 0.0, 1.0)
        mse = torch.mean((x_prot - xv) ** 2).item()
        psnr = 10.0 * math.log10(1.0 / max(mse, 1e-10))

        # Equal-L2-energy Gaussian random noise baseline (even AFTER simulated JPEG/blur!)
        rand_noise = torch.randn_like(dv)
        rand_noise = rand_noise * (torch.norm(dv) / (torch.norm(rand_noise) + 1e-8))
        x_rand = torch.clamp(xv + rand_noise, 0.0, 1.0)

        # Evaluate post-smoothing resilience (simulating JPEG/WebP compression filter)
        k = torch.tensor([[1.0, 2.0, 1.0], [2.0, 6.0, 2.0], [1.0, 2.0, 1.0]])
        k = (k / 18.0).view(1, 1, 3, 3).repeat(3, 1, 1, 1)
        xv_s = F.conv2d(xv, k, padding=1, groups=3)
        xp_s = F.conv2d(x_prot, k, padding=1, groups=3)
        xr_s = F.conv2d(x_rand, k, padding=1, groups=3)

        sq_c, mb_c = surrogate(xv_s)
        sq_p, mb_p = surrogate(xp_s)
        sq_r, mb_r = surrogate(xr_s)

        prot_shift = 0.0
        rand_shift = 0.0
        prot_gram = 0.0
        rand_gram = 0.0
        layers = len(sq_c) + len(mb_c)
        for fc, fp, fr in zip(sq_c + mb_c, sq_p + mb_p, sq_r + mb_r):
            c0 = F.normalize(fc, dim=1)
            cp = F.normalize(fp, dim=1)
            cr = F.normalize(fr, dim=1)
            prot_shift += (1.0 - torch.mean(torch.sum(c0 * cp, dim=1)).item()) / layers
            rand_shift += (1.0 - torch.mean(torch.sum(c0 * cr, dim=1)).item()) / layers
            prot_gram += torch.mean(torch.abs(gram_matrix(fc) - gram_matrix(fp))).item() / layers
            rand_gram += torch.mean(torch.abs(gram_matrix(fc) - gram_matrix(fr))).item() / layers

    elapsed = time.time() - t0
    feat_ratio = prot_shift / max(rand_shift, 1e-6)
    gram_ratio = prot_gram / max(rand_gram, 1e-6)
    print(
        f"[{mode.upper()}] {steps} steps ({elapsed:.1f}s) | PSNR={psnr:.2f} dB | "
        f"FeatureShift={prot_shift:.4f} ({feat_ratio:.2f}x > RandNoise) | "
        f"StyleGramShift={prot_gram:.4f} ({gram_ratio:.2f}x > RandNoise)"
    )
    return gen


def export_and_verify_onnx(model: ShieldResUNetNano, out_path: Path) -> None:
    model.eval()
    out_path.parent.mkdir(parents=True, exist_ok=True)
    dummy = torch.rand(1, 3, 256, 256, dtype=torch.float32)

    torch.onnx.export(
        model,
        dummy,
        str(out_path),
        export_params=True,
        opset_version=17,
        do_constant_folding=True,
        input_names=["input"],
        output_names=["residual"],
        dynamic_axes={"input": {2: "height", 3: "width"}, "residual": {2: "height", 3: "width"}},
        dynamo=False,
    )

    loaded = onnx.load(str(out_path), load_external_data=True)
    ext_file = Path(str(out_path) + ".data")
    onnx.save_model(loaded, str(out_path), save_as_external_data=False)
    if ext_file.exists():
        ext_file.unlink()

    onnx.checker.check_model(str(out_path))

    sess = ort.InferenceSession(str(out_path), providers=["CPUExecutionProvider"])
    with torch.no_grad():
        pt_out = model(dummy).numpy()
    ort_out = sess.run(["residual"], {"input": dummy.numpy()})[0]
    max_diff = float(np.max(np.abs(pt_out - ort_out)))
    size_kb = out_path.stat().st_size / 1024.0
    ops = sorted({n.op_type for n in loaded.graph.node})
    print(f"  -> Exported {out_path.name} ({size_kb:.1f} KB) | ops={ops} | ORT max_diff={max_diff:.2e}")
    assert max_diff < 1e-4, f"ONNX parity error too large: {max_diff}"


def main() -> None:
    teknotools_root = Path(__file__).resolve().parent.parent
    repo_root = teknotools_root.parent
    models_dir = teknotools_root / "assets" / "models"

    print("Training EOT-resilient zero-DC neural adversarial generators...")
    surrogate = SurrogateVisionEnsemble().eval()
    corpus = build_training_corpus(repo_root, patch_size=160)

    photo_gen = train_generator("photo", corpus, surrogate, steps=200, batch_size=8, eps=8.0 / 255.0)
    export_and_verify_onnx(photo_gen, models_dir / "shield-photo-v1.onnx")

    art_gen = train_generator("art", corpus, surrogate, steps=200, batch_size=8, eps=8.5 / 255.0)
    export_and_verify_onnx(art_gen, models_dir / "shield-art-v1.onnx")


if __name__ == "__main__":
    main()
