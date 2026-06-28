USE speakplan;

INSERT INTO themes (name, slug, primary_color, accent_color, background_color, is_dark, created_at, updated_at) VALUES
('Light', 'light', '#2563eb', '#10a37f', '#f6f7fb', 0, NOW(), NOW()),
('Pink', 'pink', '#db2777', '#0891b2', '#fff7fb', 0, NOW(), NOW()),
('Purple', 'purple', '#7c3aed', '#0f9f6e', '#faf8ff', 0, NOW(), NOW()),
('Blue', 'blue', '#0f62fe', '#eab308', '#f5f9ff', 0, NOW(), NOW()),
('Green', 'green', '#12805c', '#ea580c', '#f4fbf7', 0, NOW(), NOW()),
('Dark', 'dark', '#60a5fa', '#34d399', '#111827', 1, NOW(), NOW());

INSERT INTO priorities (name, slug, color, rank, created_at, updated_at) VALUES
('High', 'high', '#dc2626', 3, NOW(), NOW()),
('Medium', 'medium', '#d97706', 2, NOW(), NOW()),
('Low', 'low', '#12805c', 1, NOW(), NOW());

INSERT INTO categories (user_id, name, slug, color, is_default, created_at, updated_at) VALUES
(NULL, 'Study', 'study', '#2563eb', 1, NOW(), NOW()),
(NULL, 'English', 'english', '#0891b2', 1, NOW(), NOW()),
(NULL, 'Reading', 'reading', '#7c3aed', 1, NOW(), NOW()),
(NULL, 'Prayer', 'prayer', '#0f766e', 1, NOW(), NOW()),
(NULL, 'Health', 'health', '#16a34a', 1, NOW(), NOW()),
(NULL, 'University', 'university', '#db2777', 1, NOW(), NOW()),
(NULL, 'Projects', 'projects', '#ea580c', 1, NOW(), NOW()),
(NULL, 'Courses', 'courses', '#4f46e5', 1, NOW(), NOW()),
(NULL, 'Personal', 'personal', '#64748b', 1, NOW(), NOW()),
(NULL, 'History', 'history', '#b45309', 1, NOW(), NOW());
