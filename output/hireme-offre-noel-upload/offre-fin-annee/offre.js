const form = document.querySelector('#order');
const choices = [...form.querySelectorAll('.choice input')];
const amount = form.elements.amount;
const paymentMethod = form.elements.paymentMethod;
const message = document.querySelector('#message');
const dial = document.querySelector('#dial');
const details = document.querySelector('#payment-details');
const whatsapp = 'https://wa.me/237654250688';
const hero = document.querySelector('.hero');
const checkout = document.querySelector('#commande');
const steps = [...form.querySelectorAll('[data-step]')];
const next = document.querySelector('#step-next');
const back = document.querySelector('#step-back');
const mobileMoney = document.querySelector('#mobile-money');
const paymentForm = document.querySelector('#payment-form');
let currentStep = -1;
const gsap = window.gsap;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
let stepMotion;

if (gsap) {
    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
        const intro = gsap.timeline({ defaults: { ease: 'power3.out', clearProps: 'transform,opacity' } });
        intro.from('.pitch > *', { y: 16, opacity: 0, stagger: 0.065, duration: 0.48 })
            .from('.scene', { transformPerspective: 950, rotationY: -9, scale: 0.95, opacity: 0, duration: 0.75 }, 0);
    });
}

function reveal(panel, focusTarget, direction) {
    panel.hidden = false;
    focusTarget.setAttribute('tabindex', '-1');
    focusTarget.focus({ preventScroll: true });
    window.scrollTo(0, 0);
    stepMotion?.revert();
    if (!gsap || reducedMotion.matches) return;
    stepMotion = gsap.fromTo(panel, { opacity: 0, x: direction * 24, scale: 0.985 }, {
        opacity: 1, x: 0, scale: 1, duration: 0.32, ease: 'power3.out', clearProps: 'transform,opacity'
    });
}

reducedMotion.addEventListener('change', () => stepMotion?.revert());

function showStep(index) {
    const direction = index < currentStep ? -1 : 1;
    currentStep = index;
    hero.hidden = index >= 0;
    checkout.hidden = index < 0;
    message.hidden = true;
    if (index < 0) {
        reveal(hero, hero.querySelector('h1'), direction);
        return;
    }
    steps.forEach((step, position) => { step.hidden = position !== index; });
    document.querySelector('#step-count').textContent = 'Étape ' + (index + 1) + ' sur ' + steps.length;
    document.querySelector('#step-progress').value = index + 1;
    next.textContent = index === steps.length - 1 ? 'Envoyer ma commande' : 'Continuer →';
    next.hidden = index === steps.length - 1 && paymentForm.hidden;
    if (index === steps.length - 1) updateSummary();
    reveal(steps[index], steps[index].querySelector('legend'), direction);
}

document.querySelectorAll('a[href="#commande"]').forEach(link => link.addEventListener('click', event => {
    if (form.hidden) return;
    event.preventDefault();
    showStep(0);
}));
back.addEventListener('click', () => showStep(currentStep - 1));
const selected = () => choices.filter(choice => choice.checked);
const selectedLabels = () => selected().map(choice => choice.closest('label').querySelector('strong'));
const formatPrice = () => Number(amount.value).toLocaleString('fr-FR') + ' FCFA';
const whatsappUrl = text => whatsapp + '?text=' + encodeURIComponent(text);
const isEnglish = () => document.documentElement.lang === 'en';
const quickSupport = document.querySelector('#quick-whatsapp');
const materials = document.querySelector('#send-materials');
let orderReference;

function updateSummary() {
    const summary = document.querySelector('#checkout-summary');
    summary.replaceChildren();
    selectedLabels().forEach((label, index) => {
        if (index) summary.append(' · ');
        const item = document.createElement('span');
        item.textContent = window.HireMeLanguage?.originalText(label) || label.textContent;
        summary.append(item);
    });
    summary.append(' — ' + formatPrice());
}

function updateWhatsAppLinks() {
    quickSupport.href = whatsappUrl(isEnglish()
        ? 'Hello HireMe! I have a question about the Christmas offer.'
        : "Bonjour HireMe ! J’ai une question sur l’offre de Noël.");
    if (orderReference) {
        materials.href = whatsappUrl(isEnglish()
            ? 'Hello HireMe! Here are the documents for my Christmas order ' + orderReference + '.'
            : 'Bonjour HireMe ! Voici les éléments pour ma commande de fin d’année ' + orderReference + '.');
    }
}

new MutationObserver(updateWhatsAppLinks).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
if (location.hash === '#commande') showStep(0);

