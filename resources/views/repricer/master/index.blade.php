@extends('layouts.repricer')

@section('title', 'LMP Master')

@section('desc')
    <span class="text-primary"> Last Sync: </span> {{ $syncTiming ?? 'NA' }}
    <style>
        table {
            border: 1px solid black;
        }
    </style>
    <script>
        $(document).ready(function () {
            // $("#zoomBtn").on("click", function(){
            setInterval(() => {

                $("body").css("zoom", "85%");
            }, 1100);
            // });
        });
    </script>
@endsection

@section('extras')
    @if (is_null(request()->query('nrl')))
        <a href="?nrl=1"> Include 0 INV Items </a>
    @else
        <a href="?"> Show Only Non-0 INV Items </a>
    @endif
    @php
        $api_calls = false;
    @endphp
    <div class="d-flex my-2">
        <div>
            <button onclick="location.href='?sku={{ $index - 1 }}'" class="btn btn-light rounded-pill p-2 mx-1">
                <i class="ph ph-skip-back"></i>
            </button>
            @if (request()->sku >= 0 && !is_null(request()->sku))
                <button onclick="location.href='?sku'" class="btn btn-light rounded-pill p-2 mx-1">
                    <i class="ph-duotone ph-arrows-clockwise"></i>
                </button>
            @endif
            @if (is_null(request()->sku))
                <button onclick="location.href='?sku=0'" class="btn btn-light rounded-pill p-2 mx-1">
                    <i class="ph-duotone ph-play"></i>
                </button>
            @endif
            <button @if (is_null($filterSKU) && (int) request()->sku >= $maxKeys) disabled @endif
                onclick="location.href='?sku={{ $index + 1 }}'" class="btn btn-light rounded-pill p-2 mx-1">
                <i class="ph ph-skip-forward"></i>
            </button>
        </div>
        <div class="ms-2">
            @php
                $query = request()->query(); // Get all existing query parameters
                $mode = request('mode'); // Current mode value
            @endphp

            <div class="btn-group">
                <a class="btn {{ $mode === 'sku' ? 'btn-primary' : 'btn-outline-primary' }}"
                    href="{{ request()->fullUrlWithQuery(array_merge($query, ['mode' => 'sku'])) }}">
                    Only SKU
                </a>

                <a class="btn btn-outline-primary {{ is_null($mode) ? 'active' : '' }}" href="{{ request()->url() }}">
                    Both
                </a>
            </div>
        </div>
        <div class="ms-2">
            <input oninput="onFilterTextBoxChanged()" id="filter-text-box" placeholder="Search Anything..." type="text"
                class="form-control">
        </div>
    </div>
@endsection

