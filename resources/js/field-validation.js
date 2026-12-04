// HTML constraints also work without JavaScript; the server validates every request.
const allowedNameCharacters = /^[\p{L}\p{M} '\u2019-]*$/u;
const invalidNameCharacters = /[^\p{L}\p{M} '\u2019-]/gu;

document.addEventListener('beforeinput', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || event.isComposing || !event.data) return;
    if (input.matches('[data-digits-only]') && /[^0-9]/.test(event.data)) event.preventDefault();
    if (input.matches('[data-person-name]') && !allowedNameCharacters.test(event.data)) event.preventDefault();
});

function sanitizeInput(input) {
    if (!(input instanceof HTMLInputElement)) return;
    if (!input.matches('[data-digits-only], [data-person-name]')) return;
    input.setCustomValidity('');

    // Covers paste, drag/drop, mobile keyboards and autofill as well as typing.
    const previous = input.value;
    const clean = (value) => input.matches('[data-digits-only]')
        ? value.replace(/[^0-9]/g, '') : value.replace(invalidNameCharacters, '');
    const next = clean(previous);
    if (next === previous) return;
    const cursor = input.selectionStart;
    input.value = next;
    if (cursor !== null) {
        const position = clean(previous.slice(0, cursor)).length;
        input.setSelectionRange(position, position);
    }
}

document.addEventListener('input', (event) => {
    if (!event.isComposing) sanitizeInput(event.target);
});
document.addEventListener('compositionend', (event) => sanitizeInput(event.target));
document.addEventListener('invalid', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) return;
    if (input.matches('[data-digits-only]')) {
        input.setCustomValidity('Escribe entre 7 y 20 números, sin letras, espacios ni símbolos.');
    } else if (input.matches('[data-person-name]')) {
        input.setCustomValidity(input.validity.valueMissing ? 'Escribe el nombre completo.' : 'El nombre solo puede contener letras, espacios, tildes, guiones y apóstrofes.');
    }
}, true);
