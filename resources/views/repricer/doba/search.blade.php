@extends('layouts.repricer')

@section('title', 'LMP Grid - DOBA')

@section('extras')
    @php
        $api_calls = false;
    @endphp
    <div class="row">
        <div class="col">
            <div class="alert alert-warning">
                <div>
                    Please Note, DOBA LMP Data <strong> isn't connected </strong>to Official <strong>API</strong>, due to
                    API Limitations, Data reflected here is <strong> regulated</strong> internally by 5Core <strong>Team
                        Members</strong>.
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex my-2">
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
        <button @if (is_null($filterSKU) && (int) request()->sku >= $maxKeys) disabled @endif onclick="location.href='?sku={{ $index + 1 }}'"
            class="btn btn-light rounded-pill p-2 mx-1">
            <i class="ph ph-skip-forward"></i>
        </button>
        <button data-bs-toggle="modal" data-bs-target="#addLmpData" class="btn btn-primary rounded-pill px-5 mx-1">
            <i class="ph ph-plus me-2"></i>
            Add Data
        </button>
        <button onclick="window.open('/repricer/doba/sync')" class="btn btn-info rounded-pill px-5 mx-1">
            <i class="ph ph-arrows-clockwise me-2"></i>
            Sync Metrics
        </button>
    </div>
    <div class="modal fade" id="addLmpData" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form action="{{ route('doba.addItem') }}" method="post">
                    @csrf
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="exampleModalLabel">Add LMP Data</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-xl-3 col-lg-4 col-sm-6 col-12">
                                <div class="form-floating">
                                    <input value="{{ old('parent') }}" placeholder="" required name="parent" type="text"
                                        class="form-control">
                                    <label for="parent">Parent</label>
                                </div>
                            </div>
                            <div class="col-xl-3 col-lg-4 col-sm-6 col-12">
                                <div class="form-floating">
                                    <input value="{{ old('sku') }}" placeholder="" required name="sku" type="text"
                                        class="form-control">
                                    <label for="sku">SKU</label>
                                </div>
                            </div>
                            <div class="col-xl-3 col-lg-4 col-sm-6 col-12">
                                <div class="form-floating">
                                    <input value="{{ old('epid') }}" placeholder="" required name="epid" type="text"
                                        class="form-control">
                                    <label for="epid">EPID</label>
                                </div>
                            </div>
                            <div class="col-xl-3 col-lg-4 col-sm-6 col-12">
                                <div class="form-floating">
                                    <input value="{{ old('price') }}" placeholder="" required name="price" type="number"
                                        step="0.01" class="form-control">
                                    <label for="price">Price</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary"> Save </button>
                    </div>
                </form>
            </div>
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
                <form action="{{ route('doba.updPrice') }}" method="post">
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
                                    <input type="number" name="price" class="form-control" step="0.01"
                                        min="0">
                                    <label for=""> SPrice </label>
                                </div>
                            </div>

                            <div class="col">
                                <div class="form-floating">
                                    <input readonly type="number" name="sprofit" class="form-control" step="0.01"
                                        min="0">
                                    <label for="sprofit"> SProfit % </label>
                                </div>
                            </div>

                            <div class="col">
                                <div class="form-floating">
                                    <input readonly type="number" name="sroi" class="form-control" step="0.01"
                                        min="0">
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
        $(document).ready(function() {
            $(document).on("input", "input[name='price']", function() {
                var percent = parseFloat($("input[name='percent']").val()) || 0;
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


        function buttonCellRenderer(params) {
            console.log(params.data);
            return `
                    <button onclick="handleLmpViewClick('${params.data.sku}')" 
                        data-sku="${params.data.sku}"
                        data-bs-toggle="modal" 
                        data-bs-target="#viewLMPModel" 
                        title="View LMPs" 
                        data-lowest="${params.data.lmp1}"
                        class="btn btn-danger rounded-pill p-2"> 
                        <i class="ph ph-tag"></i> 
                    </button>
                    <button onclick="handleLmpUpdateClick('${params.data.epid}','${params.data.lmp1}','${params.data.percent}','${params.data.lp}','${params.data.ship}')" 
                        data-sku="${params.data.sku}"
                        data-bs-toggle="modal" 
                        data-bs-target="#updateLMPModel" 
                        title="SYNC LMP With Marketplace" 
                        data-lowest="${params.data.lmp1}"
                        class="btn btn-info rounded-pill p-2"> 
                        <i class="ph ph-arrows-clockwise"></i> 
                    </button>`;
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

        function deleteLmp(id) {
            if (confirm("Are you sure?")) {
                $.ajax({
                    url: "/repricer/doba/delete/" + id,
                    type: "DELETE",
                    data: {
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function(info) {
                        $(".tr-" + id).remove();
                    },
                    error: function(err) {},
                });
            }
        }

        function handleLmpViewClick(sku) {
            $.ajax({
                url: "{{ route('doba.listLMPs') }}",
                type: "GET",
                data: {
                    "sku": sku,
                },
                success: function(info) {
                    $(".viewLMPTbody").html("");
                    let sr = 0;
                    $.each(info.data, function(key, item) {

                        sr = sr + 1;
                        $(".viewLMPTbody").append(`
                        <tr class="tr-` + item.id + `">
                            <td>` + sr + `</td>
                            <td>` + item.sku + `</td>
                            <td>` + item.price + `</td>
                            <td> <button onclick="deleteLmp('` + item.id + `')" class="btn btn-danger rounded-pill p-2"><i class="ph-duotone ph-trash"></i></button> </td>
                            </tr>
                        `);
                    });
                },
                error: function(err) {},
            });
        }

        function handleLmpUpdateClick(sku, lmp, percent, lp, ship) {
            $("input[name='sku']").val(sku);
            $("input[name='percent']").val(percent);
            $("input[name='lp']").val(lp);
            $("input[name='ship']").val(ship);
            $("input[name='price']").val(Math.floor((lmp - 0.01) * 100) / 100);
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
                field: "id",
                headerName: "Actions",
                width: 140,
                pinned: "left",
                cellRenderer: buttonCellRenderer,
                filter: false,
            },
            {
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

            // Group for Overview
            {
                headerName: "OVERVIEW",
                columnGroupShow: "closed",
                field: "overview",
                children: [{
                        field: "ov_l30",
                        headerName: "OV L30",
                        filter: true
                    },
                    {
                        field: "ov_dil",
                        headerName: "OV DIL",
                        filter: true,
                        cellRenderer: function(params) {
                            let value = parseFloat(params.value) || 0;
                            let bg = "";
                            let fg = "dark"; // default text color

                            if (value < 16.66) {
                                bg = "danger";
                                fg = "light";
                            } else if (value >= 16.66 && value < 25) {
                                bg = "warning";
                                fg = "dark";
                            } else if (value >= 25 && value < 50) {
                                bg = "success";
                                fg = "light";
                            } else if (value >= 50) {
                                bg = "pink";
                                fg = "dark";
                            }

                            return `
            <span class="badge bg-${bg} text-${fg}">
                ${value}
            </span>
        `;
                        }
                    },
                    {
                        field: "el_30",
                        headerName: "EL 30",
                        filter: true
                    },
                    {
                        field: "e_dil",
                        headerName: "E DIL",
                        filter: true
                    }
                ]
            },

            {
                field: "our_price",
                headerName: "OUR Price",
                pinned: "right",
                cellRenderer: function(params) {
                    if (params.value > params.data.lmp1) {
                        return `<div style="display:flex;align-items:center;justify-content:space-around">
                            ${params.value}
                            <div style="width:10px;height:10px;border-radius:100%;margin-left:20px;background:red"></div>
                        </div>`;
                    } else {
                        return `<div style="display:flex;align-items:center;justify-content:space-around">
                            ${params.value}
                            <div style="width:10px;height:10px;border-radius:100%;margin-left:20px;background:green"></div>
                        </div>`;
                    }
                },
                filter: true
            },

            {
                field: "our_price",
                headerName: "Diff.",
                pinned: "right",
                cellRenderer: function(params) {
                    let oldValue = params.data['lmp1'];
                    let newValue = params.value;

                    if (!oldValue || oldValue == 0) {
                        return `<div>-</div>`; // avoid divide by zero
                    }

                    let diffPercent = ((newValue - oldValue) / oldValue) * 100;
                    diffPercent = diffPercent.toFixed(2); // keep 2 decimals

                    if (diffPercent > 0) {
                        return `<div style="color:red;font-weight:bolder">+${diffPercent}%</div>`;
                    } else {
                        return `<div style="color:green;font-weight:bolder">${diffPercent}%</div>`;
                    }
                },
                filter: true
            },

            {
                field: "lmp1",
                headerName: "LMP",
                pinned: "right",
                filter: true
            },

            // Group for Performance
            {
                headerName: "PERFORMANCE",
                marryChildren: true,
                children: [{
                    field: "ov_clicks_l30",
                    headerName: "OV CLICKS L30",
                    filter: true
                }]
            }
        ];


        // Suppose PHP sends $maxEpidCount
        // for (let i = 1; i <= @json($maxEpidCount); i++) {
        //     columnDefs.push({
        //         field: "lmp" + i,
        //         headerName: "LMP " + i,
        //         cellRenderer: function(params) {
        //             let value = params.value ?? ""; // Handle undefined price
        //             let link = params.data["lmp" + i + "_link"] ?? null;
        //             let image = params.data["lmp" + i + "_image"] ?? null;

        //             let html = `${value}`;

        //             // If link exists
        //             if (link) {
        //                 html += `
    //             <a href="${link}" target="_blank" style="cursor:pointer" class="ms-2">
    //                 <i class="ph ph-link"></i>
    //             </a>`;
        //             }

        //             // If image exists
        //             if (image) {
        //                 html += `
    //             <a data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="custom-tooltip" data-bs-title="This top tooltip is themed via CSS variables." href="#" onclick="openImageModal('${image}')" style="cursor:pointer" class="ms-2">
    //                 <i class="ph ph-image"></i>
    //             </a>`;
        //             }

        //             return html;
        //         },
        //         filter: true,
        //     });
        //     columnDefs.push({
        //         field: "lmp" + i,
        //         headerName: "LMP " + i + " Image",
        //         cellRenderer: function(params) {
        //             let image = params.data["lmp" + i + "_image"] ?? null;
        //             let html = ``;
        //             if (image) {
        //                 html += `<img style="height:40px" src="${image}">`;
        //             }

        //             return html;
        //         },
        //     });
        // }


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
