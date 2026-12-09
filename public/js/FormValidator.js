class FormValidator extends HTMLElement {
    /** @type {HTMLFormElement | null} */
    #form = null;

    connectedCallback() {
        this.#form = this.querySelector("form");
        if (this.#form === null) return;

        
        this.#form.noValidate = true;

        const fields = this.#form.querySelectorAll("input:not([type='hidden']), textarea, select");

        for (const field of fields) {
            // Quand l'utilisateur quitte un champ : on le valide
            field.addEventListener("blur", () => this.#validateField(field));

            // Une fois qu'une erreur est affichée : on la met à jour pendant la saisie
            field.addEventListener("input", () => {
                if (field.classList.contains("is-invalid")) {
                    this.#validateField(field);
                }

                // Si un champ de confirmation dépend de celui-ci, on le revalide aussi
                this.#revalidateConfirmation(field);
            });
        }

        // À la soumission : on valide tous les champs et on bloque l'envoi si un champ est invalide
        this.#form.addEventListener("submit", (event) => {
            let firstInvalid = null;

            for (const field of fields) {
                const isValid = this.#validateField(field);
                if (!isValid && firstInvalid === null) {
                    firstInvalid = field;
                }
            }

            if (firstInvalid !== null) {
                event.preventDefault();
                firstInvalid.focus(); // Place le curseur dans le premier champ en erreur
            }
        });
    }

    /**
     * Validates one field and shows or hides its error message.
     * @param {HTMLInputElement} field
     * @returns {boolean} true if the field is valid
     */
    #validateField(field) {
        this.#checkConfirmation(field);

        const message = getErrorMessage(field);
        renderError(field, message);

        return message === "";
    }

    /**
     * For a confirmation field (data-confirm="password"), checks that its value matches the other field.
     * @param {HTMLInputElement} field
     */
    #checkConfirmation(field) {
        const otherName = field.dataset.confirm;
        if (otherName === undefined) return;

        const other = this.#form.elements[otherName];

        if (field.value === other.value) {
            field.setCustomValidity("");
        } else {
            field.setCustomValidity("Le mot de passe ne correspond pas.");
        }
    }

    /**
     * Revalidates the confirmation field that depends on the modified field (e.g. editing "password" revalidates the field with data-confirm="password").
     * @param {HTMLInputElement} field
     */
    #revalidateConfirmation(field) {
        const confirmField = this.#form.querySelector(`[data-confirm="${field.name}"]`);

        if (confirmField === null || confirmField.value === "") return;

        this.#validateField(confirmField);
    }
}

/**
 * Returns the error message of a field, or "" if it is valid.
 * @param {HTMLInputElement} field
 * @returns {string}
 */
function getErrorMessage(field) {
    const validity = field.validity;

    if (validity.valueMissing) return "Ce champ est obligatoire.";
    if (validity.typeMismatch) {
        return field.type === "email"
            ? "Entrez une adresse courriel valide."
            : "Le format n'est pas valide.";
    }
    if (validity.tooShort) return `Entrez au moins ${field.minLength} caractères.`;
    if (validity.tooLong) return `Entrez au plus ${field.maxLength} caractères.`;
    if (validity.patternMismatch) return field.dataset.patternMessage ?? "Le format n'est pas valide.";
    if (validity.customError) return field.validationMessage;

    return "";
}

/**
 * Creates the paragraph that holds an error message.
 * @param {string} id
 * @returns {HTMLParagraphElement}
 */
function createErrorElement(id) {
    const p = document.createElement("p");
    p.id = id;
    p.className = "form-error";
    return p;
}

/**
 * Shows the error message right after the field, or clears it. Reuses the PHP error paragraph if it exists (same id).
 * @param {HTMLInputElement} field
 * @param {string} message
 */
function renderError(field, message) {
    const errorId = `${field.id}-error`;
    let errorEl = document.getElementById(errorId);

    if (message === "") {
        field.classList.remove("is-invalid");
        if (errorEl !== null) errorEl.textContent = "";
        return;
    }

    if (errorEl === null) {
        errorEl = createErrorElement(errorId);
        // Juste après le champ, ou après son <password-toggle> pour un mot de passe
        const anchor = field.closest("password-toggle") ?? field;
        anchor.after(errorEl);
    }

    errorEl.textContent = message;
    field.classList.add("is-invalid");
}

customElements.define("form-validator", FormValidator);