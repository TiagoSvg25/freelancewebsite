-- Users (clientes e vendedores)
INSERT INTO User (name, username, birthDay, email, passwordHash, profileImage, country, phoneNumber, userStatus, isAdmin, rating, currency) VALUES
('Alice Johnson', 'alicej', '1990-04-15', 'alice@example.com', 'hashedpwd1', 'alice.jpg', 'USA', '1234567890', 'seller', 0, 4.5, 'USD'),
('Bob Smith', 'bobsmith', '1985-09-20', 'bob@example.com', 'hashedpwd2', NULL, 'UK', '0987654321', 'client', 0, 0, 'GBP'),
('Carla Mendes', 'carlaM', '1992-11-05', 'carla@example.com', 'hashedpwd3', 'carla.png', 'Portugal', '912345678', 'seller', 0, 4.7, 'EUR'),
('David Lee', 'davidlee', '1988-07-30', 'david@example.com', 'hashedpwd4', NULL, 'Canada', '5551234567', 'client', 0, 0, 'CAD'),
('Eva Green', 'evagreen', '1995-02-18', 'eva@example.com', 'hashedpwd5', 'eva.jpg', 'Australia', '0412345678', 'seller', 0, 4.2, 'AUD');

-- Tags (ligados a categorias já existentes)
INSERT INTO Tags (name, category) VALUES
('Logo Design', 1),
('SEO', 4),
('Content Writing', 2),
('Social Media', 4),
('Web Development', 3),
('Voice Over', 5),
('Business Consulting', 7);

-- Services oferecidos pelos sellers
INSERT INTO Service (seller, title, description, price, category, deliverTime, rating) VALUES
(1, 'Professional Logo Design', 'I will design a modern and unique logo for your brand.', 150.00, 1, 7, 4.8),
(3, 'SEO Optimization Service', 'Improve your website ranking with my SEO expertise.', 200.00, 4, 10, 4.6),
(1, 'Custom Website Development', 'Build a responsive and sleek website tailored for your business.', 1200.00, 3, 30, 4.9),
(5, 'Voice Over for Commercials', 'Professional voice over for ads and videos.', 100.00, 5, 5, 4.3);

-- ServiceImages (imagens para os serviços)
INSERT INTO ServiceImages (service, image) VALUES
(1, 'logo1.jpg'),
(1, 'logo2.jpg'),
(2, 'seo1.png'),
(3, 'website1.png'),
(4, 'voiceover1.jpg');

-- ServiceTags (associar tags a serviços)
INSERT INTO ServiceTags (service, tag) VALUES
(1, 1),
(2, 2),
(3, 5),
(4, 6);

-- ServiceOrders (encomendas feitas pelos clientes)
INSERT INTO ServiceOrder (service, buyer, orderStatus, rating, original_days, remaining_days, review) VALUES
(1, 2, 'completed', 5, 7, 0, 'Excellent logo design, very professional!'),
(2, 4, 'in progress', NULL, 10, 5, NULL),
(3, 2, 'completed', 4, 30, 0, 'Great website, minor tweaks needed.'),
(4, 2, 'pending', NULL, 5, 5, NULL);

-- Messages entre usuários (simulação de comunicação)
INSERT INTO Messages (sender, receiver, text) VALUES
(2, 1, 'Hi Alice, I loved the logo you designed!'),
(1, 2, 'Thanks Bob! Let me know if you need anything else.'),
(4, 3, 'Hello Carla, how is my SEO project coming along?'),
(3, 4, 'Hi David, I am working on it and will update you soon.');
