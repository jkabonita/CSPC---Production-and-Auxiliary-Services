-- ============================================================================
-- ProdAxSys Database Schema Fix: AUTO_INCREMENT for all tables
-- 
-- CRITICAL: This script ensures all `id` columns have AUTO_INCREMENT set.
-- Without this, new records default to id=0, causing:
--   - Authentication failures (student_id=0 in session)
--   - Data integrity issues
--   - Foreign key constraint violations
-- 
-- Run this script after initial database setup or when migrating
-- ============================================================================

-- Students Authentication Table
ALTER TABLE students_auth MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Student Profiles Table  
ALTER TABLE student_profiles MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Shopping Cart Table
ALTER TABLE shopping_cart MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Shopping Cart: Add missing columns if not exist
ALTER TABLE shopping_cart 
ADD COLUMN IF NOT EXISTS variation_price_adjustment DECIMAL(10,2) DEFAULT 0 AFTER selected_variations,
ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Products Table
ALTER TABLE products MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Product Variations Table
ALTER TABLE product_variations MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Product Variation Options Table
ALTER TABLE product_variation_options MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Categories Table
ALTER TABLE categories MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Orders Table
ALTER TABLE orders MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Order Items Table
ALTER TABLE order_items MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Pre-Orders Table
ALTER TABLE pre_orders MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Admins Table
ALTER TABLE admins MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Cashiers Table
ALTER TABLE cashiers MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Notifications Table
ALTER TABLE notifications MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Stock Changes Table
ALTER TABLE stock_changes MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Stock Change Notifications Table
ALTER TABLE stock_change_notifications MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Student Activities Table
ALTER TABLE student_activities MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Student Messages Table
ALTER TABLE student_messages MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- User Verification Codes Table
ALTER TABLE user_verification_codes MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Password Resets Table
ALTER TABLE password_resets MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Password Reset Tokens Table
ALTER TABLE password_reset_tokens MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Vehicle Passes Table
ALTER TABLE vehicle_passes MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- Vehicle Pass Sticker History Table
ALTER TABLE vehicle_pass_sticker_history MODIFY id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

-- ============================================================================
-- Verification: Check that AUTO_INCREMENT is properly set
-- ============================================================================
SELECT 
    TABLE_NAME, 
    COLUMN_NAME, 
    EXTRA,
    CASE WHEN EXTRA LIKE '%auto_increment%' THEN '✓ OK' ELSE '✗ MISSING' END AS status
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND COLUMN_NAME = 'id' 
ORDER BY TABLE_NAME;
