@extends('layouts.master')

@section('title', $title ?? 'Repricing')

@section('main')
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header flex-sm-row flex-column d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="text-uppercase fw-bold">
                            @yield('title')
                        </h4>
                        <div>
                            @yield('desc')
                        </div>
                    </div>
                    <div>
                        @yield('header-component')
                        @if (!isset($api_calls))
                            <div class="d-flex align-items-center badge badge-outline-danger badge-md p-3">
                                API Calls Remaining :
                                <span class="ms-2 remCalls"></span>/<span class="maxCalls"></span>
                                <button data-bs-toggle="modal" data-bs-target="#rateLimitInfoModal"
                                    class="ms-2 badge bg-info rounded-pill">
                                    <i style="font-size: 20px" class="ph-duotone ph-info"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
                @yield('repricer-header-extra')
            </div>
        </div>
    </div>

    <div class="row my-3">
        <div class="col">
            <div class="card">
                <div class="card-body">
                    @if (Session::has('success'))
                        <div class="row">
                            <div class="col">
                                <div class="alert alert-success">
                                    <div> {{ Session::get('success') }} </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @yield('extras')

                    @yield('repricer-search-form')

                    <div class="table-responsive">
                        <div id="myGrid" class="ag-theme-quartz" style="height: 65vh"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @yield('repricer-scripts')
@endsection
