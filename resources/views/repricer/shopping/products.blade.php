@extends('layouts.repricer')

@section('title', 'Products Pick - G Shopping')

@section('repricer-search-form')
    <form name="listProductForm" method="POST" action="{{ route('shopping.listProducts') }}"
        class="row g-2 align-items-center mb-3">
        @csrf
        <div class="col-12 col-lg-2 col-md-2 col-sm-5">
            <select name="mktplace" class="form-select">
                <option value="" selected disabled> Select </option>
                <option @selected(($mktplace ?? null) == "temu") value="temu">Temu</option>
                <option @selected(($mktplace ?? null) == "bestbuy") value="bestbuy">Best Buy</option>
                <option @selected(($mktplace ?? null) == "aliexpress") value="aliexpress">Ali Express</option>
                <option @selected(($mktplace ?? null) == "Tiktok Shop") value="Tiktok Shop">Tiktok Shop</option>
                <option @selected(($mktplace ?? null) == "shopify") value="shopify">GShopping/Shopify</option>
                <option @selected(($mktplace ?? null) == "reverb") value="reverb">Reverb</option>
                <option @selected(($mktplace ?? null) == "shein") value="shein">Shein</option>
                <option @selected(($mktplace ?? null) == "macy") value="macy">Macy's (Soon)</option>
            </select>
        </div>
        <div class="col-12 col-lg-3 col-md-4 col-sm-5">
            <input value="{{ $query ?? '' }}" name="query" type="text" class="form-control"
                placeholder="Please Type Here..." />
        </div>
        <div class="col-12 col-lg-2 col-md-4 col-sm-4">
            <button type="submit" class="btn btn-primary w-100">
                Search
                <img style="margin-left:5px;margin-right:5px;padding:5px;background:white;border-radius:100%" width="30px"
                    src="/shopping.png">
                Shopping
            </button>
        </div>
        @if (isset($data))
            <div class="col-12 col-lg-2 col-md-4 col-sm-4">
                <div class="form-floating">
                    <select name="sku" class="select2">
                        @if (isset($skus))
                            <option value="" selected disabled> --SELECT SKU-- </option>
                            @foreach ($skus as $s)
                                <option value="{{ $s->sku }}">{{ $s->sku }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
        @endif
    </form>

    <div class="row mt-4">
        @if (isset($data))
            <h4> All Search Results For: <span class="text-primary">{{ $query ?? '' }}</span> </h4>
            @foreach ($data as $d)
                @if(!str_contains($d['title'], '5 Core') && !str_contains($d['title'], '5Core') && !str_contains($d['title'], '5 core') && !str_contains($d['title'], '5core') && !str_contains($d['title'], '5 CORE'))
                    <div id="pid_{{ $d['immersive_product_page_token'] ?? null }}" class="col-xl-2 col-md-4 col-sm-6 col-12 my-2">
                        <div class="card h-100 d-flex flex-column">
                            <div class="image-wrapper">
                                <img src="{{ $d['thumbnail'] }}" class="card-img-top product-img" alt="{{ $d['title'] }}">
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-truncate">
                                    {{ $d['title'] }}
                                </h5>
                                <h6 class="card-subtitle mb-2 text-muted">
                                    <span class="text-primary"> Sold By: </span> {{ $d['source'] }}
                                </h6>
                                <h6 class="card-subtitle mb-2 text-muted">
                                    <span class="text-primary"> Sales Price: </span> ${{ $d['extracted_price'] }}
                                </h6>

                                <div class="d-flex gap-2">
                                    <button type="button"
                                        onclick="addToCompare('{{ $mktplace }}','{{ $d['immersive_product_page_token'] ?? null }}')"
                                        class="btn btn-primary flex-fill">
                                        <i class="ph-duotone ph-stack-plus"></i>
                                    </button>
                                    <button type="button"
                                        onclick="copyPid('{{ $mktplace }}','{{ $d['immersive_product_page_token'] ?? null }}')"
                                        class="btn btn-outline-info">
                                        <i class="ph-duotone ph-copy"></i>
                                    </button>
                                </div>


                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        @endif
    </div>

    <script>
        function addToCompare(mkt, pid) {
            var sku = $("select[name='sku']").find('option:selected').val();

            $.ajax({
                url: "{{ route('shopping.addToCompare') }}",
                type: "POST",
                data: {
                    "_token": "{{ csrf_token() }}",
                    "sku": sku,
                    "pid": pid,
                    "mkt": mkt,
                },
                success: function (info) {
                    if (info.status == 200) {
                        $("#pid_" + pid).attr('disabled', 'disabled');
                        $("#pid_" + pid).remove();
                        notyfSuccess('Added to Compare');
                    }
                },
                error: function (err) {
                    if (err.status === 422) {
                        // Laravel validation errors
                        let errors = err.responseJSON.errors;
                        let messages = [];
                        $.each(errors, function (key, value) {
                            messages.push(value[0]); // take first error message
                        });
                        notyfError(messages.join("\n"));
                    } else {
                        notyfError('Something went wrong. Please try again.');
                    }
                }
            });
        }


        function copyPid(pid) {
            // Use Clipboard API if available
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(pid).then(() => {
                    notyfSuccess("PID copied");
                }).catch(err => {
                    console.error("Could not copy PID: ", err);
                });
            } else {
                // Fallback for older browsers
                let tempInput = document.createElement("input");
                tempInput.value = pid;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand("copy");
                document.body.removeChild(tempInput);
                notyfSuccess("PID copied");
            }
        }
    </script>

    <style>
        .image-wrapper {
            width: 100%;
            height: 200px;
            /* ✅ Common image height */
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            background: #ffffff;
        }

        .product-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
    </style>



    <script>
        $(document).ready(function () {
            $(document).on("submit", "form[name='listProductForm']", function () {
                $("button[type='submit']").attr('disabled', 'disabled');
            });
        });
    </script>
@endsection