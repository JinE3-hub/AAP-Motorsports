import './bootstrap';
import './license-card';

// The "+63" sits in front of the box, so it holds only the 10 digits after it.
// A pasted 0917… or +63917… loses its prefix instead of being cut short.
window.phMobileDigits = (value) =>
    value.replace(/\D/g, '').replace(/^(63|0)(?=9\d{9})/, '').slice(0, 10);
