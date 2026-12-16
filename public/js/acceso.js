/*
 * Formularios de recuperar y restablecer contraseña.
 * Se envían con axios: primero se valida en el navegador y luego en el servidor.
 * Los errores de cada campo salen debajo del campo; los avisos generales, con toastr.
 */
(function () {
    toastr.options = { positionClass: 'toast-top-right', timeOut: 4500, closeButton: true, preventDuplicates: true };

    axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
    axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
    axios.defaults.headers.common['Accept'] = 'application/json';

    // Botón del ojo: data-ver-clave trae uno o varios id separados por coma
    document.querySelectorAll('[data-ver-clave]').forEach(function (b) {
        b.addEventListener('click', function () {
            var campos = b.dataset.verClave.split(',').map(function (id) { return document.getElementById(id.trim()); }).filter(Boolean);
            var mostrar = campos[0].type === 'password';
            campos.forEach(function (i) { i.type = mostrar ? 'text' : 'password'; });
            b.querySelector('i').className = mostrar ? 'fas fa-eye-slash' : 'fas fa-eye';
            b.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    function limpiarErrores(form) {
        form.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); });
        form.querySelectorAll('.sr-error').forEach(function (e) { e.remove(); });
    }

    // Marca un campo con su mensaje; si el campo está oculto, el mensaje va arriba del formulario
    function marcarError(form, campo, mensaje) {
        var input = form.querySelector('[name="' + campo + '"]');
        var div = document.createElement('div');
        div.textContent = mensaje;
        if (!input || input.type === 'hidden') {
            div.className = 'sr-error alert alert-danger';
            form.prepend(div);
            return;
        }
        div.className = 'sr-error invalid-feedback';
        input.classList.add('is-invalid');
        var grupo = input.closest('.input-group') || input;
        grupo.insertAdjacentElement('afterend', div);
    }

    function mensajeDeError(error) {
        var r = error.response;
        if (!r) return 'No se pudo conectar con el servidor. Revise su conexión e intente de nuevo.';
        if (r.status === 419) return 'La página venció. Recárguela e intente de nuevo.';
        if (r.status === 429) return 'Demasiados intentos. Espere un momento e intente de nuevo.';
        if (r.data && r.data.message && r.status < 500) return r.data.message;
        return 'Ocurrió un error en el servidor. Intente de nuevo.';
    }

    /**
     * validar(f) devuelve una lista de [campo, mensaje] con los errores del navegador.
     * alTerminar(respuesta, f) se llama cuando el servidor responde bien y no redirige.
     */
    window.formularioAcceso = function (selector, validar, alTerminar) {
        var form = document.querySelector(selector);
        var boton = form.querySelector('button[type=submit]');
        var textoBoton = boton.innerHTML;

        // Al corregir un campo se le quita la marca de error
        form.addEventListener('input', function (e) {
            if (!e.target.classList.contains('is-invalid')) return;
            e.target.classList.remove('is-invalid');
            var grupo = e.target.closest('.input-group') || e.target;
            var siguiente = grupo.nextElementSibling;
            if (siguiente && siguiente.classList.contains('sr-error')) siguiente.remove();
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            limpiarErrores(form);

            var errores = validar(form) || [];
            if (errores.length) {
                errores.forEach(function (x) { marcarError(form, x[0], x[1]); });
                var primero = form.querySelector('[name="' + errores[0][0] + '"]');
                if (primero && primero.type !== 'hidden') primero.focus();
                return;
            }

            boton.disabled = true;
            boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

            axios.post(form.action, new FormData(form))
                .then(function (r) {
                    if (r.data && r.data.redirigir) {
                        boton.innerHTML = '<i class="fas fa-check"></i> Listo';
                        window.location.href = r.data.redirigir;
                        return;
                    }
                    boton.disabled = false;
                    boton.innerHTML = textoBoton;
                    if (alTerminar) alTerminar(r.data, form);
                })
                .catch(function (error) {
                    boton.disabled = false;
                    boton.innerHTML = textoBoton;
                    var r = error.response;
                    if (r && r.status === 422 && r.data && r.data.errors) {
                        var campos = Object.keys(r.data.errors);
                        campos.forEach(function (c) { marcarError(form, c, r.data.errors[c][0]); });
                        var primero = form.querySelector('[name="' + campos[0] + '"]');
                        if (primero && primero.type !== 'hidden') primero.focus();
                        return;
                    }
                    toastr.error(mensajeDeError(error));
                });
        });
    };

    window.correoValido = function (v) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
    };
})();
