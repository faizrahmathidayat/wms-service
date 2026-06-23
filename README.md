# WMS Service

Warehouse Management System service untuk ekosistem GoldenMom. Menangani inbound & QC, sorting, handover, OFF (Order Feasibility & Fulfillment) assessment, dan integrasi webhook dari OMS dan Accurate.

## Requirements

- PHP `^7.3|^8.0`
- Laravel `^8.75`
- MySQL
- Redis
- Laravel Queue (driver: Redis)

## Instalasi

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve --port=8001
```

## Konfigurasi `.env`

```env
APP_NAME=WMS-Service
APP_URL=http://localhost:8001

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wms_db
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_CLIENT=predis

JWT_SECRET=        # sama dengan IAM Service

# OMS webhook — diamankan HMAC-SHA256
WMS_WEBHOOK_OMS_SECRET=

# Accurate webhook — IP whitelist (kosong = semua IP diizinkan, development only)
WMS_WEBHOOK_ACCURATE_ALLOWED_IPS=

# OMS API base URL & secret untuk outgoing request
OMS_BASE_URL=
OMS_SECRET=
```

> `JWT_SECRET` harus sama dengan IAM Service.

---

## Menjalankan Queue Worker

WMS menggunakan Laravel Queue untuk memproses webhook secara async:

```bash
php artisan queue:work redis --queue=webhooks,default
```

---

## API Endpoints

Base URL: `http://localhost:8001/api`

Semua endpoint (kecuali webhook) memerlukan header:
```
Authorization: Bearer <token>
```

---

### Utility

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| `GET` | `/me` | Data user dari JWT |
| `GET` | `/menus` | Daftar menu sesuai role |
| `GET` | `/warehouses` | Daftar warehouse |

---

### Master Data (admin)

Prefix: `/master` — middleware: `permissions:wms,admin`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| `GET/POST/PUT/DELETE` | `/master/zones` | CRUD zone gudang |
| `GET/POST/PUT/DELETE` | `/master/locations` | CRUD lokasi rak |
| `GET` | `/master/suppliers` | Daftar supplier |
| `GET` | `/master/qc-parameters` | Daftar QC parameter per produk |
| `GET` | `/master/qc-parameters/{product_id}` | Detail QC parameter |
| `PUT` | `/master/qc-parameters/{product_id}` | Update QC parameter |

---

### Overview

Prefix: `/overview` — middleware: `permissions:wms,operations,overview`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| `GET` | `/overview/supplier-scorecard` | Scorecard supplier |
| `GET` | `/overview/production-flow` | Alur produksi |

---

### Daily Capacity Input

Middleware: `permissions:wms,operations,order-feasibility`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| `GET`  | `/daily-capacity-inputs` | Daftar input kapasitas SDM & driver |
| `POST` | `/daily-capacity-inputs` | Submit kapasitas (sebelum 07:00) |

---

### OFF Assessment (Order Feasibility & Fulfillment)

Prefix: `/off` — middleware: `permissions:wms,operations,order-feasibility`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| `GET`  | `/off/sales-orders` | Daftar SO dari OMS (pass-through) |
| `GET`  | `/off/group-customers` | Daftar group customer dari OMS |
| `GET`  | `/off/mitra-types` | Daftar jenis mitra dari OMS |
| `GET`  | `/off/assessments` | Daftar OFF assessment |
| `POST` | `/off/assessments` | Buat assessment baru (trigger kalkulasi FIFO) |
| `GET`  | `/off/assessments/{id}` | Detail assessment + work orders |
| `POST` | `/off/assessments/{id}/approve` | Approve assessment |
| `POST` | `/off/assessments/{id}/override` | Override assessment (paksa approve) |
| `DELETE` | `/off/assessments/{id}/estimasi/{woId}` | Hapus estimasi WO |

