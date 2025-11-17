@extends('layouts.master')

@section('title')
    Map SKUs With PIDs - Walmart
@endsection

@section('main')

    <div class="modal fade" id="skuEPIDModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">
                        Map EPIDs For PIDs
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col">
                            <script>
                                $(document).ready(function() {
                                    $(document).on("submit", "form[name='epidForm']", function() {
                                        $("button[type='submit']").attr('disabled', 'disabled');
                                    });
                                });
                            </script>
                            <form name="epidForm" action="/sku-masters/walmart/store" method="post">
                                @csrf
                                <input hidden type="text" name="mktplace" value="walmart">
                                <input hidden type="text" name="id" value="">
                                <div class="row my-2">
                                    <div class="col">
                                        <div class="form-floating">
                                            <input required name="sku" type="text" class="form-control">
                                            <label for=""> SKU </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col">
                                        <div class="form-floating">
                                            <input required name="epid" type="text" class="form-control">
                                            <label for=""> PID </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-4">
                                    <div class="col">
                                        <button type="submit" class="btn btn-primary w-100 py-3">
                                            Save Record
                                        </button>
                                    </div>
                                    <div class="col">
                                        <button type="reset" class="btn btn-danger w-100 py-3">
                                            Reset
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header flex-sm-row flex-column d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="text-uppercase fw-bold">
                            @yield('title')
                        </h4>
                    </div>
                    <div class="d-flex align-items-center p-3">
                        <div>
                            <div class="d-flex align-items-center badge badge-outline-danger badge-md p-3 mx-2">
                                API Calls Remaining :
                                <span class="ms-2 remCalls"></span>/<span class="maxCalls"></span>
                                <button data-bs-toggle="modal" data-bs-target="#rateLimitInfoModal"
                                    class="ms-2 badge bg-info rounded-pill">
                                    <i style="font-size: 20px" class="ph-duotone ph-info"></i>
                                </button>
                            </div>
                        </div>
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
                                <div class="alert alert-success d-flex align-items-center">
                                    <div>{{ Session::get('success') }}</div>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="row mb-2">
                        <div class="col-auto">
                            <button data-bs-toggle="modal" data-bs-target="#skuEPIDModal" class="btn btn-primary ms-2">
                                <i class="ph ph-plus-circle me-2"></i>
                                Add New PIDs
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <div id="myGrid" class="ag-theme-quartz" style="height: 65vh"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script>
        getApiRateLimitStats('browse', 'buy');


        function buttonCellRenderer(params) {
            return `
            <button onclick="editRecord('/sku-masters/ebay/edit/${params.value}')" class="btn btn-info rounded-pill p-2"><i class="ph ph-pencil"></i></button>
            <button onclick="delRecord('/sku-masters/ebay/delete/${params.value}')" class="btn btn-danger rounded-pill p-2"><i class="ph ph-trash"></i></button>
            `;
        }

        function formatINRCurrency(params) {
            if (typeof params.value === 'number') {
                return params.value.toLocaleString('en-IN');
            } else {
                return params.value;
            }
        }

        function convertYmdToDmy(data) {
            var ymdDate = data.value;
            if (ymdDate != undefined || ymdDate != null) {
                return ymdDate.split("-").reverse().join("-");
            }
            return ymdDate;
        }


        const onCellValueChanged = (params) => {
            const fieldName = params.colDef.field;
            const newValue = params.value;
            const originalValue = params.oldValue;

            // AJAX request to validate the enquiry number
            $.ajax({
                url: '/exp-orders/' + params.data.id,
                method: 'PUT',
                contentType: 'application/json',
                data: JSON.stringify({
                    "_token": "{{ csrf_token() }}",
                    "fieldValue": newValue,
                    "fieldName": fieldName
                }),
                success: (result) => {
                    notyfSuccess("Data Changed");
                },
                error: (xhr) => {
                    // Handle server errors
                    if (xhr.status === 422) {
                        // Unprocessable Entity - Validation failed
                        const errors = xhr.responseJSON.errors;
                        alert(Object.values(errors).flat().join("\n"));
                    } else {
                        notyfError('Updation Failed !');
                    }
                }
            });
        }

        const gridOptions = {
            rowHeight: 50,
            enableRangeSelection: true,
            columnMenu: 'new',
            enableCharts: true,
            statusBar: {
                statusPanels: [{
                        statusPanel: 'agTotalAndFilteredRowCountComponent',
                        align: 'left'
                    },
                    {
                        statusPanel: 'agTotalRowCountComponent',
                        align: 'center'
                    },
                    {
                        statusPanel: 'agFilteredRowCountComponent'
                    },
                    {
                        statusPanel: 'agSelectedRowCountComponent'
                    },
                    {
                        statusPanel: 'agAggregationComponent'
                    },
                ],
            },

            rowData: @json($data),
            onCellValueChanged: onCellValueChanged,
            columnDefs: [{
                    headerName: 'Actions',
                    field: 'id',
                    autoSize: true,
                    width: 140,
                    cellRenderer: buttonCellRenderer,
                    sortable: false,
                    filter: false,
                },
                {
                    field: "sku",
                    headerName: "Child SKU",
                    filter: true,
                },
                {
                    field: "epid",
                    headerName: "ASIN",
                    filter: true,
                },
            ],
            pagination: false,
            defaultColDef: {
                filter: 'agTextColumnFilter',
                floatingFilter: false,
                filterParams: {
                    caseSensitive: false,
                    excelMode: "windows",
                },
            },
            onGridReady: function(params) {
                // Store gridApi on the global window object to access it outside
                window.gridApi = params.api;
            },
        };

        function bracketsFormatter(params) {
            return '(' + params.value + ')';
        }

        function currencyFormatter(params) {
            return formatNumber(params.value);
        }

        function formatNumber(number) {
            return Math.floor(number).toLocaleString();
        }

        function removeNumberFromStage(params) {
            return params.value.replace(/1\.|2\.|3\.|4\.|5\.|6\.|7\.|8\./g, "");
        }


        function onFilterTextBoxChanged() {
            gridApi.setGridOption("quickFilterText", document.getElementById("filter-text-box").value);
        }

        document.addEventListener("DOMContentLoaded", function() {
            const myGridElement = document.querySelector('#myGrid');
            gridApi = agGrid.createGrid(myGridElement, gridOptions);

            let newData = @json($data);

            newData.then((response) => response.json()).then((data) => gridApi.setGridOption("rowData", data));
        });
    </script>


@endsection
