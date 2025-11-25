Drop database if exists trinome_shop;
CREATE DATABASE IF NOT EXISTS trinome_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trinome_shop;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  name VARCHAR(255) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255),
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  hashed_pass VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  action VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_name VARCHAR(255) NOT NULL,
  client_phone VARCHAR(50),
  client_address VARCHAR(255),
  client_email VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(50),
  email VARCHAR(255),
  message TEXT,
  date_contact TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  author_name VARCHAR(150),
  avis TEXT NOT NULL,
  stars TINYINT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;



INSERT INTO categories (name) VALUES
('Categorie 1'), ('Categorie 2'), ('Categorie 3')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, price, image, description) VALUES
((SELECT id FROM categories WHERE name='Categorie 1'), 'Produit 1', 4500, 'https://placehold.co/600x400?text=Produit+1', 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.'),
((SELECT id FROM categories WHERE name='Categorie 1'), 'Produit 2', 3200, 'https://placehold.co/600x400?text=Produit+2', 'Lorem Ipsum has been the industrys standard dummy text ever since the 1500s'),
((SELECT id FROM categories WHERE name='Categorie 1'), 'Produit 3', 6200, 'https://placehold.co/600x400?text=Produit+3', 'when an unknown printer took a galley of type and scrambled it to make a type specimen book.'),
((SELECT id FROM categories WHERE name='Categorie 2'), 'Produit 4', 2500, 'https://placehold.co/600x400?text=Produit+4', 'It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged.'),
((SELECT id FROM categories WHERE name='Categorie 2'), 'Produit 5', 4500, 'https://placehold.co/600x400?text=Produit+5', 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.'),
((SELECT id FROM categories WHERE name='Categorie 2'), 'Produit 6', 3200, 'https://placehold.co/600x400?text=Produit+6', 'Lorem Ipsum has been the industrys standard dummy text ever since the 1500s'),
((SELECT id FROM categories WHERE name='Categorie 3'), 'Produit 7', 6200, 'https://placehold.co/600x400?text=Produit+7', 'when an unknown printer took a galley of type and scrambled it to make a type specimen book.'),
((SELECT id FROM categories WHERE name='Categorie 3'), 'Produit 8', 2500, 'https://placehold.co/600x400?text=Produit+8', 'It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged.'),
((SELECT id FROM categories WHERE name='Categorie 1'), 'Produit 9', 3200, 'https://placehold.co/600x400?text=Produit+6', 'Lorem Ipsum has been the industrys standard dummy text ever since the 1500s'),
((SELECT id FROM categories WHERE name='Categorie 1'), 'Produit 10', 6200, 'https://placehold.co/600x400?text=Produit+7', 'when an unknown printer took a galley of type and scrambled it to make a type specimen book.'),
((SELECT id FROM categories WHERE name='Categorie 2'), 'Produit 11', 2500, 'https://placehold.co/600x400?text=Produit+8', 'It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged.')
ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO product_reviews (product_id, author_name, avis, stars) VALUES
((SELECT id FROM products WHERE name='Produit 1' LIMIT 1), 'Nadia', 'Très bonne qualité, conforme aux photos.', 5),
((SELECT id FROM products WHERE name='Produit 1' LIMIT 1), 'Hicham', 'Livraison lente', 2)
ON DUPLICATE KEY UPDATE avis = VALUES(avis);

INSERT INTO admins (email, hashed_pass)
VALUES ('test@test.dz', '$2y$10$/l4FaFBO1j/uv3RyxjvZ..C7fkXuWpx8XaFP2JcwW2GMKfz4BP9LW')
ON DUPLICATE KEY UPDATE email = email;


