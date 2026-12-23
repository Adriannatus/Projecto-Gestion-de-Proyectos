/*
 * fechas.js - GPE
 * ------------------------------------------------------------------
 * Enlaza automaticamente los campos de fecha de inicio y de fin para
 * que la fecha final no pueda ser anterior a la fecha inicial.
 *
 * El navegador bloquea las fechas anteriores usando el atributo "min"
 * del input type="date"; este script lo actualiza en vivo.
 *
 * Pares soportados (por atributo name):
 *   - Proyecto: fechai (inicio) -> fechat (fin)
 *   - Tarea:    ifecha (inicio) -> tfecha (fin)
 *
 * Se trabaja por formulario, por lo que soporta varias tareas en la
 * misma pagina (cada <form> mantiene sus propios pares de fechas).
 */
(function () {
  'use strict';

  var PARES = [
    { inicio: 'fechai', fin: 'fechat' },
    { inicio: 'ifecha', fin: 'tfecha' }
  ];

  function enlazar(inicio, fin) {
    if (!inicio || !fin) {
      return;
    }

    function sincronizar() {
      if (inicio.value) {
        // La fecha final no puede ser anterior a la inicial.
        fin.min = inicio.value;

        // Si la fecha final ya estaba puesta y quedo invalida, se ajusta.
        if (fin.value && fin.value < inicio.value) {
          fin.value = inicio.value;
        }
      } else {
        fin.removeAttribute('min');
      }
    }

    inicio.addEventListener('change', sincronizar);
    inicio.addEventListener('input', sincronizar);
    sincronizar();
  }

  function inicializar(raiz) {
    var ambito = raiz || document;
    var i;
    var j;

    for (i = 0; i < PARES.length; i++) {
      var par = PARES[i];
      var inicios = ambito.querySelectorAll('input[type="date"][name="' + par.inicio + '"]');

      for (j = 0; j < inicios.length; j++) {
        // Se busca la fecha final dentro del mismo formulario.
        var inicio = inicios[j];
        var alcance = inicio.form || ambito;
        var fin = alcance.querySelector('input[type="date"][name="' + par.fin + '"]');
        enlazar(inicio, fin);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      inicializar(document);
    });
  } else {
    inicializar(document);
  }
})();
