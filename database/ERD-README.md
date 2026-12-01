# SIPENTAR Database ERD

## 📊 Entity Relationship Diagram

Diagram ini dibuat berdasarkan **implementasi actual** di project SIPENTAR (Laravel 13), bukan dari design awal. Semua table, column, dan relationship sesuai dengan migration files yang sudah dijalankan.

---

## 🔗 Visualisasi ERD

### **Option 1: dbdiagram.io (Recommended)**

1. Buka https://dbdiagram.io/d
2. Copy-paste isi file `sipentar-erd.dbml`
3. Click "Import" atau paste langsung ke editor
4. Diagram akan auto-generate dengan visual yang bagus

### **Option 2: dbdocs CLI**

```bash
# Install dbdocs
npm install -g dbdocs

# Build & publish
cd database
dbdocs build sipentar-erd.dbml

# Output: hosted documentation dengan visual ERD
```

---

## 📦 Database Tables (9 Business Tables)

### **1. User Management**
- `users` - Pemilik & Pegawai dengan status aktif/nonaktif

### **2. Inventory & Stock**
- `stoks` - Master data bahan operasional
- `penggunaan_operasionals` - Log penggunaan stok (audit trail)

### **3. Cultivation**
- `meja_tanams` - Master meja tanam hidroponik
- `budidayas` - Siklus budidaya per meja
- `diagnoses` - Computer vision health check (stub/interface pattern)

### **4. Harvest**
- `panens` - Jadwal & hasil panen

### **5. Financial (Pemilik Only)**
- `transaksi_keuangans` - Pemasukan/pengeluaran dengan auto-calculate

**Note:** Tabel system Laravel (cache, jobs, sessions, personal_access_tokens) tidak dimasukkan di ERD untuk fokus ke business logic.

---

## 🔑 Key Relationships

```
users (1) ----< (N) budidayas
users (1) ----< (N) penggunaan_operasionals
users (1) ----< (N) diagnoses
users (1) ----< (N) transaksi_keuangans

meja_tanams (1) ----< (N) budidayas

budidayas (1) ----< (N) diagnoses
budidayas (1) ----< (N) panens

stoks (1) ----< (N) penggunaan_operasionals

panens (1) ----< (N) transaksi_keuangans [optional]
```

---

## 📋 Important Notes

### **Nullable Fields**
- `users.is_active` - Default true, untuk status pegawai
- `panens.berat_kg` - Nullable saat status "terjadwal", required saat "selesai"
- `transaksi_keuangans.panen_id` - Nullable untuk pengeluaran
- `transaksi_keuangans.persentase_kas` - Nullable untuk pengeluaran
- `transaksi_keuangans.kas_operasional` - Nullable untuk pengeluaran
- `transaksi_keuangans.laba_bersih` - Nullable untuk pengeluaran
- `transaksi_keuangans.keterangan` - Optional

### **Auto-filled Fields**
- `penggunaan_operasionals.user_id` - From `auth()->id()`
- `budidayas.user_id` - From `auth()->id()`
- `diagnoses.user_id` - From `auth()->id()`
- `diagnoses.tanggal_diagnosis` - From `now()`
- `transaksi_keuangans.kas_operasional` - Calculated: `jumlah * persentase_kas / 100`
- `transaksi_keuangans.laba_bersih` - Calculated: `jumlah - kas_operasional`

### **Computed Fields (Not Stored)**
- `budidayas.hss` - Hari Setelah Semai, computed from `tanggal_semai`
- `stoks.is_low` - Boolean, `jumlah_stok <= batas_minimum`

### **ENUM Values**
- `users.role`: `pemilik`, `pegawai`
- `meja_tanams.status`: `tersedia`, `terpakai`
- `budidayas.status`: `aktif`, `selesai`
- `diagnoses.hasil`: `sehat`, `busuk_batang`, `cacar_daun`, `busuk_akar`
- `panens.status`: `terjadwal`, `selesai`
- `transaksi_keuangans.jenis`: `pemasukan`, `pengeluaran`

---

## 🚫 Delete Restrictions

**Tidak ada DELETE endpoint:**
- `users` (Karyawan) - Audit trail
- `penggunaan_operasionals` - Audit trail
- `transaksi_keuangans` - Financial audit

**Ada DELETE endpoint dengan validasi:**
- `meja_tanams` - Jika tidak ada budidaya aktif
- `budidayas` - Jika status belum selesai dan tidak ada panen
- `stoks` - Jika tidak ada penggunaan
- `panens` - Jika status belum selesai dan tidak ada transaksi

---

## 🔄 Business Logic Highlights

### **Inventory Management**
- POST `/penggunaan-operasional` → Reduce `stoks.jumlah_stok` in DB transaction
- If `stoks.jumlah_stok <= batas_minimum` → Show in `/notifikasi`
- Validation: stok must be sufficient before creating `penggunaan_operasional`

### **Financial Calculations**
- Pemasukan: `persentase_kas` (30-40%), auto-calculate `kas_operasional` & `laba_bersih`
- Pengeluaran: All financial fields nullable
- HPP: `lubang × Rp 1,200` (from config)

### **Diagnosis Integration**
- Interface pattern: `DiagnosisServiceInterface`
- Current: `DiagnosisStubService` (fake results)
- Future: `DiagnosisHttpService` (call Python ML service)
- Swap via AppServiceProvider binding

### **User Status Management**
- Pegawai with `is_active = false` → Cannot login (403 error)
- Pemilik `is_active` ignored (always can login)
- Pemilik cannot change status of other pemilik
- Pemilik cannot deactivate themselves

---

## 📚 Additional Resources

- **Full API Documentation**: `/api/documentation` (Swagger UI)
- **PRD**: `PRD Backend REST API SIPENTAR (1).md`
- **Config**: `config/sipentar.php` - Business constants
- **Routes**: `routes/api.php` - 23 endpoints total

---

## 📅 Schema Version

- **Laravel Version**: 13
- **Database**: MySQL
- **Last Updated**: 2026-11-30
- **Total Tables**: 9 business tables (system tables excluded from ERD)
- **Total Endpoints**: 23 REST API endpoints

---

## 🛠️ Development Notes

### **To Update ERD:**

1. Edit migration files in `database/migrations/`
2. Run migration: `php artisan migrate`
3. Update `sipentar-erd.dbml` manually
4. Regenerate visualization on dbdiagram.io

### **To Export ERD:**

**From dbdiagram.io:**
- Export as PNG/PDF/SVG for documentation
- Export as SQL for database setup
- Share public link with team

---

## 👥 Contacts

- **Backend Team**: SIPENTAR Development
- **Database Design**: Based on actual Laravel migrations
- **Generated**: 2026-11-30

---

**Note:** Diagram ini akurat per tanggal generate. Jika ada perubahan schema (migration baru), perlu update manual di file `sipentar-erd.dbml`.
