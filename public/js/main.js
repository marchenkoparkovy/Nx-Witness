$(document).ready(function(){

    //console.log(baseUrl);

    // если страница не имеет формы #formLicense
    if($("#formLicense").length == 0) {
        // запретить отправку всех форм по ENTER
        $(window).keydown(function (event) {
            if (event.keyCode == 13) {
                //if(event.keyCode == 13 && formsLicenseEl.id !== "formLicense") {
                event.preventDefault();
                return false;
            }
        })
    }

    // свернуть видимое окно подтверждения сохраниния с временной задержкой функции
    $("#alertSaved:visible").delay(3000).fadeOut(1000);


    // удаление пользователя с подтверждением удаления
    $(".a-user-del").click( function() {
        const userName = $(this).attr("data-name");
        return confirm("Видалити користувача " + userName + " ?");
    });


    // поиск в таблице камер
    $("#inputSearch1").on('input', function(){
        // получ. значение из поля ввода
        let searchVal = $(this).val();
        // Удаляет символы пробелов, табов и переносов строк из начала и конца строки
        let searchData = $.trim(searchVal);
        //console.log(searchData.length);

        const camerasTr = $("#tableCamerasAll tbody tr");
        // показать все адреса
        camerasTr.removeClass("d-none");

        // если значение поиска задано
        if(searchData.length){

            //console.log(searchData);

            camerasTr.each(function (index, element) {
                let cameraName = $(element).attr("data-name");
                let cameraIP = $(element).attr("data-ip");

                let searchFromCamerasName = cameraName.toLowerCase().indexOf(searchData.toLowerCase());
                let searchFromCamerasIP = cameraIP.toLowerCase().indexOf(searchData.toLowerCase());

                // содержит ли строка подстроку
                if ( searchFromCamerasName === -1 && searchFromCamerasIP === -1 ) {
                    // скрыть адрес, если он не входит в поиск
                    $(element).addClass("d-none");
                }
            });


        }

    });


    // удаление камеры при нажатии ссылки
    // + подтверждение
    $(".a-camera-del").click( function() {
        const name = $(this).parents("tr").attr("data-name");
        return confirm("Видалити камеру " + name + "  ?");
    });


    // поиск в таблице номеров
    $("#inputSearch2").on('input', function(){
        // получ. значение из поля ввода
        let searchVal = $(this).val();
        // Удаляет символы пробелов, табов и переносов строк из начала и конца строки
        let searchData = $.trim(searchVal);
        //console.log(searchData.length);

        const numbersTr = $("#tableNumbersAll tbody tr");
        // показать все адреса
        numbersTr.removeClass("d-none");

        const btnNumberGlobalDel = $("#btnNumberGlobalDel");
        const spNumberGlobalDel = $("#spNumberGlobalDel");
        btnNumberGlobalDel.addClass("disabled");
        spNumberGlobalDel.text("");

        // если значение поиска задано
        if(searchData.length){
            //console.log(searchData);

            // объявление массива найденых строк таблицы
            const arrNumbers = [];

            numbersTr.each(function (index, element) {

                let numberData = $(element).attr("data-number");
                let searchFromNumberData = numberData.toLowerCase().indexOf(searchData.toLowerCase());

                // содержит ли строка подстроку
                if ( searchFromNumberData === -1 ) {
                    // скрыть элемент, если он не входит в поиск
                    $(element).addClass("d-none");
                }
                else{
                    // добавить в массив номер
                    arrNumbers.push(numberData);
                }

            });
            //console.log(arrNumbers);

            let isEqual = false;
            // если массив номеров не пустой
            if(arrNumbers.length) {
                // Проверка, все ли элементы масиива равны
                isEqual = arrNumbers.every(function (el) {
                    return el == arrNumbers[0];
                });
            }

            //console.log(isEqual);



            if(isEqual){
                btnNumberGlobalDel.removeClass("disabled");
                spNumberGlobalDel.text(arrNumbers[0]);
            }
            else{
                btnNumberGlobalDel.addClass("disabled");
                spNumberGlobalDel.text("");
            }
        }

    });


    // выбрать все камеры в списке
    $("#checkAllCameras").change(function() {
        const checkboxes =  $("#addNumberModal .li-camera-select input");

        if(this.checked) {
            checkboxes.prop('checked', true);
        }
        else{
            checkboxes.prop('checked', false);
        }
    });


    // поиск в списке камер для выбора
    $("#inputSearchCamera").on('input', function(){
        // получ. значение из поля ввода
        let searchVal = $(this).val();
        // Удаляет символы пробелов, табов и переносов строк из начала и конца строки
        let searchData = $.trim(searchVal);
        //console.log(searchData.length);

        const camerasLi = $("#addNumberModal .li-camera-select");
        // показать все адреса
        camerasLi.removeClass("d-none");

        // если значение поиска задано
        if(searchData.length){
            //console.log(searchData);

            camerasLi.each(function (index, element) {

                let cameraDataName = $(element).attr("data-camera-name");
                let searchFromCameraName = cameraDataName.toLowerCase().indexOf(searchData.toLowerCase());

                // содержит ли строка подстроку
                if ( searchFromCameraName === -1 ) {
                    // скрыть адрес, если он не входит в поиск
                    $(element).addClass("d-none");
                }
            });
        }

    });


    // sk - запрет отправки формы, если не выюрана хотя бы одна камера
    $("#formAddNumberToCameras").on( "submit", function( event ) {

        const form = $(this);

        let checkboxes = form.find(".li-camera-select input[type=checkbox]:checked");
        console.log(checkboxes.length);

        if(!checkboxes.length) {
            // показ. уведомление о необходимости выбора камер
            $("#dAlertSelectCameras").show();

            event.preventDefault();
        }
        //event.preventDefault();
    });



    // события вызова модального окна для просмотра
    // "Помилка додавання номера для камер"
    $("#failReportModal").on("show.bs.modal", function (e) {
        //console.log(e.relatedTarget);
        const modal = $(this);

        $.ajax({
            type: 'POST',
            url: baseUrl + "numbers/fail-report/get",
            success: function (data) {
                //console.log(data);
                modal.find(".modal-body pre").html(data.fail_report)
            }
        });
    });


    // удаление номера с камеры при нажатии ссылки
    // + подтверждение удаления
    $(".btn-number-del").click( function() {
        const number = $(this).parents("tr").attr("data-number");
        return confirm("Видалити номер " + number + " з камери ?");
    });


    // удаление номара со всех камер по нажатию кнопки
    $("#btnNumberGlobalDel").click( function() {
        //return confirm("Видалити номер з камери ?");

        const btn = $(this);
        const url = btn.attr("href");
        const number = $("#spNumberGlobalDel").text();
        const urlFull = url + "?number=" + $.trim(number);
        //console.log(urlFull);

        btn.attr("href", urlFull);

        return confirm("Видалити номер " + $.trim(number) + " з усіх камер ?");
        //event.preventDefault();
    });


    // для оправки веб хука с новым номером
    $("#btnSendHook1").click( function() {

        let alertResult = $("#alertResult");

        alertResult.hide();

        const inputName = $("#inputName").val();
        const inputPassword = $("#inputPassword").val();
        const newNumber = $("#newNumber").val();
        const typeRadio = $('input[name="list_type"]:checked').val();
        const inputNumber = $("#inputNote").val();

        const objData = {
            "name": inputName,
            "password": inputPassword,
            "number": newNumber,
            "list_type": typeRadio,
            "note": inputNumber
        };
        let jsonData = JSON.stringify(objData);
        //console.log(jsonData);

        $.ajax({
            type: 'POST',
            url: baseUrl + "hook-number-store",
            //data: { name: inputName, password: inputPassword, number: newNumber, list_type: typeRadio},
            data: jsonData,
            contentType: "application/json; charset=utf-8",
            success: function (data) {
                //console.log(data.status);
                if(data.status == "success"){
                    alertResult.removeClass("alert-danger").addClass("alert-dark");
                }
                else if(data.status == "error")
                {
                    alertResult.removeClass("alert-dark").addClass("alert-danger");
                }
                alertResult.show();
                alertResult.find("span").text(data.status);
            }
        });

    });


    // события вызова модального окна редактирования номера для камеры
    $("#editNumberModal").on("show.bs.modal", function (e) {
        //console.log(e.relatedTarget);

        const btn = $(e.relatedTarget);
        const modal = $(this);

        let number = btn.attr("data-number");
        let camId = btn.attr("data-cam-id");
        let camName = btn.attr("data-cam-name");
        let numberType = btn.attr("data-cam-type");
        let numberStart = btn.attr("data-cam-start");
        let numberEnd = btn.attr("data-cam-end");
        let numberENote = btn.attr("data-cam-note");

        $("#editNumberModalLabel").find("span").text(camName);
        $("#inputCamId").val(camId);
        $("#inputEditNumber, #inputOldNumber").val(number);
        $("#inputOldListType").val(numberType);
        if(numberType == 2){
            $("#typeEditRadio1").prop("checked", true);
        }
        else{
            $("#typeEditRadio2").prop("checked", true);
        }
        $("#dateEditInput1, #inputOldTimeStar").val(numberStart);
        $("#dateEditInput2, #inputOldTimeEnd").val(numberEnd);
        $("#inputEditNote, #inputOldNote").val(numberENote);
    });



    // sk - запрет отправки формы, если не выбран Список для пользователя
    $("#formUser").on( "submit", function( event ) {

        const form = $(this);
        let checkboxes = form.find("input[type=checkbox]:checked");
        //console.log(checkboxes.length);

        if(!checkboxes.length) {
            // показ. уведомление о необходимости выбора камер
            $("#pLabelListCheck").addClass("text-danger");
            event.preventDefault();
        }
        //event.preventDefault();
    });

    // событие выбора чекбокса Списка для пользователя
    $("#formUser input[type='checkbox']").change(function() {
        //console.log($(this));

        let checkboxes = $("#formUser input[type=checkbox]:checked");
        console.log(checkboxes.length);
        pLabelListCheck = $("#pLabelListCheck");

        if(!checkboxes.length) {
            pLabelListCheck.addClass("text-danger");
        }
        else{
            pLabelListCheck.removeClass("text-danger");
        }
    });



    // клик для окрытия меню И клик по пункту меню
    $("#dBtnMenu , #dSmallMenu .list-group-item").click(function(e){
        $("#dSmallMenu").fadeToggle();
    });


    /*
    // клик Открыть реле
    $(".btn-open-cam-relay-looker").click(function() {
        const btn = $(this);
        const camId = btn.attr("data-cam-id");
        //console.log(camId);
        $.ajax({
            type: 'GET',
            url: baseUrl + "open-cam-relay-looker",
            data: { camId : camId },
            success: function (data){
                //console.log(data);
                //modal.find(".modal-body pre").html(data.fail_report)

                if(data.response_relay){
                    btn.parent(".d-btn-relay").find(".sp-relay-open").show();
                    //$(".sp-relay-open").show();
                }
                else{
                    btn.parent(".d-btn-relay").find(".sp-relay-fail").show();
                    //$(".sp-relay-fail").show();
                }

                setTimeout(function() {
                    $(".sp-relay-open, .sp-relay-fail").hide();
                }, 2000);
            }
        });

    });
    */



    // клик Открыть реле
    $(".btn-open-cam-relay-looker, .btn-open-cam-relay-user").click(function() {

        const btn = $(this);
        const camId = btn.attr("data-cam-id");
        //console.log(camId);
        btn.prop("disabled", true);


        let urlAction;
        if( btn.hasClass("btn-open-cam-relay-looker")) {
            urlAction = "open-cam-relay-looker";
        }
        else if(btn.hasClass("btn-open-cam-relay-user")){
            urlAction = "open-cam-relay-user";
        }
        else{
            return false;
        }

        //console.log(baseUrl + urlAction);

        $.ajax({
            type: 'GET',
            url: baseUrl + urlAction,
            data: { camId : camId },
            success: function (data){
                //console.log(data);

                let spRelayInfo;
                if(data.response_relay){
                    spRelayInfo = btn.parent(".d-btn-relay").find(".sp-relay-open");
                    //console.log(data);
                }
                else{
                    spRelayInfo = btn.parent(".d-btn-relay").find(".sp-relay-fail");
                }

                spRelayInfo.show();
                btn.prop("disabled", false);
                setTimeout(function() {
                    spRelayInfo.hide();
                }, 3000);
            }
        });

    });

});
