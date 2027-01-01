document.addEventListener('DOMContentLoaded', () => {
    // Función compartida del semáforo de densidad (crear y editar)
    const evaluarSemaforo = (inputCap, inputDim, infoEl) => {
        const capacidad = parseFloat(inputCap.value);
        const dimensiones = parseFloat(inputDim.value);

        if (isNaN(capacidad) || isNaN(dimensiones) || capacidad <= 0 || dimensiones <= 0) {
            infoEl.textContent = 'Rango óptimo: 45–60 aves/m² (mínimo operativo: 10 aves/m²; máximo: 60 aves/m²).';
            infoEl.className = 'ayuda-densidad';
            return 'vacio';
        }

        const densidad = capacidad / dimensiones;
        const maxAves = Math.floor(dimensiones * 60);
        const minOp = Math.ceil(dimensiones * 10);

        if (densidad > 60) {
            infoEl.textContent = `Bloqueado por hacinamiento: ${densidad.toFixed(1)} aves/m². Máximo permitido para ${dimensiones} m²: ${maxAves} aves.`;
            infoEl.className = 'ayuda-densidad densidad-error';
            return 'error';
        }

        if (densidad < 10) {
            infoEl.textContent = `Densidad demasiado baja (${densidad.toFixed(1)} aves/m²). Mínimo operativo: 10 aves/m² (al menos ${minOp} aves para ${dimensiones} m²).`;
            infoEl.className = 'ayuda-densidad densidad-error';
            return 'error';
        }

        if (densidad < 45) {
            const areaIdeal = Math.max(0.2, capacidad / 50);
            const sobrante = Math.max(0, (1 - (areaIdeal / dimensiones)) * 100);
            infoEl.textContent = `Densidad baja (${densidad.toFixed(1)} aves/m²). Permitido, pero queda ~${sobrante.toFixed(1)}% libre: se recomienda encortinar ~${areaIdeal.toFixed(1)} m².`;
            infoEl.className = 'ayuda-densidad densidad-warn';
            return 'warn';
        }

        infoEl.textContent = `Densidad óptima: ${densidad.toFixed(1)} aves/m² (dentro de 45–60 aves/m²).`;
        infoEl.className = 'ayuda-densidad densidad-ok';
        return 'ok';
    };

    // 1. Formulario de registro
    const formNuevo = document.getElementById('formNuevoGalpon');
    const inCap = document.getElementById('capacidad_espacio_aves');
    const inDim = document.getElementById('dimensiones_m2');
    const infoNuevo = document.getElementById('infoDensidad');

    if (inCap && inDim && infoNuevo) {
        inCap.addEventListener('input', () => evaluarSemaforo(inCap, inDim, infoNuevo));
        inDim.addEventListener('input', () => evaluarSemaforo(inCap, inDim, infoNuevo));
    }

    if (formNuevo) {
        formNuevo.addEventListener('submit', (e) => {
            const estado = evaluarSemaforo(inCap, inDim, infoNuevo);
            if (estado === 'error') {
                e.preventDefault();
                alert('No se puede guardar: la densidad está fuera del rango operativo permitido (10 a 60 aves/m²).');
            }
        });
    }

    // 2. Pestañas de filtro tipo Kanban (Pendientes / Listos / Todos)
    const botonesTab = document.querySelectorAll('.tab-btn');
    const tarjetas = document.querySelectorAll('.galpon-card');
    const msgVacio = document.getElementById('mensajeVacioFiltro');

    const aplicarFiltro = (filtro) => {
        let visibles = 0;
        tarjetas.forEach((card) => {
            const estado = card.dataset.estado;
            const mostrar = (filtro === 'todos' || estado === filtro);
            card.classList.toggle('oculto', !mostrar);
            if (mostrar) visibles++;
        });
        if (msgVacio) {
            msgVacio.classList.toggle('oculto', visibles > 0);
        }
    };

    botonesTab.forEach((btn) => {
        btn.addEventListener('click', () => {
            botonesTab.forEach((b) => b.classList.remove('activo'));
            btn.classList.add('activo');
            aplicarFiltro(btn.dataset.filtro);
        });
    });

    if (tarjetas.length > 0) {
        aplicarFiltro('pendiente');
    }

    // 3. Orden secuencial obligatorio (1 -> 2 -> 3) + selector interactivo de unidades (ml/L, g/kg)
    tarjetas.forEach((card) => {
        const esCertificado = card.dataset.estado === 'listo';
        const contador = card.querySelector('.contador-tareas');
        const bloque1 = card.querySelector('.tarea-bloque[data-paso="1"]');
        const bloque2 = card.querySelector('.tarea-bloque[data-paso="2"]');
        const bloque3 = card.querySelector('.tarea-bloque[data-paso="3"]');

        const actualizarContador = () => {
            const marcados = card.querySelectorAll('input[type="checkbox"]:checked').length;
            if (contador) contador.textContent = marcados;
        };

        const setBloqueBloqueado = (bloque, bloquear) => {
            if (!bloque) return;
            bloque.classList.toggle('tarea-bloqueada', bloquear);
            const aviso = bloque.querySelector('.aviso-paso-bloqueado');
            if (aviso) aviso.classList.toggle('oculto', !bloquear);
            bloque.querySelectorAll('input, select').forEach((el) => {
                el.disabled = bloquear;
            });
            if (bloquear) {
                const chk = bloque.querySelector('input[type="checkbox"]');
                if (chk) chk.checked = false;
            }
        };

        const esBloqueValido = (bloque) => {
            if (!bloque || bloque.classList.contains('tarea-bloqueada')) return false;
            const campos = bloque.querySelectorAll('.subcampos input, .subcampos select');
            return Array.from(campos).every((el) => {
                if (el.value.trim() === '') return false;
                if (el.type === 'number' && !el.checkValidity()) return false;
                return true;
            });
        };

        // --- Lógica de dosis y unidades en Tarea 3 ---
        const selProd   = bloque3 ? bloque3.querySelector('.select-vectores-producto') : null;
        const inDosis   = bloque3 ? bloque3.querySelector('.input-vectores-dosis') : null;
        const selUnidad = bloque3 ? bloque3.querySelector('.select-unidad-dosis') : null;
        const inArea    = bloque3 ? bloque3.querySelector('.input-vectores-area') : null;
        const ayuda     = bloque3 ? bloque3.querySelector('.ayuda-dosis') : null;

        let unidadPrevia = selUnidad ? selUnidad.value : 'L';
        let usuarioEligioUnidad = false;

        const poblarUnidades = (opciones, seleccion) => {
            if (!selUnidad) return;
            const actuales = Array.from(selUnidad.options).map((o) => o.value).join(',');
            const nuevas = opciones.join(',');
            if (actuales !== nuevas) {
                selUnidad.innerHTML = '';
                opciones.forEach((u) => {
                    const opt = document.createElement('option');
                    opt.value = u;
                    opt.textContent = u;
                    selUnidad.appendChild(opt);
                });
            }
            if (opciones.includes(seleccion)) {
                selUnidad.value = seleccion;
            } else {
                selUnidad.value = opciones[0];
            }
            unidadPrevia = selUnidad.value;
        };

        const actualizarGuiaDosis = (permitirAutoUnidad = false) => {
            if (!selProd || !inDosis || !selUnidad || !inArea || !ayuda) return;

            const prod = selProd.value;
            const area = parseFloat(inArea.value);
            const dosisVal = parseFloat(inDosis.value);

            // Caso 1: Sólido (Rodenticida -> g / kg)
            if (prod === 'Rodenticida anticoagulante') {
                const puntos = (!isNaN(area) && area > 0) ? Math.max(1, Math.ceil(area / 15)) : 1;
                const minG = puntos * 20;
                const maxG = puntos * 50;
                const sugG = puntos * 30;
                const autoU = (sugG >= 1000) ? 'kg' : 'g';
                const uElegida = (permitirAutoUnidad && !usuarioEligioUnidad) ? autoU : (['g', 'kg'].includes(selUnidad.value) ? selUnidad.value : autoU);
                poblarUnidades(['g', 'kg'], uElegida);

                if (selUnidad.value === 'kg') {
                    const minKg = parseFloat((minG / 1000).toFixed(3));
                    const maxKg = parseFloat((maxG / 1000).toFixed(3));
                    const sugKg = parseFloat((sugG / 1000).toFixed(2));
                    inDosis.step = '0.01';
                    inDosis.min = String(minKg);
                    inDosis.max = String(maxKg);
                    inDosis.placeholder = `~${sugKg}`;
                    ayuda.textContent = `Sugerido: ~${sugKg} kg (${puntos} punto${puntos > 1 ? 's' : ''} de cebado) · Rango: ${minKg}–${maxKg} kg.`;
                    const fuera = !isNaN(dosisVal) && (dosisVal < minKg - 0.001 || dosisVal > maxKg + 0.001);
                    ayuda.className = fuera ? 'ayuda-campo ayuda-dosis ayuda-error' : 'ayuda-campo ayuda-dosis';
                } else {
                    inDosis.step = '1';
                    inDosis.min = String(minG);
                    inDosis.max = String(maxG);
                    inDosis.placeholder = `~${sugG}`;
                    ayuda.textContent = `Sugerido: ~${sugG} g (${puntos} punto${puntos > 1 ? 's' : ''} de cebado) · Rango: ${minG}–${maxG} g.`;
                    const fuera = !isNaN(dosisVal) && (dosisVal < minG || dosisVal > maxG);
                    ayuda.className = fuera ? 'ayuda-campo ayuda-dosis ayuda-error' : 'ayuda-campo ayuda-dosis';
                }
                return;
            }

            // Caso 2: Otro producto (libre)
            if (prod === 'Otro (ver observación)') {
                const uElegida = ['ml', 'L', 'g', 'kg'].includes(selUnidad.value) ? selUnidad.value : 'L';
                poblarUnidades(['ml', 'L', 'g', 'kg'], uElegida);
                inDosis.step = (uElegida === 'ml' || uElegida === 'g') ? '1' : '0.01';
                inDosis.min = '0.01';
                inDosis.removeAttribute('max');
                inDosis.placeholder = 'Dosis';
                ayuda.textContent = 'Especifica la marca y dosis aplicada en el campo de observación.';
                ayuda.className = 'ayuda-campo ayuda-dosis';
                return;
            }

            // Caso 3: Sin producto seleccionado o área inválida
            if (prod === '' || isNaN(area) || area <= 0) {
                const autoU = (!isNaN(area) && area > 0 && area * 0.3 < 1) ? 'ml' : 'L';
                poblarUnidades(['ml', 'L'], permitirAutoUnidad ? autoU : selUnidad.value);
                inDosis.min = '0.01';
                inDosis.removeAttribute('max');
                inDosis.placeholder = 'Dosis';
                ayuda.textContent = 'Selecciona un producto para ver la dosis recomendada según el área.';
                ayuda.className = 'ayuda-campo ayuda-dosis';
                return;
            }

            // Caso 4: Líquidos (0.2–0.5 L/m² o 200–500 ml/m²)
            const autoU = (area * 0.3 < 1) ? 'ml' : 'L';
            const uElegida = (permitirAutoUnidad && !usuarioEligioUnidad) ? autoU : (['ml', 'L'].includes(selUnidad.value) ? selUnidad.value : autoU);
            poblarUnidades(['ml', 'L'], uElegida);

            if (selUnidad.value === 'ml') {
                const minMl = Math.round(area * 200);
                const maxMl = Math.round(area * 500);
                const sugMl = Math.round(area * 300);
                inDosis.step = '1';
                inDosis.min = String(minMl);
                inDosis.max = String(maxMl);
                inDosis.placeholder = `~${sugMl}`;
                ayuda.textContent = `Sugerido para ${area} m²: ~${sugMl} ml · Rango permitido: ${minMl}–${maxMl} ml (200–500 ml/m²).`;
                const fuera = !isNaN(dosisVal) && (dosisVal < minMl || dosisVal > maxMl);
                ayuda.className = fuera ? 'ayuda-campo ayuda-dosis ayuda-error' : 'ayuda-campo ayuda-dosis';
            } else {
                const minL = parseFloat((area * 0.2).toFixed(2));
                const maxL = parseFloat((area * 0.5).toFixed(2));
                const sugL = parseFloat((area * 0.3).toFixed(2));
                inDosis.step = '0.01';
                inDosis.min = String(minL);
                inDosis.max = String(maxL);
                inDosis.placeholder = `~${sugL}`;
                ayuda.textContent = `Sugerido para ${area} m²: ~${sugL} L · Rango permitido: ${minL}–${maxL} L (0.2–0.5 L/m²).`;
                const fuera = !isNaN(dosisVal) && (dosisVal < minL - 0.001 || dosisVal > maxL + 0.001);
                ayuda.className = fuera ? 'ayuda-campo ayuda-dosis ayuda-error' : 'ayuda-campo ayuda-dosis';
            }
        };

        // Inicializar guía de dosis (si no tiene valor guardado, elige la mejor unidad automáticamente)
        if (bloque3) {
            actualizarGuiaDosis(inDosis && inDosis.value.trim() === '');
        }

        if (esCertificado) return;

        // --- Cascada de pasos 1 -> 2 -> 3 ---
        const chk1 = bloque1 ? bloque1.querySelector('input[type="checkbox"]') : null;
        const chk2 = bloque2 ? bloque2.querySelector('input[type="checkbox"]') : null;
        const chk3 = bloque3 ? bloque3.querySelector('input[type="checkbox"]') : null;

        const sincronizarDesdePaso = (pasoOrigen) => {
            if (pasoOrigen <= 1 && bloque1 && chk1) {
                chk1.checked = esBloqueValido(bloque1);
            }

            const p1Ok = chk1 ? chk1.checked : false;
            setBloqueBloqueado(bloque2, !p1Ok);

            if (p1Ok && bloque2 && chk2) {
                if (pasoOrigen <= 2) {
                    chk2.checked = esBloqueValido(bloque2);
                }
            }

            const p2Ok = p1Ok && (chk2 ? chk2.checked : false);
            setBloqueBloqueado(bloque3, !p2Ok);

            if (p2Ok && bloque3 && chk3) {
                actualizarGuiaDosis(false);
                if (pasoOrigen <= 3) {
                    chk3.checked = esBloqueValido(bloque3);
                }
            }

            actualizarContador();
        };

        // Eventos en campos de Paso 1 y Paso 2
        [
            { bloque: bloque1, paso: 1 },
            { bloque: bloque2, paso: 2 },
        ].forEach(({ bloque, paso }) => {
            if (!bloque) return;
            bloque.querySelectorAll('.subcampos input, .subcampos select').forEach((campo) => {
                campo.addEventListener('input', () => sincronizarDesdePaso(paso));
                campo.addEventListener('change', () => sincronizarDesdePaso(paso));
            });
        });

        // Eventos en Paso 3 (producto, unidad, área, dosis)
        if (selProd) {
            selProd.addEventListener('change', () => {
                usuarioEligioUnidad = false;
                actualizarGuiaDosis(true);
                sincronizarDesdePaso(3);
            });
        }

        if (selUnidad) {
            selUnidad.addEventListener('change', () => {
                usuarioEligioUnidad = true;
                const nuevaU = selUnidad.value;
                const valActual = parseFloat(inDosis.value);

                // Convertir valor automáticamente si el usuario ya escribió un número
                if (!isNaN(valActual) && valActual > 0) {
                    if (unidadPrevia === 'L' && nuevaU === 'ml') {
                        inDosis.value = String(Math.round(valActual * 1000));
                    } else if (unidadPrevia === 'ml' && nuevaU === 'L') {
                        inDosis.value = String(parseFloat((valActual / 1000).toFixed(3)));
                    } else if (unidadPrevia === 'kg' && nuevaU === 'g') {
                        inDosis.value = String(Math.round(valActual * 1000));
                    } else if (unidadPrevia === 'g' && nuevaU === 'kg') {
                        inDosis.value = String(parseFloat((valActual / 1000).toFixed(3)));
                    }
                }
                unidadPrevia = nuevaU;
                actualizarGuiaDosis(false);
                sincronizarDesdePaso(3);
            });
        }

        if (inArea) {
            inArea.addEventListener('input', () => {
                actualizarGuiaDosis(inDosis.value.trim() === '');
                sincronizarDesdePaso(3);
            });
        }

        if (inDosis) {
            inDosis.addEventListener('input', () => {
                actualizarGuiaDosis(false);
                sincronizarDesdePaso(3);
            });
        }

        // Control manual de checkboxes (impide marcar incompletos y bloquea siguientes si se desmarca)
        [
            { chk: chk1, bloque: bloque1, paso: 1 },
            { chk: chk2, bloque: bloque2, paso: 2 },
            { chk: chk3, bloque: bloque3, paso: 3 },
        ].forEach(({ chk, bloque, paso }) => {
            if (!chk || !bloque) return;
            chk.addEventListener('change', () => {
                if (chk.checked && !esBloqueValido(bloque)) {
                    chk.checked = false;
                    alert('Completa todos los campos obligatorios dentro del rango técnico permitido antes de marcar esta tarea.');
                    actualizarContador();
                    return;
                }
                if (paso === 1 && !chk.checked) {
                    setBloqueBloqueado(bloque2, true);
                    setBloqueBloqueado(bloque3, true);
                } else if (paso === 1 && chk.checked) {
                    setBloqueBloqueado(bloque2, false);
                    if (chk2) chk2.checked = esBloqueValido(bloque2);
                    const p2Ok = chk2 ? chk2.checked : false;
                    setBloqueBloqueado(bloque3, !p2Ok);
                    if (p2Ok) {
                        actualizarGuiaDosis(false);
                        if (chk3) chk3.checked = esBloqueValido(bloque3);
                    }
                } else if (paso === 2 && !chk.checked) {
                    setBloqueBloqueado(bloque3, true);
                } else if (paso === 2 && chk.checked) {
                    setBloqueBloqueado(bloque3, false);
                    actualizarGuiaDosis(false);
                    if (chk3) chk3.checked = esBloqueValido(bloque3);
                }
                actualizarContador();
            });
        });
    });

    // 4. Modal de edición de galpón
    const modal = document.getElementById('modalEditar');
    const btnCerrar = document.getElementById('btnCerrarModal');
    const formEdit = document.getElementById('formEditarGalpon');
    const editId = document.getElementById('edit_id_galpon');
    const editCod = document.getElementById('edit_codigo');
    const editCap = document.getElementById('edit_capacidad');
    const editDim = document.getElementById('edit_dimensiones');
    const infoEdit = document.getElementById('infoDensidadEdit');

    document.querySelectorAll('.btn-editar').forEach((btn) => {
        btn.addEventListener('click', () => {
            editId.value = btn.dataset.id;
            editCod.value = btn.dataset.codigo;
            editCap.value = btn.dataset.capacidad;
            editDim.value = btn.dataset.dimensiones;
            evaluarSemaforo(editCap, editDim, infoEdit);
            modal.classList.remove('oculto');
        });
    });

    if (editCap && editDim && infoEdit) {
        editCap.addEventListener('input', () => evaluarSemaforo(editCap, editDim, infoEdit));
        editDim.addEventListener('input', () => evaluarSemaforo(editCap, editDim, infoEdit));
    }

    if (formEdit) {
        formEdit.addEventListener('submit', (e) => {
            const estado = evaluarSemaforo(editCap, editDim, infoEdit);
            if (estado === 'error') {
                e.preventDefault();
                alert('No se puede guardar: la densidad está fuera del rango operativo permitido (10 a 60 aves/m²).');
            }
        });
    }

    if (btnCerrar && modal) {
        btnCerrar.addEventListener('click', () => modal.classList.add('oculto'));
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.add('oculto');
        });
    }

    // 5. Barra flotante "Guardar todo" cuando hay 2 o más galpones con cambios sin guardar
    const formulariosPendientes = Array.from(
        document.querySelectorAll('.galpon-card[data-estado="pendiente"] .form-checklist')
    );

    if (formulariosPendientes.length >= 2) {
        const serializarForm = (form) => {
            const pares = [];
            form.querySelectorAll('input, select, textarea').forEach((el) => {
                if (!el.name || el.type === 'hidden') return;
                if (el.type === 'checkbox' || el.type === 'radio') {
                    pares.push(`${el.name}=${el.checked ? '1' : '0'}`);
                } else {
                    pares.push(`${el.name}=${el.value}`);
                }
            });
            return pares.join('&');
        };

        // Guardar estado inicial de cada formulario pendiente
        const snapshotsIniciales = new Map();
        formulariosPendientes.forEach((form) => {
            snapshotsIniciales.set(form, serializarForm(form));
        });

        // Crear barra flotante dinámicamente (sin tocar index.php)
        const barraFlotante = document.createElement('div');
        barraFlotante.id = 'barraGuardarTodo';
        barraFlotante.className = 'barra-guardar-todo oculto';
        barraFlotante.innerHTML = `
            <span class="texto-guardar-todo">Cambios sin guardar en <strong id="conteoModificados">0</strong> galpones</span>
            <button type="button" id="btnGuardarTodo" class="btn btn-guardar-todo">Guardar todo</button>
        `;
        document.body.appendChild(barraFlotante);

        const conteoEl = barraFlotante.querySelector('#conteoModificados');
        const btnGuardarTodo = barraFlotante.querySelector('#btnGuardarTodo');

        const obtenerModificados = () =>
            formulariosPendientes.filter((form) => serializarForm(form) !== snapshotsIniciales.get(form));

        const actualizarBarraFlotante = () => {
            const modificados = obtenerModificados();
            formulariosPendientes.forEach((form) => {
                const card = form.closest('.galpon-card');
                if (card) {
                    card.classList.toggle('card-modificada', modificados.includes(form));
                }
            });

            if (modificados.length >= 2) {
                conteoEl.textContent = String(modificados.length);
                btnGuardarTodo.textContent = `Guardar todo (${modificados.length})`;
                barraFlotante.classList.remove('oculto');
            } else {
                barraFlotante.classList.add('oculto');
            }
        };

        formulariosPendientes.forEach((form) => {
            form.addEventListener('input', actualizarBarraFlotante);
            form.addEventListener('change', actualizarBarraFlotante);

            // Evitar pérdida accidental si se pulsa "Guardar Checklist" en uno teniendo otro modificado
            form.addEventListener('submit', (e) => {
                const otrosModificados = obtenerModificados().filter((f) => f !== form);
                if (otrosModificados.length > 0) {
                    const seguir = confirm(
                        `Tienes cambios sin guardar en ${otrosModificados.length} galpón(es) adicional(es).\n\nSi guardas solo este, se perderán los cambios de los demás. ¿Continuar igual? (Cancela y usa el botón "Guardar todo" abajo para guardar todos).`
                    );
                    if (!seguir) {
                        e.preventDefault();
                    }
                }
            });
        });

        btnGuardarTodo.addEventListener('click', async () => {
            const modificados = obtenerModificados();
            if (modificados.length === 0) return;

            // Validar todos los formularios modificados antes de enviar
            for (const form of modificados) {
                if (!form.checkValidity()) {
                    const card = form.closest('.galpon-card');
                    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    form.reportValidity();
                    return;
                }
            }

            btnGuardarTodo.disabled = true;
            btnGuardarTodo.textContent = `Guardando 0/${modificados.length}...`;

            try {
                let completados = 0;
                for (const form of modificados) {
                    const formData = new FormData(form);
                    await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                        redirect: 'manual',
                    });
                    completados++;
                    btnGuardarTodo.textContent = `Guardando ${completados}/${modificados.length}...`;
                }
                window.location.href = 'index.php';
            } catch (err) {
                btnGuardarTodo.disabled = false;
                actualizarBarraFlotante();
                alert('Ocurrió un error de conexión al guardar en lote. Intenta nuevamente.');
            }
        });
    }
});