@section('repricer-scripts')
    <script>
        $(document).ready(function () {
            $(document).on("input change", "input.price, input.lp, input.ship, input.percent", function () {
                var $row = $(this).closest("tr");

                var percent = parseFloat($row.find(".percent").val()) || 0;
                var lp = parseFloat($row.find(".lp").val()) || 0;
                var ship = parseFloat($row.find(".ship").val()) || 0;
                var sprice = parseFloat($row.find(".price").val()) || 0;

                var sprofit = 0;
                var sroi = 0;

                if (sprice > 0) {
                    sprofit = (((sprice * (percent / 100)) - lp - ship) / sprice) * 100;
                    sroi = lp > 0 ? (((sprice * (percent / 100)) - lp - ship) / lp) * 100 : 0;
                }

                // Round & update
                $row.find(".sprofit").val(Math.round(sprofit));
                $row.find(".sroi").val(Math.round(sroi));

                // Color function
                function applyColor($input, bg, fg) {
                    $input.css({
                        "background-color": bg,
                        "color": fg,
                        "font-weight": "bold"
                    });
                }

                // --- SProfit Color ---
                let $spInput = $row.find(".sprofit");
                if (sprofit >= 0 && sprofit < 10) applyColor($spInput, "red", "white");
                else if (sprofit >= 10 && sprofit < 15) applyColor($spInput, "yellow", "black");
                else if (sprofit >= 15 && sprofit < 20) applyColor($spInput, "blue", "white");
                else if (sprofit >= 20 && sprofit <= 40) applyColor($spInput, "green", "white");
                else if (sprofit > 40) applyColor($spInput, "pink", "black");
                else applyColor($spInput, "", "");

                // --- SROI Color ---
                let $srInput = $row.find(".sroi");
                if (sroi >= 0 && sroi < 50) applyColor($srInput, "red", "white");
                else if (sroi >= 50 && sroi < 75) applyColor($srInput, "yellow", "black");
                else if (sroi >= 75 && sroi < 100) applyColor($srInput, "green", "white");
                else if (sroi >= 100) applyColor($srInput, "pink", "black");
                else applyColor($srInput, "", "");
            });

        });


        getApiRateLimitStats('browse', 'buy');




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

        function deleteLmp(id) {
            if (confirm("Are you sure?")) {
                $.ajax({
                    url: "/repricer/amazon/delete",
                    type: "DELETE",
                    data: {
                        "id": id,
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function (info) {
                        location.reload();
                    }
                });
            }
        }

        function handleLmpViewClick(sku) {
            $.ajax({
                url: "{{ route('amazon.listLMPs') }}",
                type: "GET",
                data: {
                    "sku": sku,
                },
                success: function (info) {
                    $(".viewLMPTbody").html("");
                    let sr = 0;
                    $.each(info.data, function (key, item) {
                        sr = sr + 1;
                        $(".viewLMPTbody").append(`
                            <tr>
                                <td>` + sr + `</td>
                                <td>` + item.sku + `</td>
                                <td>` + item.price + `</td>
                                <td> <a target="_BLANK" href="https://amazon.com/dp/` + item.epid + `"> Click </a></td>
                                <td> <button onclick="listLmps('` + item.sku + `')" class="btn btn-danger rounded-pill p-2"><i class="ph ph-trash"></i></button></td>
                                </tr>
                            `);
                    });
                },
                error: function (err) { },
            });
        }

        function listLmps(sku) {
            $.ajax({
                url: "{{ route('masters.all') }}",
                type: "GET",
                data: {
                    "sku": sku,
                },
                success: function (info) {
                    $("#allLmpModal").modal('show');
                    $(".allLmpTbody").html("");
                    var i = 1;

                    $.each(info.data, function (marketplace, items) {
                        $.each(items, function (index, item) {
                            let linkHtml = item.link ?
                                `<a href="${item.link}" target="_blank">Click</a>` : '';
                            $(".allLmpTbody").append(`
                            <tr>
                                <td>${i}</td>
                                <td>${marketplace}</td>
                                <td>${item.epid ?? ''}</td>
                                <td>${item.price}</td>
                                <td>${linkHtml}</td>
                            </tr>
                        `);
                            i++;
                        });
                    });
                }
            });
        }


        function handleLmpUpdateClick(sku) {
            $.ajax({
                url: "/get-metrics-for-sprice",
                type: "GET",
                data: {
                    sku: sku
                },
                dataType: "json",
                success: function (info) {
                    if (!info || !info.data) {
                        console.error("Invalid response:", info);
                        return;
                    }

                    // Loop each table row
                    $(".pushPriceTbody tr").each(function () {
                        let row = $(this);
                        let mkt = row.find("input[name='price[]']").data("mkt"); // 'amazon' or 'ebay'
                        let item = info.data[mkt];

                        if (item) {
                            row.find("input[name='sku[]']").val(item.sku);
                            row.find("input[name='lp[]']").val(item.lp);
                            row.find("input[name='price[]']").val(item.lmp);
                            row.find("input[name='ship[]']").val(item.ship);
                            row.find("input[name='percent[]']").val(item.percent);
                        }
                    });

                    $("input[name='price[]']").trigger('change');

                    // set SKU if input exists
                    $("input[name='sku']").val(sku);

                    console.log("Metrics updated for SKU:", sku, info.data);
                },
                error: function (xhr, status, error) {
                    console.error("Error fetching metrics:", error);
                }
            });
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
            field: "ov_l30",
            headerName: "L30",
            filter: true
        },
        {
            field: "ov_dil",
            headerName: "DIL",
            filter: true,
            cellRenderer: function (params) {
                let value = params.value || 0;

                let bg = "";
                let fg = "dark"; // default text color

                if (value < 16.66) {
                    bg = "";
                    fg = "red";
                } else if (value >= 16.66 && value < 25) {
                    bg = "yellow";
                    fg = "black";
                } else if (value >= 25 && value < 50) {
                    bg = "";
                    fg = "green";
                } else if (value >= 50) {
                    bg = "magenta";
                    fg = "white";
                } else {
                    bg = "";
                    fg = "red";
                }

                return `
                        <span style="padding:3.5px;background:${bg};color:${fg};font-weight:bolder">
                            ${value}%
                        </span>
                    `;
            }
        },

        {
            field: "pfrt",
            headerName: "PFT%",
            cellRenderer: function (params) {
                let value = params.value || 0;

                let bg = "";
                let fg = "dark"; // default text color

                if (value < 10) {
                    bg = "";
                    fg = "red";
                } else if (value >= 10 && value < 15) {
                    bg = "yellow";
                    fg = "black";
                } else if (value >= 15 && value < 20) {
                    bg = "";
                    fg = "blue";
                } else if (value >= 20 && value < 40) {
                    bg = "";
                    fg = "darkgreen";
                } else if (value >= 40) {
                    bg = "magenta";
                    fg = "white";
                }

                return `
                                <span style="padding:3.5px;background:${bg};color:${fg};font-weight:bolder">
                                    ${value}%
                                </span>
                            `;
            },
            filter: true
        },
        {
            field: "our_price",
            headerName: "OUR Price",

            valueGetter: function (params) {
                const our = parseFloat(params.data.our_price);
                const lmp = parseFloat(params.data.lowest_price);
                if (!lmp || isNaN(lmp)) return null;
                return (our > lmp) ? "Red" : (our < lmp) ? "Green" : null;
            },

            headerValueGetter: function (params) {
                return `OPrice. ({{ $greaterThanLmp }})`;
            },

            cellRenderer: function (params) {
                const our = parseFloat(params.data.our_price);
                const lmp = parseFloat(params.data.lowest_price);
                const showDot = lmp && !isNaN(lmp);
                const color = (our > lmp) ? "red" : (our < lmp) ? "green" : "gray";

                return `
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                                <span style="font-weight:bold;">${params.data.our_price}</span>

                                ${showDot ? `<div style="width:10px;height:10px;border-radius:50%;background:${color};"></div>` : ''}

                                <button 
                                    onclick="handleLmpUpdateClick('${params.data.sku}')"
                                    data-sku="${params.data.sku}"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#updateLMPModel" 
                                    title="SYNC LMP With Marketplace" 
                                    data-lowest="${params.data.lmp1}"
                                    class="btn btn-sm btn-light text-info rounded-pill p-0"> 
                                    <i class="ph ph-arrows-clockwise"></i> 
                                </button>
                            </div>
                        `;
            },

            filter: 'agSetColumnFilter',
            filterParams: {
                values: ["Red", "Green"], // only show Red/Green filter options
                suppressMiniFilter: true // hide search box in filter menu
            }
        },



        {
            field: "amz_price",
            headerName: "AMZ",
            cellRenderer: function (params) {
                if (params.value > 0) {
                    return params.value;
                }
            },
            filter: true,
        },

        {
            field: "ebay_lmp",
            headerName: "Ebay",
            cellRenderer: function (params) {
                if (params.value > 0) {
                    return params.value;
                }
            },
            filter: true,
        },

        {
            field: "walmart_lmp",
            headerName: "Walm",
            filter: true,
        },
        {
            field: "google_lmp",
            headerName: "Google",
            filter: true,
        },
        {
            field: "temu_lmp",
            headerName: "Temu",
            filter: true,
        },
        {
            field: "bestbuy_lmp",
            headerName: "BBuy",
            filter: true,
        },
        // {
        //     field: "lowest_mktplace",
        //     headerName: "LMP Mkt",
        //     cellRenderer: function(params) {
        //         let logoArray = {
        //             'Amazon': '/amz.png',
        //             'eBay': '/ebay.webp',
        //             'Our Price': '/assets/img/favicon.avif'
        //         };

        //         return logoArray[params.value] ?
        //             '<img src="' + logoArray[params.value] + '" style="height:40px;" />' :
        //             'NA';
        //     },
        //     filter: true,
        // },

        // {
        //     field: "lowest_price",
        //     headerName: "LMP",
        //     filter: false,
        // },

        {
            field: "id",
            headerName: "Action",
            cellRenderer: function (params) {
                return `<button onclick="listLmps('` + params.data.sku +
                    `')" style="width:25px;height:25px;padding:10px" class="btn btn-danger rounded-pill"> <i class="ph ph-eye"></i> </button>`;
            },
            filter: false,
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
            onGridReady: function (params) {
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

        document.addEventListener("DOMContentLoaded", function () {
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
                                        <td><input step="any" type="number" name="percent[]" class="form-control percent">
                                        </td>
                                        <td><input step="any" type="number" name="price[]" class="form-control price"
                                                data-mkt="amazon"></td>
                                        <td><input type="text" name="sprofit[]" class="form-control sprofit" readonly>
                                        </td>
                                        <td><input type="text" name="sroi[]" class="form-control sroi" readonly></td>
                                    </tr>
                                    <tr>
                                        <th>2</th>
                                        <th><img style="width:45px" src="/ebay.webp" alt=""></th>
                                        <td><input step="any" type="text" name="sku[]" class="form-control sku"></td>
                                        <td><input step="any" type="number" name="lp[]" class="form-control lp">
                                        </td>
                                        <td><input step="any" type="number" name="ship[]" class="form-control ship"></td>
                                        <td><input step="any" type="number" name="percent[]" class="form-control percent">
                                        </td>
                                        <td><input step="any" type="number" name="price[]" class="form-control price"
                                                data-mkt="ebay"></td>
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