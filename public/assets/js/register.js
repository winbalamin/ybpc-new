$(function () {
    var token = $('meta[name="csrf-token"]').attr("content");
    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": token, "Accept": "application/json" } });

    $("#nrc-last-number").charReplacer({
        replaceChar: ["၁", "၂", "၃", "၄", "၅", "၆", "၇", "၈", "၉", "၀"],
        replaceWith: ["1", "2", "3", "4", "5", "6", "7", "8", "9", "0"]
    });

    $("#nrc-last-number").on("keypress", function (e) {
        var allowed = ["1", "2", "3", "4", "5", "6", "7", "8", "9", "0", "၁", "၂", "၃", "၄", "၅", "၆", "၇", "၈", "၉", "၀"];
        if (allowed.indexOf(e.key) === -1) {
            return false;
        }
    });

    $("#person-phone-number").on("keypress", function (e) {
        if ("0123456789".indexOf(e.key) === -1) {
            return false;
        }
    });

    $("#nrc-prefix-number").on("change", function () {
        bindTownships($(this).val());
    });

    $("#nrc-last-number").on("input", function () {
        if ($(this).val() === "") {
            $("#btn-next").addClass("disabled");
        } else {
            $("#btn-next").removeClass("disabled");
        }
    });

    $("#nrc-photo-front").on("change", function () {
        previewFile(this, "#img-nrc-photo-front");
    });
    $("#nrc-photo-back").on("change", function () {
        previewFile(this, "#img-nrc-photo-back");
    });

    bindTownships($("#nrc-prefix-number").val());

    $("#btn-next").on("click", function () {
        if ($(this).hasClass("disabled")) {
            return;
        }
        $("#load-next").removeClass("d-none");
        $("#lbl-next").text("လုပ်ဆောင်နေသည် ...");
        $.ajax({
            url: window.YBPC.lookupUrl,
            method: "POST",
            data: nrcFields()
        }).done(function (data) {
            $("#shareholder-id").val(data.person.id);
            $("#person-name").val(data.person.name);
            $("#person-nrc-number").val(data.person.nrc_number);
            $("#person-page").removeClass("d-none");
            $("#first-page").addClass("d-none");
            $("#btn-next").addClass("d-none");
            $("#btn-save").removeClass("d-none").removeClass("disabled");
            $("#person-phone-number").trigger("focus");
        }).fail(function (xhr) {
            showPageMessage(errorMessage(xhr), true);
        });
    });

    $("#btn-save").on("click", function () {
        if ($(this).hasClass("disabled")) {
            return;
        }
        var missing = missingFields();
        if (missing.length) {
            Swal.fire({
                type: "error",
                title: "Required fields missing",
                html: "ကျေးဇူးပြု၍ အောက်ပါ အချက်အလက်များ ဖြည့်သွင်းပါ:<br><b>" + missing.join(", ") + "</b>"
            });
            return;
        }

        Swal.fire({
            title: "အချက်အလက်များ မှန်ကန်ပါသလား?",
            html: "ဖုန်းနံပါတ် - <b>" + $("#person-phone-number").val() + "</b><br>နေရပ်လိပ်စာ - " + $("#person-address").val(),
            type: "warning",
            showCancelButton: true,
            confirmButtonText: "သေချာပါသည်",
            cancelButtonText: "ပြန်ပြင်မည်"
        }).then(function (result) {
            if (result.value) {
                saveRegistration();
            }
        });
    });

    function bindTownships(prefix) {
        $.getJSON(window.YBPC.nrcUrl, function (nrc) {
            var letters = nrc[prefix] || [];
            var html = "";
            for (var i = 0; i < letters.length; i++) {
                html += "<option value='" + letters[i] + "'>" + letters[i] + "</option>";
            }
            $("#nrc-middle-letter").html(html);
        });
    }

    function nrcFields() {
        return {
            prefix: $("#nrc-prefix-number").val(),
            township: $("#nrc-middle-letter").val(),
            citizen: $("#nrc-citizen-letter").val(),
            number: $("#nrc-last-number").val()
        };
    }

    function missingFields() {
        var labels = [];
        if (!$("#person-phone-number").val().trim()) labels.push("ဖုန်းနံပါတ်");
        if (!$("#person-address").val().trim()) labels.push("နေရပ်လိပ်စာ");
        if (!$("#nrc-photo-front").val()) labels.push("မှတ်ပုံတင် ဓာတ်ပုံ (ရှေ့)");
        if (!$("#nrc-photo-back").val()) labels.push("မှတ်ပုံတင် ဓာတ်ပုံ (ကျော)");
        $(".agm-question").each(function (index) {
            var id = $(this).data("question");
            if (!$("input[name='answers[" + id + "]']:checked").val()) {
                labels.push("မေးခွန်း " + (index + 1));
            }
        });
        return labels;
    }

    function saveRegistration() {
        $("#load-save").removeClass("d-none");
        $("#lbl-save").text("လုပ်ဆောင်နေသည် ...");
        $("#btn-save").addClass("disabled");

        var form = new FormData();
        var fields = nrcFields();
        form.append("prefix", fields.prefix);
        form.append("township", fields.township);
        form.append("citizen", fields.citizen);
        form.append("number", fields.number);
        form.append("shareholder_id", $("#shareholder-id").val());
        form.append("phone", $("#person-phone-number").val().trim());
        form.append("email", $("#person-email").val().trim());
        form.append("address", $("#person-address").val().trim());
        form.append("nrc_front", $("#nrc-photo-front")[0].files[0]);
        form.append("nrc_back", $("#nrc-photo-back")[0].files[0]);
        $(".agm-question").each(function () {
            var id = $(this).data("question");
            form.append("answers[" + id + "]", $("input[name='answers[" + id + "]']:checked").val());
        });

        $.ajax({
            url: window.YBPC.storeUrl,
            method: "POST",
            data: form,
            processData: false,
            contentType: false
        }).done(function (data) {
            showPageMessage(data.message, false);
        }).fail(function (xhr) {
            $("#load-save").addClass("d-none");
            $("#lbl-save").text("စာရင်းသွင်းမည်");
            $("#btn-save").removeClass("disabled");
            if (xhr.status === 422) {
                Swal.fire({ type: "error", title: "Required fields missing", html: errorMessage(xhr) });
                return;
            }
            showPageMessage(errorMessage(xhr), true);
        });
    }

    function errorMessage(xhr) {
        var body = xhr.responseJSON || {};
        if (body.errors) {
            return Object.keys(body.errors).map(function (key) {
                return body.errors[key][0];
            }).join("<br>");
        }
        return body.message || "လုပ်ဆောင်ချက် မအောင်မြင်ပါ။";
    }

    function showPageMessage(message, retry) {
        var html = "<p class='text-center font-weight-bold'>" + message + "</p>";
        if (retry) {
            html += "<p class='text-center'><a class='btn btn-info mt-2' href='" + window.location.href + "'>ပြန်သွားမည်</a></p>";
        }
        $("#main-body").html(html);
    }

    function previewFile(input, target) {
        if (!input.files || !input.files[0]) {
            return;
        }
        var reader = new FileReader();
        reader.onload = function (event) {
            $(target).attr("src", event.target.result);
        };
        reader.readAsDataURL(input.files[0]);
    }
});
