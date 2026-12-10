/**
 * @typedef {Object} Address
 * @property {string} street
 * @property {string} city
 * @property {string} province
 */

/**
 * @typedef {Object} ShopImage
 * @property {string} url
 * @property {string} caption
 */

/**
 * @typedef {Object} Shop
 * @property {number} id
 * @property {string} name
 * @property {string} description
 * @property {Address} address
 * @property {number} average_rating
 * @property {string[]} categories
 * @property {ShopImage | null} image
 */

class RequestError extends Error {}

class LiveSearch extends HTMLElement {
    static observedAttributes = ["src", "base-url", "asset-url"];

    /** @type {string} */
    #src = "";

    /** @type {string} */
    #baseUrl = "";

    /** @type {string} */
    #assetUrl = "/public";

    /** @type {HTMLFormElement | null} */
    #searchForm = null;

    /** @type {HTMLSelectElement | null} */
    #selectSort = null;

    /** @type {HTMLDivElement | null} */
    #resultsElement = null;

    /** @type {HTMLDivElement | null} */
    #messagesElement = null;

    /** @type {HTMLTemplateElement | null} */
    #shopTemplate = null;

    constructor() {
        super();
    }

    connectedCallback() {
        this.#searchForm = this.querySelector("form");
        if (!this.#searchForm) return;

        this.#selectSort = this.querySelector('select[name="sort"]');
        if (!this.#selectSort) return;

        this.#resultsElement = this.querySelector("#shop-results");
        if (!this.#resultsElement) return;

        this.#shopTemplate = this.querySelector("template");
        if (!this.#shopTemplate) return;

        const proximity = this.#createProximityOption();
        this.#selectSort.append(proximity);
        const params = new URLSearchParams(window.location.search);
        const currentSort = params.get("sort");
        if (currentSort === "proximity") {
            this.#selectSort.value = "proximity";
        }

        this.#messagesElement = document.createElement("div");
        this.#searchForm.before(this.#messagesElement);
        this.#searchForm.addEventListener("submit", (event) => this.#handleSubmit(event));

        // Boutons précédent/suivant : on refait la recherche de l'URL affichée, sans pushState
        window.addEventListener("popstate", () => this.#handlePopState());
    }

    attributeChangedCallback(name, oldValue, newValue) {
        if (name === "src") {
            this.#src = newValue ?? "";
        } else if (name === "base-url") {
            this.#baseUrl = newValue ?? "";
        } else if (name === "asset-url") {
            this.#assetUrl = newValue ?? "/public";
        }
    }

    /**
     * Searches the shops without reloading the page, and updates the URL and the results.
     * @param {SubmitEvent} event
     * @returns {Promise<void>}
     */
    async #handleSubmit(event) {
        if (this.#src === "") return;
        event.preventDefault();
        this.#messagesElement.replaceChildren();
        const searchParams = new URLSearchParams(new FormData(this.#searchForm));

        if (this.#selectSort.value === "proximity") {
            try {
                const position = await this.#getCurrentPositionPromise();
                searchParams.set("latitude", position.coords.latitude);
                searchParams.set("longitude", position.coords.longitude);
            } catch (error) {
                const message = this.#getGeolocationErrorMessage(error);
                this.#messagesElement.replaceChildren(this.#createStatusMessage(message));
                this.#selectSort.value = "name";
                searchParams.set("sort", "name");
                console.error(error);
            }
        }

        window.history.pushState(null, "", this.#createUrl(`${this.#baseUrl}/`, searchParams));
        await this.#search(searchParams);
    }

    /**
     * Shows the results of the URL the browser went back or forward to,
     * and puts the form back in the same state.
     * @returns {Promise<void>}
     */
    async #handlePopState() {
        if (this.#src === "") return;

        const searchParams = new URLSearchParams(location.search);
        this.#fillForm(searchParams);
        this.#messagesElement.replaceChildren();
        await this.#search(searchParams);
    }

    /**
     * Fetches the shops matching the search parameters and displays them, or shows an error.
     * @param {URLSearchParams} searchParams
     * @returns {Promise<void>}
     */
    async #search(searchParams) {
        try {
            const shops = await this.#getShops(searchParams);
            this.#renderShops(shops, this.#resultsElement);
        } catch (error) {
            switch (true) {
                case error instanceof RequestError:
                    this.#resultsElement.replaceChildren(this.#createStatusMessage("Impossible de récupérer les crèmeries."));
                    console.error(error);
                    break;
                default:
                    throw error;
            }
        }
    }

    /**
     * Gives each control of the search form the value found in the search parameters.
     * @param {URLSearchParams} searchParams
     */
    #fillForm(searchParams) {
        for (const control of this.#searchForm.elements) {
            if (control.name === "") continue;

            if (control.type === "checkbox") {
                control.checked = searchParams.getAll(control.name).includes(control.value);
            } else if (control instanceof HTMLSelectElement) {
                const value = searchParams.get(control.name);
                if (value === null) {
                    control.selectedIndex = 0;
                } else {
                    control.value = value;
                }
            } else if (control instanceof HTMLInputElement) {
                control.value = searchParams.get(control.name) ?? "";
            }
        }
    }

    /**
     * Create an <option> element to sort based on proximity value.
     * @returns {HTMLOptionElement}
     */
    #createProximityOption() {
        const newOption = document.createElement("option");
        newOption.value = "proximity";
        newOption.textContent = "Proximité (plus près d'abord)";
        return newOption;
    }

    /**
     * Determines the user's current position.
     * @returns {Promise<GeolocationPosition>}
     * @throws {GeolocationPositionError}
     */
    #getCurrentPositionPromise() {
        return new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(
                (position) => resolve(position),
                (error) => reject(error),
            );
        });
    }

    /**
     * Returns the message explaining why the user's position could not be determined.
     * @param {GeolocationPositionError} error
     * @returns {string}
     */
    #getGeolocationErrorMessage(error) {
        switch (error.code) {
            case error.PERMISSION_DENIED:
                return "Permission de la géolocalisation refusée, impossible de trier par proximité.";
            case error.POSITION_UNAVAILABLE:
                return "Impossible de déterminer votre position, impossible de trier par proximité.";
            case error.TIMEOUT:
                return "La recherche de votre position a pris trop de temps, impossible de trier par proximité.";
            default:
                return "Une erreur inconnue est survenue, impossible de trier par proximité.";
        }
    }

    /**
     * Creates a URL with a pathname (ex: /api/shops), origin (ex http://localhost:3000) and searchParams.
     * @param {string} pathname
     * @param {URLSearchParams} searchParams
     * @returns {URL}
     */
    #createUrl(pathname, searchParams) {
        const url = new URL(pathname, location.origin);
        for (const [name, value] of searchParams) {
            url.searchParams.append(name, value);
        }
        return url;
    }

