-- Cantine Tsara Sakafo : structure de la base (SQLite)
-- Tous les montants sont des entiers, en Ariary.
-- Toutes les dates sont au format texte AAAA-MM-JJ.

CREATE TABLE menus (
    code    TEXT PRIMARY KEY,
    libelle TEXT NOT NULL,
    prix    INTEGER NOT NULL            -- prix d'un couvert, en Ariary
);

CREATE TABLE reservations (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    client           TEXT    NOT NULL,
    menu             TEXT    NOT NULL REFERENCES menus(code),
    couverts         INTEGER NOT NULL,   -- nombre de couverts PAR JOUR
    date_debut       TEXT    NOT NULL,
    date_fin         TEXT    NOT NULL,
    montant          INTEGER NOT NULL,   -- montant à payer, en Ariary
    statut           TEXT    NOT NULL DEFAULT 'confirmee'
                     CHECK (statut IN ('confirmee', 'annulee')),
    date_reservation TEXT    NOT NULL,   -- date du jour au moment de la réservation
    date_annulation  TEXT,               -- vide tant que la réservation n'est pas annulée
    remboursement    INTEGER NOT NULL DEFAULT 0
);
