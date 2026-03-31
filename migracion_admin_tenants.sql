-- ============================================================
-- PayFlow — migracion_admin_tenants.sql
-- Ejecutar en phpMyAdmin sobre la base de datos existente
-- ============================================================

-- 1. Tabla de asociaciones admin <-> tenant
CREATE TABLE IF NOT EXISTS admin_tenants (
    id          CHAR(36)    NOT NULL DEFAULT (UUID()),
    user_id     CHAR(36)    NOT NULL,
    tenant_id   CHAR(36)    NOT NULL,
    role        ENUM('owner','associate') NOT NULL DEFAULT 'owner',
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE INDEX idx_admin_tenants_unique (user_id, tenant_id),
    INDEX idx_admin_tenants_user   (user_id),
    INDEX idx_admin_tenants_tenant (tenant_id),
    CONSTRAINT fk_at_user   FOREIGN KEY (user_id)   REFERENCES users   (id) ON DELETE CASCADE,
    CONSTRAINT fk_at_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Historial de modificaciones de pagos
CREATE TABLE IF NOT EXISTS payment_modifications (
    id              CHAR(36)       NOT NULL DEFAULT (UUID()),
    installment_id  CHAR(36)       NOT NULL,
    modified_by     CHAR(36)       NOT NULL,
    type            ENUM('increase','discount','date_change','cancel') NOT NULL,
    original_amount DECIMAL(15,2)      NULL,
    new_amount      DECIMAL(15,2)      NULL,
    original_date   DATE               NULL,
    new_date        DATE               NULL,
    reason          TEXT               NULL,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_pm_installment (installment_id),
    INDEX idx_pm_modified_by (modified_by),
    CONSTRAINT fk_pm_installment FOREIGN KEY (installment_id) REFERENCES installments (id) ON DELETE CASCADE,
    CONSTRAINT fk_pm_user        FOREIGN KEY (modified_by)    REFERENCES users        (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Poblar admin_tenants con admins existentes como owner
INSERT IGNORE INTO admin_tenants (id, user_id, tenant_id, role)
SELECT UUID(), id, tenant_id, 'owner'
FROM users
WHERE role = 'admin' AND tenant_id IS NOT NULL;

-- Verificar resultado
SELECT u.name, u.email, t.name AS negocio, at.role
FROM admin_tenants at
JOIN users   u ON at.user_id   = u.id
JOIN tenants t ON at.tenant_id = t.id;
