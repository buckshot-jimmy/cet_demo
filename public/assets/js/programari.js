let programari = function () {
    let tableProgramari;
    const COL_STARE = 7;
    const COL_DATA = 5;
    const ONORATA = 1;
    const NEONORATA = 0;

    const stareProgramari = {
        2: {
            text: translations.coming,
            class: "badge badge-pill badge-success"
        },
        1: {
            text: translations.fulfilled,
            class: "badge badge-pill badge-info"
        },
        0: {
            text: translations.unfulfilled,
            class: "badge badge-pill badge-warning"
        }
    };

    const ROL_USER_LOGAT = $("#rol_user").val();

    const ROL_MEDIC = "ROLE_Medic";
    const ROL_PSHIHOLOG = "ROLE_Psiholog";
    const ROL_ADMIN = "ROLE_Administrator";

    let initTableProgramari = function () {
        tableProgramari = $('#programari').DataTable({
            "language": {
                "url": getLocaleLanguageTranslationUrl()
            },
            "processing": true,
            "serverSide": true,
            "rowId": "id",
            "ajax": {
                type: "GET",
                url: "programari/list_programari",
                dataSrc: "data"
            },
            "paging": true,
            "columnDefs": [
                {
                    "orderable": false, "targets": [COL_STARE]
                }
            ],
            "order": [[ COL_DATA, "asc" ]],
            "columns": [
                {
                    title: translations.actions,
                    width: 50,
                    render: function (data, type, row) {
                        let actiuni = '';

                        if (!row.anulata && row.stare !== ONORATA) {
                            if (([ROL_MEDIC, ROL_PSHIHOLOG].includes(ROL_USER_LOGAT) &&
                                row.medicId === parseInt($("#logged_user_id").val())) || ROL_ADMIN === ROL_USER_LOGAT) {
                                actiuni += '<a href="#" class="btn btn-danger btn-circle btn-sm anuleaza_programare"' +
                                    ' title="' + translations.Cancel + '"><i class="fas fa-trash"></i></a>'

                                actiuni += '<a href="#" class="btn btn-info btn-circle btn-sm editeaza_programare" ' +
                                    'title="' + translations.Edit + '"><i class="fas fa-edit"></i></a>';
                            }

                            if (row.stare !== NEONORATA) {
                                actiuni += `<a href="#" class="btn btn-outline-dark btn-circle btn-sm trimite_email"
                                    title="` + translations.sendEmail + `" data-id="${row.id}"><i class="fas fa-envelope"></i></a>`;
                            }

                            actiuni += `<a href="#" class="btn btn-primary btn-circle btn-sm deschide_consultatie"
                                title="` + translations.openCons + `" data-id="${row.id}" data-pacient-id="${row.pacientId}"
                                data-nume="${encodeURIComponent(row.numePacient)}"><i class="fas fa-book-medical"></i>
                                </a>`;
                        }

                        if (row.anulata || row.stare === ONORATA) {
                            return '<button disabled class="btn btn-circle btn-sm" title="' + translations.noActionAvailable + '">' +
                                '<i class="fas fa-smile fa-2x"></i></button>';
                        }

                        return actiuni;
                    }
                },
                {
                    title: translations.patient,
                    data: "numePacient",
                    name: "numePacient"
                },
                {
                    title: translations.doctor,
                    data: "numeMedic",
                    name: "numeMedic",
                },
                {
                    title: translations.service,
                    data: "denumireServiciu",
                    name: "denumireServiciu"
                },
                {
                    title: translations.tariff + " RON",
                    data: "pret",
                    name: "pret"
                },
                {
                    title: translations.date,
                    data: "data",
                    name: "data",
                    width: 55
                },
                {
                    title: translations.hour,
                    data: "ora",
                    name: "ora",
                },
                {
                    title: translations.status,
                    data: "stare",
                    name: "stare",
                    render: function (data, type, row) {
                        if (row.anulata) {
                            return '<span class="badge badge-pill badge-danger">' + translations.cancelled + '</span>';
                        }

                        const info = stareProgramari[data];
                        return '<span class="' + info.class + '">' + info.text + '</span>';
                    }
                }
            ]
        } );
    };

    let initAdaugaProgramare = function () {
        $(".add_programare").click(function () {
            $("#programare_id").val("");
            $("#programare_pret_serviciu").val("").empty().append('<option value="">- '
                + translations.choose + ' -</option>');

            validateForm();

            $(".titlu_add_edit_programare").text(translations.addAppointment);
            $(".add_edit_programare_modal").modal("show");
        });
    };

    let validateForm = function () {
        $("#add_edit_programare_form" ).validate({
            rules: {
                programare_pacient: {
                    required: true,
                },
                programare_medic: {
                    required: true
                },
                programare_pret_serviciu: {
                    required: true
                },
                programare_data: {
                    dateDMY: true,
                    required: true
                },
                programare_ora: {
                    time: true,
                    required: true
                },
                programare_pret: {
                    required: true
                }
            },
        });
    };

    let initSearchPreturiMedic = function () {
        $("#programare_medic").on("change", function () {
            $("#programare_pret_serviciu option").filter(function () {
                return this.value !== "";
            }).remove();

            if ($("#programare_medic").val()) {
                let options = '';

                getPreturiMedic($("#programare_medic").val()).then(function(preturi) {
                    $.each(preturi, function (idx, serviciu) {
                        options += '<option value="' + serviciu.id + '" pret="' + serviciu.pret + '">' +
                            serviciu.denumire + '</option>';
                    });
                    $("#programare_pret_serviciu").append(options);
                });
            }
        });
    };

    let getPreturiMedic = function (medicId) {
        return new Promise(function(resolve, reject) {
            $.ajax({
                url: urlGetServiciiMedic,
                type: "GET",
                data: { medic: medicId },
                success: function (response) {
                    resolve(response.preturiMedic);
                },
                error: function (response) {
                    addRezultatOperatiuneFail(response);
                    reject(response);
                }
            });
        });
    };

    let initEditeazaProgramare = function () {
        $("body").on("click", ".editeaza_programare", function () {
            validateForm();

            let id = this.closest('tr').id;
            $("#programare_id").val(id);

            $.ajax({
                url: "programari/get_programare",
                type: "GET",
                data: {
                    id: id
                },
                success: function (response) {
                    let programare = response.programareData;

                    $("#programare_id").val(programare.id);
                    $("#programare_medic").val(programare.medicId);

                    fetchPacienti(programare.cnp).then(function(response) {
                        let pacient = response.pacienti[0];

                        const option = new Option(
                            pacient.numePacient,
                            pacient.id,
                            true,
                            true
                        );

                        $("#programare_pacient")
                            .append(option)
                            .trigger("change");
                    });

                    getPreturiMedic(programare.medicId).then(function(preturi) {
                        $("#programare_pret_serviciu option").filter(function () {
                            return this.value !== "";
                        }).remove();

                        let options = '';

                        $.each(preturi, function (idx, serviciu) {
                            let selected = '';

                            if (serviciu.id === programare.pretId) {
                                selected = 'selected';
                            }

                            options += '<option ' + selected + ' value="' + serviciu.id + '" pret="' + serviciu.pret +
                                '">' + serviciu.denumire + '</option>';
                        });
                        $("#programare_pret_serviciu").append(options);
                    }).catch(function(error) {
                        console.error(error);
                    });

                    $("#programare_pret").val(programare.pret);
                    $("#programare_data").val(programare.data);
                    $("#programare_ora").val(programare.ora);

                    $(".titlu_add_edit_programare").text(translations.editAppointment);
                    $(".add_edit_programare_modal").modal("show");
                },
                error: function (response) {
                    addShortModal(response, 'fail');
                },
            });
        });
    };

    let initEvents = function () {
        $(".confirma_programare").click(function () {
            resetRezultatOperatiune(true);

            if (!$("#add_edit_programare_form").valid()) {
                addRezultatOperatiuneFail({'responseJSON': {'message': forms[localeLanguage].formValidationError}});
                return false;
            }

            $.ajax({
                url: "programari/add_edit_programare",
                type: "POST",
                data: $("#add_edit_programare_form").serialize(),
                success: function (response) {
                    addRezultatOperatiuneSuccess(response, '.add_edit_programare_modal');

                    tableProgramari.ajax.reload();
                },
                error: function (response) {
                    addRezultatOperatiuneFail(response);
                }
            });
        });

        $("#programare_pret_serviciu").on("change", function () {
            $("#programare_pret").val($("#programare_pret_serviciu option:selected").attr("pret"));
            $("#programare_pret").valid();
        });

        let today = new Date();
        $('#programare_data').datepicker({
            format: 'dd-mm-yyyy',
            startDate: today,
            autoclose: true,
            todayHighlight: true,
            language: localeLanguage,

        })
        $('#programare_data').on('hide', function(e) {
            e.stopPropagation();
            $("#programare_data").valid();
        });
        $('#programare_data').on('show', function(e) {
            e.stopPropagation();
            $("#programare_data").valid();
        });
        $('#programare_data').on('change', function(e) {
            e.stopPropagation();
            $("#programare_data").valid();

            const now = new Date();
            const minutes = now.getMinutes();
            let nextQuarterHour = now;
            if (minutes % 15 !== 0) {
                let minutesToAdd = 15 - (minutes % 15);
                nextQuarterHour = new Date(now.getTime() + minutesToAdd * 60 * 1000);
            }
            $("#programare_ora").timepicker('setTime', nextQuarterHour);
        });

        $("#programare_ora").timepicker({
            showMeridian: false,
            showInputs: true,
            disableFocus: false,
            minuteStep: 15,
            icons: {
                up: 'fas fa-chevron-up',
                down: 'fas fa-chevron-down'
            },
        });

        $('#programare_ora').on('changeTime.timepicker', function(e) {
            const [day, month, year] = $("#programare_data").val().split("-");
            const targetDate = new Date(year, month - 1, day);
            const now = new Date();

            if ($("#programare_data").val() !== '' && targetDate < now) {
                const selected = e.time.value;

                const currentMinutes = now.getHours() * 60 + now.getMinutes();

                const [h, m] = selected.split(':').map(Number);
                const selectedMinutes = h * 60 + m;

                const minutes = now.getMinutes();

                let nextQuarterHour = now;
                if (minutes % 15 !== 0) {
                    let minutesToAdd = 15 - (minutes % 15);
                    nextQuarterHour = new Date(now.getTime() + minutesToAdd * 60 * 1000);
                }

                if (selectedMinutes < currentMinutes) {
                    $(this).timepicker('setTime', nextQuarterHour);
                }
            }
        });

        $("#programare_ora").on('hide.timepicker', function(e) {
            resetRezultatOperatiune();

            if ($("#add_edit_programare_form").valid()) {
                $.ajax({
                    url: "programari/check_availability",
                    type: "GET",
                    data: {
                        form: $("#add_edit_programare_form").serialize()
                    },
                    error: function (response) {
                        addRezultatOperatiuneFail(response);
                    }
                });
            }
        });
    };

    let initAnuleazaProgramare = function () {
        $("body").on("click", ".anuleaza_programare", function () {
            let programareId = this.closest('tr').id;
            $("#modal_stergere_id").val(programareId);
            $('.confirma_stergere').addClass('cancel_programare');

            $("#stergere_text").html(translations.cancelAppointment);

            $(".modal_stergere").modal("show");
        });

        $("body").on('click', '.cancel_programare', function () {
            resetRezultatOperatiune(true);

            $.ajax({
                url: "programari/anuleaza_programare/" + $("#modal_stergere_id").val(),
                type: "POST",
                success: function (response) {
                    addRezultatOperatiuneSuccess(response, '.modal_stergere');

                    tableProgramari.ajax.reload();
                },
                error: function (response) {
                    addRezultatOperatiuneFail(response);
                }
            });
        });
    };

    return {
        init: function () {
            initTableProgramari();
            initAdaugaProgramare();
            initEditeazaProgramare();
            initSearchPacient("#programare_pacient");
            initSearchPreturiMedic();
            initAnuleazaProgramare();
            initEvents();
        }
    }
}();

