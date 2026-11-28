const { defineConfig } = require("cypress");
const { Client } = require("pg");

// Vide la base de TEST avant chaque scénario, pour que les tests soient indépendants.
async function resetDb() {
  const base = process.env.DB_NAME || "gestion_notes_test";
  if (base !== "gestion_notes_test") {
    throw new Error("Sécurité : la remise à zéro est autorisée seulement sur gestion_notes_test");
  }
  const client = new Client({
    host: process.env.DB_HOST || "127.0.0.1",
    port: Number(process.env.DB_PORT || 5432),
    database: base,
    user: process.env.DB_USER || "postgres",
    password: process.env.DB_PASS || "",
  });
  await client.connect();
  try {
    await client.query("TRUNCATE etudiants RESTART IDENTITY CASCADE");
  } finally {
    await client.end();
  }
  return null; // une tâche Cypress doit renvoyer une valeur (pas undefined)
}

module.exports = defineConfig({
  e2e: {
    baseUrl: "http://localhost:8000",
    supportFile: false,
    video: false,
    setupNodeEvents(on) {
      on("task", { resetDb });
    },
  },
});
