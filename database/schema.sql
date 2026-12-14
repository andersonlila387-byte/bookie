SET NAMES utf8mb4;

CREATE TABLE tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  suspend_reason VARCHAR(500) NULL COMMENT 'set by the platform admin',
  industry VARCHAR(40) NOT NULL DEFAULT 'general',
  country CHAR(2) NOT NULL DEFAULT 'NG',
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  timezone VARCHAR(64) NOT NULL DEFAULT 'Africa/Lagos',
  email VARCHAR(190) NULL, phone VARCHAR(40) NULL, address VARCHAR(255) NULL, description TEXT NULL,
  logo_url VARCHAR(255) NULL,
  bachs_secret TEXT NULL,
  bachs_webhook TEXT NULL,
  bookie_checkout TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'collect client payments through the platform account',
  buffer_minutes SMALLINT NOT NULL DEFAULT 0,
  onboarded TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  role ENUM('owner','staff') NOT NULL,
  phone VARCHAR(40) NULL,
  position VARCHAR(80) NULL,
  avatar_url VARCHAR(255) NULL,
  timezone VARCHAR(64) NULL,
  is_provider TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  suspend_reason VARCHAR(500) NULL COMMENT 'set by the platform admin; an owner cannot lift it',
  email_verified_at DATETIME NULL,
  notify_email TINYINT(1) NOT NULL DEFAULT 1,
  notify_sms TINYINT(1) NOT NULL DEFAULT 0,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY (tenant_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE super_admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE auth_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('verify','reset','invite') NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY (bucket, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE storefronts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  industry VARCHAR(40) NOT NULL DEFAULT 'general',
  theme ENUM('local','studio','tech','wellness') NOT NULL DEFAULT 'studio',
  hero_title VARCHAR(160) NULL, hero_subtitle VARCHAR(400) NULL,
  about_title VARCHAR(160) NULL, about_text TEXT NULL,
  hero_image VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY (tenant_id, slug),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE service_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  storefront_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  FOREIGN KEY (storefront_id) REFERENCES storefronts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE forms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE form_fields (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  form_id INT UNSIGNED NOT NULL,
  label VARCHAR(160) NOT NULL,
  type ENUM('text','textarea','select','checkbox') NOT NULL DEFAULT 'text',
  options VARCHAR(500) NULL,
  required TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  form_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  description TEXT NULL,
  image_url VARCHAR(255) NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  location_type VARCHAR(80) NOT NULL DEFAULT 'in_person',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY (tenant_id, slug),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE provider_services (
  provider_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (provider_id, service_id),
  FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE availability (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  day_of_week TINYINT NOT NULL COMMENT '1=Monday .. 7=Sunday',
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  UNIQUE KEY (user_id, day_of_week),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE time_off (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  all_day TINYINT(1) NOT NULL DEFAULT 1,
  reason VARCHAR(255) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE slot_holds (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  provider_id INT UNSIGNED NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  token CHAR(32) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  KEY (provider_id, start_at),
  FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE appointments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  provider_id INT UNSIGNED NULL,
  service_id INT UNSIGNED NULL,
  service_names VARCHAR(400) NOT NULL,
  reference CHAR(10) NOT NULL UNIQUE,
  manage_token CHAR(48) NOT NULL,
  client_name VARCHAR(160) NOT NULL,
  client_email VARCHAR(190) NOT NULL,
  client_phone VARCHAR(40) NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  status ENUM('pending','confirmed','completed','canceled','no_show') NOT NULL DEFAULT 'confirmed',
  payment_status ENUM('not_required','unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  price_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL,
  location_type VARCHAR(20) NOT NULL DEFAULT 'in_person',
  meeting_url VARCHAR(500) NULL,
  google_event_id VARCHAR(190) NULL,
  zoom_meeting_id VARCHAR(60) NULL,
  notes TEXT NULL,
  expires_at DATETIME NULL COMMENT 'unpaid online bookings are released after this',
  reminder_sent_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY (tenant_id, start_at),
  KEY (provider_id, start_at),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE appointment_services (
  appointment_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (appointment_id, service_id),
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE form_responses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  appointment_id INT UNSIGNED NOT NULL,
  label VARCHAR(160) NOT NULL,
  value TEXT NULL,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscription_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  price_ngn DECIMAL(12,2) NOT NULL,
  staff_limit INT NULL COMMENT 'NULL = unlimited',
  features VARCHAR(500) NOT NULL DEFAULT '',
  is_popular TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL UNIQUE,
  plan_id INT UNSIGNED NULL,
  status ENUM('trial','active','expired') NOT NULL DEFAULT 'trial',
  current_period_end DATETIME NOT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  kind ENUM('booking','subscription') NOT NULL,
  appointment_id INT UNSIGNED NULL,
  plan_id INT UNSIGNED NULL,
  reference VARCHAR(80) NOT NULL UNIQUE,
  gateway_id VARCHAR(80) NULL,
  to_platform TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'booking money received by the platform on behalf of the business',
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  status ENUM('initialized','success','failed') NOT NULL DEFAULT 'initialized',
  created_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  KEY (gateway_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE webhook_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  event VARCHAR(80) NOT NULL,
  reference VARCHAR(80) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE integration_accounts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  provider ENUM('google','zoom') NOT NULL,
  access_token TEXT NOT NULL,
  refresh_token TEXT NULL,
  expires_at DATETIME NOT NULL,
  UNIQUE KEY (user_id, provider),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  body VARCHAR(400) NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY (user_id, read_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE email_outbox (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  channel ENUM('email','sms') NOT NULL DEFAULT 'email',
  recipient VARCHAR(190) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  status ENUM('queued','sent','failed','logged') NOT NULL DEFAULT 'queued',
  attempts TINYINT NOT NULL DEFAULT 0,
  error VARCHAR(400) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE system_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  level ENUM('info','warning','error','security') NOT NULL DEFAULT 'info',
  message VARCHAR(400) NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  KEY (tenant_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE platform_settings (
  name VARCHAR(40) PRIMARY KEY,
  value TEXT NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payouts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  requested_by INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  status ENUM('requested','paid','rejected','canceled') NOT NULL DEFAULT 'requested',
  bank_name VARCHAR(80) NOT NULL,
  account_name VARCHAR(120) NOT NULL,
  account_number TEXT NOT NULL,
  note VARCHAR(500) NULL COMMENT 'transfer reference, or why it was rejected',
  created_at DATETIME NOT NULL,
  decided_at DATETIME NULL,
  KEY (tenant_id, status),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
