-- client.4kluciodkol.cz – struktura databáze (MySQL / MariaDB na Forpsi)
-- Spuštění: v phpMyAdmin → SQL → vložit celý soubor, nebo php bin/install.php

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  pass_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'staff',
  modules VARCHAR(255) NOT NULL DEFAULT 'vratky',
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  invite_hash VARCHAR(64) NULL,
  invite_expires DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Objednávky z e-shopu (vydané faktury z Pohody, posílá pomocník na KANCL)
CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no VARCHAR(30) NULL,
  invoice_no VARCHAR(30) NOT NULL UNIQUE,
  invoice_date DATE NOT NULL,
  order_date DATE NULL,
  shipping_name VARCHAR(190) NOT NULL DEFAULT '',
  shipping_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  email VARCHAR(190) NOT NULL,
  customer_name VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  source VARCHAR(20) NOT NULL DEFAULT 'eshop',
  parcel_carrier VARCHAR(10) NOT NULL DEFAULT '',
  parcel_no VARCHAR(40) NOT NULL DEFAULT '',
  delivered_date DATE NULL,
  tracking_checked_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY k_order_no (order_no),
  KEY k_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  line_no INT NOT NULL DEFAULT 0,
  code VARCHAR(60) NOT NULL DEFAULT '',
  stock_id INT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  KEY k_order (order_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS returns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  no VARCHAR(20) NOT NULL UNIQUE,
  token VARCHAR(64) NOT NULL UNIQUE,
  order_id INT UNSIGNED NULL,
  email VARCHAR(190) NOT NULL,
  customer_name VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'novy',
  ship_method VARCHAR(20) NOT NULL,
  bank_account VARCHAR(60) NOT NULL DEFAULT '',
  note TEXT NULL,
  refund_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  postage DECIMAL(12,2) NULL,
  postage_applies TINYINT(1) NOT NULL DEFAULT 0,
  packeta_id VARCHAR(30) NULL,
  packeta_barcode VARCHAR(40) NULL,
  packeta_password VARCHAR(40) NULL,
  packeta_error TEXT NULL,
  claim_deadline DATE NULL,
  pohoda_state VARCHAR(20) NOT NULL DEFAULT '',
  pohoda_no VARCHAR(120) NULL,
  pohoda_status VARCHAR(60) NOT NULL DEFAULT '',
  pohoda_error TEXT NULL,
  notify_pending TINYINT(1) NOT NULL DEFAULT 0,
  ship_refund DECIMAL(12,2) NOT NULL DEFAULT 0,
  ship_charge DECIMAL(12,2) NOT NULL DEFAULT 0,
  swap_diff DECIMAL(12,2) NOT NULL DEFAULT 0,
  xorder_no VARCHAR(20) NULL,
  xorder_state VARCHAR(10) NOT NULL DEFAULT '',
  xorder_error TEXT NULL,
  zf_no VARCHAR(20) NULL,
  zf_paid TINYINT(1) NOT NULL DEFAULT 0,
  zf_at DATETIME NULL,
  reminded_at DATETIME NULL,
  stale_alerted_at DATETIME NULL,
  pay_reminded_at DATETIME NULL,
  packeta_checked_at DATETIME NULL,
  packeta_tries INT NOT NULL DEFAULT 0,
  packeta_branch_at DATETIME NULL,
  packeta_branch VARCHAR(160) NULL,
  checked_at DATETIME NULL,
  check_mail_at DATETIME NULL,
  pay_method VARCHAR(20) NOT NULL DEFAULT '',
  cod_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  doc_state VARCHAR(20) NOT NULL DEFAULT '',
  doc_type VARCHAR(20) NOT NULL DEFAULT '',
  doc_no VARCHAR(30) NULL,
  doc_error TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY k_status (status),
  CONSTRAINT fk_returns_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS return_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NULL,
  item_code VARCHAR(60) NOT NULL DEFAULT '',
  item_name VARCHAR(255) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  action VARCHAR(20) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  reason VARCHAR(190) NOT NULL DEFAULT '',
  size_to VARCHAR(40) NOT NULL DEFAULT '',
  defect_text TEXT NULL,
  pohoda_no VARCHAR(20) NULL,
  pohoda_status VARCHAR(60) NOT NULL DEFAULT '',
  new_code VARCHAR(60) NOT NULL DEFAULT '',
  new_name VARCHAR(255) NOT NULL DEFAULT '',
  new_price DECIMAL(12,2) NULL,
  new_url VARCHAR(500) NOT NULL DEFAULT '',
  new_qty INT NOT NULL DEFAULT 0,
  KEY k_return (return_id),
  CONSTRAINT fk_lines_return FOREIGN KEY (return_id) REFERENCES returns(id) ON DELETE CASCADE,
  CONSTRAINT fk_lines_item FOREIGN KEY (item_id) REFERENCES order_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS return_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  line_id INT UNSIGNED NOT NULL,
  file VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  size INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY k_line (line_id),
  CONSTRAINT fk_photos_line FOREIGN KEY (line_id) REFERENCES return_lines(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Historie vratky: změny stavu a poznámky (public=1 vidí i zákazník)
CREATE TABLE IF NOT EXISTS return_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id INT UNSIGNED NOT NULL,
  status VARCHAR(20) NULL,
  note TEXT NULL,
  public TINYINT(1) NOT NULL DEFAULT 0,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY k_return (return_id),
  CONSTRAINT fk_events_return FOREIGN KEY (return_id) REFERENCES returns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS sync_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  received_at DATETIME NOT NULL,
  orders INT NOT NULL DEFAULT 0,
  note VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Doplatek výměny kartou (GP webpay). order_number = číslo zálohové faktury + pokus (2 číslice).
CREATE TABLE IF NOT EXISTS card_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id INT UNSIGNED NOT NULL,
  order_number VARCHAR(15) NOT NULL,
  zf_no VARCHAR(20) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'zalozeno',
  prcode INT NULL,
  srcode INT NULL,
  result_text VARCHAR(255) NOT NULL DEFAULT '',
  test TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  UNIQUE KEY card_order (order_number),
  KEY card_return (return_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- 4K Admin: Hlídač novinek a cen (data jsou v storage/hlidac/data.json, tady volby kolegů a stav zpracování)
CREATE TABLE IF NOT EXISTS hlidac_volby (
  id VARCHAR(160) NOT NULL PRIMARY KEY,
  k VARCHAR(190) NOT NULL,
  v VARCHAR(10) NOT NULL,
  z VARCHAR(40) NOT NULL DEFAULT '',
  zn VARCHAR(190) NOT NULL DEFAULT '',
  n VARCHAR(500) NOT NULL DEFAULT '',
  kdo VARCHAR(100) NOT NULL DEFAULT '',
  kdy DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS hlidac_preceneno (
  id VARCHAR(160) NOT NULL PRIMARY KEY,
  kdo VARCHAR(100) NOT NULL DEFAULT '',
  kdy DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS hlidac_zpracovani (
  id VARCHAR(160) NOT NULL PRIMARY KEY,
  stav VARCHAR(20) NOT NULL,
  kdo VARCHAR(100) NOT NULL DEFAULT '',
  pozn TEXT NULL,
  karta VARCHAR(20) NOT NULL DEFAULT '',
  url VARCHAR(500) NOT NULL DEFAULT '',
  kdy DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- 4K Admin – modul Cenovky: uložené sady cenovek (kola, přilby, tretry)
CREATE TABLE IF NOT EXISTS cenovky_sady (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nazev VARCHAR(190) NOT NULL,
  typ VARCHAR(10) NOT NULL,
  polozky MEDIUMTEXT NOT NULL,
  vytvoril VARCHAR(100) NOT NULL DEFAULT '',
  vytvoreno DATETIME NOT NULL,
  upravil VARCHAR(100) NOT NULL DEFAULT '',
  upraveno DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- schémata dlaždic na cenovkách kol (pořadí 4 údajů); kategorie = výchozí pro tuto kategorii kol
CREATE TABLE IF NOT EXISTS cenovky_schemata (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nazev VARCHAR(120) NOT NULL,
  kategorie VARCHAR(60) NOT NULL DEFAULT '',
  dlazdice TEXT NOT NULL,
  upravil VARCHAR(100) NOT NULL DEFAULT '',
  upraveno DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Chatbot na e-shopu (modul chatbot)
CREATE TABLE IF NOT EXISTS chat_conversations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token VARCHAR(64) NOT NULL UNIQUE,
  ip_hash VARCHAR(64) NOT NULL DEFAULT '',
  page_url VARCHAR(500) NOT NULL DEFAULT '',
  first_q VARCHAR(255) NOT NULL DEFAULT '',
  msg_count INT NOT NULL DEFAULT 0,
  handover TINYINT(1) NOT NULL DEFAULT 0,
  handover_email VARCHAR(190) NOT NULL DEFAULT '',
  rating TINYINT NULL,
  tokens_in INT NOT NULL DEFAULT 0,
  tokens_out INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY k_chat_upd (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT UNSIGNED NOT NULL,
  role VARCHAR(10) NOT NULL,
  content TEXT NOT NULL,
  meta TEXT NULL,
  rating TINYINT NULL,
  created_at DATETIME NOT NULL,
  KEY k_chatmsg_conv (conversation_id),
  CONSTRAINT fk_chatmsg_conv FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS chat_settings (
  k VARCHAR(60) NOT NULL PRIMARY KEY,
  v MEDIUMTEXT NOT NULL,
  updated_by VARCHAR(120) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Zboží ve feedech dodavatelů pro chatbota (dostupnost u dodavatele). Plní pomocník na KANCL (POST /api/sync/dodavatele).
CREATE TABLE IF NOT EXISTS supplier_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  zdroj VARCHAR(40) NOT NULL,
  kod VARCHAR(80) NOT NULL DEFAULT '',
  ean VARCHAR(20) NOT NULL DEFAULT '',
  nazev VARCHAR(255) NOT NULL,
  vyrobce VARCHAR(120) NOT NULL DEFAULT '',
  sklad INT NOT NULL DEFAULT 0,
  dny INT NULL,
  hledat VARCHAR(600) NOT NULL DEFAULT '',
  KEY k_sup_ean (ean)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
