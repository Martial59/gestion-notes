// E2E-01 : scénario nominal (acceptation) - EX-01, EX-04, EX-06
const { creerEtudiant, ouvrirPremiereFiche, ajouterNote } = require("../support/aide");

describe("E2E-01 Scénario nominal", () => {
  beforeEach(() => {
    cy.task("resetDb");
  });

  it("crée un étudiant, ajoute deux notes et affiche 14,33 / Bien", () => {
    creerEtudiant("Awa Ngono", "in2025");
    cy.get("[data-cy=message-succes]").should("contain", "Étudiant ajouté.");
    cy.get("[data-cy=ligne-etudiant]").should("have.length", 1).and("contain", "IN2025");

    ouvrirPremiereFiche();
    cy.get("[data-cy=nom-etudiant]").should("have.text", "Awa Ngono");
    cy.get("[data-cy=aucune-note]").should("be.visible");

    ajouterNote("Algorithmique", "14", "2");
    cy.get("[data-cy=message-succes]").should("contain", "Note ajoutée.");
    ajouterNote("Bases de données", "15", "1");

    cy.get("[data-cy=ligne-note]").should("have.length", 2);
    cy.get("[data-cy=moyenne]").should("have.text", "14,33");
    cy.get("[data-cy=mention]").should("have.text", "Bien");
  });
});
