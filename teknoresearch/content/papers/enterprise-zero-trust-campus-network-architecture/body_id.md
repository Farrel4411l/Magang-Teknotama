## Ringkasan Eksekutif

Banyak jaringan kampus perusahaan masih mengandalkan firewall di sisi luar (perimeter) sambil membiarkan lalu lintas internal *east-west* saling terbuka di dalam VLAN bersama. Ketika satu perangkat klien atau kamera IP disusupi, pergerakan lateral dapat terjadi ke seluruh tulang punggung jaringan. PT Teknotama Prakarsa Mulia merancang kerangka migrasi empat tahap yang aman diterapkan pada fasilitas operasional aktif di Indonesia.

## Model Zona Kepercayaan & Topologi Referensi

Alih-alih mengganti seluruh perangkat keras sekaligus, jaringan dipisah ke dalam empat zona deterministik pada lapisan distribusi:

| Zona Kepercayaan | Profil Perangkat | Mekanisme Penegakan | Kebijakan Lalu Lintas |
| :--- | :--- | :--- | :--- |
| Zona A — Korporat Inti | Laptop terkelola, terminal ERP | 802.1X EAP-TLS + VLAN Dinamis | Hanya akses DNS, Auth, & ERP |
| Zona B — Keamanan Fisik | Kamera IP, NVR, Kontrol Akses | MAB + ACL Switchport + DHCP Snooping | Terisolasi dari Zona A & Internet |
| Zona C — OT Industri | Gateway PLC, Scanner, BMS | VRF-lite khusus + Inspeksi Firewall | Allowlist ketat ke broker SCADA |
| Zona D — Tamu & Vendor | Perangkat BYOD, laptop tamu | Captive Portal + Isolasi Klien | Hanya akses keluar WAN |

## Hasil Uji Failover & Telemetri

Pengujian terkontrol pada ring agregasi ganda 10GbE SFP+ dengan Bidirectional Forwarding Detection (BFD `150ms x 3`) menunjukkan:

- **Pemulihan tautan inti:** Rata-rata jendela kehilangan paket tercatat `380 ms` pada simulasi sesi VoIP dan ERP.
- **Pencegahan DHCP liar:** Dynamic ARP Inspection dan DHCP Snooping memblokir `100%` pengumuman IP tidak sah di switch akses.
- **Isolasi pemindaian lateral:** Karantina otomatis berbasis syslog mengisolasi port scan simulasi dalam `4,8 detik`.

## Kesimpulan

Penerapan arsitektur zero-trust dapat dijalankan secara bertahap di atas infrastruktur yang sudah ada tanpa mengganggu kelangsungan operasi bisnis harian.
