$(document).ready(function() {

    $.ajax({
        url: "/auth/check",
        datatype: 'json',
        success: function(data){
            if(data == 1){
                disabledLink();
                hideMenu();
                defaultDateRangeFilter();
                exportData();
                attendanceCount();
                lineChartData();
            }
        }
    });
    // remove aler on 3000ms
    $('div.alert').not('.alert-important').delay(3000).fadeOut(350);

    initConfirmActions();
    initPasswordToggle();
    initCopyText();
    initShiftAssignmentTargetSelect();
    initRolePermissionControls();
    refreshTime();
    setInterval(refreshTime, 1000);
});

function initRolePermissionControls() {
    var $forms = $('form.js-role-form');
    if (!$forms.length) {
        return;
    }

    var updateRoleCounters = function($form) {
        var $allCheckboxes = $form.find('.js-role-perm-checkbox');
        var totalCount = $allCheckboxes.length;
        var checkedCount = $allCheckboxes.filter(':checked').length;

        $form.find('.js-selected-permissions-count').text(checkedCount + ' / ' + totalCount + ' selected');

        $form.find('.js-role-module-card').each(function() {
            var $card = $(this);
            var $moduleBoxes = $card.find('.js-role-perm-checkbox');
            var modTotal = $moduleBoxes.length;
            var modChecked = $moduleBoxes.filter(':checked').length;
            $card.find('.js-module-count').text(modChecked + ' / ' + modTotal);

            var $toggleBtn = $card.find('.js-module-toggle-all');
            if ($toggleBtn.length) {
                $toggleBtn.text(modTotal > 0 && modChecked === modTotal ? 'Clear' : 'Select All');
            }
        });
    };

    $forms.each(function() {
        updateRoleCounters($(this));
    });

    $(document).on('click', '.js-role-select-all', function() {
        var $form = $(this).closest('form.js-role-form');
        $form.find('.js-role-perm-checkbox').prop('checked', true);
        updateRoleCounters($form);
    });

    $(document).on('click', '.js-role-clear-all', function() {
        var $form = $(this).closest('form.js-role-form');
        $form.find('.js-role-perm-checkbox').prop('checked', false);
        updateRoleCounters($form);
    });

    $(document).on('click', '.js-module-toggle-all', function() {
        var $card = $(this).closest('.js-role-module-card');
        var $form = $(this).closest('form.js-role-form');
        var $boxes = $card.find('.js-role-perm-checkbox');
        var allChecked = $boxes.length > 0 && $boxes.filter(':checked').length === $boxes.length;
        $boxes.prop('checked', !allChecked);
        updateRoleCounters($form);
    });

    $(document).on('change', 'form.js-role-form .js-role-perm-checkbox', function() {
        updateRoleCounters($(this).closest('form.js-role-form'));
    });
}

function initShiftAssignmentTargetSelect() {
    var $forms = $('form.js-shift-assignment-form');
    if (!$forms.length) {
        return;
    }

    $forms.each(function() {
        var $form = $(this);
        var $typeSelect = $form.find('select[name="assignable_type"]');
        var $targetSelect = $form.find('select[name="assignable_id"]');

        if (!$typeSelect.length || !$targetSelect.length) {
            return;
        }

        var rawOptions = $targetSelect.attr('data-options') || '{}';
        var optionsByType = {};
        try {
            optionsByType = JSON.parse(rawOptions);
        } catch (err) {
            optionsByType = {};
        }

        var renderOptions = function(typeKey, selectedId) {
            var items = Array.isArray(optionsByType[typeKey]) ? optionsByType[typeKey] : [];
            var selectEl = $targetSelect.get(0);
            selectEl.innerHTML = '';

            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '-- Select Target --';
            selectEl.appendChild(placeholder);

            items.forEach(function(item) {
                var option = document.createElement('option');
                option.value = String(item.id);
                option.textContent = String(item.label);
                if (selectedId && String(item.id) === String(selectedId)) {
                    option.selected = true;
                }
                selectEl.appendChild(option);
            });
        };

        $typeSelect.on('change', function() {
            $targetSelect.attr('data-selected', '');
            renderOptions($(this).val(), '');
        });
    });
}

