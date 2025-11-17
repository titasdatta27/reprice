@extends('layouts.master')

@section('title', 'Ebay Automated Insights')

@section('main')
    <script>
        $(document).ready(function() {
            // $("#zoomBtn").on("click", function(){
            setInterval(() => {

                $("body").css("zoom", "85%");
            }, 1100);
            // });
        });
    </script>
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h4> AI Automation - Ebay </h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <div id="myGrid" class="ag-theme-quartz" style="height: 65vh"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        let columnDefs = [{
                field: "parent",
                headerName: "Parent",
                filter: true
            },
            {
                field: "sku",
                headerName: "SKU",
                filter: true
            },
            {
                field: "inv",
                headerName: "INV",
                filter: true
            },
            {
                field: "impressions",
                headerName: "Page Views",
                filter: true
            },
            {
                field: "clicks",
                headerName: "Clicks",
                filter: true
            },
            {
                field: "units_sold",
                headerName: "Units Sold",
                filter: true
            },
            {
                field: "profit",
                headerName: "PFT",
                filter: true
            },
            {
                field: "our_price",
                headerName: "Price",
                filter: true
            },
            {
                field: "cvr",
                headerName: "CVR%",
                filter: true
            },
            {
                field: "id",
                headerName: "Comp.",
                cellRenderer: function(params) {
                    return `${params.data.min_comp} - ${params.data.avg_comp}`;
                },
                filter: true
            },
            {
                field: "ad_spends",
                headerName: "AD Spend",
                cellRenderer: function(params) {
                    let color;
                    if (params.data.campaign_status == 0) {
                        color = 'red';
                    } else if (params.data.campaign_status == 1) {
                        color = 'green';
                    }
                    return `${params.value} <span style="display: inline-block;width: 10px;height: 10px;background: ${color};border-radius: 50%"></span>`;
                },
                filter: true
            },
            {
                field: "price_action",
                headerName: "Price",
                pinned: "right",
                cellRenderer: function(params) {
                    let src = "";

                    if (params.value == "decrease_price") {
                        src = "/icons/decrease.png";
                    } else if (params.value == "increase_price") {
                        src = "/icons/increase.png";
                    } else if (params.value == "no_change") {
                        src = "/icons/ok.png";
                    } else if (params.value == "match_min_competitor") {
                        src = "/icons/match.png";
                    }

                    return `<img src="${src}" style="width:40px;height:40px">`;
                },
                filter: true
            },
            {
                field: "ad_action",
                headerName: "Campaign",
                pinned: "right",
                cellRenderer: function(params) {
                    let src = "";

                    if (params.value == "decrease_ad_budget") {
                        src = "/icons/decrease.png";
                    } else if (params.value == "increase_ad_budget") {
                        src = "/icons/increase.png";
                    } else if (params.value == "maintain_ad_budget") {
                        src = "/icons/maintain.png";
                    } else if (params.value == "start_ads") {
                        src = "/icons/play.png";
                    } else if (params.value == "pause_ads") {
                        src = "/icons/pause.png";
                    }

                    return `<img src="${src}" style="width:40px;height:40px">`;
                },
                filter: true
            },
            {
                field: "confidence",
                headerName: "Confidence",
                cellRenderer: function(params) {
                    let bg = "";

                    if (params.value == "high") {
                        bg = "danger";
                    } else if (params.value == "medium") {
                        bg = "warning";
                    } else if (params.value == "low") {
                        bg = "success";
                    }

                    return `<span class="badge text-uppercase bg-${bg}">${params.value}</span>`;
                },
                filter: true
            },
            {
                field: "summary",
                headerName: "Summary",
                pinned: "right",
                cellRenderer: function(params) {
                    return `<button onclick="viewSummary('${params.value}')" class="btn btn-light btn-sm" data-summary="${params.value}"> View </button>`;
                },
                filter: true
            },
            {
                field: "id",
                headerName: "Accept",
                pinned: "right",
                cellRenderer: function(params) {
                    let priceBtn = `<button class="btn btn-light btn-sm"> Price </button>`;
                    let adsBtn = `<button class="btn btn-light btn-sm"> AD </button>`;

                    return `${priceBtn} ${adsBtn} `;
                },
                filter: true
            },
        ];


        const gridOptions = {
            getRowStyle: params => {
                // ✅ If SKU contains "Parent"
                if (params.data && params.data.sku && params.data.sku.toString().includes("Parent")) {
                    return {
                        background: '#f0fdff', // light blue shade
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
            defaultExcelExportParams: {
                exportAsExcelTable: true,
            },
            enableRangeSelection: true,
            rowSelection: 'multiple',
            columnMenu: 'new',
            animateRows: true,
            statusBar: {
                statusPanels: [{
                        statusPanel: "agTotalAndFilteredRowCountComponent",
                        align: "left"
                    },
                    {
                        statusPanel: "agTotalRowCountComponent",
                        align: "left"
                    },
                    {
                        statusPanel: "agFilteredRowCountComponent"
                    },
                    {
                        statusPanel: "agSelectedRowCountComponent"
                    },
                    {
                        statusPanel: "agAggregationComponent"
                    },
                ],
            },
            enableCellChangeFlash: true,
            enableCellExpressions: true,
            detailRowAutoHeight: true,

            // ✅ Keep this INSIDE gridOptions
            onGridReady: function(params) {
                gridApi = params.api;

                // Apply default filter after data is rendered
            }
        };



        document.addEventListener("DOMContentLoaded", function() {
            const myGridElement = document.querySelector('#myGrid');
            gridApi = agGrid.createGrid(myGridElement, gridOptions);

            let newData = @json($data);

            // newData.then((response) => response.json()).then((data) => gridApi.setGridOption("rowData", data));
        });
    </script>
    <script>
        function viewSummary(summary) {
            $("#showSummaryModel").modal('show');
            $(".appendSummary").html(summary);
        }
    </script>
    <div class="modal fade" id="showSummaryModel" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">
                        AI Recommendation
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div style="font-family:Courier Prime;font-size:24px" class="appendSummary"></div>
                </div>
            </div>
        </div>
    </div>
@endsection
