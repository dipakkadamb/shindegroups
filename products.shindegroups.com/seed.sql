-- ============================================================
-- Seed / Demo Data  –  Product Document QR Portal
-- Run AFTER schema.sql
-- Default admin password: Admin@1234  (change immediately!)
-- ============================================================

-- Admin user  (password: Admin@1234)
INSERT INTO `users` (`name`, `email`, `password_hash`, `role`) VALUES
('System Admin', 'admin@example.com',
 '$2y$12$Hn4p9V1z6E5HqJQo8JXdpO5bNqaGv3o9D1EMgBPFqV8fORFJ4U2lO',
 'admin');

-- Demo client
INSERT INTO `clients` (`name`, `email`, `phone`, `company`, `address`) VALUES
('John Doe', 'john@clientco.com', '+1-555-010-2030', 'ClientCo Industries',
 '500 Commerce Ave, Houston TX 77002');

-- Demo product
INSERT INTO `products`
  (`public_id`,`product_name`,`model`,`serial_number`,`batch_lot`,`order_id`,
   `delivery_location`,`delivery_date`,`client_id`,`created_by`)
VALUES
  ('DEMO00000001','High-Pressure Valve Assembly','HPV-3000-X',
   'SN-2024-0001','BATCH-A1','ORD-2024-88701',
   '500 Commerce Ave, Houston TX 77002','2024-06-15',1,1);

-- Access token for demo product  (token: demo_secure_token_change_me)
INSERT INTO `access_tokens` (`product_id`,`token`,`is_active`) VALUES
(1, 'demo_secure_token_change_me_abc123xyz789', 1);
