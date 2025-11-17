@extends('layouts.repricer')

@section('title', 'SKUs With Missing EPIDs - '.request()->query('store'))

@section('extras')
    @php
        $api_calls = false;
    @endphp
@endsection

@section('repricer-scripts')
    <script>
        let columnDefs = [{
                field: "sku",
                headerName: "Parent",
                filter: true
            },

        ];





        const gridOptions = {
            rowHeight: 50,
            getRowStyle: params => {
                // ✅ If SKU contains "Parent"
                if (params.data.sku && params.data.sku.toString().includes("Parent")) {
                    return {
                        background: '#f0fdff', // light red/pink shade
                        fontWeight: 'bold'
                    };
                }
                return null;
            },
            columnDefs: columnDefs,
            rowData: @json($data),
            defaultColDef: {
                sortable: true,
                filter: 'agMultiColumnFilter',
                filterParams: {
                    caseSensitive: false,
                    excelMode: "windows",
                },
                enableRowGroup: true,
                cellClass: ['text-center', 'align-middle'],
                enablePivot: true,
            },
            enableRangeSelection: true,
            rowSelection: 'multiple',
            autoSizeStrategy: {
                type: "fitCellContents",
            },
            columnMenu: 'new',
            animateRows: true,
            statusBar: {
                statusPanels: [{
                        statusPanel: "agTotalAndFilteredRowCountComponent",
                        align: "left",
                    },
                    {
                        statusPanel: "agTotalRowCountComponent",
                        align: "left",
                    },
                    {
                        statusPanel: "agFilteredRowCountComponent",
                    },
                    {
                        statusPanel: "agSelectedRowCountComponent",
                    },
                    {
                        statusPanel: "agAggregationComponent",
                    },
                ],
            },
            enableCellChangeFlash: true,
            enableCellExpressions: true,
            detailRowAutoHeight: true,
            onGridReady: function(params) {
                gridApi = params.api;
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

            // newData.then((response) => response.json()).then((data) => gridApi.setGridOption("rowData", data));
        });
    </script>
    <div class="modal fade" id="allLmpModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">
                        All LMPs
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table style="border:1px solid black"
                            class="table table-bordered table-stripped table-hover table-responsive table-center">
                            <thead>
                                <tr>
                                    <th style="color: white;padding:10px;" class="bg-primary"> SR </th>
                                    <th style="color: white;padding:10px;" class="bg-primary"> Marketplace </th>
                                    <th style="color: white;padding:10px;" class="bg-primary"> EPID </th>
                                    <th style="color: white;padding:10px;" class="bg-primary"> LMP </th>
                                    <th style="color: white;padding:10px;" class="bg-primary"> Link </th>
                                </tr>
                            </thead>
                            <tbody class="allLmpTbody">

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="allLmpModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">All LMPs</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover table-center">
                            <thead>
                                <tr>
                                    <th class="bg-primary text-white">SR</th>
                                    <th class="bg-primary text-white">Marketplace</th>
                                    <th class="bg-primary text-white">EPID</th>
                                    <th class="bg-primary text-white">LMP</th>
                                    <th class="bg-primary text-white">Link</th>
                                </tr>
                            </thead>
                            <tbody class="allLmpTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Update LMP Modal -->
    <div class="modal fade" id="updateLMPModel" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <form action="{{ route('lmpMaster.updPrice') }}" method="post">
                    @csrf
                    <div class="modal-header">
                        <h1 class="modal-title fs-5">Sync LMP With Marketplace</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>SR</th>
                                        <th>Marketplace</th>
                                        <th>SKU</th>
                                        <th>LP</th>
                                        <th>Ship</th>
                                        <th>%</th>
                                        <th>SPrice</th>
                                        <th>SProfit%</th>
                                        <th>SROI%</th>
                                    </tr>
                                </thead>
                                <tbody class="pushPriceTbody">
                                    <tr>
                                        <th>1</th>
                                        <th><img style="width:45px" src="/amz.png" alt=""></th>
                                        <td><input step="any" type="text" name="sku[]" class="form-control sku">
                                        </td>
                                        <td><input step="any" type="number" name="lp[]" class="form-control lp">
                                        </td>
                                        <td><input step="any" type="number" name="ship[]" class="form-control ship">
                                        </td>
                                        <td><input step="any" type="number" name="percent[]"
                                                class="form-control percent"></td>
                                        <td><input step="any" type="number" name="price[]" class="form-control price"
                                                data-mkt="amazon"></td>
                                        <td><input type="text" name="sprofit[]" class="form-control sprofit" readonly>
                                        </td>
                                        <td><input type="text" name="sroi[]" class="form-control sroi" readonly></td>
                                    </tr>
                                    <tr>
                                        <th>2</th>
                                        <th><img style="width:45px" src="/ebay.webp" alt=""></th>
                                        <td><input step="any" type="text" name="sku[]"
                                                class="form-control sku"></td>
                                        <td><input step="any" type="number" name="lp[]" class="form-control lp">
                                        </td>
                                        <td><input step="any" type="number" name="ship[]"
                                                class="form-control ship"></td>
                                        <td><input step="any" type="number" name="percent[]"
                                                class="form-control percent"></td>
                                        <td><input step="any" type="number" name="price[]"
                                                class="form-control price" data-mkt="ebay"></td>
                                        <td><input type="text" name="sprofit[]" class="form-control sprofit" readonly>
                                        </td>
                                        <td><input type="text" name="sroi[]" class="form-control sroi" readonly></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">SAVE</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('header-component')
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-center">
                    <h5 class="m-0">SKUs With No Competitor's EPIDs </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-stripped">
                            <thead>
                                <tr>
                                    @if (!is_null($missingSkus))
                                        @foreach ($missingSkus as $store => $data)
                                            <th class="fw-bold text-uppercase"> {{ $store }} </th>
                                        @endforeach
                                    @endif
                                </tr>
                                <tr>
                                    @if (!is_null($missingSkus))
                                        @foreach ($missingSkus as $store => $data)
                                            <td>
                                                <a href="/missing-epids?store={{ $store }}">
                                                    {{ $data['missing_count'] ?? 'NA' }}
                                                </a>
                                            </td>
                                        @endforeach
                                    @endif
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
