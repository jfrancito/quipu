<div class="sidebar-area" id="sidebar-area">
	<div class="logo position-relative">
		<a href="{{ url('/') }}" class="d-block text-decoration-none position-relative">
			<img src="{{ asset('assets/images/quipu/logo.png?v=' . ($version ?? '1.0')) }}" alt="QUIPU" style="width:28px; height:28px; object-fit:contain;">
			<span class="logo-text fw-bold text-dark">QUIPU</span>
		</a>
		<button
			class="sidebar-burger-menu bg-transparent p-0 border-0 opacity-0 z-n1 position-absolute top-50 end-0 translate-middle-y"
			id="sidebar-burger-menu">
			<i data-feather="x"></i>
		</button>
	</div>

	<aside id="layout-menu" class="layout-menu menu-vertical menu active" data-simplebar>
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