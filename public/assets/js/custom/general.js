(function () {
	"use strict";

	window.onload = function () {
	};

	// ✅ SOLUCIÓN: Evitar que el modal de carga se quede pegado al dar "Atrás" en el navegador
	window.addEventListener('pageshow', function (event) {
		if (event.persisted || (typeof window.performance != "undefined" && window.performance.navigation.type === 2)) {
			cerrarcargando();
		}
	});

	/************************ colapsar / expandir acordeón del menú (modo acordeón único) ************************/
	$(document).on('click', '#layout-menu .menu-toggle', function (e) {
		e.preventDefault();
		e.stopPropagation();

		var $toggle = $(this);
		var $item = $toggle.closest('li.menu-item');
		var $submenu = $item.children('.menu-sub');

		// Siempre contraer cualquier otro grupo que esté abierto
		var $otrosGrupos = $item.siblings('li.menu-item.open');
		if ($otrosGrupos.length) {
			$otrosGrupos.removeClass('open');
			$otrosGrupos.children('.menu-sub').stop(true, true).slideUp(200, function () {
				$(this).css('display', 'none');
			});
		}

		if ($item.hasClass('open')) {
			// Si ya estaba abierto, contraerlo
			$item.removeClass('open');
			$submenu.stop(true, true).slideUp(200, function () {
				$(this).css('display', 'none');
			});
		} else {
			// Si estaba cerrado, expandirlo
			$item.addClass('open');
			$submenu.stop(true, true).slideDown(200, function () {
				$(this).css('display', 'block');
			});
		}
	});

	/************************ modal cargando y resaltado de menú ************************/
	$(document).on('click', '.opcmenu', function (e) {
		var $item = $(this);
		$item.addClass('opc-clicking');

		// Quitar active de cualquier otra opción del menú
		$('.opcmenu').removeClass('active');
		$('.opcmenu .menu-link').removeClass('active');

		// Asignar active inmediato a la opción seleccionada
		$item.addClass('active');
		$item.children('.menu-link').addClass('active');

		// Asegurar que el acordeón padre permanezca abierto y resaltado, cerrando otros grupos
		var $parentGroup = $item.closest('li.menu-item:not(.opcmenu)');
		if ($parentGroup.length) {
			var $otrosGrupos = $parentGroup.siblings('li.menu-item.open');
			if ($otrosGrupos.length) {
				$otrosGrupos.removeClass('open');
				$otrosGrupos.children('.menu-sub').stop(true, true).slideUp(200, function () {
					$(this).css('display', 'none');
				});
			}

			$parentGroup.addClass('open active');
			$parentGroup.children('.menu-toggle').addClass('active');
			$parentGroup.children('.menu-sub').css('display', 'block');
		}

		var nombreOpc = $item.text().trim();
		abrircargando(nombreOpc ? ('Cargando ' + nombreOpc + '...') : 'Cargando Opción...');
	});

	// Sincronizar y resaltar la opción actual del menú según la URL
	window.sincronizarMenuActivo = function () {
		var pathActual = window.location.pathname.replace(/^\/|\/$/g, '');
		if (!pathActual || pathActual === 'bienvenido' || pathActual === 'login') {
			return;
		}

		var encontrada = false;
		$('.opcmenu').each(function () {
			var $item = $(this);
			var $link = $item.find('a.menu-link');
			var pagina = ($link.attr('data-pagina') || '').replace(/^\/|\/$/g, '');
			var idopcion = $link.attr('data-idopcion') || '';
			var href = $link.attr('href') || '';

			if (
				(pagina && (pathActual === pagina || pathActual.indexOf(pagina) !== -1)) ||
				(idopcion && pathActual.indexOf(idopcion) !== -1) ||
				(href && window.location.href.indexOf(href) !== -1)
			) {
				$('.opcmenu').removeClass('active');
				$('.opcmenu .menu-link').removeClass('active');
				$item.addClass('active');
				$link.addClass('active');

				var $parentGroup = $item.closest('li.menu-item:not(.opcmenu)');
				if ($parentGroup.length) {
					var $otrosGrupos = $parentGroup.siblings('li.menu-item.open');
					if ($otrosGrupos.length) {
						$otrosGrupos.removeClass('open');
						$otrosGrupos.children('.menu-sub').css('display', 'none');
					}

					$parentGroup.addClass('open active');
					$parentGroup.children('.menu-toggle').addClass('active');
					$parentGroup.children('.menu-sub').css('display', 'block');
				}
				encontrada = true;
				return false; // Break
			}
		});

		if (encontrada) {
			$('#layout-menu .menu-inner > li.menu-item:first').removeClass('active').find('.menu-link').removeClass('active');
		}
	};

	function setMensajeCargando(mensaje) {
		var cadmensaje = '';
		if ((mensaje === undefined) || (mensaje == '')) {
			cadmensaje = "<div class='texto'>Procesando la información<br>espere por favor</div>";
		}
		else {
			cadmensaje = "<div class='texto'>" + mensaje + "</div>";
		}
		return cadmensaje;
	}

	// ✅ EXPONER cerrarcargando al scope global
	window.cerrarcargando = function () {
		$("#WindowLoad").remove();
	}






	// ✅ EXPONER abrircargando al scope global - VERSIÓN EJECUTIVA QUIPU
	window.abrircargando = function (mensaje, nivel = 3, efecto = 3) {
		cerrarcargando();
		mensaje = setMensajeCargando(mensaje);

		var base = window.baseUrl ? window.baseUrl.replace(/\/$/, '') : '';
		var logoSrc = base + '/assets/images/quipu/logo.png';

		var html = `
			<div id="WindowLoad" class="quipu-loader-overlay">
				<input id="focusInput" type="text" style="position:absolute;opacity:0;pointer-events:none;" />
				<div class="quipu-loader-card">
					<div class="quipu-loader-emblem">
						<img src="${logoSrc}" alt="QUIPU" />
					</div>
					<div class="quipu-loader-brand">QUIPU</div>
					<div class="quipu-loader-msg msjcargando">${mensaje}</div>
					<div class="quipu-loader-bar"></div>
				</div>
			</div>
		`;

		$('body').append(html);
		$('#focusInput').focus();
	};

	// Versión alternativa (unificada con el diseño QUIPU)
	window.abrircargandoSimple = function (mensaje) {
		window.abrircargando(mensaje);
	};

	window.showAlertBS5 = function (texto, tipo, contenedor, velocidad = 100) {
		const id = "rd" + Math.floor((Math.random() * 500) + 1);

		const html = `
	        <div id="${id}" class="alert alert-${tipo} alert-dismissible fade show alertawrelative" role="alert"
	            style="z-index:999999;">
	            <span class="icon mdi mdi-check"></span>
	            <strong>${tipo === "success" ? "Bien Hecho!" : "Error!"}</strong> ${texto}
	            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
	        </div>
	    `;

		$(contenedor).append(html);
		setTimeout(() => {
			const $alert = $("#" + id);

			$alert.fadeOut(velocidad, function () {
				// Bootstrap 5 destruye la alerta completamente
				const alertInstance = bootstrap.Alert.getOrCreateInstance($alert[0]);
				alertInstance.close();
			});

		}, velocidad);

	};


	window.alertmobil = function (texto) {
		showAlertBS5(texto, "success", ".panel-ajax-alert-mobil", 100);
	};

	window.alertdangermobil = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert-mobil", 100);
	};

	window.alertdangermobil_lenta = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert-mobil", 1000);
	};

	window.alertajax = function (texto) {
		// debugger;
		showAlertBS5(texto, "success", ".panel-ajax-alert", 1200);
	};

	window.alerterrorajax = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert", 2500);
	};

	window.alerterrorajaxflotante = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert-flotante", 2500);
	};

	window.alerterror505ajax = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert", 3000);
	};


})();

