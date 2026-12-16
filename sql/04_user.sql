-- ============================================================================
-- SIMPATI UPI - Dedicated Non-Root MySQL User (Ketentuan Asprak No. 8)
-- ============================================================================

CREATE USER IF NOT EXISTS 'simpati_app'@'localhost' IDENTIFIED BY 'SimpatiUpi#2026!';
CREATE USER IF NOT EXISTS 'simpati_app'@'127.0.0.1' IDENTIFIED BY 'SimpatiUpi#2026!';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW, CREATE TEMPORARY TABLES
  ON `db_simpati_upi`.* TO 'simpati_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW, CREATE TEMPORARY TABLES
  ON `db_simpati_upi`.* TO 'simpati_app'@'127.0.0.1';

FLUSH PRIVILEGES;
