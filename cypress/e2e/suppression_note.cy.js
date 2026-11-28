// E2E-06 : suppression d'une note et recalcul de la moyenne - EX-07
const { creerEtudiant, ouvrirPremiereFiche, ajouterNote } = require("../support/aide");

describe("E2E-06 Suppression d'une note", () => {
  beforeEach(() => {
    cy.task("resetDb");
  });

  it("recalcule la moyenne puis retire la moyenne quand il ne reste aucune note", () => {
    creerEtudiant("Awa Ngono", "IN2025");
    ouvrirPremiereFiche();
    ajouterNote("Algorithmique", "14", "2");
    ajouterNote("Bases de données", "15", "1");
    cy.get("[data-cy=moyenne]").should("have.text", "14,33");

    cy.get("[data-cy=btn-supprimer-note]").first().click();
    cy.get("[data-cy=message-succes]").should("contain", "Note supprimée.");
    cy.get("[data-cy=ligne-note]").should("have.length", 1);
    cy.get("[data-cy=moyenne]").should("have.text", "15,00");
    cy.get("[data-cy=mention]").should("have.text", "Bien");

    cy.get("[data-cy=btn-supprimer-note]").first().click();
    cy.get("[data-cy=aucune-note]").should("be.visible");
    cy.get("[data-cy=moyenne]").should("not.exist");
  });
});
