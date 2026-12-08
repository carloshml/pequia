/*!
* Start Bootstrap - Freelancer v6.0.6 (https://startbootstrap.com/theme/freelancer)
* Copyright 2013-2021 Start Bootstrap
* Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-freelancer/blob/master/LICENSE)
*/
(function () {
  'use strict';

  const mainNav = document.getElementById('mainNav');

  // Smooth scrolling para links internos
  document.querySelectorAll('a.js-scroll-trigger[href*="#"]:not([href="#"])').forEach(function (link) {
    link.addEventListener('click', function (event) {
      const mesmaPagina = location.pathname.replace(/^\//, '') === this.pathname.replace(/^\//, '') &&
        location.hostname === this.hostname;

      if (!mesmaPagina || this.hash === '') {
        return;
      }

      const destino = document.querySelector(this.hash);

      if (!destino) {
        return;
      }

      event.preventDefault();
      window.scrollTo({
        top: destino.getBoundingClientRect().top + window.scrollY - 72,
        behavior: 'smooth'
      });
    });
  });

  // Botão "voltar ao topo"
  const atualizarScrollTop = function () {
    document.querySelectorAll('.scroll-to-top').forEach(function (elemento) {
      elemento.style.display = window.scrollY > 100 ? 'block' : 'none';
    });
  };
  window.addEventListener('scroll', atualizarScrollTop, { passive: true });
  atualizarScrollTop();

  // Fecha o menu responsivo ao clicar em um link
  document.querySelectorAll('.js-scroll-trigger').forEach(function (link) {
    link.addEventListener('click', function () {
      document.querySelectorAll('.navbar-collapse.show').forEach(function (collapse) {
        if (window.bootstrap) {
          bootstrap.Collapse.getOrCreateInstance(collapse).hide();
        }
      });
    });
  });

  // Scrollspy do Bootstrap 5
  if (mainNav && window.bootstrap) {
    new bootstrap.ScrollSpy(document.body, {
      target: '#mainNav',
      rootMargin: '0px 0px -80px 0px'
    });
  }

  // Compacta a navbar ao rolar
  const compactarNavbar = function () {
    if (!mainNav) {
      return;
    }

    mainNav.classList.toggle('navbar-shrink', window.scrollY > 100);
  };
  window.addEventListener('scroll', compactarNavbar, { passive: true });
  compactarNavbar();

  // Floating labels (usado pelo formulário de contato do tema)
  document.body.addEventListener('input', function (event) {
    const grupo = event.target.closest('.floating-label-form-group');

    if (grupo) {
      grupo.classList.toggle('floating-label-form-group-with-value', !!event.target.value);
    }
  });

  document.body.addEventListener('focusin', function (event) {
    const grupo = event.target.closest('.floating-label-form-group');

    if (grupo) {
      grupo.classList.add('floating-label-form-group-with-focus');
    }
  });

  document.body.addEventListener('focusout', function (event) {
    const grupo = event.target.closest('.floating-label-form-group');

    if (grupo) {
      grupo.classList.remove('floating-label-form-group-with-focus');
    }
  });
})();
