@extends('layouts.master')

@section('title', 'Pricing Master')

@section('main')
    <script>
        $(document).ready(function() {
            setInterval(() => {
                $("body").css("zoom", "85%");
            }, 500);
        });
    </script>
    <div class="row">
        <div class="col">
            <h4> @yield('title') </h4>
            <div style="border: 2px solid #e5e5e5" class="card">
                <div style="border: 2px solid #e5e5e5" class="card-header">
                    <div class="row">
                        <div class="col-12">
                            <div class="row">
                                <div class="col-auto d-flex">
                                    <div class="d-flex align-items-center my-2">
                                        <button onclick="location.href='?sku=-1'"
                                            class="btn btn-light rounded-pill p-2 mx-1 waves-effect waves-light">
                                            <i class="ph ph-skip-back"></i>
                                        </button>
                                        <button onclick="location.href='?sku=0'"
                                            class="btn btn-light rounded-pill p-2 mx-1 waves-effect waves-light">
                                            <i class="ph-duotone ph-play"></i>
                                        </button>
                                        <button onclick="location.href='?sku=1'"
                                            class="btn btn-light rounded-pill p-2 mx-1 waves-effect waves-light">
                                            <i class="ph ph-skip-forward"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <div class="card p-1">
                                        <div class="card-header p-1">
                                            <span class="text-dark">
                                                <i class="ph-duotone ph-funnel"></i>
                                                Filter By INV
                                            </span>
                                        </div>
                                        <div class="card-body p-1">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-primary"> All </button>
                                                <button type="button" class="btn btn-outline-danger"> 0 </button>
                                                <button type="button" class="btn btn-outline-info"> Other </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <div class="card p-1">
                                        <div class="card-header p-1">
                                            <span class="text-dark">
                                                <i class="ph-duotone ph-funnel"></i>
                                                Filter By DIL%
                                            </span>
                                        </div>
                                        <div class="card-body p-1">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-primary"> All </button>
                                                <button type="button" class="btn btn-outline-danger"> Very Low (<= 10%)
                                                        </button>
                                                        <button type="button" class="btn btn-outline-warning"> Low (11-15%)
                                                        </button>
                                                        <button type="button" class="btn btn-outline-info"> Medium (16-20%)
                                                        </button>
                                                        <button type="button" class="btn btn-outline-info"> High (21-40%)
                                                        </button>
                                                        <button type="button" class="btn btn-outline-dark"> Very High
                                                            (>40%) </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-auto my-2">
                                    <div class="card p-1">
                                        <div class="card-header p-1">
                                            <span class="text-dark">
                                                <i class="ph-duotone ph-funnel"></i>
                                                Filter By Margin%
                                            </span>
                                        </div>
                                        <div class="card-body p-1">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-primary"> All </button>
                                                <button type="button" class="btn btn-outline-warning"> High Margin
                                                    (>20%)</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-auto my-2">
                                    <div class="card p-1">
                                        <div class="card-header p-1">
                                            <span class="text-dark">
                                                <i class="ph-duotone ph-funnel"></i>
                                                Filter By CVR%
                                            </span>
                                        </div>
                                        <div class="card-body p-1">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-primary"> All </button>
                                                <button type="button" class="btn btn-outline-warning"> Low (<3%) </button>
                                                        <button type="button" class="btn btn-outline-info"> Medium (3-5%)
                                                        </button>
                                                        <button type="button" class="btn btn-outline-primary"> High (>5%)
                                                        </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-auto my-2">
                                    <div class="card p-1">
                                        <div class="card-header p-1">
                                            <span class="text-dark">
                                                <i class="ph-duotone ph-funnel"></i>
                                                SKU/Parent
                                            </span>
                                        </div>
                                        <div class="card-body p-1">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-info"> Parent Only </button>
                                                <button type="button" class="btn btn-outline-info"> SKU Only </button>
                                                <button type="button" class="btn btn-outline-info"> Both </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-auto my-2">
                                    <div class="card p-1">
                                        <div class="card-header p-1">
                                            <span class="text-dark">
                                                <i class="ph-duotone ph-funnel"></i>
                                                Quick Filter (Wildcard Text Search)
                                            </span>
                                        </div>
                                        <div class="card-body p-1">
                                            <input id="filter-text-box" oninput="onFilterTextBoxChanged()"
                                                placeholder="Search Anything........" type="text" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div style="border: 2px solid #e5e5e5" class="card-body p-2">
                    <div class="table-responsive">
                        <div id="myGrid" class="ag-theme-quartz" style="height: 90vh"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        let gridApi;

        // Laravel data
        const rowData = @json($data);

        // Columns
        const columnDefs = [{
                headerName: 'Parent',
                field: 'parent',
                suppressMenu:false,
                flex: 1,
                filter: 'agTextColumnFilter'
            },
            {
                headerName: 'SKU',
                field: 'sku',
                flex: 1,
                filter: 'agTextColumnFilter'
            },
            {
                headerName: 'INV',
                field: 'inv',
                flex: 1,
                filter: 'agNumberColumnFilter'
            },
            {
                headerName: 'OVL30',
                field: 'ovl30',
                flex: 1
            },
            {
                headerName: 'DIL%',
                field: 'dil',
                flex: 1
            },
            {
                headerName: 'AVG PRC',
                field: 'avg_prc',
                flex: 1
            },
            {
                headerName: 'AVG PFT%',
                field: 'avg_pft',
                flex: 1
            },
            {
                headerName: 'AVG ROI%',
                field: 'avg_roi',
                flex: 1
            },
            {
                headerName: 'AVG CVR',
                field: 'avg_cvr',
                flex: 1
            },
            {
                headerName: 'TOTAL VIEWS',
                field: 'total_views',
                flex: 1
            },
            {
                headerName: 'TOTAL REQ VIEWS',
                field: 'total_req_views',
                flex: 1
            },
        ];

        // Grid Options
        const gridOptions = {
            columnDefs,
            rowData,
            defaultColDef: {
                floatingFilter:true,
                suppressMenu:true,
                sortable: true,
                resizable: true,
                filter: true,
            },
            pagination: false,
            paginationPageSize: 50,
            animateRows: true,
            rowSelection: 'multiple',

            // ✅ This enables the inline filter row under headers
            suppressMenuHide: true, // hides menu icon unless hover
            floatingFilters: true,
        };

        // Quick filter (global search)
        function onFilterTextBoxChanged() {
            const value = document.getElementById("filter-text-box").value;
            gridApi.setQuickFilter(value);
        }

        // Initialize AG Grid
        document.addEventListener("DOMContentLoaded", function() {
            const myGridElement = document.querySelector('#myGrid');
            gridApi = agGrid.createGrid(myGridElement, gridOptions);
        });
    </script>
@endsection
