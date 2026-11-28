// E2E-02 à E2E-05 : saisies refusées - EX-02, EX-05
const { creerEtudiant, ouvrirPremiereFiche, ajouterNote } = require("../support/aide");

describe("Saisies refusées", () => {
  beforeEach(() => {
    cy.task("resetDb");
  });

  it("E2E-02 refuse un matricule en doublon", () => {
    creerEtudiant("Awa Ngono", "IN2025");
    creerEtudiant("Autre Nom", "in2025");
    cy.get("[data-cy=message-erreur]").should("contain", "Ce matricule existe déjà.");
    cy.get("[data-cy=ligne-etudiant]").should("have.length", 1);
  });

  it("E2E-03 refuse un matricule mal formé et conserve la saisie", () => {
    creerEtudiant("Brice Tchoumi", "I2026");
    cy.get("[data-cy=message-erreur]").should(
      "contain",
      "Le matricule doit contenir 2 lettres suivies de 4 chiffres (ex. IN2025)."
    );
    cy.get("#nom").should("have.value", "Brice Tchoumi");
    cy.get("#matricule").should("have.value", "I2026");
    cy.get("[data-cy=aucun-etudiant]").should("be.visible");
  });

  it("E2E-04 refuse une note de 20,01", () => {
    creerEtudiant("Awa Ngono", "IN2025");
    ouvrirPremiereFiche();
    ajouterNote("Maths", "20,01", "1");
    cy.get("[data-cy=message-erreur]").should("contain", "La note doit être comprise entre 0 et 20.");
    cy.get("[data-cy=aucune-note]").should("be.visible");
  });

  it("E2E-05 refuse un coefficient de 0", () => {
    creerEtudiant("Awa Ngono", "IN2025");
    ouvrirPremiereFiche();
    ajouterNote("Maths", "10", "0");
    cy.get("[data-cy=message-erreur]").should(
      "contain",
      "Le coefficient doit être supérieur à 0 et inférieur ou égal à 10."
    );
    cy.get("[data-cy=aucune-note]").should("be.visible");
  });
});
