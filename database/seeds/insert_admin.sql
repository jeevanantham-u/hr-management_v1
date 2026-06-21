INSERT IGNORE INTO roles (id, role_name) VALUES (1, 'Admin'), (2, 'Manager'), (3, 'Employee'), (4, 'Guest');
INSERT IGNORE INTO users (username, email, password, role_id, is_active) VALUES ('admin', 'admin@example.com', '$2y$10$qLVR5z1WEKJ1VZb6qPYFquGw8LjC7m9h3S9VQ0q0XqTk9TKu6KPGK', 1, 1);
