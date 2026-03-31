-- ============================================================
-- PayFlow — seed_data.sql (versión corregida)
-- Ejecutar en phpMyAdmin ANTES de correr generate_hashes.php
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Borrar datos previos si existían
DELETE FROM clients  WHERE id = 'a1b2c3d4-0005-0005-0005-000000000005';
DELETE FROM users    WHERE id IN (
    'a1b2c3d4-0002-0002-0002-000000000002',
    'a1b2c3d4-0003-0003-0003-000000000003',
    'a1b2c3d4-0004-0004-0004-000000000004'
);
DELETE FROM currencies WHERE id = 'a1b2c3d4-0006-0006-0006-000000000006';
DELETE FROM tenants    WHERE id = 'a1b2c3d4-0001-0001-0001-000000000001';

-- 1. TENANT
INSERT INTO tenants (id, name, slug, email, active) VALUES (
    'a1b2c3d4-0001-0001-0001-000000000001','Zatmeni','zatmeni','info@zatmeni.ar',1
);

-- 2. MONEDA
INSERT INTO currencies (id, tenant_id, code, symbol, exchange_rate, is_default) VALUES (
    'a1b2c3d4-0006-0006-0006-000000000006',
    'a1b2c3d4-0001-0001-0001-000000000001',
    'ARS','$',1.000000,1
);

-- 3. USUARIOS
INSERT INTO users (id, tenant_id, name, email, password_hash, role, active) VALUES
(
    'a1b2c3d4-0002-0002-0002-000000000002',
    'a1b2c3d4-0001-0001-0001-000000000001',
    'Zatmeni Admin','info@zatmeni.ar',
    'PENDIENTE_generate_hashes','superadmin',1
),
(
    'a1b2c3d4-0003-0003-0003-000000000003',
    'a1b2c3d4-0001-0001-0001-000000000001',
    'Pierre Etcheberry','pierreetche2006@gmail.com',
    'PENDIENTE_generate_hashes','admin',1
),
(
    'a1b2c3d4-0004-0004-0004-000000000004',
    'a1b2c3d4-0001-0001-0001-000000000001',
    'Rutas Libres','rutaslibres17@gmail.com',
    'PENDIENTE_generate_hashes','client',1
);

-- 4. CLIENTE
INSERT INTO clients (id, tenant_id, user_id, name, email, status) VALUES (
    'a1b2c3d4-0005-0005-0005-000000000005',
    'a1b2c3d4-0001-0001-0001-000000000001',
    'a1b2c3d4-0004-0004-0004-000000000004',
    'Rutas Libres','rutaslibres17@gmail.com','active'
);

SET FOREIGN_KEY_CHECKS = 1;