    /**
     * Fetches and deserializes the shops returned by the server.
     *
     * @param {URLSearchParams} searchParams
     * @returns {Promise<Shop[]>}
     * @throws {RequestError}
     */
    async #getShops(searchParams) {
        const url = this.#createUrl(this.#src, searchParams);

        let response;
        try {
            response = await fetch(url, {
                headers: { Accept: "application/json" },
            });
        } catch {
            throw new RequestError("Impossible de communiquer avec le serveur.");
        }

        if (!response.ok) {
            throw new RequestError(`Erreur HTTP: ${response.status}`);
        }

        let data;
        try {
            data = await response.json();
        } catch {
            throw new RequestError("Le serveur n'a pas retourné un JSON valide.");
        }

        if (typeof data !== "object" || data === null || !Array.isArray(data.shops)) {
            throw new RequestError("Le serveur n'a pas retourné une liste de crèmeries.");
        }

        return data.shops;
    }

    /**
     * Creates a paragraph with a class and a text.
     * @param {string} className
     * @param {string} text
     * @returns {HTMLParagraphElement}
     */
    #createParagraph(className, text) {
        const paragraph = document.createElement("p");
        paragraph.classList.add(className);
        paragraph.textContent = text;
        return paragraph;
    }

    /**
     * Creates a status message, with the same structure as the messages template.
     * @param {string} text
     * @returns {HTMLDivElement}
     */
    #createStatusMessage(text) {
        const container = document.createElement("div");
        container.classList.add("container");
        container.setAttribute("role", "status");
        container.append(this.#createParagraph("container__messages", text));
        return container;
    }

    /**
     * Replaces the displayed shops with the supplied ones, or with a message if there is none.
     * @param {Shop[]} shops
     * @param {HTMLElement} resultsElement
     */
    #renderShops(shops, resultsElement) {
        if (shops.length === 0) {
            const noResult = this.#createParagraph("none_creme", "Aucune crèmerie trouvée.");
            resultsElement.replaceChildren(noResult);
            return;
        }

        const count = this.#createParagraph("nombre_cremerie", `${shops.length} crèmerie(s)`);
        const list = document.createElement("ol");
        list.classList.add("liste_creme");
        list.append(...shops.map((shop) => this.#createShopCard(shop)));
        resultsElement.replaceChildren(count, list);
    }

    /**
     * Returns the SVG file name of a category (ex. "Crème glacée" -> "creme-glacee").
     * @param {string} name
     * @returns {string}
     */
    #getIconName(name) {
        return name
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .toLowerCase()
            .replaceAll(" ", "-");
    }

    // Le SVG est inséré avec <use> (et non <img>) pour que son fill="currentColor"
    // prenne la couleur du texte, en thème clair comme en thème sombre.
    /**
     * Creates a category icon <svg>.
     * @param {string} name
     * @returns {SVGSVGElement}
     */
    #createIcon(name) {
        const svgNamespace = "http://www.w3.org/2000/svg";
        const iconsUrl = new URL(`${this.#assetUrl}/img/`, location.origin);
        const iconUrl = new URL(`${this.#getIconName(name)}.svg`, iconsUrl);
        iconUrl.hash = "icone";

        const icon = document.createElementNS(svgNamespace, "svg");
        icon.classList.add("icone_creme");
        icon.setAttribute("aria-hidden", "true");

        const use = document.createElementNS(svgNamespace, "use");
        use.setAttribute("href", iconUrl.pathname + iconUrl.hash);

        icon.append(use);
        return icon;
    }

    /**
     * Creates a list item for a shop category, with its icon.
     * @param {string} name
     * @returns {HTMLLIElement}
     */
    #createCategoryItem(name) {
        const item = document.createElement("li");
        item.classList.add("type_creme");
        item.append(this.#createIcon(name), name);
        return item;
    }

    /**
     * Returns the URL of a shop's detail page.
     * @param {number} id
     * @returns {URL}
     */
    #getShopUrl(id) {
        const shopUrl = new URL(`${this.#baseUrl}/shops/show`, location.origin);
        shopUrl.searchParams.set("id", String(id));
        return shopUrl;
    }

    /**
     * Fills the figure of a shop, or removes it when the shop has no image.
     * @param {HTMLElement} figure
     * @param {ShopImage | null} image
     * @param {URL} shopUrl
     */
    #fillShopFigure(figure, image, shopUrl) {
        if (image === null) {
            figure.remove();
            return;
        }

        figure.querySelector("a").href = shopUrl;
        const img = figure.querySelector("img");
        img.src = image.url;
        img.alt = image.caption;
        figure.querySelector("figcaption").textContent = image.caption;
    }

    /**
     * Sets the text of an element, or removes it when there is no text to show.
     * @param {HTMLElement} element
     * @param {string} text
     */
    #setTextOrRemove(element, text) {
        if (text === "") {
            element.remove();
            return;
        }

        element.textContent = text;
    }

    /**
     * Creates the list item of a shop from the shop card template.
     * @param {Shop} shop
     * @returns {HTMLLIElement}
     */
    #createShopCard(shop) {
        const card = document.importNode(this.#shopTemplate.content, true);
        const item = card.querySelector("li");
        const shopUrl = this.#getShopUrl(shop.id);

        const title = item.querySelector("h2 a");
        title.href = shopUrl;
        title.textContent = shop.name;

        const { street, city, province } = shop.address;
        item.querySelector("address").append(`${street}, ${city}, ${province}`);

        this.#fillShopFigure(item.querySelector("figure"), shop.image, shopUrl);

        let rating;
        if (shop.average_rating > 0) {
            rating = `Note moyenne : ${shop.average_rating.toFixed(1)}/5`;
        } else {
            rating = "";
        }

        this.#setTextOrRemove(item.querySelector(".note"), rating);
        this.#setTextOrRemove(item.querySelector(".description"), shop.description);

        const categoryList = item.querySelector(".categories_creme");
        if (shop.categories.length === 0) {
            categoryList.remove();
        } else {
            categoryList.append(...shop.categories.map((name) => this.#createCategoryItem(name)));
        }

        return item;
    }
}

customElements.define("live-search", LiveSearch);