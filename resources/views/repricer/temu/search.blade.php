@extends('layouts.repricer')

@section('title', 'LMP Grid - TEMU')

@section('repricer-search-form2')
    @php
        $api_calls = false;
    @endphp
@endsection

@section('extras')
    @if (is_null(request()->query('nrl')))
        <a href="?nrl=1"> Include 0 INV Items </a>
    @else
        <a href="?"> Show Only Non-0 INV Items </a>
    @endif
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
            <input oninput="onFilterTextBoxChanged()" id="filter-text-box" placeholder="Search Anything..." type="text"
                class="form-control">
        </div>
    </div>
    <div class="modal fade" id="viewLMPModel" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="row">
                    <div class="col">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr class="bg-primary">
                                        <th style="color: white"> SR </th>
                                        <td style="color: white"> SKU </td>
                                        <td style="color: white"> LMP </td>
                                        <td style="color: white"> Link </td>
                                        <td style="color: white"> Image </td>
                                        <td style="color: white"> Action </td>
                                    </tr>
                                </thead>
                                <tbody class="viewLMPTbody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="updateLMPModel" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('temu.updPrice') }}" method="post">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="exampleModalLabel">Sync LMP With Marketplace</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input hidden type="text" name="percent">
                        <input hidden type="text" name="lp">
                        <input hidden type="text" name="ship">
                        @csrf
                        <div class="row my-2 d-none">
                            <div class="col">
                                <div class="form-floating">
                                    <input name="sku" type="text" class="form-control">
                                    <label for=""> SKU </label>
                                </div>
                            </div>
                        </div>
                        <div class="row my-2">
                            <div class="col">
                                <div class="form-floating">
                                    <input type="number" name="price" class="form-control" step="0.01" min="0">
                                    <label for=""> SPrice </label>
                                </div>
                            </div>

                            <div class="col">
                                <div class="form-floating">
                                    <input readonly type="number" name="sprofit" class="form-control" step="0.01" min="0">
                                    <label for="sprofit"> SProfit % </label>
                                </div>
                            </div>

                            <div class="col">
                                <div class="form-floating">
                                    <input readonly type="number" name="sroi" class="form-control" step="0.01" min="0">
                                    <label for="sroi"> SROI % </label>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary"> SAVE </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('repricer-scripts')
    <script>
        $(document).ready(function () {
            $(document).on("input change", "input[name='price']", function () {
                var percent = 71;
                var lp = parseFloat($("input[name='lp']").val()) || 0;
                var ship = parseFloat($("input[name='ship']").val()) || 0;
                var sprice = parseFloat($(this).val()) || 0;

                var sprofit = 0;
                var sroi = 0;

                if (sprice > 0) {
                    sprofit = (((sprice * (percent / 100)) - lp - ship) / sprice) * 100;
                    sroi = (((sprice * (percent / 100)) - lp - ship) / lp) * 100;

                    $("input[name='sprofit']").val(Math.round(sprofit));
                    $("input[name='sroi']").val(Math.round(sroi));

                    // Helper function for coloring
                    function applyColor($input, $label, bg, fg) {
                        $input.css({
                            "background-color": bg,
                            "color": fg,
                            "font-weight": "bold"
                        });
                        $label.css({
                            "color": fg,
                            "font-weight": "bold"
                        });
                    }

                    // ---- Sprofit color coding ----
                    let $spInput = $("input[name='sprofit']");
                    let $spLabel = $("label[for='sprofit']");
                    if (sprofit >= 0 && sprofit < 10) {
                        applyColor($spInput, $spLabel, "red", "white");
                    } else if (sprofit >= 10 && sprofit < 15) {
                        applyColor($spInput, $spLabel, "yellow", "black");
                    } else if (sprofit >= 15 && sprofit < 20) {
                        applyColor($spInput, $spLabel, "blue", "white");
                    } else if (sprofit >= 20 && sprofit <= 40) {
                        applyColor($spInput, $spLabel, "green", "white");
                    } else if (sprofit > 40) {
                        applyColor($spInput, $spLabel, "pink", "black");
                    } else {
                        applyColor($spInput, $spLabel, "", "");
                    }

                    // ---- SROI color coding ----
                    let $srInput = $("input[name='sroi']");
                    let $srLabel = $("label[for='sroi']");
                    if (sroi >= 0 && sroi < 50) {
                        applyColor($srInput, $srLabel, "red", "white");
                    } else if (sroi >= 50 && sroi < 75) {
                        applyColor($srInput, $srLabel, "yellow", "black");
                    } else if (sroi >= 75 && sroi < 100) {
                        applyColor($srInput, $srLabel, "green", "white");
                    } else if (sroi >= 100) {
                        applyColor($srInput, $srLabel, "pink", "black");
                    } else {
                        applyColor($srInput, $srLabel, "", "");
                    }
                }

                console.log(percent, lp, ship, sprice, sprofit, sroi);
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
                    url: "/repricer/temu/delete/" + id,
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
                url: "{{ route('temu.listLMPs') }}",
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
                                                                <td> <a target="_BLANK" href="` + item.link + `">Click Here </a></td>
                                                                <td> <img style='width:100px;' src="` + item.image + `"/></td>
                                                                <td> <button onclick="deleteLmp('` + item.id + `')" class="btn btn-danger rounded-pill p-2"><i class="ph ph-trash"></i></button></td>
                                                                </tr>
                                                            `);
                    });
                },
                error: function (err) { },
            });
        }

        function handleLmpUpdateClick(sku, lmp, percent, lp, ship) {
            $("input[name='sku']").val(sku);
            $("input[name='percent']").val(percent);
            $("input[name='lp']").val(lp);
            $("input[name='ship']").val(ship);
            $("input[name='price']").val(Math.floor((lmp - 0.01) * 100) / 100);
            $("input[name='price']").trigger('change');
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
            pinned: "left",
            filter: true
        },
        {
            field: "sku",
            headerName: "SKU",
            pinned: "left",
            filter: true
        },
        {
            field: "inv",
            headerName: "INV",
            filter: true
        },

        // Group for Overview
        {
            headerName: "OVERVIEW",
            columnGroupShow: "closed",
            field: "overview",
            children: [{
                field: "ov_l30",
                headerName: "OV L30",
                filter: false
            },
            {
                field: "ov_dil",
                headerName: "OV DIL",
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
                    }

                    return `
                                                <span style="padding:3.5px;background:${bg};color:${fg};font-weight:bolder">
                                                    ${value}%
                                                </span>
                                            `;
                }
            },
            {
                field: "el_30",
                headerName: "AL 30",
                filter: false,
            },
            {
                field: "conversions",
                headerName: "Views",
                filter: false,
            }
            ]
        },
        {
            field: "our_price",
            headerName: "OUR Price",
            pinned: "right",
            headerValueGetter: function (params) {
                return `OPrice. ({{ $greaterThanLmp }})`;
            },

            // return Red or Green for filtering
            valueGetter: function (params) {
                return (params.data.our_price > params.data.lmp1) ? "Red" : "Green";
            },

            cellRenderer: function (params) {
                let color = (params.value === "Red") ? "red" : "green";

                return `
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                            <span>${params.data.our_price}</span>
                                <div style="width:10px;height:10px;border-radius:100%;background:${color}"></div>
                                    <button onclick="handleLmpUpdateClick('${params.data.sku}','${params.data.lmp1}','${params.data.percent}','${params.data.lp}','${params.data.ship}')"
                                        data-sku="${params.data.sku}" data-bs-toggle="modal" data-bs-target="#updateLMPModel" title="SYNC LMP With Marketplace" 
                                        data-lowest="${params.data.lmp1}" class="btn btn-sm btn-light text-info rounded-pill p-0"> 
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
            field: "our_price",
            headerName: "Diff.",
            pinned: "right",
            filter: false,
            cellRenderer: function (params) {
                let oldValue = params.data['lmp1'];
                let newValue = params.value;

                if (!oldValue || oldValue == 0) {
                    return `<div>-</div>`; // avoid divide by zero
                }

                let diffPercent = ((newValue - oldValue) / oldValue) * 100;
                diffPercent = diffPercent.toFixed(2); // keep 2 decimals

                if (diffPercent > 0) {
                    return `<div style="color:red;font-weight:bolder">${Math.abs(Math.floor(diffPercent))}%</div>`;
                } else {
                    return `<div style="color:green;font-weight:bolder">${Math.abs(Math.floor(diffPercent))}%</div>`;
                }
            },
        },

        {
            field: "lmp1",
            headerName: "LMP",
            pinned: "right",
            cellRenderer: function (params) {
                return `
                                                        ` + params.value + `
                                                        <button onclick="handleLmpViewClick('${params.data.sku}')" 
                                                            data-sku="${params.data.sku}"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#viewLMPModel" 
                                                            title="View LMPs" 
                                                            data-lowest="${params.data.lmp1}"
                                                            class="btn btn-sm btn-light rounded-pill text-danger p-0"> 
                                                            <i class="ph ph-tag"></i> 
                                                        </button>
                                                        `;
            },
            filter: true
        },

        // Group for Performance

        {
            field: "cvr",
            headerName: "CVR",
            cellRenderer: function (params) {
                let value = params.value || 0;

                let bg = "";
                let fg = "dark"; // default text color

                if (value < 7) {
                    bg = "";
                    fg = "red";
                } else if (value >= 7 && value < 13) {
                    bg = "darkgreen";
                    fg = "white";
                } else if (value >= 13) {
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
            field: "target_cvr",
            headerName: "TGT CVR",
            editable: true,
            filter: true
        },
        {
            field: "pft",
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
            field: "tprft",
            headerName: "TPFT%",
            cellRenderer: function (params) {
                if (params.value != undefined) {
                    return `
                                                                <span>
                                                                    ${params.value}%
                                                                </span>
                                                            `;
                }
            },
            filter: true
        },
        {
            field: "troi",
            headerName: "TROI%",
            cellRenderer: function (params) {
                if (params.value != undefined) {
                    return `
                                                                <span>
                                                                    ${params.value}%
                                                                </span>
                                                            `;
                }
            },
            filter: true
        }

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
            autoSizeStrategy: {
                type: "fitCellContents",
            },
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
            onGridReady: function (params) {
                gridApi = params.api;
            }
        };




        // defaultColDef: {
        //     sortable: true,
        //     filter: 'agMultiColumnFilter',
        //     filterParams: {
        //         caseSensitive: false,
        //         excelMode: "windows",
        //     },
        //     enableRowGroup: true,
        //     cellClass: ['text-center', 'align-middle'],
        //     enablePivot: true,
        // },
        // enableRangeSelection: true,
        // rowSelection: 'multiple',
        // autoSizeStrategy: {
        //     type: "fitCellContents",
        // },
        // columnMenu: 'new',
        // animateRows: true,
        // statusBar: {
        //     statusPanels: [{
        //             statusPanel: "agTotalAndFilteredRowCountComponent",
        //             align: "left",
        //         },
        //         {
        //             statusPanel: "agTotalRowCountComponent",
        //             align: "left",
        //         },
        //         {
        //             statusPanel: "agFilteredRowCountComponent",
        //         },
        //         {
        //             statusPanel: "agSelectedRowCountComponent",
        //         },
        //         {
        //             statusPanel: "agAggregationComponent",
        //         },
        //     ],
        // },
        // enableCellChangeFlash: true,
        // enableCellExpressions: true,
        // detailRowAutoHeight: true,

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
@endsection