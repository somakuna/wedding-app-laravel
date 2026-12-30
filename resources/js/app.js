import Alpine from 'alpinejs';
import rsvpForm from './rsvp';

Alpine.data('rsvpForm', rsvpForm);
Alpine.start();

const revealed = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            }
        },
        { rootMargin: '0px 0px -8% 0px' },
    );
    revealed.forEach((element) => observer.observe(element));
} else {
    revealed.forEach((element) => element.classList.add('is-visible'));
}
