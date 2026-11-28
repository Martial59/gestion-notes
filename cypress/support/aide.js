// Fonctions communes aux scénarios : elles évitent de répéter les mêmes clics partout.

/** Remplit un champ ; un texte vide laisse simplement le champ vide. */
function saisir(selecteur, texte) {
  cy.get(selecteur).clear();
  if (texte !== "") {
    cy.get(selecteur).type(texte);
  }
}

/** Ouvre l'accueil, remplit le formulaire d'ajout d'un étudiant et l'envoie. */
function creerEtudiant(nom, matricule) {
  cy.visit("/");
  saisir("#nom", nom);
  saisir("#matricule", matricule);
  cy.get("[data-cy=btn-ajouter-etudiant]").click();
}

/** Depuis l'accueil, ouvre la fiche du premier étudiant de la liste. */
function ouvrirPremiereFiche() {
  cy.get("[data-cy=lien-fiche]").first().click();
}

/** Sur une fiche, remplit le formulaire de note et l'envoie. */
function ajouterNote(matiere, valeur, coefficient) {
  saisir("#matiere", matiere);
  saisir("#valeur", valeur);
  saisir("#coefficient", coefficient);
  cy.get("[data-cy=btn-ajouter-note]").click();
}

module.exports = { creerEtudiant, ouvrirPremiereFiche, ajouterNote };
