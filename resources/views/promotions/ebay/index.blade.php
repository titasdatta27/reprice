@extends('layouts.repricer')

@section('title', 'Ebay One - Promotions Mgmt')

@section('repricer-scripts')

    <script>
        function buttonCellRenderer() {

        }
        let columnDefs = [{
                field: "id",
                headerName: "Actions",
                width: 140,
                pinned: "left",
                cellRenderer: buttonCellRenderer,
                filter: false,
            },
            {
                field: "campaign_id",
                headerName: "Campaign ID",
                filter: true
            },
            {
                field: "campaign_name",
                headerName: "Campaign Name",
                filter: true
            },
            {
                field: "funding_model",
                headerName: "Funding Model",
                valueGetter: function(params) {
                    if (params.data.funding_strategy === "COST_PER_SALE") {
                        return "General";
                    } else {
                        return "Priority";
                    }
                },
                filter: true,
            },
            {
                field: "campaign_status",
                headerName: "Status",
                filter: true
            },
            {
                field: "ad_id",
                headerName: "AD ID",
                filter: true
            },
            {
                field: "bid_percentage",
                headerName: "Bid Percentage",
                filter: true
            },
            {
                field: "suggested_bid",
                headerName: "Sugg. Bid",
                filter: true
            },
            {
                field: "listing_id",
                headerName: "Item ID",
                filter: true
            },
            {
                field: "title",
                headerName: "Title",
                filter: true
            },
        ];
        const gridOptions = {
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
@endsection

@section('extras')
    <div class="row">
        <div class="col">
            <!-- Example split danger button -->
            <div class="btn-group">
                <button type="button" class="btn btn-danger">
                    Create New Campaign
                </button>
                <button type="button" class="btn btn-danger dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <span class="visually-hidden">Toggle Dropdown</span>
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item" href="#">
                            General Promotion
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="#">
                            Priority Promotion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <div class="row my-2">
        <div class="col">
            <div class="table-responsive">
                <div id="myGrid" class="ag-theme-quartz" style="height: 65vh"></div>
            </div>
        </div>
    </div>
@endsection
