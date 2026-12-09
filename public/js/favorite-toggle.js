class RequestError extends Error {}

/** A custom element that toggles a shop's favorite state without reloading. */
export class FavoriteToggle extends HTMLElement {
    /** @type {HTMLFormElement | null} */
    #form = null;

    /** @type {HTMLButtonElement | null} */
    #button = null;

    /** @type {HTMLElement | null} */
    #message = null;

    connectedCallback() {
        this.style.display = "contents";

        this.#form = this.querySelector("form[data-favorite-form]");
        if (this.#form === null) return;

        this.#button = this.#form.querySelector("button");
        if (this.#button === null) return;

        this.#message = this.querySelector(".favorite-message");
        if (this.#message === null) return;

        this.#form.addEventListener("submit", (event) => {
            event.preventDefault();
            this.#submit();
        });
    }

    /**
     * Sends the request and updates the form, or shows an error.
     * @returns {Promise<void>}
     */
    async #submit() {
        this.#button.disabled = true;

        try {
            await this.#sendRequest();
            const isFavorite = this.#toggle();

            this.#message.textContent = isFavorite
                ? "Crèmerie ajoutée aux favoris."
                : "Crèmerie retirée des favoris.";
        } catch (error) {
            this.#message.textContent =
                "L'opération a échoué. Veuillez réessayer.";
            console.error(error);
        }

        this.#button.disabled = false;
    }

    /**
     * Sends the favorite request to the server.
     * @returns {Promise<void>}
     * @throws {RequestError}
     */
    async #sendRequest() {
        let response;

        try {
            response = await fetch(this.#form.action, {
                method: "POST",
                body: new FormData(this.#form),
                headers: { Accept: "application/json" }
            });
        } catch {
            throw new RequestError("Impossible de communiquer avec le serveur.");
        }

        if (!response.ok) {
            throw new RequestError(`Erreur HTTP: ${response.status}`);
        }
    }

    /**
     * Toggles the form action and button label.
     * @returns {boolean} The new favorite state.
     */
    #toggle() {
        const url = new URL(this.#form.action);
        const wasFavorite = url.pathname.endsWith("/delete");

        if (wasFavorite) {
            this.#button.textContent = "Ajouter aux favoris";
            url.pathname = url.pathname.replace(/\/delete$/, "/store");
        } else {
            this.#button.textContent = "Retirer des favoris";
            url.pathname = url.pathname.replace(/\/store$/, "/delete");
        }

        this.#form.action = url.href;

        return !wasFavorite;
    }
}