function initPasswordToggle() {
    $(document).on('click', '.js-toggle-password', function() {
        var targetSelector = $(this).data('target');
        var $input = $(targetSelector);
        if (!$input.length) {
            return;
        }
        var isPassword = $input.attr('type') === 'password';
        $input.attr('type', isPassword ? 'text' : 'password');
        var $icon = $(this).find('span, i');
        $icon.toggleClass('fa-eye', !isPassword).toggleClass('fa-eye-slash', isPassword);
    });
}

function initCopyText() {
    $(document).on('click', '.js-copy-text', function() {
        var $btn = $(this);
        var targetSelector = $btn.attr('data-copy-target');
        var textToCopy = '';

        if (targetSelector) {
            var $target = $(targetSelector);
            if ($target.length) {
                textToCopy = $target.is('input, textarea') ? String($target.val() || '') : $target.text().trim();
            }
        } else if ($btn.attr('data-copy-value')) {
            textToCopy = String($btn.attr('data-copy-value'));
        }

        if (!textToCopy) {
            return;
        }

        var showCopiedFeedback = function() {
            var originalLabel = $btn.attr('data-original-label') || $btn.text().trim() || 'Copy';
            if (!$btn.attr('data-original-label')) {
                $btn.attr('data-original-label', originalLabel);
            }
            $btn.text('Copied!');
            $btn.prop('disabled', true);
            window.setTimeout(function() {
                $btn.text(originalLabel);
                $btn.prop('disabled', false);
            }, 1800);
        };

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(textToCopy).then(showCopiedFeedback).catch(function() {
                fallbackCopyText(textToCopy, showCopiedFeedback);
            });
        } else {
            fallbackCopyText(textToCopy, showCopiedFeedback);
        }
    });
}

function fallbackCopyText(text, onSuccess) {
    var textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try {
        if (document.execCommand('copy') && typeof onSuccess === 'function') {
            onSuccess();
        }
    } catch (err) {
        // Ignore clipboard errors in restricted contexts
    }
    document.body.removeChild(textarea);
}

function initConfirmActions() {
    $(document).on('submit', 'form.js-confirm-action', function(e) {
        var form = this;
        if (form.dataset.confirmed === '1') {
            return true;
        }
        e.preventDefault();

        var message = form.dataset.confirm || 'Are you sure you want to proceed?';
        var title = form.dataset.confirmTitle || 'Confirm Action';
        var confirmText = form.dataset.confirmButton || 'Yes, proceed';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
            }).then(function(result) {
                if (result.isConfirmed) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        } else if (window.confirm(message)) {
            form.dataset.confirmed = '1';
            form.submit();
        }
    });
}

function disabledLink()
{
    $('*').each(function() {
        if ($(this).hasClass('disabled')) {
            $(this).on('click', function(e){
                e.preventDefault();
            });
        }
    });
}

function hideMenu(){
    $('*').each(function() {
        let hideCount = 0;
        if ($(this).hasClass('has-treeview')) {
            var submenuCount = $(this).children().next('.nav-treeview').children().length;
            var submenu = $(this).children().next('.nav-treeview').children();
            for(let i = 0; i < submenuCount; i++){
                if($(submenu[i]).hasClass('hide')){
                    hideCount++;
                }
            }
            if(submenuCount == hideCount){
                $(this).find('.nav-link').addClass('hide');
            }
        }
    });
}

