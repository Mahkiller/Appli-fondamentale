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
  ('Hery', '0320000000', 'Analakely');

INSERT INTO orders(customer_id, user_id, statut, created_at) VALUES
  (2, 3, 'payee', '2026-12-08 10:00:00'),
  (2, 3, 'en_cours', '2026-12-08 11:00:00'),
  (2, 3, 'annulee', '2026-12-07 14:30:00');

INSERT INTO order_lines(order_id, product_id, quantite, prix_unitaire) VALUES
  (1, 1, 2, 6000),
  (1, 9, 2, 500),
  (2, 4, 1, 5000),
  (3, 2, 1, 7000);
