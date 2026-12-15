/*
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */
humhub.module('twofa', function (module, require, $) {
    var client = require('client');
    var loader = require('ui.loader');
    var modal = require('ui.modal');

    module.selectGoogleAuthenticatorDriver = function(configLayoutSelector) {
        // Request QR code automatically(without confirmation) on first selecting the driver:
        if ($(configLayoutSelector + ' #twofaGoogleAuthCode').html().trim() === '') {
            $(configLayoutSelector + ' [data-action-click="twofa.callDriverAction"]')
                .data('driver-confirm', 0)
                .click()
                .data('driver-confirm', 1);
        }
    };

    var selectDriver = function(evt) {
        $('[data-driver-fields]').addClass('d-none');
        var configLayoutSelector = '[data-driver-fields="' + evt.$trigger.val().replaceAll('\\', '\\\\') + '"]';

        // Additional action per each Driver:
        var driverSelectFunctionName = 'select' + evt.$trigger.val().substr(evt.$trigger.val().lastIndexOf('\\') + 1);
        if (typeof module[driverSelectFunctionName] === 'function') {
            module[driverSelectFunctionName](configLayoutSelector);
        }

        $(configLayoutSelector).removeClass('d-none');
    };

    var callDriverAction = function(evt) {
        var $container = $(evt.$trigger.data('container'));
        loader.set($container);
        var callAction = function() {
            var data = {
                driver: evt.$trigger.data('driver-class'),
                action: evt.$trigger.data('driver-action'),
            };
            return client.post(evt, {data}).then(function (response) {
                $container.html(response.html);
            }).catch(function (err) {
                module.log.error(err, true);
            });
        };
        if (evt.$trigger.data('driver-confirm')) {
            var options = {
                'header': module.text('confirm.action.header'),
                'body': module.text('confirm.action.question'),
                'confirmText': module.text('confirm.action.button'),
            };
            modal.confirm(options).then(function (confirm) {
                confirm ? callAction() : loader.reset($container);
            }).finally(function () {
                evt.finish();
            });
        } else {
            callAction().finally(function () {
                evt.finish();
            });
        }
    };

    /**
     * Shows one box per character for a short code of a fixed length.
     * The code field stays in the form, hidden, and gets the joined value.
     */
    const init = function () {
        const $input = $('#checkcode-code');
        const length = $input.data('twofa-code-length');
        // A longer code is typed in the field itself
        if (!length || length > 8) {
            $input.trigger('focus');
            return;
        }

        const $group = $('<div class="twofa-code-boxes" role="group" aria-labelledby="checkcode-code-label">');
        for (let i = 1; i <= length; i++) {
            $('<input class="form-control" autocapitalize="off">').attr({
                // Only one field offers the code, so that autofill fills it once
                autocomplete: i === 1 ? 'one-time-code' : 'off',
                inputmode: $input.data('twofa-code-inputmode'),
                'aria-label': module.text('code.box').replace('{n}', i).replace('{count}', length),
                'aria-describedby': $input.attr('aria-describedby'),
                'aria-invalid': $input.attr('aria-invalid'),
            }).toggleClass('is-invalid', $input.hasClass('is-invalid')).appendTo($group);
        }
        const $boxes = $group.children();

        $('label[for="checkcode-code"]').attr('id', 'checkcode-code-label');
        // A rejected code is typed again from the start
        $input.val('').attr('autocomplete', 'off').addClass('d-none').before($group);

        $boxes.on('focus', function () {
            this.select();
        }).on('input', function (evt) {
            // A typed character replaces the box content, wherever the click put the caret
            const typed = evt.originalEvent?.inputType === 'insertText' ? evt.originalEvent.data : this.value;
            const chars = typed.replace(/\s/g, '');
            // Pasted or autofilled: a full code fills all boxes, a longer one (recovery code) goes to the field
            const index = chars.length === length ? 0 : $boxes.index(this);
            if (index + chars.length > length) {
                showField(chars);
                return;
            }

            this.value = '';
            $boxes.slice(index, index + chars.length).each((i, box) => {
                box.value = chars[i];
            });
            $boxes.eq(Math.min(index + chars.length, length - 1)).trigger('focus');
            $input.val($boxes.get().map(box => box.value).join(''));
        }).on('keydown', function (evt) {
            // Backspace in an empty box clears the box before
            if (evt.key === 'Backspace' && !this.value) {
                evt.preventDefault();
                $(this).prev().val('').trigger('input');
            }
        });

        $boxes.first().trigger('focus');
    };

    // Replaces the boxes with the single field, e.g. for a recovery code, which is longer
    const showField = function (value) {
        $('.twofa-code-boxes').remove();
        $('#checkcode-code').val(value).attr('autocomplete', 'one-time-code').removeClass('d-none').trigger('focus');
    };

    const useRecoveryCode = function (evt) {
        showField('');
        evt.finish();
    };

    module.export({
        init,
        selectDriver,
        callDriverAction,
        useRecoveryCode,
    });
});