document.addEventListener("DOMContentLoaded", function () {
	if (typeof window.sincronizarMenuActivo === 'function') {
		window.sincronizarMenuActivo();
	}

	// Buscador rápido de reportes en el Sidebar (Ctrl+K / Esc)
	(function initQuipuSidebarSearch() {
		const input = document.getElementById('quipu-menu-search');
		if (!input) return;

		const clearBtn = document.getElementById('quipu-menu-search-clear');
		const kbdHint = document.getElementById('quipu-menu-search-kbd');
		const noResults = document.getElementById('quipu-menu-no-results');
		const menuInner = document.querySelector('#layout-menu .menu-inner');
		if (!menuInner) return;

		const normalize = (str) => (str || '')
			.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.trim();

		const filterMenu = () => {
			const query = normalize(input.value);
			const hasQuery = query.length > 0;

			if (clearBtn) clearBtn.classList.toggle('d-none', !hasQuery);
			if (kbdHint) kbdHint.classList.toggle('d-none', hasQuery);

			const groups = menuInner.querySelectorAll(':scope > li.menu-item');
			let visibleMatches = 0;

			groups.forEach((li) => {
				const subMenu = li.querySelector(':scope > ul.menu-sub');
				if (!subMenu) {
					// Inicio o Salir
					if (!hasQuery) {
						li.style.display = '';
					} else {
						const txt = normalize(li.textContent);
						const match = txt.includes(query);
						li.style.display = match ? '' : 'none';
						if (match) visibleMatches++;
					}
					return;
				}

				const groupTitle = normalize(li.querySelector(':scope > a .title')?.textContent);
				const groupMatches = hasQuery && groupTitle.includes(query);
				const items = subMenu.querySelectorAll(':scope > li.opcmenu');
				let anyItemVisible = false;

				items.forEach((item) => {
					const itemText = normalize(item.textContent);
					const showItem = !hasQuery || groupMatches || itemText.includes(query);
					item.style.display = showItem ? '' : 'none';
					if (showItem) {
						anyItemVisible = true;
						if (hasQuery) visibleMatches++;
					}
				});

				if (!hasQuery) {
					li.style.display = '';
					// Restaurar estado original: mantener solo el grupo activo abierto
					if (!li.classList.contains('active')) {
						li.classList.remove('open');
						subMenu.style.display = 'none';
					} else {
						li.classList.add('open');
						subMenu.style.display = 'block';
					}
				} else if (anyItemVisible) {
					li.style.display = '';
					li.classList.add('open');
					subMenu.style.display = 'block';
				} else {
					li.style.display = 'none';
				}
			});

			if (noResults) {
				noResults.classList.toggle('d-none', !hasQuery || visibleMatches > 0);
			}
		};

		input.addEventListener('input', filterMenu);

		if (clearBtn) {
			clearBtn.addEventListener('click', () => {
				input.value = '';
				filterMenu();
				input.focus();
			});
		}

		input.addEventListener('keydown', (e) => {
			if (e.key === 'Escape') {
				input.value = '';
				filterMenu();
				input.blur();
			} else if (e.key === 'Enter') {
				const firstVisible = menuInner.querySelector('li.opcmenu:not([style*="display: none"]) > a.menu-link');
				if (firstVisible) {
					firstVisible.click();
				}
			}
		});

		document.addEventListener('keydown', (e) => {
			if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
				e.preventDefault();
				// Si el sidebar está oculto, abrirlo primero
				const toggleBtn = document.getElementById('header-burger-menu');
				if (toggleBtn && toggleBtn.classList.contains('is-sidebar-hidden')) {
					toggleBtn.click();
				}
				input.focus();
				input.select();
			}
		});
	})();

	const forms = document.querySelectorAll('.frmcargando');

	forms.forEach(function (form) {
		form.addEventListener('submit', function (event) {
			if (!form.checkValidity()) {
				event.preventDefault();
				event.stopPropagation();
			} else {
				// Si la validación pasa, mostramos el loading
				abrircargando("Procesando la información");
			}

			form.classList.add('was-validated');
		}, false);
	});
});