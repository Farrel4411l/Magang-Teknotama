## Konteks Permasalahan

Perusahaan dengan sistem terpadu *point-of-sale*, manajemen gudang (WMS), dan akuntansi inti mengalami dampak langsung ketika jalur utama ISP atau kelistrikan ruang server lokal terganggu. Di sisi lain, cadangan dingin (*cold backup*) tradisional sering memakan waktu pemulihan `2–4 jam`.

## Desain Referensi Aktif-Pasif Hibrida

Arsitektur yang diusulkan memasangkan klaster utama lokal (*on-premise*) dengan simpul cadangan cloud elastis melalui tunnel WireGuard terenkripsi serta saksi kuorum (*quorum witness*) untuk mencegah *split-brain*.

## Hasil Uji Pemulihan

Dari 24 simulasi gangguan terencana (putus serat optik, listrik padam, dan kegagalan hypervisor):

- **Median RPO:** `3,2 detik` pada beban transaksi gudang puncak (`420 TPS`).
- **Median RTO:** `135 detik` hingga seluruh terminal cabang terhubung kembali ke node standby.
- **Nol Insiden Split-Brain:** Seluruh simulasi partisi jaringan mematuhi penguncian saksi kuorum sebelum promosi basis data.
