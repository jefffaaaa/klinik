-- =====================================================================
-- 01_buat_database.sql
-- Membuat database untuk Sistem Informasi Klinik (PostgreSQL)
-- Jalankan file ini saat terhubung ke database bawaan "postgres"
-- (pgAdmin: klik kanan Databases > Create > Database, atau jalankan perintah ini)
-- =====================================================================
CREATE DATABASE klinik_db
    WITH ENCODING = 'UTF8'
         TEMPLATE = template0;
