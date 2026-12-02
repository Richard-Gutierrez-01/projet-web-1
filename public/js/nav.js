/**
 * Creates a "light/dark" button for light and dark mode with an icon (moon/sun).
 * @returns {HTMLButtonElement}
 */
function createThemeButton() {
  const button = document.createElement("button");
  button.classList.add("theme-mode");
  button.setAttribute("aria-label", "Changer le thème clair/sombre");

  const sunIcon = document.createElement("img");
  sunIcon.setAttribute("src", "/public/img/sun-icon.svg");
  sunIcon.setAttribute("alt", "");
  sunIcon.classList.add("icon-sun");

  const moonIcon = document.createElement("img");
  moonIcon.setAttribute("src", "/public/img/moon-icon.svg");
  moonIcon.setAttribute("alt", "");
  moonIcon.classList.add("icon-moon");

  button.append(sunIcon, moonIcon);
  return button;
}

/**
 * Reads the theme chosen manually by the user.
 * @returns {boolean | null} true for dark, false for light, null when no choice was saved
 */
function getSavedIsDark() {
  try {
    const savedIsDark = JSON.parse(localStorage.getItem("theme"));
    if (typeof savedIsDark !== "boolean") return null;
    return savedIsDark;
  } catch (error) {
    // Valeur absente, invalide ou stockage indisponible : on utilise le thème du système
    console.error(error);
    return null;
  }
}

/**
 * Saves the theme chosen manually by the user.
 * @param {boolean} isDark
 */
function saveIsDark(isDark) {
  try {
    localStorage.setItem("theme", JSON.stringify(isDark));
  } catch (error) {
    // Stockage indisponible : le thème ne sera pas retenu
    console.error(error);
  }
}

/** Entry point */
function main() {
  const body = document.body;

  // Sans choix enregistré, on suit le thème du système d'exploitation
  const isSystemDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
  const isDark = getSavedIsDark() ?? isSystemDark;
  body.classList.toggle("dark", isDark);

  const slots = document.querySelectorAll("header nav .theme-slot");
  for (const slot of slots) {
    const button = createThemeButton();

    button.addEventListener("click", () => {
      body.classList.toggle("dark");
      saveIsDark(body.classList.contains("dark"));
    });

    slot.append(button);
  }

  // Le menu mobile (popover) commence juste sous la barre de navigation, même si la page a défilé
  const mobileNav = document.querySelector("nav.mobile");
  const mobileMenu = document.querySelector("#mobile-menu");
  if (mobileNav === null || mobileMenu === null) return;

  mobileMenu.addEventListener("beforetoggle", (event) => {
    if (event.newState !== "open") return;
    const menuTop = Math.max(0, mobileNav.getBoundingClientRect().bottom);
    mobileMenu.style.setProperty("--menu-top", `${menuTop}px`);
  });
}

main();
