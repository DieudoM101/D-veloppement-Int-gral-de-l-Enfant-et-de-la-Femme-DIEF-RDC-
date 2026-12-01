/* ==========================================================
   DIEF-RDC — dief.js (v2.0)
   Interactions : menu, carrousel, lightbox, animations,
   formulaires de contact et de don.
   Aucune dépendance externe.
   ========================================================== */

(function () {
  'use strict';

  /* ----------------------------------------------------------
     Utilitaires
     ---------------------------------------------------------- */

  // Affiche un message dans un élément (classes : success / error)
  function showMessage(el, text, type) {
    if (!el) return;
    el.textContent = text || '';
    el.className = 'message' + (type ? ' ' + type : '');
  }

  // Préférence de l'utilisateur : réduire les animations
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ----------------------------------------------------------
     1. Menu burger (mobile)
     ---------------------------------------------------------- */
  function initMenu() {
    const burger = document.getElementById('burger-menu');
    const navLinks = document.getElementById('nav-links');
    if (!burger || !navLinks) return;

    const setOpen = (open) => {
      burger.classList.toggle('open', open);
      navLinks.classList.toggle('active', open);
      burger.setAttribute('aria-expanded', String(open));
    };

    const isOpen = () => navLinks.classList.contains('active');

    // Clic souris
    burger.addEventListener('click', () => setOpen(!isOpen()));

    // Clavier : Entrée et Espace
    burger.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        setOpen(!isOpen());
      }
    });

    // Fermer le menu après un clic sur un lien
    navLinks.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => setOpen(false));
    });

    // Fermer avec Échap
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen()) setOpen(false);
    });

    // Fermer en cliquant en dehors du header
    document.addEventListener('click', (e) => {
      if (isOpen() && !e.target.closest('header')) setOpen(false);
    });

    // Réinitialiser si l'écran repasse en grand format
    window.matchMedia('(min-width: 961px)').addEventListener('change', (e) => {
      if (e.matches) setOpen(false);
    });
  }

  /* ----------------------------------------------------------
     2. Barre de progression au défilement
     ---------------------------------------------------------- */
  function initScrollProgress() {
    const lines = document.querySelectorAll('.scroll-line');
    if (!lines.length) return;

    let ticking = false;

    const update = () => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      const percent = max > 0 ? (window.scrollY / max) * 100 : 0;
      lines.forEach((line) => {
        line.style.width = percent + '%';
      });
      ticking = false;
    };

    window.addEventListener(
      'scroll',
      () => {
        if (!ticking) {
          window.requestAnimationFrame(update);
          ticking = true;
        }
      },
      { passive: true }
    );

    update();
  }

  /* ----------------------------------------------------------
     3. Apparition des blocs au défilement (IntersectionObserver)
     ---------------------------------------------------------- */
  function initReveal() {
    const elements = document.querySelectorAll('.section-animate, .gallery-item, .cta-section');
    if (!elements.length) return;

    // Navigateur ancien : on affiche directement
    if (!('IntersectionObserver' in window) || prefersReducedMotion) {
      elements.forEach((el) => el.classList.add('visible'));
      return;
    }

    const observer = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            obs.unobserve(entry.target);
          }
        });
      },
      { rootMargin: '0px 0px -60px 0px', threshold: 0.08 }
    );

    elements.forEach((el) => observer.observe(el));
  }

  /* ----------------------------------------------------------
     4. Carrousel de la page d'accueil
     ---------------------------------------------------------- */
  function initCarousel() {
    const carousel = document.querySelector('.carousel');
    const items = document.querySelectorAll('.carousel-item');
    const prevBtn = document.querySelector('.carousel-nav .prev');
    const nextBtn = document.querySelector('.carousel-nav .next');
    const hero = document.querySelector('.hero');

    if (!carousel || items.length < 2) return;

    let index = 0;
    let timer = null;

    const show = (i) => {
      index = (i + items.length) % items.length;
      carousel.style.transform = `translateX(-${index * 100}%)`;
      items.forEach((item, k) => item.classList.toggle('active', k === index));
    };

    const stop = () => {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    };

    const start = () => {
      if (prefersReducedMotion) return;
      stop();
      timer = setInterval(() => show(index + 1), 5000);
    };

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        show(index - 1);
        start();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        show(index + 1);
        start();
      });
    }

    // Pause lorsque la souris survole le carrousel
    if (hero) {
      hero.addEventListener('mouseenter', stop);
      hero.addEventListener('mouseleave', start);
    }

    show(0);
    start();
  }

  /* ----------------------------------------------------------
     5. Lightbox (agrandissement des images)
     ---------------------------------------------------------- */
  function initLightbox() {
    // Une seule lightbox par page, même si le HTML en contient plusieurs
    const overlays = document.querySelectorAll('#lightbox-overlay');
    overlays.forEach((o, i) => {
      if (i > 0) o.remove();
    });

    const overlay = document.getElementById('lightbox-overlay');
    const img = document.getElementById('lightbox-img');
    if (!overlay || !img) return;

    const open = (src, alt) => {
      img.src = src;
      img.alt = alt || '';
      overlay.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    };

    const close = () => {
      overlay.style.display = 'none';
      img.removeAttribute('src');
      img.alt = '';
      document.body.style.overflow = '';
    };

    overlay.addEventListener('click', close);

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && overlay.style.display === 'flex') close();
    });

    document
      .querySelectorAll('.blog-post img, .gallery-item img, img.enlargeable')
      .forEach((el) => {
        el.classList.add('enlargeable');
        el.addEventListener('click', () => open(el.currentSrc || el.src, el.alt));
      });
  }

  /* ----------------------------------------------------------
     6. Formulaire de contact (submit_contact.php)
     ---------------------------------------------------------- */
  function initContactForm() {
    const form = document.getElementById('contactForm');
    if (!form) return;

    const msg = document.getElementById('formMessage');
    const btn = form.querySelector('button[type="submit"]');
    const originalLabel = btn.textContent;
    const endpoint = form.getAttribute('action') || 'submit_contact.php';

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      // Validation native du navigateur (champs "required", format email)
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      showMessage(msg, '');
      btn.disabled = true;
      btn.textContent = 'Envoi en cours...';

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          body: new URLSearchParams(new FormData(form)),
        });
        const result = await res.json();

        showMessage(msg, result.message, result.success ? 'success' : 'error');
        if (result.success) form.reset();
      } catch (err) {
        showMessage(msg, 'Erreur réseau. Veuillez réessayer.', 'error');
      } finally {
        btn.disabled = false;
        btn.textContent = originalLabel;
      }
    });
  }

  /* ----------------------------------------------------------
     7. Formulaire de don (submit_donation.php)
     ---------------------------------------------------------- */
  function initDonationForm() {
    const form = document.getElementById('donationForm');
    if (!form) return;

    const msg = document.getElementById('donationMessage');
    const btn = form.querySelector('button[type="submit"]');
    const originalLabel = btn.textContent;
    const amountBtns = form.querySelectorAll('.amount-btn');
    const customInput = document.getElementById('customAmount');
    const endpoint = 'submit_donation.php';

    // Boutons de montant rapide
    amountBtns.forEach((b) => {
      b.addEventListener('click', () => {
        amountBtns.forEach((x) => x.classList.remove('active'));
        b.classList.add('active');
        if (customInput) customInput.value = b.dataset.amount;
      });
    });

    // Saisie libre : on désactive la sélection rapide
    if (customInput) {
      customInput.addEventListener('focus', () => {
        amountBtns.forEach((x) => x.classList.remove('active'));
      });
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      const data = Object.fromEntries(new FormData(form));

      if (!(Number(data.customAmount) > 0)) {
        showMessage(msg, 'Veuillez choisir ou saisir un montant.', 'error');
        return;
      }

      showMessage(msg, '');
      btn.disabled = true;
      btn.textContent = 'Envoi en cours...';

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });
        const result = await res.json();

        showMessage(msg, result.message, result.success ? 'success' : 'error');
        if (result.success) {
          form.reset();
          amountBtns.forEach((x) => x.classList.remove('active'));
        }
      } catch (err) {
        showMessage(msg, 'Erreur réseau. Veuillez réessayer.', 'error');
      } finally {
        btn.disabled = false;
        btn.textContent = originalLabel;
      }
    });
  }

  /* ----------------------------------------------------------
     8. Année du copyright dans le pied de page
     ---------------------------------------------------------- */
  function initYear() {
    const year = new Date().getFullYear();
    document.querySelectorAll('.footer-bottom').forEach((el) => {
      el.innerHTML = el.innerHTML.replace(/&copy;\s*\d{4}/, '&copy; ' + year);
    });
  }
  /* ----------------------------------------------------------
     10. Inscription à la newsletter (submit_newsletter.php)
     ---------------------------------------------------------- */
  function initNewsletterForm() {
    const form = document.getElementById('newsletterForm');
    if (!form) return;

    const msg = document.getElementById('newsletterMessage');
    const btn = form.querySelector('button[type="submit"]');
    const originalLabel = btn.textContent;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      showMessage(msg, '');
      btn.disabled = true;
      btn.textContent = 'Inscription en cours...';

      try {
        const res = await fetch(form.getAttribute('action'), {
          method: 'POST',
          body: new URLSearchParams(new FormData(form)),
        });
        const result = await res.json();

        showMessage(msg, result.message, result.success ? 'success' : 'error');
        if (result.success) form.reset();
      } catch (err) {
        showMessage(msg, 'Erreur réseau. Veuillez réessayer.', 'error');
      } finally {
        btn.disabled = false;
        btn.textContent = originalLabel;
      }
    });
  }
    /* ----------------------------------------------------------
     12. Pause automatique des vidéos quand elles quittent l'écran
     ---------------------------------------------------------- */
  function initVideoPause() {
    const videos = document.querySelectorAll('video');
    if (!videos.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          const video = entry.target;
          // Dès que la vidéo n'est plus visible, on la met en pause
          if (!entry.isIntersecting && !video.paused) {
            video.pause();
          }
        });
      },
      { threshold: 0 }
    );

    videos.forEach((video) => observer.observe(video));
  }
  /* ----------------------------------------------------------
     Démarrage
     ---------------------------------------------------------- */
  document.addEventListener('DOMContentLoaded', () => {
    initMenu();
    initScrollProgress();
    initReveal();
    initCarousel();
    initLightbox();
    initContactForm();
    initDonationForm();
    initYear();
    initDonationForm();
    initYear();
    initNewsletterForm();   // <- nouvelle ligne
    initYear();
    initVideoPause();   // <- nouvelle ligne
    initYear();
  });
})();