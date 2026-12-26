<div class="sidebar-area" id="sidebar-area">
	<div class="logo position-relative">
		<a href="{{ url('/') }}" class="d-flex align-items-center text-decoration-none position-relative">
			<span class="quipu-sidebar-logo-wrap">
				<img src="{{ asset('assets/images/quipu/logo.png?v=' . ($version ?? '1.0')) }}" alt="QUIPU">
			</span>
			<span class="quipu-sidebar-brand-text">
				<span class="logo-text quipu-brand-name">QUIPU</span>
				<span class="quipu-brand-tag">Inteligencia Gerencial</span>
			</span>
		</a>
		<button
			class="sidebar-burger-menu bg-transparent p-0 border-0 opacity-0 z-n1 position-absolute top-50 end-0 translate-middle-y"
			id="sidebar-burger-menu">
			<i data-feather="x"></i>
		</button>
	</div>

	<div class="quipu-sidebar-search">
		<div class="quipu-sidebar-search-box">
			<span class="material-symbols-outlined quipu-sidebar-search-icon">search</span>
			<input type="text" id="quipu-menu-search" class="quipu-sidebar-search-input"
				placeholder="Buscar reporte..." autocomplete="off" aria-label="Buscar reporte en el menú">
			<span class="quipu-sidebar-search-kbd" id="quipu-menu-search-kbd">Ctrl K</span>
			<button type="button" id="quipu-menu-search-clear" class="quipu-sidebar-search-clear d-none"
				title="Limpiar búsqueda (Esc)" aria-label="Limpiar búsqueda">&times;</button>
		</div>
	</div>

	<aside id="layout-menu" class="layout-menu menu-vertical menu active" data-simplebar>
		<div id="quipu-menu-no-results" class="quipu-sidebar-no-results d-none">
			No se encontraron reportes con ese nombre.
		</div>
		<ul class="menu-inner">
			<li class="menu-title small text-uppercase">
				<span class="menu-title-text">MAIN</span>
			</li>

			@php
				$esInicioActivo = request()->is('/') || request()->is('login') || request()->is('bienvenido');
			@endphp
			<li class="menu-item {{ $esInicioActivo ? 'active' : '' }}">
				<a href="{{ url('/') }}" class="menu-link {{ $esInicioActivo ? 'active' : '' }}">
					<span class="material-symbols-outlined menu-icon">dashboard</span>
					<span class="title">Inicio</span>
				</a>
			</li>

			<li class="menu-title small text-uppercase">
				<span class="menu-title-text">OPCIONES</span>
			</li>

			@php
				$listaOpcionesUsuario = Session::get('listaopciones', []);
				$currentPath = trim(request()->path(), '/');
			@endphp

			@foreach(Session::get('listamenu', []) as $grupo)
				@php
					$grupoTieneActivo = false;
					if(isset($grupo->opcion) && is_iterable($grupo->opcion)) {
						foreach($grupo->opcion as $opcCheck) {
							if(in_array($opcCheck->id, $listaOpcionesUsuario)) {
								$checkHash = '';
								try {
									$checkHash = Hashids::encode(substr($opcCheck->id, -8));
								} catch (\Throwable $e) {}
								$pagCheck = trim($opcCheck->pagina, '/');
								if(
									(!empty($pagCheck) && (
										$currentPath === $pagCheck ||
										str_starts_with($currentPath, $pagCheck . '/') ||
										str_contains($currentPath, $pagCheck)
									)) ||
									(!empty($checkHash) && isset($idopcion) && !empty($idopcion) && $idopcion === $checkHash)
								) {
									$grupoTieneActivo = true;
									break;
								}
							}
						}
					}
				@endphp
				<li class="menu-item {{ $grupoTieneActivo ? 'open active' : '' }}">
					<a href="javascript:void(0);" class="menu-link menu-toggle {{ $grupoTieneActivo ? 'active' : '' }}">
						<span class="material-symbols-outlined menu-icon">{{ $grupo->icono }}</span>
						<span class="title">{{ $grupo->nombre }}</span>
					</a>
					<ul class="menu-sub" style="{{ $grupoTieneActivo ? 'display: block;' : '' }}">
						@if(isset($grupo->opcion) && is_iterable($grupo->opcion))
							@foreach($grupo->opcion as $opcion)
								@if(in_array($opcion->id, $listaOpcionesUsuario))
									@php
										$opcHash = '';
										try {
											$opcHash = Hashids::encode(substr($opcion->id, -8));
										} catch (\Throwable $e) {}
										$opcPagina = trim($opcion->pagina, '/');
										$esOpcionActiva = (
											(!empty($opcPagina) && (
												$currentPath === $opcPagina ||
												str_starts_with($currentPath, $opcPagina . '/') ||
												str_contains($currentPath, $opcPagina)
											)) ||
											(!empty($opcHash) && isset($idopcion) && !empty($idopcion) && $idopcion === $opcHash)
										);
									@endphp
									<li class="menu-item opcmenu {{ $esOpcionActiva ? 'active' : '' }}">
										<a href="{{ url('/' . $opcion->pagina . '/' . $opcHash) }}"
											class="menu-link {{ $esOpcionActiva ? 'active' : '' }}"
											data-pagina="{{ $opcion->pagina }}"
											data-idopcion="{{ $opcHash }}">
											{{ $opcion->nombre }}
										</a>
									</li>
								@endif
							@endforeach
						@endif
					</ul>
				</li>
			@endforeach

			<li class="menu-item">
				<a href="{{ url('cerrarsession') }}" class="menu-link logout">
					<span class="material-symbols-outlined menu-icon">logout</span>
					<span class="title">Salir</span>
				</a>
			</li>
		</ul>
	</aside>
</div>