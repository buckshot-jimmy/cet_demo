let facturi = function() {
    let tableFacturi;
    const ROL_ADMIN = "ROLE_Administrator";
    const FACTURA = 0;
    const STORNO = 1;

    let initTableFacturi = function () {
        tableFacturi = $('#facturi').DataTable({
            "order": [],
            "language": {
                "url": getLocaleLanguageTranslationUrl()
            },
            "processing": true,
            "serverSide": true,
            "rowId": "id",
            "ajax": {
                type: "GET",
                url: "facturi/list",
                dataSrc: "data"
            },
            "paging": true,
            "columnDefs": [
                { "orderable": false, "targets": [0,1,2,3,4,6,7,8,9,-1] }
            ],
            "createdRow": function (row, data, dataIndex) {
                if (data.tip === STORNO || data.storno) {
                    $(row).addClass('js-row-storno');
                }
            },
            "columns": [
                {
                    title: translations.actions,
                    render: function (data, type, row) {
                        let actiuni = '';

                        actiuni += "<a href='#' data-id='" + row.id + "' "
                            + "class='btn btn-outline-danger btn-circle btn-sm pdf_factura' "
                            + 'title="' + translations.invoicePdf + '"><i class="fas fa-file-pdf"></i></a>';

                        actiuni += '<a href="#" class="btn btn-outline-dark btn-circle btn-sm ' +
                            'email_trimite_factura" ' + 'title="' + translations.sendEmail + '"><i class="fas fa-envelope"></i></a>';

                        if (row.tip === FACTURA && !row.storno && $("#rol_user").val() === ROL_ADMIN) {
                            actiuni += '<a href="#" class="btn btn-outline-warning btn-circle btn-sm' +
                                ' storneaza_factura" ' + 'title="' + translations.inverse + '"><i class="fas fa-undo"></i></a>';
                        }

                        return actiuni;
                    }
                },
                {
                    title: translations.series,
                    data: "serie",
                    name: "serie"
                },
                {
                    title: translations.number,
                    data: "numar",
                    name: "numar"
                },
                {
                    title: translations.date,
                    data: "data",
                    name: "data",
                },
                {
                    title: translations.dueDate,
                    data: "scadenta",
                    name: "scadenta",
                },
                {
                    title: translations.supplier,
                    data: "furnizor",
                    name: "furnizor",
                },
                {
                    title: translations.client,
                    render: function (data, type, row) {
                        return row.numePacient ? row.numePacient : row.clientPj
                    }
                },
                {
                    title: translations.value + " RON",
                    data: "valoare",
                    name: "valoare",
                },
                {
                    title: translations.type,
                    render: function (data, type, row) {
                        return row.tip === FACTURA ? "factura" : "storno";
                    }
                },
                {
                    title: translations.inversedBy + " / " + translations.inverses,
                    render: function (data, type, row) {
                        return row.storno ?? row.originala;
                    }
                }
            ]
        });
    }

    let initEvents = function () {
        $("body").on("click", ".email_trimite_factura", function () {
            $("#email_factura_form").valid();
            $("#factura_id").val(this.closest('tr').id);
            $(".email_factura_modal").modal("show");
        });
        $(".confirma_trimite_factura_email").on("click", function () {
            if ($("#email_factura_form").valid()) {
                $(".spinner").show();
                trimiteEmailFactura($("#factura_id").val(), $("#email_trimite_factura").val());
            }
        });
        $("body").on("click", ".storneaza_factura", function () {
            $("#factura_stornata_id").val(this.closest('tr').id);
            $(".storneaza_factura_modal").modal("show");
        });
        $(".confirma_storneaza_factura").on("click", function () {
            $(".spinner").show();

            $.ajax({
                url: "facturi/storneaza_factura/" + $("#factura_stornata_id").val(),
                type: "POST",
                success: function (response) {
                    addRezultatOperatiuneSuccess(response, '.storneaza_factura_modal');
                    tableFacturi.ajax.reload();
                },
                error: function (response) {
                    addRezultatOperatiuneFail(response);
                }
            });
        });
    };

    return {
        init: function () {
            initTableFacturi();
            initEvents();
        }
    }
}();

function trimiteEmailFactura(facturaId, email) {
    $.ajax({
        url: "facturi/trimite_email_factura",
        type: "POST",
        data: {
            id: facturaId,
            email: email
        },
        success: function (response) {
            addShortModal(response);
        },
        error: function (response) {
            addShortModal(response, 'fail');
        },
        complete: function () {
            $(".email_factura_modal").modal("hide");
            $(".spinner").hide();
        }
    });
}

$(document).on('click', '.pdf_factura', function (e) {
    e.preventDefault();

    const id = $(this).data('id');
    pdfFactura(id);
});

function pdfFactura(facturaId) {
    let input = "<input type='hidden' id='factura_id' name='factura_id' value='" + facturaId + "'>";
    $("<form action='facturi/pdf_factura' method='post'>" + input + "</form>").appendTo('body')
        .submit().remove();
}

function salveazaFactura() {
    $.ajax({
        url: "facturi/salveaza_factura",
        type: "POST",
        data: {
            form: $("#add_factura_form").serialize()
        },
        success: function (response) {
            addRezultatOperatiuneSuccess(response, '.add_factura_modal');
        },
        error: function (response) {
            addRezultatOperatiuneFail(response);
        }
    });
}

$(document).ready(function () {
    facturi.init();
});
