# Konsultasi Online / Online Consultation

Peran: **Client** (login-gated). Rute: `/consultation`.
(EN: Consultation request — requires Client account.)

## Tujuan / Purpose

Client mengirimkan kebutuhan acara untuk dibalas tim; mengurangi komunikasi
langsung bukan-terstruktur (masalah pada Report.md).

## Gate

- **Guest** → blok alert: "Anda harus masuk untuk berkonsultasi" + tautan
  `/signin` dan `/register`.
- **Client** → formulir.

## Formulir

| Field | Tipe | Ketentuan |
|---|---|---|
| Topik | text | wajib |
| Preferensi tanggal/waktu | text | opsional |
| Kebutuhan singkat | textarea | opsional |
| Email | readonly | otomatis dari akun |
| Telepon | readonly | otomatis dari akun |

## Perilaku

- Kirim → inquiry konsultasi tercatat (jenis: "Konsultasi"), client
  dialihkan ke Dashboard Client, toast sukses.
- Email/telepon tidak dapat diedit (dari akun).

## State

- Sukses: toast + inquiry muncul di dashboard client.
- Error: validasi form (topik wajib).
