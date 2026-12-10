class QuantityStepper extends HTMLElement {
    connectedCallback() {
        const input = this.querySelector("input[type='number']");
        const buttons = this.querySelectorAll("button");
        if (input === null || buttons.length !== 2) return;

        const minusButton = buttons[0];
        const plusButton = buttons[1];

        minusButton.addEventListener("click", () => changeQuantity(input, -1));
        plusButton.addEventListener("click", () => changeQuantity(input, 1));
    }
}

/**
 * Keeps a number between a minimum and a maximum.
 * @param {number} value
 * @param {number} min
 * @param {number} max
 * @returns {number}
 */
function clamp(value, min, max) {
    if (value < min) return min;
    if (value > max) return max;
    return value;
}

/**
 * Adds a step (+1 or -1) to the input, without going past its min and max,
 * then announces the change like a typed value.
 * @param {HTMLInputElement} input
 * @param {number} step
 */
function changeQuantity(input, step) {
    // Une case vide ou invalide compte comme 0
    const value = Number(input.value) || 0;

    // Sans attribut min ou max, pas de limite de ce côté
    const min = input.min === "" ? -Infinity : Number(input.min);
    const max = input.max === "" ? Infinity : Number(input.max);

    input.value = clamp(value + step, min, max);

    // Même événement que quand on tape : le panier pourra recalculer les totaux (sprint 3)
    input.dispatchEvent(new Event("input", { bubbles: true }));
}

customElements.define("quantity-stepper", QuantityStepper);