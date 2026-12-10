/** A custom element that lets the user add and remove unsaved product rows dynamically. */
class ProductForm extends HTMLElement {
  static observedAttributes = ["min-items"];

  /** @type {number} */
  static #DEFAULT_MIN_ITEMS = 0;

  /** @type {number} */
  #minItems = ProductForm.#DEFAULT_MIN_ITEMS;

  /** @type {boolean} */
  #initialized = false;

  /** @type {HTMLElement | null} */
  #list = null;

  /** @type {HTMLButtonElement | null} */
  #addButton = null;

  connectedCallback() {
    this.style.display = "contents";

    if (this.#initialized) return;

    this.#list = this.querySelector(".product-fieldset__list");
    this.#addButton = this.querySelector(".product-fieldset__add");

    if (this.#list === null || this.#addButton === null) return;

    this.#initialized = true;

    this.#addButton.addEventListener("click", (event) => {
      event.preventDefault();
      this.#addItem();
    });

    this.#list.addEventListener("click", (event) => {
      const target = /** @type {HTMLElement} */ (event.target);
      const removeButton = target.closest("[data-remove-new]");
      if (removeButton === null) return;

      event.preventDefault();
      this.#removeItem(removeButton);
    });
  }

  attributeChangedCallback(name, oldValue, newValue) {
    if (name === "min-items") {
      const parsed = Number.parseInt(newValue, 10);
      if (Number.isNaN(parsed) || parsed < 0) {
        this.#minItems = ProductForm.#DEFAULT_MIN_ITEMS;
      } else {
        this.#minItems = parsed;
      }
    }
  }

  /**
   * Appends a new empty product block to the list and focuses its name input.
   */
  #addItem() {
    const emptyMessage = this.#list.querySelector(".product-item__empty");
    if (emptyMessage !== null) {
      emptyMessage.remove();
    }

    const nextIndex = this.#list.querySelectorAll(".product-item").length;
    const item = this.#createItemElement(nextIndex);

    this.#list.append(item);
    this.#reindexItems();

    const nameInput = item.querySelector('input[type="text"]');
    if (nameInput !== null) {
      nameInput.focus();
    }
  }

  /**
   * Removes the product block associated with the clicked remove button, respecting min-items.
   * @param {Element} removeButton
   */
  #removeItem(removeButton) {
    const items = Array.from(this.#list.querySelectorAll(".product-item"));
    if (items.length <= this.#minItems) return;

    const item = removeButton.closest(".product-item");
    if (item === null) return;

    const removedIndex = items.indexOf(item);
    item.remove();
    this.#reindexItems();

    const remainingItems = this.#list.querySelectorAll(".product-item");
    let nextFocusTarget = this.#addButton;

    if (remainingItems[removedIndex] !== undefined) {
      nextFocusTarget = remainingItems[removedIndex].querySelector("input");
    } else if (remainingItems[removedIndex - 1] !== undefined) {
      nextFocusTarget = remainingItems[removedIndex - 1].querySelector("input");
    }

    if (nextFocusTarget !== null) {
      nextFocusTarget.focus({ preventScroll: true });
    }
  }

  /**
   * Updates titles, labels, ids and input names so indices stay sequential after add or remove.
   */
  #reindexItems() {
    const items = this.#list.querySelectorAll(".product-item");

    items.forEach((item, index) => {
      const title = item.querySelector(".product-item__title");
      if (title !== null) {
        if (index === 0) {
          title.textContent = `Produit ${index + 1} *`;
        } else {
          title.textContent = `Produit ${index + 1}`;
        }
      }

      const hiddenId = item.querySelector('input[type="hidden"]');
      if (hiddenId !== null) {
        hiddenId.name = `products[${index}][id]`;
      }

      this.#updateRowAttributes(item, "product-name-", `products[${index}][name]`, index);
      this.#updateRowAttributes(item, "product-price-", `products[${index}][price]`, index);
    });
  }

  /**
   * Updates the label's `for` attribute and the input's `id` and `name` inside a product row.
   * @param {Element} item
   * @param {string} idPrefix
   * @param {string} inputName
   * @param {number} index
   */
  #updateRowAttributes(item, idPrefix, inputName, index) {
    const label = item.querySelector(`label[for^="${idPrefix}"]`);
    const input = item.querySelector(`input[id^="${idPrefix}"]`);

    if (label !== null) {
      label.setAttribute("for", `${idPrefix}${index}`);
    }

    if (input !== null) {
      input.id = `${idPrefix}${index}`;
      input.name = inputName;
    }
  }

  /**
   * Builds a complete `.product-item` container with name, price and remove button.
   * @param {number} index
   * @returns {HTMLDivElement}
   */
  #createItemElement(index) {
    const wrapper = document.createElement("div");
    wrapper.className = "product-item";

    const title = document.createElement("p");
    title.className = "product-item__title";
    title.textContent = `Produit ${index + 1}`;

    const removeButton = document.createElement("button");
    removeButton.type = "button";
    removeButton.className = "btn-image_delete product-item__delete";
    removeButton.dataset.removeNew = "";
    removeButton.textContent = "Supprimer";

    wrapper.append(
      title,
      this.#createNameRow(index),
      this.#createPriceRow(index),
      removeButton
    );
    return wrapper;
  }

  /**
   * Builds the name input row (.product-item__row) for a product.
   * @param {number} index
   * @returns {HTMLDivElement}
   */
  #createNameRow(index) {
    const row = document.createElement("div");
    row.className = "product-item__row";

    const id = `product-name-${index}`;

    const label = document.createElement("label");
    label.className = "product-item__label";
    label.setAttribute("for", id);
    label.textContent = "Nom du produit";

    const input = document.createElement("input");
    input.type = "text";
    input.id = id;
    input.name = `products[${index}][name]`;
    input.maxLength = 120;

    row.append(label, input);
    return row;
  }

  /**
   * Builds the price input row (.product-item__row) for a product.
   * @param {number} index
   * @returns {HTMLDivElement}
   */
  #createPriceRow(index) {
    const row = document.createElement("div");
    row.className = "product-item__row";

    const id = `product-price-${index}`;

    const label = document.createElement("label");
    label.className = "product-item__label";
    label.setAttribute("for", id);
    label.textContent = "Prix";

    const input = document.createElement("input");
    input.type = "number";
    input.id = id;
    input.name = `products[${index}][price]`;
    input.min = "0";
    input.max = "999999.99";
    input.step = "0.01";

    row.append(label, input);
    return row;
  }
}

if (!customElements.get("product-form")) {
  customElements.define("product-form", ProductForm);
}