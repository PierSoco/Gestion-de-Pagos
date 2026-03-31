-- ============================================================
-- PAYFLOW - Schema SQL completo
-- Motor: MySQL 8.0+ / MariaDB 10.6+
-- Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. TENANTS — Negocios / admins independientes
-- ============================================================
CREATE TABLE tenants (
    id            CHAR(36)     NOT NULL DEFAULT (UUID()),
    name          VARCHAR(150) NOT NULL,
    slug          VARCHAR(100) NOT NULL UNIQUE,       -- URL-friendly identificador
    email         VARCHAR(255) NOT NULL,              -- email de contacto del negocio
    logo_url      VARCHAR(500)     NULL,
    active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_tenants_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 2. USERS — superadmin, admin (dueño del negocio), cliente-usuario
-- ============================================================
CREATE TABLE users (
    id              CHAR(36)     NOT NULL DEFAULT (UUID()),
    tenant_id       CHAR(36)         NULL,             -- NULL = superadmin global
    name            VARCHAR(150) NOT NULL,
    email           VARCHAR(255) NOT NULL,
    password_hash   VARCHAR(255)     NULL,             -- NULL si solo usa Google OAuth
    google_id       VARCHAR(100)     NULL UNIQUE,
    role            ENUM('superadmin','admin','client') NOT NULL DEFAULT 'client',
    reset_token     VARCHAR(100)     NULL,
    reset_expires   DATETIME         NULL,
    active          TINYINT(1)   NOT NULL DEFAULT 1,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE INDEX idx_users_email_tenant (email, tenant_id),
    INDEX idx_users_tenant (tenant_id),
    INDEX idx_users_role (role),
    CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 3. CURRENCIES — Monedas por tenant
-- ============================================================
CREATE TABLE currencies (
    id              CHAR(36)       NOT NULL DEFAULT (UUID()),
    tenant_id       CHAR(36)       NOT NULL,
    code            CHAR(3)        NOT NULL,           -- ISO 4217: ARS, USD, EUR...
    symbol          VARCHAR(5)     NOT NULL,           -- $, US$, €
    exchange_rate   DECIMAL(18,6)  NOT NULL DEFAULT 1, -- relativo a la moneda base del tenant
    is_default      TINYINT(1)     NOT NULL DEFAULT 0,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE INDEX idx_currencies_tenant_code (tenant_id, code),
    CONSTRAINT fk_currencies_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 4. CLIENTS — Clientes de cada negocio
-- ============================================================
CREATE TABLE clients (
    id              CHAR(36)     NOT NULL DEFAULT (UUID()),
    tenant_id       CHAR(36)     NOT NULL,
    user_id         CHAR(36)         NULL,             -- vincula con users si tiene login
    name            VARCHAR(150) NOT NULL,
    email           VARCHAR(255)     NULL,
    phone           VARCHAR(30)      NULL,
    tax_id          VARCHAR(50)      NULL,             -- CUIT/CUIL/RUT/etc.
    address         TEXT             NULL,
    status          ENUM('active','inactive','overdue') NOT NULL DEFAULT 'active',
    notes           TEXT             NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_clients_tenant (tenant_id),
    INDEX idx_clients_status (status),
    INDEX idx_clients_user (user_id),
    CONSTRAINT fk_clients_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_clients_user  FOREIGN KEY (user_id)   REFERENCES users   (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 5. PLANS — Planes / suscripciones que ofrece cada tenant
-- ============================================================
CREATE TABLE plans (
    id              CHAR(36)      NOT NULL DEFAULT (UUID()),
    tenant_id       CHAR(36)      NOT NULL,
    currency_id     CHAR(36)      NOT NULL,
    name            VARCHAR(150)  NOT NULL,
    description     TEXT              NULL,
    amount          DECIMAL(15,2) NOT NULL,
    billing_cycle   ENUM('monthly','bimonthly','quarterly','semiannual','annual','one_time') NOT NULL DEFAULT 'monthly',
    installments    SMALLINT      NOT NULL DEFAULT 1,  -- 1 = pago único, N = en N cuotas
    active          TINYINT(1)    NOT NULL DEFAULT 1,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_plans_tenant (tenant_id),
    CONSTRAINT fk_plans_tenant   FOREIGN KEY (tenant_id)   REFERENCES tenants    (id) ON DELETE CASCADE,
    CONSTRAINT fk_plans_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 6. CONTRACTS — Contratos cliente ↔ plan
-- ============================================================
CREATE TABLE contracts (
    id                  CHAR(36)  NOT NULL DEFAULT (UUID()),
    client_id           CHAR(36)  NOT NULL,
    plan_id             CHAR(36)  NOT NULL,
    start_date          DATE      NOT NULL,
    end_date            DATE          NULL,             -- NULL = indefinido
    status              ENUM('active','paused','cancelled','completed') NOT NULL DEFAULT 'active',
    total_installments  SMALLINT  NOT NULL DEFAULT 1,
    paid_installments   SMALLINT  NOT NULL DEFAULT 0,
    notes               TEXT          NULL,
    created_at          DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_contracts_client (client_id),
    INDEX idx_contracts_plan   (plan_id),
    INDEX idx_contracts_status (status),
    CONSTRAINT fk_contracts_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE,
    CONSTRAINT fk_contracts_plan   FOREIGN KEY (plan_id)   REFERENCES plans   (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 7. INSTALLMENTS — Cuotas individuales de un contrato
-- ============================================================
CREATE TABLE installments (
    id              CHAR(36)      NOT NULL DEFAULT (UUID()),
    contract_id     CHAR(36)      NOT NULL,
    currency_id     CHAR(36)      NOT NULL,
    number          SMALLINT      NOT NULL,            -- N° de cuota (1, 2, 3...)
    amount          DECIMAL(15,2) NOT NULL,
    due_date        DATE          NOT NULL,
    status          ENUM('pending','paid','overdue','partial','waived') NOT NULL DEFAULT 'pending',
    paid_at         DATETIME          NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE INDEX idx_installments_contract_number (contract_id, number),
    INDEX idx_installments_due     (due_date),
    INDEX idx_installments_status  (status),
    CONSTRAINT fk_installments_contract FOREIGN KEY (contract_id) REFERENCES contracts  (id) ON DELETE CASCADE,
    CONSTRAINT fk_installments_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 8. INVOICES — Facturas / presupuestos
-- ============================================================
CREATE TABLE invoices (
    id              CHAR(36)      NOT NULL DEFAULT (UUID()),
    tenant_id       CHAR(36)      NOT NULL,
    client_id       CHAR(36)      NOT NULL,
    currency_id     CHAR(36)      NOT NULL,
    number          VARCHAR(30)   NOT NULL,            -- ej: FAC-0001
    type            ENUM('invoice','quote','receipt') NOT NULL DEFAULT 'invoice',
    subtotal        DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(5,2)  NOT NULL DEFAULT 0,  -- porcentaje IVA/impuesto
    tax             DECIMAL(15,2) NOT NULL DEFAULT 0,
    total           DECIMAL(15,2) NOT NULL DEFAULT 0,
    issued_at       DATE          NOT NULL,
    due_date        DATE              NULL,
    status          ENUM('draft','sent','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
    notes           TEXT              NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE INDEX idx_invoices_number_tenant (number, tenant_id),
    INDEX idx_invoices_tenant  (tenant_id),
    INDEX idx_invoices_client  (client_id),
    INDEX idx_invoices_status  (status),
    INDEX idx_invoices_due     (due_date),
    CONSTRAINT fk_invoices_tenant   FOREIGN KEY (tenant_id)   REFERENCES tenants    (id) ON DELETE CASCADE,
    CONSTRAINT fk_invoices_client   FOREIGN KEY (client_id)   REFERENCES clients    (id) ON DELETE CASCADE,
    CONSTRAINT fk_invoices_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 9. INVOICE_ITEMS — Líneas de detalle de cada factura
-- ============================================================
CREATE TABLE invoice_items (
    id              CHAR(36)      NOT NULL DEFAULT (UUID()),
    invoice_id      CHAR(36)      NOT NULL,
    description     VARCHAR(500)  NOT NULL,
    quantity        DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price      DECIMAL(15,2) NOT NULL,
    total           DECIMAL(15,2) NOT NULL,
    sort_order      SMALLINT      NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    INDEX idx_invoice_items_invoice (invoice_id),
    CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 10. PAYMENTS — Registro de pagos (cuota, factura o pago libre)
-- ============================================================
CREATE TABLE payments (
    id                  CHAR(36)      NOT NULL DEFAULT (UUID()),
    tenant_id           CHAR(36)      NOT NULL,
    client_id           CHAR(36)      NOT NULL,
    registered_by       CHAR(36)      NOT NULL,        -- usuario admin que lo registró
    installment_id      CHAR(36)          NULL,        -- NULL si es pago de factura o libre
    invoice_id          CHAR(36)          NULL,        -- NULL si es pago de cuota
    currency_id         CHAR(36)      NOT NULL,
    amount              DECIMAL(15,2) NOT NULL,
    method              ENUM('mercadopago','stripe','cash','bank_transfer','check','other') NOT NULL,
    status              ENUM('pending','completed','failed','refunded','partial') NOT NULL DEFAULT 'pending',
    reference           VARCHAR(200)      NULL,        -- código externo / comprobante
    notes               TEXT              NULL,
    paid_at             DATETIME          NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_payments_tenant      (tenant_id),
    INDEX idx_payments_client      (client_id),
    INDEX idx_payments_installment (installment_id),
    INDEX idx_payments_invoice     (invoice_id),
    INDEX idx_payments_status      (status),
    INDEX idx_payments_paid_at     (paid_at),
    CONSTRAINT fk_payments_tenant      FOREIGN KEY (tenant_id)      REFERENCES tenants      (id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_client      FOREIGN KEY (client_id)      REFERENCES clients      (id),
    CONSTRAINT fk_payments_user        FOREIGN KEY (registered_by)  REFERENCES users        (id),
    CONSTRAINT fk_payments_installment FOREIGN KEY (installment_id) REFERENCES installments (id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_invoice     FOREIGN KEY (invoice_id)     REFERENCES invoices     (id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_currency    FOREIGN KEY (currency_id)    REFERENCES currencies   (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 11. PAYMENT_GATEWAY_LOGS — Log de respuestas de MercadoPago / Stripe
-- ============================================================
CREATE TABLE payment_gateway_logs (
    id              CHAR(36)     NOT NULL DEFAULT (UUID()),
    payment_id      CHAR(36)     NOT NULL,
    gateway         ENUM('mercadopago','stripe') NOT NULL,
    external_id     VARCHAR(200)     NULL,             -- ID externo del gateway
    status          VARCHAR(50)      NULL,             -- approved, rejected, pending...
    raw_response    JSON             NULL,             -- respuesta completa del gateway
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_gateway_logs_payment  (payment_id),
    INDEX idx_gateway_logs_external (external_id),
    CONSTRAINT fk_gateway_logs_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 12. RECEIPTS — Comprobantes / recibos generados
-- ============================================================
CREATE TABLE receipts (
    id              CHAR(36)     NOT NULL DEFAULT (UUID()),
    payment_id      CHAR(36)     NOT NULL UNIQUE,
    pdf_url         VARCHAR(500)     NULL,             -- ruta o URL al PDF generado
    email_sent_to   VARCHAR(255)     NULL,
    email_status    ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    sent_at         DATETIME         NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_receipts_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 13. NOTIFICATIONS — Alertas y recordatorios
-- ============================================================
CREATE TABLE notifications (
    id              CHAR(36)     NOT NULL DEFAULT (UUID()),
    tenant_id       CHAR(36)     NOT NULL,
    client_id       CHAR(36)         NULL,             -- NULL si es para un usuario admin
    user_id         CHAR(36)         NULL,             -- NULL si es para un cliente
    type            ENUM(
                        'payment_received',
                        'payment_overdue',
                        'installment_due_soon',
                        'invoice_sent',
                        'invoice_overdue',
                        'contract_expiring',
                        'receipt_sent',
                        'system'
                    ) NOT NULL,
    channel         ENUM('in_app','email') NOT NULL DEFAULT 'in_app',
    title           VARCHAR(200) NOT NULL,
    message         TEXT         NOT NULL,
    read_at         DATETIME         NULL,             -- NULL = no leída
    scheduled_at    DATETIME         NULL,             -- NULL = enviar inmediatamente
    sent_at         DATETIME         NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_notifications_tenant    (tenant_id),
    INDEX idx_notifications_client    (client_id),
    INDEX idx_notifications_user      (user_id),
    INDEX idx_notifications_read      (read_at),
    INDEX idx_notifications_scheduled (scheduled_at),
    CONSTRAINT fk_notifications_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_user   FOREIGN KEY (user_id)   REFERENCES users   (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- VISTAS ÚTILES
-- ============================================================

-- Cuotas vencidas por tenant
CREATE OR REPLACE VIEW v_overdue_installments AS
SELECT
    c.tenant_id,
    cl.id         AS client_id,
    cl.name       AS client_name,
    cl.email      AS client_email,
    i.id          AS installment_id,
    i.number      AS installment_number,
    i.amount,
    cur.code      AS currency,
    i.due_date,
    DATEDIFF(CURDATE(), i.due_date) AS days_overdue
FROM installments i
JOIN contracts c  ON i.contract_id = c.id
JOIN clients  cl  ON c.client_id   = cl.id
JOIN currencies cur ON i.currency_id = cur.id
WHERE i.status IN ('pending','partial')
  AND i.due_date < CURDATE()
ORDER BY days_overdue DESC;


-- Resumen de ingresos por tenant y moneda
CREATE OR REPLACE VIEW v_income_summary AS
SELECT
    p.tenant_id,
    p.currency_id,
    cur.code             AS currency,
    cur.symbol,
    DATE_FORMAT(p.paid_at, '%Y-%m') AS month,
    COUNT(*)             AS payment_count,
    SUM(p.amount)        AS total_amount
FROM payments p
JOIN currencies cur ON p.currency_id = cur.id
WHERE p.status = 'completed'
  AND p.paid_at IS NOT NULL
GROUP BY p.tenant_id, p.currency_id, cur.code, cur.symbol, month;


-- Clientes con saldo pendiente
CREATE OR REPLACE VIEW v_client_balances AS
SELECT
    cl.tenant_id,
    cl.id          AS client_id,
    cl.name        AS client_name,
    cl.email,
    cur.code       AS currency,
    SUM(i.amount)  AS total_owed,
    COUNT(i.id)    AS pending_installments
FROM installments i
JOIN contracts  c   ON i.contract_id  = c.id
JOIN clients    cl  ON c.client_id    = cl.id
JOIN currencies cur ON i.currency_id  = cur.id
WHERE i.status IN ('pending','partial','overdue')
GROUP BY cl.tenant_id, cl.id, cl.name, cl.email, cur.code
ORDER BY total_owed DESC;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- FIN DEL SCHEMA
-- ============================================================