function showError(text) {
    message.textContent = text;
    message.hidden = false;
}

function validateSelection() {
    if (selected().length < 1 || selected().length > 2) {
        showError('Choisissez un ou deux documents.');
        choices[0].focus();
        return false;
    }
    return currentStep === 0 || amount.reportValidity();
}

function updateChoices() {
    const count = selected().length;
    choices.forEach(choice => { choice.disabled = count === 2 && !choice.checked; });
    document.querySelector('#choice-help').textContent = count + ' sur 2 sélectionnés.';
    message.hidden = true;
}

function updatePayment() {
    const isMtn = paymentMethod.value === 'MTN';
    const recipient = isMtn ? '654 250 688' : '659 197 506';
    const valid = amount.value !== '' && amount.validity.valid;
    const total = valid ? formatPrice() : 'le montant choisi';
    details.textContent = 'Envoyez ' + total + ' au ' + recipient + ', puis conservez la capture et la référence de transaction.';
    dial.hidden = !valid;
    if (valid) {
        const price = Number(amount.value);
        const code = isMtn ? '*126*14*654250688*' + price + '#' : '#150*1*1*659197506*' + price + '#';
        dial.href = 'tel:' + code.replaceAll('#', '%23');
    }
}

choices.forEach(choice => choice.addEventListener('change', () => {
    updateChoices();
    if (choice.checked && gsap && !reducedMotion.matches) {
        gsap.fromTo(choice.closest('label'), { scale: 0.98 }, {
            scale: 1, duration: 0.35, ease: 'back.out(2)', overwrite: true, clearProps: 'transform'
        });
    }
}));
amount.addEventListener('input', updatePayment);
paymentMethod.addEventListener('change', updatePayment);
updateChoices();
updatePayment();

mobileMoney.addEventListener('click', () => {
    const opening = paymentForm.hidden;
    paymentForm.hidden = !opening;
    next.hidden = !opening;
    mobileMoney.setAttribute('aria-expanded', String(opening));
    message.hidden = true;
    if (opening && gsap && !reducedMotion.matches) {
        gsap.fromTo(paymentForm, { opacity: 0, y: 8 }, {
            opacity: 1, y: 0, duration: 0.24, overwrite: true, clearProps: 'transform,opacity'
        });
    }
});

document.querySelector('#whatsapp').addEventListener('click', () => {
    if (!validateSelection()) return;
    const products = selectedLabels().map(label => label.textContent);
    const text = isEnglish()
        ? 'Hello HireMe! For the Christmas offer, I’d like to order: ' + products.join(' and ')
            + '. My total offer is ' + Number(amount.value) + ' FCFA. How can I pay and send you my existing documents?'
        : 'Bonjour HireMe ! Pour l’offre de fin d’année, je souhaite commander : ' + products.join(' et ')
            + '. Mon prix total proposé est de ' + Number(amount.value) + ' FCFA. Comment puis-je régler et vous transmettre les éléments dont je dispose ?';
    window.open(whatsappUrl(text), '_blank', 'noopener,noreferrer');
});

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!validateSelection()) return;
    if (currentStep < steps.length - 1) {
        showStep(currentStep + 1);
        return;
    }
    if (paymentForm.hidden) return;
    if (!form.reportValidity()) return;
    if (form.elements.proofFile.files[0]?.size > 5 * 1024 * 1024) {
        showError('La capture ne doit pas dépasser 5 Mo.');
        return;
    }
    const button = event.submitter;
    const data = new FormData(form);
    data.set('amount', String(Number(amount.value)));
    data.set('pack_id', 'fin-annee');
    data.set('holiday_products', selected().map(choice => choice.value).join(','));
    button.disabled = true;
    back.disabled = true;
    button.textContent = 'Envoi en cours…';
    message.hidden = true;
    try {
        const response = await fetch('../save-order.php', { method: 'POST', body: data });
        const result = await response.json();
        if (!response.ok || !result.success) {
            showError(result.message || 'Impossible d’envoyer la commande.');
            return;
        }
        orderReference = result.order_ref;
        document.querySelector('#reference').textContent = 'Votre référence : ' + orderReference;
        updateWhatsAppLinks();
        const confirmation = document.querySelector('#confirmation');
        form.hidden = true;
        reveal(confirmation, confirmation, 1);
    } catch {
        showError('Impossible de confirmer l’envoi. Contactez HireMe sur WhatsApp avec votre référence de transaction.');
    } finally {
        button.disabled = false;
        back.disabled = false;
        button.textContent = 'Envoyer ma commande';
    }
});
