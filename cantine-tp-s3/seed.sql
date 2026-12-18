-- Données de démonstration de la cantine Tsara Sakafo.
-- Fichier généré par script : les montants et remboursements ne sont ni à recalculer ni à modifier.
-- Date du jour de référence : 2026-03-02.

INSERT INTO menus (code, libelle, prix) VALUES
    ('classique', 'Menu classique : riz, légumes et laoka', 3000),
    ('zebu', 'Menu zébu : riz et romazava de zébu', 4500);

INSERT INTO reservations
    (id, client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, date_annulation, remboursement)
VALUES
    (1, 'Collège Andohalo', 'classique', 80, '2026-03-10', '2026-03-12', 648000, 'confirmee', '2026-02-20', NULL, 0),
    (2, 'Association Fihavanana', 'zebu', 30, '2026-03-11', '2026-03-13', 405000, 'confirmee', '2026-02-25', NULL, 0),
    (3, 'Société Mahasoa', 'classique', 25, '2026-03-04', '2026-03-04', 82500, 'confirmee', '2026-03-01', NULL, 0),
    (4, 'Rasoa Hanta', 'classique', 50, '2026-03-10', '2026-03-11', 270000, 'annulee', '2026-02-15', '2026-02-28', 270000),
    (5, 'Rakoto Jean', 'zebu', 10, '2026-02-26', '2026-02-28', 135000, 'confirmee', '2026-02-20', NULL, 0),
    (6, 'Famille Randria', 'classique', 40, '2026-03-09', '2026-03-09', 120000, 'confirmee', '2026-02-20', NULL, 0),
    (7, 'Atelier Soa', 'classique', 20, '2026-03-08', '2026-03-08', 60000, 'confirmee', '2026-02-22', NULL, 0),
    (8, 'Madame Razafy', 'zebu', 12, '2026-03-05', '2026-03-05', 54000, 'confirmee', '2026-02-24', NULL, 0),
    (9, 'Cabinet Ravo', 'classique', 15, '2026-03-02', '2026-03-02', 45000, 'confirmee', '2026-02-25', NULL, 0),
    (10, 'Lycée Ambohijatovo', 'classique', 10, '2026-03-16', '2026-03-16', 30000, 'annulee', '2026-02-18', '2026-03-01', 30000);
