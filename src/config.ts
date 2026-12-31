// Angaben für Spiel, Impressum und Sichtbarkeit.
// Die Adresse, an die Ideen geschickt werden, steht NICHT hier (das Repo ist öffentlich),
// sondern auf dem Webspace in ideen-config.php. Siehe README.
export const site = {
  name: "Kehrenkönig",
  spiel: "https://mozilla0.github.io/game-ur-race/",
  code: "https://github.com/mozilla0/game-ur-race",
  // Erst mit SITE_PUBLIC=true nehmen Suchmaschinen die Seite auf.
  public: process.env.SITE_PUBLIC === "true",
  // Impressum: vor dem Veröffentlichen ausfüllen. Eckige Klammern gelten als «fehlt noch».
  betreiber: {
    name: "[Name]",
    strasse: "[Strasse Nr.]",
    ort: "[PLZ Ort]",
    email: "[E-Mail]",
  },
};

export const impressumFehlt = Object.values(site.betreiber).some((v) => v.startsWith("["));

if (site.public && impressumFehlt) {
  throw new Error("SITE_PUBLIC ist eingeschaltet, aber das Impressum in src/config.ts ist noch nicht ausgefüllt.");
}
