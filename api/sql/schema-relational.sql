CREATE TABLE IF NOT EXISTS crm_projects (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    name VARCHAR(255) NOT NULL,
    color VARCHAR(20) DEFAULT '',
    active TINYINT(1) NOT NULL DEFAULT 1,
    username VARCHAR(120) DEFAULT '',
    password VARCHAR(255) DEFAULT '',
    description TEXT,
    logo_url TEXT,
    receipt_footer_text TEXT,
    portal_title VARCHAR(255) DEFAULT '',
    portal_subtitle TEXT,
    portal_footer_text TEXT,
    portal_phone VARCHAR(60) DEFAULT '',
    portal_whatsapp VARCHAR(120) DEFAULT '',
    portal_instagram VARCHAR(255) DEFAULT '',
    portal_facebook VARCHAR(255) DEFAULT '',
    portal_snapchat VARCHAR(255) DEFAULT '',
    portal_telegram VARCHAR(255) DEFAULT '',
    portal_tiktok VARCHAR(255) DEFAULT '',
    portal_show_tiktok TINYINT(1) NOT NULL DEFAULT 1,
    portal_icon_phone TEXT,
    portal_icon_whatsapp TEXT,
    portal_icon_instagram TEXT,
    portal_icon_facebook TEXT,
    portal_icon_snapchat TEXT,
    portal_icon_telegram TEXT,
    portal_icon_tiktok TEXT,
    portal_deep_blue VARCHAR(20) DEFAULT '',
    portal_powder_blue VARCHAR(20) DEFAULT '',
    portal_floral_white VARCHAR(20) DEFAULT '',
    portal_pale_brown VARCHAR(20) DEFAULT '',
    PRIMARY KEY (project_key, id),
    KEY idx_projects_project_key (project_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_users (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    name VARCHAR(255) NOT NULL,
    username VARCHAR(120) NOT NULL,
    role VARCHAR(40) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    password VARCHAR(255) DEFAULT '',
    allowed_pages_json JSON,
    PRIMARY KEY (project_key, id),
    KEY idx_users_project (project_key, project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_doctors (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    name VARCHAR(255) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    symbol VARCHAR(40) DEFAULT '',
    code VARCHAR(40) DEFAULT '',
    active TINYINT(1) NOT NULL DEFAULT 1,
    can_add_session TINYINT(1) NOT NULL DEFAULT 0,
    can_add_coupon TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (project_key, id),
    KEY idx_doctors_project (project_key, project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_clients (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(60) DEFAULT '',
    birthdate VARCHAR(30) DEFAULT '',
    service_type VARCHAR(255) DEFAULT '',
    price DECIMAL(18,2) NOT NULL DEFAULT 0,
    total_sessions INT NOT NULL DEFAULT 0,
    used_sessions INT NOT NULL DEFAULT 0,
    status VARCHAR(40) DEFAULT '',
    notes TEXT,
    created_at VARCHAR(40) DEFAULT '',
    access_code VARCHAR(40) DEFAULT '',
    treatment_name VARCHAR(255) DEFAULT '',
    treatment_when TEXT,
    treatment_how TEXT,
    treatment_updated_at VARCHAR(40) DEFAULT '',
    treatment_updated_by VARCHAR(255) DEFAULT '',
    treatment_reviews_json JSON,
    progress_photos_json JSON,
    dr_code VARCHAR(40) DEFAULT '',
    PRIMARY KEY (project_key, id),
    KEY idx_clients_project (project_key, project_id),
    KEY idx_clients_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_client_progress_photos (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    client_id VARCHAR(120) NOT NULL,
    session_no INT NOT NULL DEFAULT 0,
    capture_date VARCHAR(40) DEFAULT '',
    before_url LONGTEXT,
    after_url LONGTEXT,
    notes TEXT,
    updated_at VARCHAR(40) DEFAULT '',
    updated_by VARCHAR(255) DEFAULT '',
    PRIMARY KEY (project_key, id),
    KEY idx_photos_client (project_key, client_id),
    KEY idx_photos_session (project_key, session_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_invoices (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    client_id VARCHAR(120) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    number VARCHAR(120) DEFAULT '',
    service_type VARCHAR(255) DEFAULT '',
    price DECIMAL(18,2) NOT NULL DEFAULT 0,
    sessions INT NOT NULL DEFAULT 0,
    date VARCHAR(40) DEFAULT '',
    created_at VARCHAR(40) DEFAULT '',
    usd_rate DECIMAL(18,6) NOT NULL DEFAULT 0,
    PRIMARY KEY (project_key, id),
    KEY idx_invoices_project (project_key, project_id),
    KEY idx_invoices_client (project_key, client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_sessions (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    client_id VARCHAR(120) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    status VARCHAR(40) DEFAULT '',
    scheduled_date VARCHAR(40) DEFAULT '',
    completed_date VARCHAR(40) DEFAULT '',
    notes TEXT,
    staff_id VARCHAR(120) DEFAULT '',
    created_at VARCHAR(40) DEFAULT '',
    PRIMARY KEY (project_key, id),
    KEY idx_sessions_project (project_key, project_id),
    KEY idx_sessions_client (project_key, client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_coupons (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    client_id VARCHAR(120) DEFAULT '',
    code VARCHAR(120) DEFAULT '',
    discount DECIMAL(18,2) NOT NULL DEFAULT 0,
    type VARCHAR(40) DEFAULT '',
    expiry VARCHAR(40) DEFAULT '',
    used TINYINT(1) NOT NULL DEFAULT 0,
    added_by VARCHAR(255) DEFAULT '',
    PRIMARY KEY (project_key, id),
    KEY idx_coupons_project (project_key, project_id),
    KEY idx_coupons_client (project_key, client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_services (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    name VARCHAR(255) DEFAULT '',
    default_sessions INT NOT NULL DEFAULT 0,
    default_price DECIMAL(18,2) NOT NULL DEFAULT 0,
    description TEXT,
    interval_days INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (project_key, id),
    KEY idx_services_project (project_key, project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_announcements (
    project_key VARCHAR(120) NOT NULL,
    id VARCHAR(120) NOT NULL,
    project_id VARCHAR(120) NOT NULL,
    client_id VARCHAR(120) DEFAULT '',
    title VARCHAR(255) DEFAULT '',
    content TEXT,
    created_at VARCHAR(40) DEFAULT '',
    expires_at VARCHAR(40) DEFAULT '',
    active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (project_key, id),
    KEY idx_ann_project (project_key, project_id),
    KEY idx_ann_client (project_key, client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_rate_history (
    project_key VARCHAR(120) NOT NULL,
    date VARCHAR(40) NOT NULL,
    rate DECIMAL(18,6) NOT NULL DEFAULT 0,
    note TEXT,
    PRIMARY KEY (project_key, date),
    KEY idx_rate_project (project_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_app_settings (
    project_key VARCHAR(120) NOT NULL,
    dark TINYINT(1) NOT NULL DEFAULT 0,
    currency VARCHAR(10) DEFAULT 'IQD',
    header_layout_mode VARCHAR(40) DEFAULT 'standard',
    usd_rate DECIMAL(18,6) NOT NULL DEFAULT 0,
    PRIMARY KEY (project_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS treatment_name VARCHAR(255) DEFAULT '';
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS treatment_when TEXT;
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS treatment_how TEXT;
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS treatment_updated_at VARCHAR(40) DEFAULT '';
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS treatment_updated_by VARCHAR(255) DEFAULT '';
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS treatment_reviews_json JSON;
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS progress_photos_json JSON;
ALTER TABLE crm_clients ADD COLUMN IF NOT EXISTS dr_code VARCHAR(40) DEFAULT '';