function refreshTime() {
    var $clock = $('#kiosk-clock');
    var $date = $('#kiosk-date');
    var $legacyTime = $('#time');

    if ($clock.length || $date.length) {
        var tz = $clock.data('timezone') || 'Asia/Kuala_Lumpur';
        var now = new Date();
        try {
            if ($clock.length) {
                $clock.text(new Intl.DateTimeFormat('en-US', {
                    timeZone: tz,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                }).format(now));
            }
            if ($date.length) {
                $date.text(new Intl.DateTimeFormat('en-GB', {
                    timeZone: tz,
                    weekday: 'long',
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                }).format(now));
            }
        } catch (e) {
            if (typeof moment !== 'undefined') {
                if ($clock.length) {
                    $clock.text(new moment().format('hh:mm:ss A'));
                }
                if ($date.length) {
                    $date.text(new moment().format('dddd, DD MMMM YYYY'));
                }
            }
        }
    }

    if ($legacyTime.length && typeof moment !== 'undefined') {
        var formattedString = new moment().local('Asia/Kuala_Lumpur').format('DD/MM/YYYY hh:mm:ss A');
        $legacyTime.text(formattedString);
    }
}

function defaultDateRangeFilter() {
    var $form = $('#attendanceForm');
    if (!$form.length) {
        return;
    }

    var $dateInputs = $form.find('.date');
    if ($dateInputs.length > 0 && typeof $dateInputs.datepicker === 'function') {
        $dateInputs.datepicker({
            format: 'yyyy-mm-dd',
            maxDate: '+0d',
            endDate: '+0d',
            autoclose: true,
            toggleActive: true,
            orientation: 'bottom',
        });
    }

    var syncCustomDateVisibility = function () {
        var isCustom = $form.find('#filter').val() === 'Custom';
        var $customDate = $form.find('.customDate');
        if (isCustom) {
            $customDate.removeClass('d-none').show();
        } else {
            $customDate.addClass('d-none').hide();
        }
    };

    syncCustomDateVisibility();

    $(document)
        .off('change.apReportDateRange', '#attendanceForm #filter, #attendanceForm .filterdate')
        .on('change.apReportDateRange', '#attendanceForm #filter, #attendanceForm .filterdate', function () {
            if (this.id === 'filter' && $(this).val() !== 'Custom') {
                $form.find('#fromDate, #toDate').val('');
            }
            syncCustomDateVisibility();
        });
}