Kalkulasi feasibility dijalankan async via `OFFFeasibilityCalcJob` (Laravel Queue). Status assessment: `calculating` → `calculated` → `approved` / `overridden`.

---

### Inbound & QC

Prefix: `/receiving`

| Method | Endpoint | Auth |
|--------|----------|------|
| `GET` | `/receiving/dashboard` | `permissions:wms,operations,overview` |
| `GET` | `/receiving/sessions` | `permissions:wms,operations,inbound-qc` |
| `GET` | `/receiving/sessions/{id}` | `permissions:wms,operations,inbound-qc` |
| `GET` | `/receiving/sessions/{id}/print-label` | `permissions:wms,operations,inbound-qc` |
| `POST` | `/receiving/qc-checks` | `permissions:wms,operations,inbound-qc` |
| `POST` | `/receiving/sessions/submit-qc/{id}` | `permissions:wms,operations,inbound-qc` |
| `POST` | `/receiving/sessions/{id}/confirm` | `permissions:wms,operations,inbound-qc` |
| `POST` | `/receiving/sessions/{id}/putaway` | `permissions:wms,operations,inbound-qc` |
| `POST` | `/receiving/locations/open` | `permissions:wms,operations,inbound-qc` |
| `POST` | `/receiving/sessions/{id}/override` | `permissions:wms,operations,inbound-qc,can_approve` |

---

### Mobile Apps (operator)

Middleware: `user_type:apps`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| `GET`  | `/sort-records/pending` | Antrian BS sorting |
| `POST` | `/sort-records` | Submit hasil sorting |
| `POST` | `/scanner/resolve` | Resolve scan barcode |
| `POST` | `/scanner/confirm` | Konfirmasi scan |
| `GET`  | `/handovers` | Daftar handover |
| `POST` | `/handovers` | Buat handover baru |
| `GET`  | `/handovers/{id}` | Detail handover |
| `PUT`  | `/handovers/{id}/confirm` | Konfirmasi handover |
| `PUT`  | `/handovers/{id}/dispute` | Dispute handover |

---

### Webhooks (tanpa JWT)

Diamankan masing-masing dengan mekanisme berbeda. Didaftarkan di `RouteServiceProvider` dengan throttle 300/menit.

| Method | Endpoint | Keamanan | Deskripsi |
|--------|----------|----------|-----------|
| `POST` | `/webhooks/oms` | HMAC-SHA256 (`X-Webhook-Signature`) | Terima event dari OMS, diproses async |
| `POST` | `/webhooks/accurate` | IP whitelist | Terima event dari Accurate ERP, diproses async |
| `GET`  | `/webhooks/wms/sales-orders/list-sales-order` | HMAC-SHA256 | Dipanggil oleh OMS untuk list SO |
| `GET`  | `/webhooks/wms/sales-orders/detail-sales-order/{code}` | HMAC-SHA256 | Detail SO |
| `PATCH`| `/webhooks/wms/sales-orders/update-status-off/{code}` | HMAC-SHA256 | Update status OFF ke OMS |
| `GET`  | `/webhooks/wms/group-customers` | HMAC-SHA256 | List group customer |
| `GET`  | `/webhooks/wms/mitra-types` | HMAC-SHA256 | List jenis mitra |

---

## Jobs (Queue)

| Job | Queue | Deskripsi |
|-----|-------|-----------|
| `OFFFeasibilityCalcJob` | `default` | Kalkulasi FIFO feasibility per assessment |
| `ProcessOmsWebhookJob` | `webhooks` | Proses event dari OMS |
| `ProcessAccurateWebhookJob` | `webhooks` | Proses event dari Accurate |
| `BatchAgeDecrementJob` | `default` | Scheduled: decrement umur batch harian |
| `SendBsWasteToAccurateJob` | `default` | Kirim data waste BS ke Accurate |

---

## Swagger / API Docs

```bash
php artisan l5-swagger:generate
```

Akses di: `http://localhost:8001/api/documentation`
