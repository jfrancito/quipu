@extends('layouts.app')
@section('title', 'Producto Terminado - General')
@section('page-title', 'Producto Terminado - General')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Producto Terminado - General</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i> Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">Inventario Comercial</li>
            <li class="breadcrumb-item d-inline-block position-relative">Producto Terminado - General</li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/inventariocomercial/inventario_comercial.css?v=' . $version) }}">
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">inventory</i>
                    Inventario de Producto Terminado - General
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos (8 slicers del Excel) -->
            <div class="row mb-4 align-items-stretch">
                <div class="col-lg-12">
                    <div class="row g-2 mb-2">
                        <!-- 1. Año -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Año
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="anio" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="anio" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-anio">
                                    @foreach($anios as $a)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ (int)$a->anio }}">{{ (int)$a->anio }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 2. Mes -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Mes
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="mes" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="mes" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                                    @foreach($nombresMeses as $numMes => $nomMes)
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ in_array($numMes, $mesesActivos, true) ? '' : 'd-none' }}" data-value="{{ $numMes }}" title="{{ $nomMes }}">{{ $numMes }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 3. Día -->
                        <div class="col-md-4">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Día
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="dia" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="dia" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-dia">
                                    @for($d = 1; $d <= 31; $d++)
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ in_array($d, $diasActivos, true) ? '' : 'd-none' }}" data-value="{{ $d }}">{{ $d }}</button>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <!-- 4. Familia (ARROZ BLANCO por defecto) -->
                        <div class="col-md-4">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Familia
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="familia" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="familia" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-familia">
                                    @foreach($familias as $f)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $f->familia }}" title="{{ $f->familia }}">{{ $f->familia }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <!-- 5. Centro -->
                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Centro
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="centro" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="centro" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-centro">
                                    @foreach($centros as $c)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c->centro }}" title="{{ $c->centro }}">{{ $c->centro }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 6. Empr. Propietaria -->
                        <div class="col-md-4">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Empr. Propietaria
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empr_propietaria" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empr_propietaria" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empr_propietaria">
                                    @foreach($empresas as $e)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e->empr_propietaria }}" title="{{ $e->empr_propietaria }}">{{ $e->empr_propietaria }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 7. INT/EXT -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">INT / EXT
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="int_ext" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="int_ext" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-int_ext">
                                    @foreach($intExts as $ie)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $ie }}" title="{{ $ie }}">{{ $ie }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 8. Tipo (FISICO por defecto) -->
                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Tipo
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="tipo" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo">
                                    @foreach($tipos as $tp)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $tp }}" title="{{ $tp }}">{{ $tp }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tarjetas Resumen KPI (TablaDinámica2 del Excel) -->
            <div class="row g-2 mb-4">
                <div class="col-md-3">
                    <div class="inv-kpi-card">
                        <div class="inv-kpi-label">T Stock 50 kg</div>
                        <div class="inv-kpi-value" id="kpi-stock-50kg">-</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="inv-kpi-card">
                        <div class="inv-kpi-label">T Stock</div>
                        <div class="inv-kpi-value" id="kpi-stock">-</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="inv-kpi-card">
                        <div class="inv-kpi-label">Costo Unt (S/)</div>
                        <div class="inv-kpi-value" id="kpi-costo-unt">-</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="inv-kpi-card">
                        <div class="inv-kpi-label">T Costo (S/)</div>
                        <div class="inv-kpi-value inv-kpi-accent" id="kpi-costo">-</div>
                    </div>
                </div>
            </div>

            <!-- Tabla 1: SubFamilia -> Producto -->
            <div class="row mb-2 align-items-center">
                <div class="col-md-7 text-muted small">
                    <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                    <span>Haga clic en una <strong>SubFamilia</strong> para expandir sus productos. <strong>Doble clic</strong> en cualquier celda para descargar el detalle de lotes.</span>
                </div>
                <div class="col-md-5 text-end">
                    <button id="btn-export-pt-general" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <div class="table-responsive table-container-horizontal mb-4">
                <table id="tbl-pt-general" class="table table-bordered align-middle inv-table">
                    <thead>
                        <tr>
                            <th class="sticky-col-1 border-end-dark">SubFamilia</th>
                            <th class="sticky-col-2 border-end-dark">Producto</th>
                            <th class="text-center" style="min-width: 130px;">T Stock 50 kg</th>
                            <th class="text-center" style="min-width: 130px;">T Stock</th>
                            <th class="text-center" style="min-width: 115px;">Costo Unt</th>
                            <th class="text-center border-start" style="min-width: 145px;">T Costo (S/)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Cargando inventario de producto terminado...</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="footer-pt-general"></tfoot>
                </table>
            </div>

            <!-- Tabla 2: Resumen Tipo -> SubFamilia -> Centro (EmpresaTipo del Excel) -->
            <div class="d-flex justify-content-between align-items-center mb-2 border-top pt-3">
                <h6 class="text-uppercase fw-bold text-secondary mb-0">
                    <i class="material-symbols-outlined align-middle fs-6 me-1 text-primary">warehouse</i>
                    Resumen por Tipo / SubFamilia / Centro (Físico y Virtual)
                </h6>
                <button id="btn-export-pt-empresatipo" class="btn btn-outline-success btn-sm px-3">
                    <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR RESUMEN
                </button>
            </div>

            <div class="table-responsive table-container-horizontal">
                <table id="tbl-pt-empresatipo" class="table table-bordered align-middle inv-table">
                    <thead>
                        <tr>
                            <th class="sticky-col-1 border-end-dark">Tipo</th>
                            <th class="sticky-col-2 border-end-dark">SubFamilia</th>
                            <th class="sticky-col-3 border-end-dark">Centro</th>
                            <th class="text-center" style="min-width: 140px;">T Stock 50 kg</th>
                            <th class="text-center border-start" style="min-width: 155px;">T Costo (S/)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Cargando resumen...</td>
                        </tr>
                    </tbody>
                    <tfoot id="footer-pt-empresatipo"></tfoot>
                </table>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    <div class="floating-container">
        <a href="{{ url('/gestion-de-asistente-inteligente/' . $idopcion) }}" class="btn-floating-ai" title="Asistente Inteligente">
            <i class="bi bi-robot"></i>
            <span>Asistente Inteligente</span>
        </a>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        window.INV_FECHAS_ARBOL = @json($fechasArbol ?? []);
    </script>
    <script src="{{ asset('assets/js/reporte/inventariocomercial/inventario_slicers.js?v=' . $version) }}" type="text/javascript"></script>
    <script src="{{ asset('assets/js/reporte/inventariocomercial/productoterminadogeneral.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
