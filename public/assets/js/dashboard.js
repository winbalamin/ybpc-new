$(function () {
    var token = $('meta[name="csrf-token"]').attr("content");
    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": token, "Accept": "application/json" } });

    var table = $("#individual-table").DataTable({
        scrollX: true,
        pageLength: 25,
        dom: "Bfrtip",
        buttons: [
            "csv",
            "excel",
            "print",
            {
                text: "Edit",
                className: "btn btn-primary mr-1",
                attr: { id: "btn-edit" },
                action: function () {
                    var row = selectedRow();
                    if (!row) {
                        Swal.fire({ type: "warning", title: "ရွေးချယ်ပါ", text: "ရှယ်ယာရှင်တစ်ဦးကို ရွေးပါ။" });
                        return;
                    }
                    $("#edit-name").val(row.name);
                    $("#edit-nrc").val(row.nrc);
                    $("#edit-phone").val(row.phone);
                    $("#edit-email").val(row.email);
                    $("#edit-address").val(row.address);
                    $("#modal-shareholder-edit").modal("show");
                }
            },
            {
                text: "Delete",
                className: "btn btn-warning mr-1",
                attr: { id: "btn-delete" },
                action: function () {
                    var row = selectedRow();
                    if (!row) {
                        Swal.fire({ type: "warning", title: "ရွေးချယ်ပါ", text: "ရှယ်ယာရှင်တစ်ဦးကို ရွေးပါ။" });
                        return;
                    }
                    Swal.fire({
                        title: "ဖျက်မလား?",
                        text: row.name + " ကို ဖျက်ပါမည်။ ပြန်မရနိုင်ပါ။",
                        type: "warning",
                        showCancelButton: true,
                        confirmButtonText: "Yes, Delete"
                    }).then(function (result) {
                        if (!result.value) {
                            return;
                        }
                        postAction(row.id, "delete", {}).done(function (data) {
                            Swal.fire({ type: "success", title: "Success!", text: data.message }).then(function () {
                                window.location.reload();
                            });
                        }).fail(showError);
                    });
                }
            },
            {
                text: "Delete All",
                className: "btn btn-danger mr-1",
                attr: { id: "btn-delete-all" },
                action: function () {
                    Swal.fire({
                        title: "အားလုံးဖျက်မလား?",
                        text: "အစုရှယ်ယာရှင်အားလုံးကို ဖျက်ပါမည်။ ပြန်မရနိုင်ပါ။",
                        type: "warning",
                        showCancelButton: true,
                        confirmButtonText: "Yes, Delete All"
                    }).then(function (result) {
                        if (!result.value) {
                            return;
                        }
                        $.ajax({
                            url: window.YBPC.checkedUrl + "/delete-all",
                            method: "POST"
                        }).done(function (data) {
                            Swal.fire({ type: "success", title: "Success!", text: data.message }).then(function () {
                                window.location.reload();
                            });
                        }).fail(showError);
                    });
                }
            },
            {
                text: "Reset",
                className: "btn btn-danger mr-1",
                action: function () {
                    var row = selectedRow();
                    if (!row) {
                        return;
                    }
                    Swal.fire({
                        title: "Are you sure?",
                        text: "You won't be able to revert this!",
                        type: "warning",
                        showCancelButton: true,
                        confirmButtonText: "Yes, Reset"
                    }).then(function (result) {
                        if (!result.value) {
                            return;
                        }
                        postAction(row.id, "reset", {}).done(function (data) {
                            Swal.fire({ type: "success", title: "Success!", text: data.message }).then(function () {
                                window.location.reload();
                            });
                        }).fail(showError);
                    });
                }
            },
            {
                text: "Checked",
                className: "btn btn-success",
                action: function () {
                    var row = selectedRow();
                    if (!row) {
                        Swal.fire({ type: "warning", title: "ရွေးချယ်ပါ", text: "ရှယ်ယာရှင်တစ်ဦးကို ရွေးပါ။" });
                        return;
                    }
                    $("#shareholder-name").text(row.name);
                    $("input[name=checked][value='" + row.checked + "']").prop("checked", true);
                    $("#modal-checked-change").modal("show");
                }
            }
        ]
    });

    $("#individual-table tbody").on("click", "tr", function () {
        if ($(this).hasClass("selected")) {
            $(this).removeClass("selected");
        } else {
            table.$("tr.selected").removeClass("selected");
            $(this).addClass("selected");
        }
    });

    $(document).on("click", ".preview-photo", function (event) {
        event.preventDefault();
        $("#preview-title").text($(this).data("title") || "Preview");
        $("#img-preview").attr("src", $(this).data("src"));
        $("#modal-preview-image").modal("show");
    });

    $("#btn-import-save").on("click", function () {
        var input = $("#import-file")[0];
        if (!input.files || !input.files[0]) {
            Swal.fire({ type: "warning", title: "Excel ဖိုင် ရွေးပါ" });
            return;
        }
        var form = new FormData();
        form.append("file", input.files[0]);
        $("#btn-import-save").prop("disabled", true);
        $.ajax({
            url: window.YBPC.importUrl,
            method: "POST",
            data: form,
            processData: false,
            contentType: false
        }).done(function (data) {
            $("#modal-shareholder-import").modal("hide");
            Swal.fire({ type: "success", title: "Success!", text: data.message }).then(function () {
                window.location.reload();
            });
        }).fail(function (xhr) {
            $("#btn-import-save").prop("disabled", false);
            showError(xhr);
        });
    });

    $("#btn-edit-save").on("click", function () {
        var row = selectedRow();
        if (!row) {
            return;
        }
        postAction(row.id, "update", {
            name: $("#edit-name").val().trim(),
            nrc_number: $("#edit-nrc").val().trim(),
            phone: $("#edit-phone").val().trim(),
            email: $("#edit-email").val().trim(),
            address: $("#edit-address").val().trim()
        }).done(function (data) {
            $("#modal-shareholder-edit").modal("hide");
            Swal.fire({ type: "success", title: "Success!", text: data.message }).then(function () {
                window.location.reload();
            });
        }).fail(showError);
    });

    $("#btn-checked-save").on("click", function () {
        var row = selectedRow();
        if (!row) {
            return;
        }
        postAction(row.id, "checked", { checked: $("input[name=checked]:checked").val() })
            .done(function () {
                window.location.reload();
            })
            .fail(showError);
    });

    $("#see-password").on("mousedown", function () {
        $("#new-password").attr("type", "text");
    }).on("mouseup mouseleave", function () {
        $("#new-password").attr("type", "password");
    });

    $("#btn-password-save").on("click", function () {
        var currentPassword = $("#current-password").val();
        var newPassword = $("#new-password").val();
        if (!currentPassword || !newPassword) {
            Swal.fire({ type: "warning", title: "Password not changed" });
            return;
        }
        $.ajax({
            url: window.YBPC.passwordUrl,
            method: "POST",
            data: { current_password: currentPassword, new_password: newPassword }
        }).done(function (data) {
            $("#modal-password-change").modal("hide");
            Swal.fire({ type: "success", title: "Success!", text: data.message });
        }).fail(showError);
    });

    $(".buttons-csv, .buttons-print, .buttons-excel").addClass("btn btn-info mr-1");

    function selectedRow() {
        var node = table.row(".selected").node();
        if (!node) {
            return null;
        }
        var $row = $(node);
        return {
            id: $row.attr("data-id"),
            name: $row.attr("data-name") || "",
            nrc: $row.attr("data-nrc") || "",
            phone: $row.attr("data-phone") || "",
            email: $row.attr("data-email") || "",
            address: $row.attr("data-address") || "",
            checked: $row.attr("data-checked") || "No"
        };
    }

    function postAction(id, action, data) {
        return $.ajax({
            url: window.YBPC.checkedUrl + "/" + id + "/" + action,
            method: "POST",
            data: data
        });
    }

    function showError(xhr) {
        var message = (xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && Object.values(xhr.responseJSON.errors)[0][0]))) || "Error";
        Swal.fire({ type: "error", title: "Error!", text: message });
    }
});
