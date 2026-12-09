INSERT INTO users(nom, prenom, email, password_hash, telephone, role) VALUES
  ('Rakoto', 'Andry', 'admin@gargote.mg', '$2y$10$.yNnwmHxhyCPaWmBEr3CgOY71byZR0hRp1ywZUBTrGvBMJg0xdkuS', '0340000000', 'administrateur'),
  ('Rabe', 'Lova', 'gestion@gargote.mg', '$2y$10$.yNnwmHxhyCPaWmBEr3CgOY71byZR0hRp1ywZUBTrGvBMJg0xdkuS', '0340000000', 'gestionnaire'),
  ('Randria', 'Mialy', 'caisse@gargote.mg', '$2y$10$.yNnwmHxhyCPaWmBEr3CgOY71byZR0hRp1ywZUBTrGvBMJg0xdkuS', '0340000000', 'utilisateur');

INSERT INTO categories(nom) VALUES
  ('Plats'),
  ('Boissons'),
  ('Desserts');

INSERT INTO products(category_id, nom, description, prix, stock) VALUES
  (1, 'Vary sy henakisoa', 'Porc mijoté aux épices, servi avec du riz blanc.', 6000, 20),
  (1, 'Romazava', 'Bouillon traditionnel de zébu aux brèdes mafana, accompagné de riz.', 7000, 15),
  (1, 'Ravitoto sy henakisoa', 'Feuilles de manioc pilées et porc mijotés au lait de coco.', 7500, 12),
  (1, 'Mi sao', 'Nouilles sautées aux légumes et au poulet.', 5000, 18),
  (1, 'Akoho sy sakamalao', 'Poulet tendre au gingembre, servi avec du riz.', 6500, 10),
  (1, 'Hen’omby ritra', 'Bœuf mijoté lentement avec des oignons et des épices.', 8000, 8),
  (3, 'Mofo gasy', 'Petits gâteaux de riz moelleux, préparés à la poêle.', 1500, 30),
  (3, 'Koba', 'Gâteau traditionnel de riz, cacahuètes et banane enveloppé dans une feuille.', 2000, 14),
  (2, 'Ranovola', 'Boisson chaude traditionnelle à base de riz grillé.', 500, 40),
  (2, 'Ranon’ampango', 'Infusion rafraîchissante préparée à partir du riz grillé au fond de la marmite.', 1000, 25),
  (2, 'Jus de fruits frais', 'Jus du jour pressé à partir de fruits de saison.', 2500, 16);

INSERT INTO customers(nom, telephone, adresse) VALUES
  ('Client comptoir', NULL, NULL),
  ('Hery', '0320000000', 'Analakely'),
  ('Nomena', '0331234567', 'Ambatonakanga'),
  ('Toky', '0345678901', 'Isotry'),
  ('Miora', '0387654321', 'Ankadifotsy'),
  ('Fanja', NULL, 'Tsiadana');

INSERT INTO orders(customer_id, user_id, statut, created_at) VALUES
  (2, 3, 'payee', '2026-12-08 10:00:00'),
  (2, 3, 'en_cours', '2026-12-08 11:00:00'),
  (2, 3, 'annulee', '2026-12-07 14:30:00'),
  (3, 3, 'payee', '2026-12-09 08:15:00'),
  (4, 2, 'en_cours', '2026-12-09 09:05:00'),
  (5, 3, 'payee', '2026-12-09 09:35:00'),
  (6, 2, 'en_cours', '2026-12-09 10:10:00'),
  (2, 3, 'annulee', '2026-12-09 10:25:00'),
  (3, 2, 'payee', '2026-12-06 12:20:00'),
  (4, 3, 'en_cours', '2026-12-08 08:40:00'),
  (5, 2, 'en_cours', '2026-12-05 14:15:00'),
  (6, 3, 'payee', '2026-11-28 11:30:00');

INSERT INTO order_lines(order_id, product_id, quantite, prix_unitaire) VALUES
  (1, 1, 2, 6000),
  (1, 9, 2, 500),
  (2, 4, 1, 5000),
  (3, 2, 1, 7000),
  (4, 2, 2, 7000),
  (4, 10, 3, 1000),
  (5, 6, 1, 8000),
  (5, 8, 2, 2000),
  (6, 5, 2, 6500),
  (6, 11, 2, 2500),
  (7, 3, 1, 7500),
  (7, 9, 2, 500),
  (8, 1, 2, 6000),
  (8, 7, 3, 1500),
  (9, 4, 2, 5000),
  (9, 10, 2, 1000),
  (10, 3, 2, 6500),
  (10, 9, 1, 500),
  (11, 5, 1, 6500),
  (11, 11, 1, 2500),
  (12, 7, 4, 1500),
  (12, 2, 1, 7000);
