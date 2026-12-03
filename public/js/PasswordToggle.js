/** A custom element that adds a show/hide button after a password input. */
class PasswordToggle extends HTMLElement {
    static observedAttributes = ["show-label", "hide-label"];

    /** @type {string} */
    static #DEFAULT_SHOW_LABEL = "Afficher";

    /** @type {string} */
    static #DEFAULT_HIDE_LABEL = "Masquer";

    /** @type {string} */
    static #STYLESHEET_URL = "/public/css/password-toggle.css";

    /** @type {string} */
    #showLabel = PasswordToggle.#DEFAULT_SHOW_LABEL;

    /** @type {string} */
    #hideLabel = PasswordToggle.#DEFAULT_HIDE_LABEL;

    connectedCallback() {
        const input = this.querySelector("input");
        if (input === null) return;
        if (this.shadowRoot !== null) return;

        const stylesheet = document.createElement("link");
        stylesheet.rel = "stylesheet";
        stylesheet.href = PasswordToggle.#STYLESHEET_URL;

        const button = this.#createToggleButton(this.#showLabel);

        button.addEventListener("click", () => {
            if (input.type === "password") {
                input.type = "text";
                button.ariaLabel = this.#hideLabel;
                button.classList.add("visible");
            } else {
                input.type = "password";
                button.ariaLabel = this.#showLabel;
                button.classList.remove("visible");
            }
        });

        const shadowRoot = this.attachShadow({ mode: "open" });
        shadowRoot.append(stylesheet, document.createElement("slot"), button);
    }

    attributeChangedCallback(name, oldValue, newValue) {
        if (name === "show-label") {
            this.#showLabel = newValue ?? PasswordToggle.#DEFAULT_SHOW_LABEL;
        } else if (name === "hide-label") {
            this.#hideLabel = newValue ?? PasswordToggle.#DEFAULT_HIDE_LABEL;
        }
    }

    /**
     * Creates a show/hide button with the given accessible label.
     * @param {string} label
     * @returns {HTMLButtonElement}
     */
    #createToggleButton(label) {
        const button = document.createElement("button");
        button.type = "button";
        button.ariaLabel = label;
        return button;
    }
}

customElements.define("password-toggle", PasswordToggle);