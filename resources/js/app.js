import './logout-confirmation';
import './vehicle-registration';
import './catalog-picker';
import './field-validation';

document.querySelectorAll('.listing-filter-toggle').forEach((button) => {
    button.addEventListener('click', () => {
        const expanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!expanded));
    });

    button.hidden = false;
});
