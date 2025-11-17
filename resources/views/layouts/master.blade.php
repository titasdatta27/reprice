<!doctype html>
<html lang="en" class=" layout-navbar-fixed layout-menu-fixed layout-compact layout-menu-collapsed" dir="ltr"
    data-skin="default" data-bs-theme="light" data-assets-path="/assets/" data-template="vertical-menu-template">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <title>
        @yield('title') | {{ config('app.name') }}
    </title>

    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/duotone/style.css" />


    <link rel="icon" type="image/x-icon" href="/assets/img/favicon/favicon.ico" />


    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:ital,wght@0,400;0,700;1,400;1,700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="/assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="/assets/vendor/libs/pickr/pickr-themes.css" />
    <link rel="stylesheet" href="/assets/vendor/css/core.css" />
    <link rel="stylesheet" href="/assets/css/demo.css" />
    <link rel="stylesheet" href="/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="/assets/vendor/libs/apex-charts/apex-charts.css" />
    <link rel="stylesheet" href="/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <script src="/assets/vendor/js/helpers.js"></script>

    {{--
    <script src="/assets/vendor/js/template-customizer.js"></script> --}}
    <script src="/assets/js/config.js"></script>
    <script src="/ag.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/notyf/3.10.0/notyf.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/notyf/3.10.0/notyf.min.js"></script>
    <script src="https://unpkg.com/slim-select@latest/dist/slimselect.js"></script>
    <link href="https://unpkg.com/slim-select@latest/dist/slimselect.css" rel="stylesheet">
    </link>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new SlimSelect({
                select: '.select2',
                settings: {
                    placeholderText: '-- SELECT SKU --', // Optional
                    allowDeselect: true,                 // Optional
                    searchPlaceholder: 'Search SKU...',  // Optional
                }
            })
        })
    </script>
    <script>
        setTimeout(() => {
            $(".layout-menu-toggle").click();
        }, 500);
    </script>
    <style>
        .btn-group {
            /* border: .5px solid black; */
        }
    </style>
    <style>
        .ag-ltr .ag-cell {
            color: black !important;
            font-weight: 600 !important;
            font-size: 18px !important;
        }

        .bg-pink {
            background: pink !important;
        }

        .text-dark {
            color: black !important;
        }

        .text-light {
            color: #fff !important;
        }

        body {
            font-family: 'Figtree', sans-serif !important;
        }
    </style>

    <script>
        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
        const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
    </script>
</head>

<body>
    @include('includes.scripts')

    <div class="modal fade" id="rateLimitInfoModal" tabindex="-1" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">
                        API Rate Limit Information
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th> API </th>
                                            <td> <span class="apiName"></span> </td>
                                        </tr>
                                        <tr>
                                            <th> 24-Hour Limit Allowed </th>
                                            <td> <span class="apiLimitAllowed"></span> </td>
                                        </tr>
                                        <tr>
                                            <th> 24-Hour Limit Used </th>
                                            <td> <span class="apiLimitUsed"></span> </td>
                                        </tr>
                                        <tr>
                                            <th> Limit Reset At </th>
                                            <td> <span class="apiLimitResetAt"></span> </td>
                                        </tr>
                                        <tr>
                                            <th> Reset Rolling Period </th>
                                            <td> <span class="apiLimitResetRollingPeriod"></span> </td>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="thumbnailModel" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">
                        Preview Image
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col">
                            <center>
                                <img style="max-width: 100%;max-height: 80vh;height: auto;object-fit: contain;border-radius: 8px;  "
                                    src="" alt="" class="thumbnailImg">
                            </center>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="layout-wrapper layout-content-navbar  ">
        <div class="layout-container">

            @include('includes.aside')

            <div class="menu-mobile-toggler d-xl-none rounded-1">
                <a href="javascript:void(0);"
                    class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
                    <i class="ti tabler-menu icon-base"></i>
                    <i class="ti tabler-chevron-right icon-base"></i>
                </a>
            </div>
            <!-- / Menu -->



            <!-- Layout container -->
            <div class="layout-page">





                <!-- Navbar -->

                @include('includes.nav')

                <!-- / Navbar -->



                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->
                    <div class="container-xxl flex-grow-1 container-p-y">
                        @yield('main')
                    </div>
                    <!-- / Content -->




                    <!-- Footer -->
                    @include('includes.footer')
                    <!-- / Footer -->


                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>



        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>


        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>

    </div>





    <!-- Core JS -->
    <!-- build:js assets/vendor/js/theme.js  -->


    <script src="/assets/vendor/libs/jquery/jquery.js"></script>

    <script src="/assets/vendor/libs/popper/popper.js"></script>
    <script src="/assets/vendor/js/bootstrap.js"></script>
    <script src="/assets/vendor/libs/node-waves/node-waves.js"></script>



    <script src="/assets/vendor/libs/@algolia/autocomplete-js.js"></script>

    <script src="/assets/vendor/libs/pickr/pickr.js"></script>



    <script src="/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>


    <script src="/assets/vendor/libs/hammer/hammer.js"></script>

    <script src="/assets/vendor/libs/i18n/i18n.js"></script>


    <script src="/assets/vendor/js/menu.js"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
    <script src="/assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>

    <!-- Main JS -->

    <script src="/assets/js/main.js"></script>


    <!-- Page JS -->
    <script src="/assets/js/app-ecommerce-dashboard.js"></script>

</body>

</html>

<!-- beautify ignore:end -->