-- Schéma de l'application « Gestion des notes » (PostgreSQL 14 ou plus)
-- À exécuter dans une base VIDE (gestion_notes ou gestion_notes_test).

CREATE TABLE etudiants (
    id        INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    matricule VARCHAR(6)  NOT NULL,
    nom       VARCHAR(50) NOT NULL,
    cree_le   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_etudiants_matricule  UNIQUE (matricule),
    CONSTRAINT chk_etudiants_matricule CHECK (matricule ~ '^[A-Z]{2}[0-9]{4}$'),
    CONSTRAINT chk_etudiants_nom       CHECK (char_length(nom) >= 2)
);

CREATE TABLE notes (
    id          INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    etudiant_id INTEGER      NOT NULL,
    matiere     VARCHAR(50)  NOT NULL,
    valeur      NUMERIC(4,2) NOT NULL,
    coefficient NUMERIC(4,2) NOT NULL,
    cree_le     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notes_etudiant     FOREIGN KEY (etudiant_id)
                                     REFERENCES etudiants (id) ON DELETE CASCADE,
    CONSTRAINT chk_notes_matiere     CHECK (char_length(matiere) >= 2),
    CONSTRAINT chk_notes_valeur      CHECK (valeur >= 0 AND valeur <= 20),
    CONSTRAINT chk_notes_coefficient CHECK (coefficient > 0 AND coefficient <= 10)
);

CREATE INDEX idx_notes_etudiant ON notes (etudiant_id);