function trimiteEmailProgramare(programareId) {
    $.ajax({
        url: "programari/trimite_email_programare/" + programareId,
        type: "POST",
        success: function (response) {
            addShortModal(response);
        },
        error: function (response) {
            addShortModal(response, 'fail');
        }
    });
}

function deschideConsultatie(programareId, pacientId, numePacient) {
    $(".titlu_cons_inv_modal").addClass('js-font-bold')
        .text(translations.patient + ' ' + numePacient + ' - ' + translations.addConsInv);

    $("#deschide_cons_inv_pacient_id").val(pacientId);
    $("#deschide_cons_inv_programare_id").val(programareId);

    cautaPreturi();

    $(".add_consultatie_investigatie_modal").modal("show");
    $("select[multiple]").addClass('js-overflow-x-auto');
}

$(document).on('click', '.trimite_email', function (e) {
    e.preventDefault();
    trimiteEmailProgramare($(this).data('id'));
});

$(document).on('click', '.deschide_consultatie', function (e) {
    e.preventDefault();

    const id = $(this).data('id');
    const pacientId = $(this).data('pacient-id');
    const numePacient = decodeURIComponent($(this).data('nume'));

    deschideConsultatie(id, pacientId, numePacient);
});

$(document).ready(function () {
    programari.init();
});