function exportData(){
    $('#reportExport').on('click', function(){    
        var filter = $('#filter').val();
        var dateFrom = $('#fromDate').val();
        var dateTo = $('#toDate').val();

        var formData = new FormData();
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
        formData.append('filter', filter);
        formData.append('fromDate', dateFrom);
        formData.append('toDate', dateTo);

        $.ajax({
            url : 'reports/export',
            method : 'POST',
            data : formData,
            processData: false,
            contentType : false,
            cache: false,
            xhrFields:{
                responseType: 'blob'
            },
            success: function(result, status, xhr){
                var disposition = xhr.getResponseHeader('content-disposition');
                var matches = /filename=([^"]*)/.exec(disposition);
                var filename = (matches != null && matches[1] ? matches[1] : 'Report Attendance.xlsx');
        
                // The actual download
                var blob = new Blob([result], {
                    type: 'application/vnd.ms-excel'
                });
                var link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = filename;        
                document.body.appendChild(link);        
                link.click();
                document.body.removeChild(link);
            },
            error : function(xhr){
                var contentType = xhr.getResponseHeader('content-type');
                if(contentType == 'application/json'){
                    Swal.fire('Error', 'No content found. Unable to export', 'error');
                }
            }
        });

    });
}

function attendanceCount(){
    if ($('#today-normal').length === 0) {
        return;
    }
    var options = ['Today','Weekly','Monthly','Yearly'];
    options.forEach(option => {
        var formdata = new FormData();
        formdata.append('_token', $('meta[name="csrf-token"]').attr('content'));
        formdata.append('option', option);
    
        $.ajax({
            url: '/home/data',
            method: 'POST',
            data: formdata,
            processData: false,
            contentType : false,
            success: function(resp){
                if(resp){
                    generateNormalCounter(resp.result.normal, option);
                    generateLateCounter(resp.result.late, option);
                }
            }
        });
    });
}

function generateNormalCounter(total, option){
    const updateCount = () => {
        const speed = 200;
        const target = parseInt(total);
        const count = parseInt($('#'+option.toLowerCase()+'-normal').text());
        const increment = target / speed;
    
        if (count < target) {
            $('#'+option.toLowerCase()+'-normal').text(Math.ceil(count+increment));
            setTimeout(updateCount, 1);
        } else {
            $('#'+option.toLowerCase()+'-normal').text(formatNumber(target,','));
        }
    }
    updateCount();
}

function generateLateCounter(total, option){
    const updateCount = () => {
        const speed = 200;
        const target = parseInt(total);
        const count = parseInt($('#'+option.toLowerCase()+'-late').text());
        const increment = target / speed;
    
        if (count < target) {
            $('#'+option.toLowerCase()+'-late').text(Math.ceil(count+increment));
            setTimeout(updateCount, 1);
        } else {
            $('#'+option.toLowerCase()+'-late').text(formatNumber(target,','));
        }
    }
    updateCount();
}

function formatNumber(x, seperator) {
    return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, seperator);
}

function lineChartData(){
    var filter = $('#filter').val();
    
    if($('#statistic').length > 0 && $('.date').length > 0){
        $('.date').datepicker({
            format : 'yyyy-mm-dd',
            maxDate : '+0d',
            endDate : '+0d',
            autoclose: true,
            toggleActive: true,
            orientation: 'bottom',
        });
    
        var formData = new FormData();
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
        formData.append('filter', filter);
    
        $('#filter').on('change', function(e){
            if($(e.currentTarget).val() != 'Custom'){
                $('.customDate').hide();
                $('#fromDate').val('');
                $('#toDate').val('');    
                var formData = new FormData();
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                formData.append('filter', $(e.currentTarget).val());
                processAjax(formData);
            }else if($(e.currentTarget).val() == 'Custom'){
                $('.customDate').show();
            }
        });

        if(filter == 'Custom'){
            $('.customDate').show();
            if($('#fromDate').val() != '' && $('#toDate').val() != ''){    
                var formData = new FormData();
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                formData.append('filter', filter);
                formData.append('fromDate', $('#fromDate').val());
                formData.append('toDate', $('#toDate').val());
            }
        }
        processAjax(formData);
    }
}

function processAjax(formData){
    $.ajax({
        url : '/home/chartdata',
        method : 'POST',
        data : formData,
        processData: false,
        contentType : false,
        success: function(resp){
            if(resp.status){
                generateLineChart(resp);
            }
        },
    });
}

var chart = null;
function generateLineChart(resp){
    const labels = resp.result.label;
    const dataset = resp.result.data;
    const data = {
        labels: labels,
        datasets: [
            {
                label: 'Normal',
                data: dataset.map(row => row.Normal),
                fill: false,
                borderColor: '#16A34A',
                backgroundColor: '#16A34A',
                borderWidth: 2.5,
                pointRadius: 3,
                pointHoverRadius: 5,
                tension: 0.35
            },
            {
                label: 'Late',
                data: dataset.map(row => row.Late),
                fill: false,
                borderColor: '#DC2626',
                backgroundColor: '#DC2626',
                borderWidth: 2.5,
                pointRadius: 3,
                pointHoverRadius: 5,
                tension: 0.35
            },
        ]
    };
    const options = {
        maintainAspectRatio: false,
        scales: {
            x: {
                grid: {
                    display: false,
                },
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: '#F1F5F9',
                },
                ticks: {
                    precision: 0,
                },
            },
        },
        interaction: {
            intersect: false,
            mode: 'index',
        },
        plugins: {
            tooltip: {
                enabled: true,
                position: 'nearest',
            },
        },
    };
    const config = {
        type: 'line',
        data: data,
        options: options,
    };

    var canvas = $('#statistic');
    if(chart){
        chart.clear();
        chart.destroy();
    }
    chart = new Chart(canvas, config);
}