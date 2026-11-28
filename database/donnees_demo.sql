-- Données de démonstration. À exécuter dans la base gestion_notes uniquement (jamais la base de test).
INSERT INTO etudiants (matricule, nom) VALUES
  ('IN2025', 'Awa Ngono'),
  ('IN2026', 'Brice Tchoumi'),
  ('IN2027', 'Carine Fotso');

INSERT INTO notes (etudiant_id, matiere, valeur, coefficient) VALUES
  ((SELECT id FROM etudiants WHERE matricule = 'IN2025'), 'Algorithmique', 14, 2),
  ((SELECT id FROM etudiants WHERE matricule = 'IN2025'), 'Bases de données', 15, 1),
  ((SELECT id FROM etudiants WHERE matricule = 'IN2026'), 'Algorithmique', 9, 2),
  ((SELECT id FROM etudiants WHERE matricule = 'IN2026'), 'Bases de données', 11, 1);
