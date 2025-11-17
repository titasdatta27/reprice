<script>
    function delRecord(url) {
        if (confirm("Are you sure??")) {
            $.ajax({
                url: url,
                type: "DELETE",
                data: {
                    "_token": "{{ csrf_token() }}"
                },
                success: function(info) {
                    notyfSuccess("Data Deleted");
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                },
                error: function(err) {

                },
            });
        }
    }

    function editRecord(url) {
        $.ajax({
            url: url,
            type: "GET",
            data: {
                "_token": "{{ csrf_token() }}"
            },
            success: function(info) {
                notyfSuccess("Data Fetched");

                $("#skuEPIDModal").modal('show');

                $.each(info.data, function(key, item) {
                    $("input[name='" + key + "']").val(item);
                });

            },
            error: function(err) {
                if (err.status == 404) {
                    notyfError("Data Doesnt Exists");
                }
            },
        });
    }

    function updateRateLimitHTML(curr, max) {
        $(".remCalls").html(curr);
        $(".maxCalls").html(max);
    }

    function notyfSuccess(msg) {
        var notyf = new Notyf();
        notyf.success(msg);
    }

    function notyfError(msg) {
        var notyf = new Notyf();
        notyf.error(msg);
    }

    function openImageModal(src) {
        $("#thumbnailModel").modal('show');
        $(".thumbnailImg").attr('src', src);
    }

    function submitRepricerForm(form) {
        event.preventDefault();

        // Store original button text
        let $btn = $(form).find("button[type=submit]");
        let originalText = $btn.html();

        // Show loader in button
        $btn.prop("disabled", true)
            .html(
                '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Searching...'
            );

        $("input, select").removeClass('is-invalid');

        $.ajax({
            url: form.action,
            type: "POST",
            data: new FormData(form),
            processData: false,
            contentType: false,
            success: function(info) {
                // Restore button
                $btn.prop("disabled", false).html(originalText);

                if (info.error) {
                    notyfError(info.message);
                    return; // Stop execution
                }

                if (info.data && Array.isArray(info.data)) {
                    // Assuming info.data is the array for AG Grid
                    gridApi.setGridOption("rowData", info.data);
                    notyfSuccess("Data loaded successfully");
                } else {
                    notyfError("No valid data received from API.");
                }
            },
            error: function(err) {
                // Restore button
                $btn.prop("disabled", false).html(originalText);

                $.each(err.responseJSON?.errors || {}, function(key, item) {
                    $.each(item, function(key2, item2) {
                        $("input[name='" + key + "']").addClass('is-invalid');
                        $("select[name='" + key + "']").addClass('is-invalid');
                        notyfError(item2);
                    });
                });

            },
        });
    }


    function getApiRateLimitStats(apiName, apiContext) {
        $.ajax({
            url: "{{ route('api.stats') }}",
            type: "GET",
            data: {
                "api_name": apiName,
                "api_context": apiContext,
            },
            success: function(info) {
                $.each(info.data.rateLimits, function(i, rateLimit) {
                    $(".apiName").html(rateLimit.apiContext + " " + rateLimit.apiName);

                    // Get only the first resource
                    let resource = rateLimit.resources[0];
                    console.log("Resource:", resource.name);

                    $.each(resource.rates, function(k, rate) {
                        // Format reset time (d-m-Y h:i:s A)
                        let resetDate = new Date(rate.reset);
                        let hours = resetDate.getHours() % 12 || 12; // 12-hour format
                        let formattedReset =
                            ("0" + resetDate.getDate()).slice(-2) + "-" +
                            ("0" + (resetDate.getMonth() + 1)).slice(-2) + "-" +
                            resetDate.getFullYear() + " " +
                            ("0" + hours).slice(-2) + ":" +
                            ("0" + resetDate.getMinutes()).slice(-2) + ":" +
                            ("0" + resetDate.getSeconds()).slice(-2) + " " +
                            (resetDate.getHours() >= 12 ? "PM" : "AM");

                        // Convert seconds to hours
                        let timeWindowHours = rate.timeWindow / 3600;

                        $(".apiLimitUsed").html(rate.limit - rate.remaining);
                        $(".apiLimitAllowed").html(rate.limit);
                        $(".apiLimitResetAt").html(formattedReset);
                        $(".apiLimitResetRollingPeriod").html(timeWindowHours + "H");
                        updateRateLimitHTML(rate.remaining, rate.limit);
                    });
                });
            },
            error: function(err) {},
        });
    }
</script>
