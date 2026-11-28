-- Installation complète pour psql : crée les DEUX bases (application et tests) avec leurs tables.
-- Commande : psql -U postgres -f database/installation.sql
-- (Avec pgAdmin : voir le README, créer les bases puis exécuter schema.sql dans chacune.)

CREATE DATABASE gestion_notes ENCODING 'UTF8' TEMPLATE template0;
\connect gestion_notes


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

CREATE DATABASE gestion_notes_test ENCODING 'UTF8' TEMPLATE template0;
\connect gestion_notes_test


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
