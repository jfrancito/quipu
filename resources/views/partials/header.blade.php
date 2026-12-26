<header class="header-area bg-white mb-4 rounded-bottom-15" id="header-area">
    <div class="row align-items-center">
        <div class="col-lg-4 col-sm-6">
            <div class="left-header-content">
                <ul
                    class="d-flex align-items-center ps-0 mb-0 list-unstyled justify-content-center justify-content-sm-start">
                    <li>
                        <button type="button"
                            class="header-burger-menu btn-menu-executive"
                            id="header-burger-menu"
                            title="Ocultar menú de navegación"
                            aria-label="Abrir u ocultar menú de navegación"
                            aria-expanded="true">
                            <span class="menu-exec-bars" aria-hidden="true">
                                <span></span>
                                <span></span>
                                <span></span>
                            </span>
                            <span class="menu-exec-text">
                                <span class="menu-exec-title">Menú</span>
                                <span class="menu-exec-state" id="header-burger-state">Ocultar</span>
                            </span>
                            <svg class="menu-exec-arrow" width="15" height="15" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M7.5 5L12.5 10L7.5 15" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </li>
                    @php
                        $mesesEs = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
                        $fechaHoy = now()->format('d') . ' ' . $mesesEs[(int)now()->format('n') - 1] . ' ' . now()->format('Y');
                    @endphp
                    <li class="d-none d-xl-inline-flex align-items-center">
                        <span class="quipu-header-date">
                            <span class="material-symbols-outlined">calendar_today</span>
                            {{ $fechaHoy }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-lg-8 col-sm-6">
            <div class="right-header-content mt-2 mt-sm-0">
                <ul
                    class="d-flex align-items-center justify-content-center justify-content-sm-end ps-0 mb-0 list-unstyled">
                    <li class="header-right-item">
                        <div class="light-dark">
                            <button class="switch-toggle settings-btn dark-btn p-0 bg-transparent" id="switch-toggle"
                                style="border: none !important" ;>
                                <span class="dark"><i class="material-symbols-outlined">light_mode</i></span>
                                <span class="light"><i class="material-symbols-outlined">dark_mode</i></span>
                            </button>
                        </div>
                    </li>


                    <li class="header-right-item">
                        <button class="fullscreen-btn bg-transparent p-0 border-0" id="fullscreen-button">
                            <i class="material-symbols-outlined text-body">fullscreen</i>
                        </button>
                    </li>


                    @php
                        $uSes = Session::get('usuario');
                        $uNombreCompleto = trim($uSes->nombre ?? $uSes->NombrePersona ?? $uSes->name ?? 'Usuario');
                        $uUsername = trim($uSes->name ?? '');
                        $uPartes = preg_split('/\s+/', $uNombreCompleto, -1, PREG_SPLIT_NO_EMPTY);
                        $uNombreCorto = $uPartes[0] ?? $uNombreCompleto;
                        if (count($uPartes) >= 2) {
                            $uIniciales = strtoupper(mb_substr($uPartes[0], 0, 1) . mb_substr($uPartes[1], 0, 1));
                        } else {
                            $uIniciales = strtoupper(mb_substr($uNombreCompleto, 0, 2)) ?: 'QU';
                        }
                    @endphp
                    <li class="header-right-item">
                        <div class="dropdown admin-profile quipu-user-menu">
                            <button type="button"
                                class="quipu-user-trigger"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                                <span class="quipu-avatar" aria-hidden="true">{{ $uIniciales }}</span>
                                <span class="quipu-user-meta d-none d-md-flex">
                                    <span class="quipu-user-name">{{ $uNombreCorto }}</span>
                                    @if(!empty($uUsername))
                                        <span class="quipu-user-role">{{ $uUsername }}</span>
                                    @endif
                                </span>
                                <span class="material-symbols-outlined quipu-user-chevron" aria-hidden="true">expand_more</span>
                            </button>

                            <div class="dropdown-menu dropdown-menu-end quipu-user-dropdown">
                                <div class="quipu-user-dropdown-head">
                                    <span class="quipu-avatar quipu-avatar-sm" aria-hidden="true">{{ $uIniciales }}</span>
                                    <div class="quipu-user-dropdown-info">
                                        <div class="quipu-user-dropdown-fullname">{{ $uNombreCompleto }}</div>
                                        @if(!empty($uUsername))
                                            <div class="quipu-user-dropdown-sub">{{ '@' . strtolower($uUsername) }}</div>
                                        @endif
                                    </div>
                                </div>
                                <ul class="quipu-user-dropdown-links ps-0 mb-0 list-unstyled">
                                    <li>
                                        <a class="quipu-user-logout" href="{{ url('cerrarsession') }}">
                                            <span class="material-symbols-outlined">logout</span>
                                            <span>Cerrar sesión</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </li>
                    <!-- <li class="header-right-item">
                        <button class="theme-settings-btn p-0 border-0 bg-transparent" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#offcanvasScrolling"
                            aria-controls="offcanvasScrolling">
                            <i class="material-symbols-outlined" data-bs-toggle="tooltip" data-bs-placement="left"
                                data-bs-title="Click On Theme Settings">settings</i>
                        </button>
                    </li> -->
                </ul>
            </div>
        </div>
    </div>
</header>