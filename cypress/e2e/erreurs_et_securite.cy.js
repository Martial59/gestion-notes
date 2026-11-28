// E2E-07 : étudiant inexistant (EX-08) - E2E-08 : affichage sécurisé (ENF-01)
const { creerEtudiant, ouvrirPremiereFiche, ajouterNote } = require("../support/aide");

describe("Erreurs et sécurité", () => {
  beforeEach(() => {
    cy.task("resetDb");
  });

  it("E2E-07 affiche une page 404 pour un étudiant inexistant", () => {
    cy.visit("/etudiant.php?id=99999", { failOnStatusCode: false });
    cy.get("[data-cy=page-erreur]").should("contain", "Étudiant introuvable.");
  });

  it("E2E-07b affiche une page 404 pour un identifiant invalide", () => {
    cy.visit("/etudiant.php?id=abc", { failOnStatusCode: false });
    cy.get("[data-cy=page-erreur]").should("contain", "Étudiant introuvable.");
  });

  it("E2E-08 affiche le HTML saisi comme du simple texte (pas de faille XSS)", () => {
    creerEtudiant("Awa Ngono", "IN2025");
    ouvrirPremiereFiche();
    ajouterNote("<b>gras</b>", "10", "1");
    cy.get("[data-cy=liste-notes]").should("contain.text", "<b>gras</b>");
    cy.get("[data-cy=liste-notes] b").should("not.exist");
  });

  it("E2E-08b traite une tentative d'injection SQL comme du simple texte", () => {
    creerEtudiant("Awa Ngono", "IN2025");
    ouvrirPremiereFiche();
    ajouterNote("x');DROP TABLE notes;--", "10", "1");
    cy.get("[data-cy=liste-notes]").should("contain.text", "x');DROP TABLE notes;--");
    ajouterNote("Maths", "12", "1");
    cy.get("[data-cy=ligne-note]").should("have.length", 2);
  });
});
