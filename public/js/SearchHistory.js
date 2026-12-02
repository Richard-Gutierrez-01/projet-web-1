/** A custom element that saves and suggests past search terms using a <datalist>. */
class SearchHistory extends HTMLElement {
    static observedAttributes = ["storage-key", "max-items"];

    /** @type {string} */
    static #DEFAULT_STORAGE_KEY = "search-history";

    /** @type {number} */
    static #DEFAULT_MAX_ITEMS = 5;

    /** @type {string} */
    #storageKey = SearchHistory.#DEFAULT_STORAGE_KEY;

    /** @type {number} */
    #maxItems = SearchHistory.#DEFAULT_MAX_ITEMS;

    connectedCallback() {
        this.style.display = "contents";

        const input = this.querySelector("input");
        if (input === null || input.form === null) return;
        if (this.querySelector("datalist") !== null) return;

        const history = this.#getHistory();
        const datalist = this.#createHistoryList(history, `${input.id || "search"}-history-list`);

        this.append(datalist);
        input.setAttribute("list", datalist.id);

        input.form.addEventListener("submit", () => {
            const term = input.value.trim();
            if (term === "") return;

            const currentHistory = this.#getHistory();
            const newHistory = this.#addTerm(currentHistory, term);
            this.#saveHistory(newHistory);
            this.#updateHistoryList(datalist, newHistory);
        });
    }

    attributeChangedCallback(name, oldValue, newValue) {
        if (name === "storage-key") {
            this.#storageKey = newValue || SearchHistory.#DEFAULT_STORAGE_KEY;
        } else if (name === "max-items") {
            const parsed = Number.parseInt(newValue, 10);
            this.#maxItems =
                Number.isNaN(parsed) || parsed < 1 ? SearchHistory.#DEFAULT_MAX_ITEMS : parsed;
        }
    }

    /**
     * Reads the search history from localStorage and returns it as an array of strings.
     * @returns {string[]}
     */
    #getHistory() {
        try {
            const stored = localStorage.getItem(this.#storageKey);
            if (stored === null) return [];

            const parsed = JSON.parse(stored);
            if (!Array.isArray(parsed)) return [];

            return parsed.filter((term) => typeof term === "string" && term.trim() !== "");
        } catch (error) {
            console.error("Impossible de lire l'historique de recherche :", error);
            return [];
        }
    }

    /**
     * Saves the search history to localStorage as a JSON array.
     * @param {string[]} history
     */
    #saveHistory(history) {
        try {
            localStorage.setItem(this.#storageKey, JSON.stringify(history));
        } catch (error) {
            console.error("Impossible d'enregistrer l'historique de recherche :", error);
        }
    }

    /**
     * Adds a search term to the history, avoiding case-insensitive duplicates and limiting its size.
     * @param {string[]} history
     * @param {string} term
     * @returns {string[]}
     */
    #addTerm(history, term) {
        const lowerTerm = term.toLowerCase();
        const noDuplicate = history.filter((entryTerm) => entryTerm.toLowerCase() !== lowerTerm);
        noDuplicate.unshift(term);
        return noDuplicate.slice(0, this.#maxItems);
    }

    /**
     * Creates a <datalist> populated with the given search history.
     * @param {string[]} history
     * @param {string} id
     * @returns {HTMLDataListElement}
     */
    #createHistoryList(history, id) {
        const datalist = document.createElement("datalist");
        datalist.id = id;
        this.#updateHistoryList(datalist, history);
        return datalist;
    }

    /**
     * Replaces the <option> elements inside a <datalist> with the given search history.
     * @param {HTMLDataListElement} datalist
     * @param {string[]} history
     */
    #updateHistoryList(datalist, history) {
        const options = history.map((term) => {
            const option = document.createElement("option");
            option.value = term;
            return option;
        });
        datalist.replaceChildren(...options);
    }
}

customElements.define("search-history", SearchHistory);