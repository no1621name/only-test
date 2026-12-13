const PHONE_TOTAL_DIGITS = 11;

class PhoneMask {
    constructor(input, strict = false) {
        this.input = input;
        this.strict = strict;

        if (input.value && (this.strict || PhoneMask.looksLikePhone(input.value))) {
            this.handle();
        }

        input.addEventListener('input', () => this.handle());
    }

    handle() {
        const { value } = this.input;

        if (!this.strict && !PhoneMask.looksLikePhone(value)) {
            return;
        }

        const formatted = PhoneMask.format(PhoneMask.digits(value));

        if (formatted !== value) {
            const caret = this.input.selectionStart;
            const shift = formatted.length - value.length;

            this.input.value = formatted;

            if (caret !== null) {
                this.input.setSelectionRange(Math.max(caret + shift, 0), Math.max(caret + shift, 0));
            }
        }

        if (this.input.getAttribute('type') !== 'tel') {
            this.input.setAttribute('type', 'tel');
        }
    }

    static looksLikePhone(raw) {
        return !raw.includes('@') && /^(\+7|8)[\d\s()\-]*$/.test(raw);
    }

    static digits(raw) {
        let digits = raw.replace(/\D/g, '');

        if (digits.startsWith('8')) {
            digits = `7${digits.slice(1)}`;
        } else if (!digits.startsWith('7') && digits.length > 0) {
            digits = `7${digits}`;
        }

        return digits.slice(0, PHONE_TOTAL_DIGITS);
    }

    static format(digits) {
        if (digits.length === 0) {
            return '';
        }

        let out = '+7';

        if (digits.length > 1) {
            out += ` (${digits.slice(1, 4)}`;
        }

        if (digits.length >= 5) {
            out += `) ${digits.slice(4, 7)}`;
        }

        if (digits.length >= 8) {
            out += `-${digits.slice(7, 9)}`;
        }

        if (digits.length >= 10) {
            out += `-${digits.slice(9, 11)}`;
        }

        return out;
    }
}

class PasswordStrength {
    constructor(input, labels) {
        this.input = input;
        this.labels = labels;
        this.fill = null;
        this.text = null;
        this.render();
        input.addEventListener('input', () => this.update());
        this.update();
    }

    render() {
        const meter = document.createElement('div');
        meter.className = 'strength';

        const bar = document.createElement('div');
        bar.className = 'strength__bar';

        this.fill = document.createElement('div');
        this.fill.className = 'strength__fill';

        this.text = document.createElement('p');
        this.text.className = 'strength__label';

        bar.append(this.fill);
        meter.append(bar, this.text);
        this.input.insertAdjacentElement('afterend', meter);
    }

    update() {
        const score = PasswordStrength.score(this.input.value);
        const widths = [33, 33, 66, 100];
        const colors = PasswordStrength.colors();
        const level = Math.max(score, 0);

        this.fill.style.width = score < 0 ? '0' : `${widths[level]}%`;
        this.fill.style.backgroundColor = score < 0 ? 'transparent' : colors[level];
        this.text.textContent = score < 0 ? '' : this.labels[level];
    }

    static colors() {
        const styles = getComputedStyle(document.documentElement);
        const weak = styles.getPropertyValue('--strength-weak').trim();
        const medium = styles.getPropertyValue('--strength-medium').trim();
        const strong = styles.getPropertyValue('--strength-strong').trim();

        return [weak, weak, medium, strong];
    }

    static score(value) {
        if (value.length === 0) {
            return -1;
        }

        let score = 0;

        if (value.length >= 8) {
            score += 1;
        }

        if (/[A-Za-zА-Яа-яЁё]/.test(value) && /\d/.test(value)) {
            score += 1;
        }

        if (value.length >= 12) {
            score += 1;
        }

        return Math.min(score, 3);
    }
}

class SmartCaptchaWidget {
    constructor(container) {
        this.container = container;
        this.submitButton = container.closest('form')?.querySelector('button[type="submit"]') ?? null;
    }

    init() {
        if (typeof window.smartCaptcha === 'undefined') {
            return false;
        }

        if (this.submitButton) {
            this.submitButton.disabled = true;
        }

        try {
            window.smartCaptcha.render(this.container, {
                sitekey: this.container.dataset.sitekey,
                theme: document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light',
                callback: () => this.setSubmitEnabled(true),
                'expired-callback': () => this.setSubmitEnabled(false),
            });
        } catch (error) {
            this.releaseFallback();

            return false;
        }

        return true;
    }

    setSubmitEnabled(enabled) {
        if (this.submitButton) {
            this.submitButton.disabled = !enabled;
        }
    }

    /** Widget never loaded: keep the form usable, the server rejects empty tokens anyway. */
    releaseFallback() {
        this.setSubmitEnabled(true);
    }
}

class FieldErrorClearer {
    constructor(input) {
        this.input = input;
        input.addEventListener('input', () => this.clear());
    }

    clear() {
        this.input.classList.remove('field__input--invalid');
        this.input.closest('.field')?.querySelectorAll('.field__error').forEach((error) => error.remove());
    }
}

class RetryCountdown {
    constructor(el) {
        this.el = el;
        this.template = el.dataset.countdownTemplate;
        this.remaining = parseInt(el.dataset.countdown, 10);

        if (!Number.isFinite(this.remaining) || this.remaining <= 0) {
            return;
        }

        this.render();
        this.timer = window.setInterval(() => this.step(), 1000);
    }

    step() {
        this.remaining -= 1;

        if (this.remaining <= 0) {
            window.clearInterval(this.timer);
            window.location.assign(window.location.pathname);

            return;
        }

        this.render();
    }

    render() {
        this.el.textContent = this.template.replace('%d', String(this.remaining));
    }
}

const labels = (form) => [
    form?.dataset.strengthWeak ?? '',
    form?.dataset.strengthWeak ?? '',
    form?.dataset.strengthMedium ?? '',
    form?.dataset.strengthStrong ?? '',
];

document.addEventListener('DOMContentLoaded', () => {
    const phone = document.querySelector('#phone');
    const identifier = document.querySelector('#identifier');

    if (phone) {
        new PhoneMask(phone, true);
    }

    if (identifier) {
        new PhoneMask(identifier);
    }

    const registerForm = document.querySelector('form[action="/registration"]');
    const profilePasswordForm = document.querySelector('form[action="/profile/password"]');
    const registerPassword = document.querySelector('#password');
    const newPassword = document.querySelector('#new_password');

    if (registerPassword && registerForm) {
        new PasswordStrength(registerPassword, labels(registerForm));
    }

    if (newPassword && profilePasswordForm) {
        new PasswordStrength(newPassword, labels(profilePasswordForm));
    }

    const captcha = document.querySelector('#captcha-container');

    if (captcha) {
        const widget = new SmartCaptchaWidget(captcha);

        if (!widget.init()) {
            window.addEventListener('load', () => {
                if (!widget.init()) {
                    widget.releaseFallback();
                }
            });
        }
    }

    document.querySelectorAll('[data-countdown]').forEach((el) => new RetryCountdown(el));
    document.querySelectorAll('.field__input').forEach((el) => new FieldErrorClearer(el));
});
